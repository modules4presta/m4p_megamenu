/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

(function () {
  'use strict';

  var ICONS = {
    links: 'link', category_tree: 'list-tree', info_pages: 'file-text', heading: 'heading', products: 'package', recommended: 'star',
    brands: 'store', banner: 'image', text: 'type', downloads: 'download', sales_rep: 'user'
  };
  var GROUPS = [['pg_nav', ['links', 'category_tree', 'info_pages', 'heading']], ['pg_products', ['products', 'recommended', 'brands']], ['pg_content', ['banner', 'text', 'downloads', 'sales_rep']]];
  var PRESETS = [['1', [12]], ['1/2 + 1/2', [6, 6]], ['1/3 x 3', [4, 4, 4]], ['1/4 x 4', [3, 3, 3, 3]], ['2/3 + 1/3', [8, 4]], ['1/4 + 3/4', [3, 9]]];
  var PICK_KIND = { category: 'category', ids: { brands: 'manufacturer' }, id_product: 'product', id_cms_category: 'cms_category' };
  /* Block types drawn by other modules: { type: { body(b, it, api), form(b, it, api), pickIds } }. */
  var EXT = window.M4pMenuPanelBlocks = window.M4pMenuPanelBlocks || {};
  /* Settings of free blocks drawn by other modules: { linkVisibility(b, x, i, api), bannerDates(b, api), treeOptions(b, it, api) }. */
  var PARTS = window.M4pMenuParts = window.M4pMenuParts || {};
  var RT_TAGS = { p: 'p', div: 'p', br: 'br', strong: 'strong', b: 'strong', em: 'em', i: 'em', ul: 'ul', ol: 'ol', li: 'li', a: 'a' };
  var RT_DROP = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math', 'noscript', 'textarea', 'select'];
  var IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
  var ROW = 'row';

  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function clone(o) { return o == null ? o : JSON.parse(JSON.stringify(o)); }
  function get(o, path) { return path.split('.').reduce(function (a, k) { return a == null ? a : a[k]; }, o); }
  function setPath(o, path, v) { var p = path.split('.'), t = o; for (var i = 0; i < p.length - 1; i++) t = t[p[i]]; t[p[p.length - 1]] = v; }

  /* Mirrors M4pRichText::url(): an address a panel may link to, or ''. */
  function urlOk(u) {
    u = String(u == null ? '' : u).replace(/[\x00-\x1F\x7F\s]+/g, '').trim();
    if (!u || u.length > 500 || u.indexOf('\\') > -1) return '';
    if (/^\/(?!\/)/.test(u) || /^#[\w-]*$/.test(u)) return u;
    if (/^https?:\/\/[^\s/?#]+/i.test(u)) { try { new URL(u); return u; } catch (e) { return ''; } }
    if (/^mailto:[^@\s]+@[^@\s]+$/i.test(u) || /^tel:\+?[0-9 ()-]{3,24}$/i.test(u)) return u;
    return '';
  }
  function escText(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&apos;'); }

  /* Mirrors M4pRichText::clean(): rebuilds the markup from allowed elements only; DOMParser documents run no scripts. */
  function cleanRich(html, noLinks) {
    if (!html) return '';
    var doc = new DOMParser().parseFromString('<div>' + html + '</div>', 'text/html');
    var walk = function (node) {
      var out = '';
      Array.prototype.forEach.call(node.childNodes, function (n) {
        if (n.nodeType === 3) { out += escText(n.nodeValue); return; }
        if (n.nodeType !== 1) return;
        var name = n.nodeName.toLowerCase();
        if (RT_DROP.indexOf(name) > -1) return;
        var tag = RT_TAGS[name];
        if (!tag) { out += walk(n); return; }
        if (tag === 'br') { out += '<br>'; return; }
        if (tag === 'a') {
          var href = urlOk(n.getAttribute('href'));
          if (!href || noLinks) { out += walk(n); return; }
          out += '<a href="' + escText(href) + '"' + (n.getAttribute('target') === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '') + '>' + walk(n) + '</a>';
          return;
        }
        out += '<' + tag + '>' + walk(n) + '</' + tag + '>';
      });
      return out;
    };
    return walk(doc.body.firstChild).trim();
  }

  /* Visits every row, column, row inside a column and block in reading order: a column, then its items, the columns
     of a row inside it at its place. rn names the row ("1", "1.2" for the second row inside the columns of row 1);
     a node inside a column's row also has pcol (that column), pci and ii (the row's place in its list). */
  function walk(rows, fn) {
    rows.forEach(function (r, ri) {
      var rn = String(ri + 1), inner = 0;
      fn({ k: 'row', row: r, ri: ri, rn: rn });
      r.cols.forEach(function (c, ci) {
        fn({ k: 'col', row: r, ri: ri, rn: rn, col: c, ci: ci });
        c.blocks.forEach(function (x, xi) {
          if (x.type !== ROW) { fn({ k: 'block', row: r, ri: ri, rn: rn, col: c, ci: ci, block: x, bi: xi }); return; }
          var at = { ri: ri, rn: rn + '.' + (++inner), pcol: c, pci: ci, ii: xi };
          fn(Object.assign({ k: 'row', row: x }, at));
          x.cols.forEach(function (ic2, ici) {
            fn(Object.assign({ k: 'col', row: x, col: ic2, ci: ici }, at));
            ic2.blocks.forEach(function (b, bi) { fn(Object.assign({ k: 'block', row: x, col: ic2, ci: ici, block: b, bi: bi }, at)); });
          });
        });
      });
    });
  }
  function nodeUid(n) { return n.k === 'block' ? n.block.uid : (n.k === 'col' ? n.col.uid : n.row.uid); }

  /* Widths of a row after a column of the given width is added at its end: the widest column (the rightmost of
     equals) gives one unit at a time until the new one fits, so no column drops below 1; null when it cannot fit. */
  /* A new column as wide as the widest one shares the narrowing with it, so equal columns stay equal. */
  function widen(widths, width, grid) {
    if (width < 1 || width > grid - widths.length) return null;
    var out = widths.concat([width]), need = out.reduce(function (a, w) { return a + w; }, 0) - grid;
    var pool = width === Math.max.apply(null, widths) ? out.length : widths.length;
    for (; need > 0; need--) {
      var at = 0;
      for (var i = 1; i < pool; i++) if (out[i] >= out[at]) at = i;
      out[at]--;
    }
    return out;
  }

  window.M4pMenuPanel = function (ctx) {
    var D = ctx.D, T = ctx.T, S = ctx.S, host = ctx.host, esc = ctx.esc, ic = ctx.ic, tx = ctx.tx;
    var LANGS = D.languages, L = D.limits, SPEC = D.specs, DEF = D.blockDefaults;
    var P = {
      key: null, sig: '', node: null, tplEdit: false, device: 'desk', msg: null, undo: null, addRow: false, tplForm: false, tplName: '', tplNameError: false,
      confirm: null, tplDel: null, drag: null, rz: null, pk: {}, link: null, upload: { busy: false, error: '' }, seq: 0, lvis: {}, colAdd: null, addW: {}
    };
    var cache = { category: {}, cms_category: {} };
    var loading = {};
    var uid = 0;
    Object.keys(D.preview.category || {}).forEach(function (id) { cache.category[id] = D.preview.category[id]; });
    Object.keys(D.preview.cms_category || {}).forEach(function (id) { cache.cms_category[id] = D.preview.cms_category[id]; });

    function cur() { return ctx.cur(); }
    function say(t) { ctx.say(t); }
    function bname(type) { return T['bt_' + type] || type; }
    function locked(type) { return (D.proTypes || []).indexOf(type) > -1 && !EXT[type]; }
    function proBadge() { return '<span class="m4p-probadge">' + esc(T.pro_badge) + '</span>'; }
    /* Without a page of the add-on yet the link stands greyed out with a "Soon" mark. */
    function proLink(cls) {
      if (!D.proUrl) return '<span class="' + cls + ' m4p-prolink--soon" aria-disabled="true">' + esc(T.pro_more) + '<span class="m4p-probadge m4p-probadge--soon">' + esc(T.pro_soon) + '</span></span>';
      return '<a class="' + cls + '" href="' + esc(D.proUrl) + '" target="_blank" rel="noopener noreferrer">' + esc(T.pro_more) + ' ' + ic('external-link') + '</a>';
    }
    function proLocked(label) { return '<div class="m4p-prolock"><p class="m4p-prolock__label">' + esc(label) + proBadge() + '</p>' + proLink('m4p-btn m4p-btn--sm') + '</div>'; }
    function idsKind(type) { return PICK_KIND.ids[type] || (EXT[type] && EXT[type].pickIds) || ''; }
    /* A palette entry: a button adding the block, or a link to the add-on for a type no module draws. */
    function typeItem(type, attrs, label) {
      if (locked(type) && !D.proUrl) return '<li><span class="m4p-palette__item m4p-palette__item--pro" aria-disabled="true" title="' + esc(T.pro_title) + '">' + ic(ICONS[type]) + label + proBadge() + '<span class="m4p-sr"> ' + esc(T.pro_title) + '</span></span></li>';
      if (locked(type)) return '<li><a class="m4p-palette__item m4p-palette__item--pro" href="' + esc(D.proUrl) + '" target="_blank" rel="noopener noreferrer" title="' + esc(T.pro_title) + '">' + ic(ICONS[type]) + label + proBadge() + '<span class="m4p-sr"> ' + esc(T.pro_title) + '</span></a></li>';
      return '<li><button type="button" class="m4p-palette__item" ' + attrs + '>' + ic(ICONS[type]) + label + '</button></li>';
    }
    /* A plural text holds its forms separated by |: one|other, or one|few|many for languages such as Polish. */
    function plural(n, key) {
      var forms = String(T[key] || key).split('|'), i = n === 1 ? 0 : 1;
      if (forms.length > 2 && n !== 1) i = n % 10 >= 2 && n % 10 <= 4 && (n % 100 < 12 || n % 100 > 14) ? 1 : 2;
      return (forms[i] || forms[forms.length - 1]).split('%count%').join(n);
    }
    function name(kind, id) { var m = D.names[kind] || {}; return m[id] || ''; }
    function iso(idLang) { var l = LANGS.filter(function (x) { return x.id === +idLang; })[0]; return l ? l.iso.toUpperCase() : ''; }
    function txt(map) { return map ? (map[S.lang] || '') : ''; }

    /* ---------- model: own layout or template with the entry's own versions of single blocks ---------- */
    function panelOf(it) { if (!it.panel) it.panel = { id_template: 0, layout: null, overrides: null }; return it.panel; }
    function sameRef(ref, t) { return !!ref && (typeof ref === 'number' ? t.id === ref : t.key === ref); }
    function refOf(t) { return t.id || t.key; }
    function tplByKey(key) { return S.tpls.filter(function (t) { return t.key === key; })[0] || null; }
    function tplOf(it) { var ref = panelOf(it).id_template; return ref ? S.tpls.filter(function (t) { return sameRef(ref, t); })[0] || null : null; }
    function usage(t) { return S.items.filter(function (i) { return i.panel && sameRef(i.panel.id_template, t); }).length; }
    function ovOf(it) { return panelOf(it).overrides || {}; }
    function effRows(it) {
      var t = tplOf(it);
      if (!t) return (panelOf(it).layout || { rows: [] }).rows;
      var ov = ovOf(it);
      var cols = function (list) {
        return list.map(function (c) {
          return { uid: c.uid, width: c.width, blocks: c.blocks.map(function (b) {
            if (b.type === ROW) return { uid: b.uid, type: ROW, cols: cols(b.cols) };
            var o = ov[b.uid]; return o && o.type === b.type ? o : b;
          }) };
        });
      };
      return t.layout.rows.map(function (r) { return { uid: r.uid, cols: cols(r.cols) }; });
    }
    function isOv(it, b) { return !!tplOf(it) && ovOf(it)[b.uid] === b; }
    function canLayout(it) { return tplOf(it) ? P.tplEdit : true; }
    function lay(create) {
      var it = cur(), t = tplOf(it);
      if (t) return P.tplEdit ? t.layout.rows : null;
      var p = panelOf(it);
      if (!p.layout) { if (!create) return null; p.layout = { rows: [] }; }
      return p.layout.rows;
    }
    function find(rows, id) { var hit = null; walk(rows, function (n) { if (!hit && nodeUid(n) === id) hit = n; }); return hit; }
    function used(r) { return r.cols.reduce(function (a, c) { return a + c.width; }, 0); }
    function flatCols(rows) { var o = []; walk(rows, function (n) { if (n.k === 'col') o.push(n.col); }); return o; }
    function blockCount(c) { return c.blocks.filter(function (x) { return x.type !== ROW; }).length; }
    function innerCount(c) { return c.blocks.length - blockCount(c); }
    function deepCount(c) { return c.blocks.reduce(function (a, x) { return a + (x.type === ROW ? x.cols.reduce(function (b, y) { return b + y.blocks.length; }, 0) : 1); }, 0); }
    function panelCount(rows) { var n = 0; walk(rows, function (x) { if (x.k === 'block') n++; }); return n; }
    /* Why a block cannot be added to the column, or '' when it can. */
    function blockRoom(c, rows) {
      if (blockCount(c) >= L.blocks) return tx('limit_blocks', { max: L.blocks });
      return panelCount(rows) >= L.panelBlocks ? tx('limit_panel', { max: L.panelBlocks }) : '';
    }
    function nodeInfo() { var it = cur(); return P.node && it ? find(effRows(it), P.node.id) : null; }
    function newUid(prefix) {
      var rows = effRows(cur()), u;
      do { u = prefix + Math.random().toString(36).slice(2, 10); } while (find(rows, u));
      return u;
    }
    function mkBlock(type) { return { uid: newUid('b'), type: type, devices: 3, settings: clone(DEF[type]) }; }
    function mkRow(widths, inner) {
      var r = inner ? { uid: newUid('r'), type: ROW } : { uid: newUid('r') };
      r.cols = widths.map(function (w) { return { uid: newUid('c'), width: w, blocks: [] }; });
      return r;
    }
    function tplBlock(it, id) { var t = tplOf(it); var f = t ? find(t.layout.rows, id) : null; return f ? f.block : null; }
    function blockForEdit(it, id) {
      var t = tplOf(it);
      if (t && !P.tplEdit) {
        var p = panelOf(it);
        if (!p.overrides) p.overrides = {};
        if (!p.overrides[id]) { var src = tplBlock(it, id); if (!src) return null; p.overrides[id] = clone(src); }
        return p.overrides[id];
      }
      var f = find(lay(false) || [], id);
      return f ? f.block : null;
    }
    function pruneOverride(it, id) {
      var p = panelOf(it);
      if (!p.overrides || !p.overrides[id]) return;
      if (JSON.stringify(p.overrides[id]) === JSON.stringify(tplBlock(it, id))) delete p.overrides[id];
      if (!Object.keys(p.overrides).length) p.overrides = null;
    }
    function errorsOf(blockUid) {
      var it = cur();
      return S.errors.filter(function (e) { return e.entry === it.key && e.field === 'panel' && (blockUid === undefined ? !e.block : e.block === blockUid); });
    }
    function clearBlockErrors(blockUid) {
      var it = cur(), before = S.errors.length;
      S.errors = S.errors.filter(function (e) { return !(e.entry === it.key && e.block === blockUid); });
      if (before !== S.errors.length) ctx.changed(true);
    }

    /* ---------- catalogue previews ---------- */
    function categoryOf(it, ref) {
      if (ref === 'item') return it.type === 'category' && it.id_object ? it.id_object : 0;
      return +ref || 0;
    }
    function categoryName(it, ref) {
      if (ref === 'item') return it.type === 'category' ? it.object_name : '';
      return name('category', ref);
    }
    function preview(kind, id) {
      if (!id) return null;
      if (cache[kind][id]) return cache[kind][id];
      var k = kind + ':' + id;
      if (loading[k]) return false;
      loading[k] = true;
      var body = new FormData();
      body.append('ajax', '1'); body.append('action', 'preview'); body.append('token', D.token);
      body.append('kind', kind); body.append('id', id); body.append('per', '20');
      fetch(D.url, { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (json) { cache[kind][id] = json && json.ok ? json.data : { failed: true }; loading[k] = false; refreshCanvas(); })
        .catch(function () { cache[kind][id] = { failed: true }; loading[k] = false; refreshCanvas(); });
      return false;
    }

    /* ---------- block bodies on the canvas ---------- */
    function nm(t) { return '<span class="m4p-cblock__nm" title="' + esc(t) + '">' + esc(t) + '</span>'; }
    function headingHtml(s) { var h = txt(s.heading); return h ? '<p class="m4p-cblock__title" title="' + esc(h) + '">' + esc(h) + '</p>' : ''; }
    function empty(t) { return '<p class="m4p-cblock__empty">' + esc(t) + '</p>'; }
    function bodyHtml(b, it) {
      var s = b.settings, h = '';
      switch (b.type) {
        case 'links':
          return headingHtml(s) + (s.items.length ? '<ul class="m4p-cblock__list">' + s.items.map(function (x) {
            var mk = marksHtml(itemMarks(x)), off = itemOff(x) || !(x.devices & (P.device === 'phone' ? 2 : 1));
            return '<li' + (off ? ' class="is-off"' : '') + '>' + ic('link') + nm(txt(x.label) || T.link_noname) + (mk ? '<span class="m4p-cblock__marks">' + mk + '</span>' : '') + '</li>';
          }).join('') + '</ul>' : empty(T.links_empty));
        case 'category_tree':
          var id = categoryOf(it, s.category);
          if (!id) return headingHtml(s) + empty(s.category === 'item' ? T.tree_no_item : T.tree_pick);
          var data = preview('category', id);
          if (data === false) return headingHtml(s) + empty(T.loading_preview);
          if (!data || data.failed) return headingHtml(s) + empty(T.preview_failed);
          var groups = s.max_groups > 0 ? data.children.slice(0, s.max_groups) : data.children;
          if (!groups.length) return headingHtml(s) + empty(tx('tree_none', { name: categoryName(it, s.category) }));
          return headingHtml(s) + '<div class="m4p-cblock__groups" data-gcols="' + s.columns + '">' + groups.map(function (g) {
            return '<div class="m4p-cblock__group"><strong title="' + esc(g.name) + '">' + esc(g.name) + '</strong>' + (s.show_count ? '<small>' + esc(plural(g.count, 'n_products')) + '</small>' : '') +
              (PARTS.treeOptions && s.depth === 2 && s.per_group > 0 && g.products.length ? '<ul>' + g.products.slice(0, s.per_group).map(function (x) { return '<li title="' + esc(x) + '">' + esc(x) + '</li>'; }).join('') + '</ul>' : '') + '</div>';
          }).join('') + '</div>' + (PARTS.treeOptions && s.display !== 'columns' ? '<p class="m4p-cblock__note">' + esc(tx('tree_display', { name: T['disp_' + s.display] })) + '</p>' : '');
        case 'brands':
          if (s.source === 'chosen') {
            if (!s.ids.length) return headingHtml(s) + empty(T.brands_none);
            return headingHtml(s) + '<ul class="m4p-cblock__list">' + s.ids.slice(0, s.limit).map(function (bid) { return '<li>' + ic('store') + nm(name('manufacturer', bid) || ('#' + bid)) + '</li>'; }).join('') + '</ul>';
          }
          h = '<div class="m4p-cblock__slots">' + Array.apply(null, Array(Math.min(s.limit, 6))).map(function () { return '<span class="m4p-cblock__slot">' + ic('image') + '</span>'; }).join('') + '</div>';
          return headingHtml(s) + h + '<p class="m4p-cblock__note">' + esc(categoryOf(it, s.category) ? tx('brands_cat', { name: categoryName(it, s.category) }) : (s.category === 'item' ? T.tree_no_item : T.tree_pick)) + '</p>';
        case 'banner':
          var img = imageUrl(s.image);
          h = img ? '<img class="m4p-cblock__img" src="' + esc(img) + '" alt="">' : '<span class="m4p-cblock__ph">' + ic('image') + '</span>';
          h += '<p><strong>' + (txt(s.title) ? esc(txt(s.title)) : '<span class="m4p-cblock__empty">' + esc(T.banner_title_ph) + '</span>') + '</strong></p>';
          if (txt(s.text)) h += '<p>' + esc(txt(s.text)) + '</p>';
          if (txt(s.cta)) h += '<span class="m4p-cblock__btn">' + esc(txt(s.cta)) + '</span>';
          if (s.date_from || s.date_to) h += '<p class="m4p-cblock__empty">' + ic('calendar') + ' ' + esc(dateRange(s)) + '</p>';
          return h;
        case 'text':
          var rich = cleanRich(txt(s.html), true);
          return headingHtml(s) + (rich ? '<div class="m4p-cblock__rich">' + rich + '</div>' : empty(T.text_empty));
        case 'info_pages':
          if (!s.id_cms_category) return headingHtml(s) + empty(T.pages_pick);
          var pages = preview('cms_category', s.id_cms_category);
          if (pages === false) return headingHtml(s) + empty(T.loading_preview);
          if (!pages || pages.failed) return headingHtml(s) + empty(T.preview_failed);
          if (!pages.pages.length) return headingHtml(s) + empty(tx('pages_none', { name: name('cms_category', s.id_cms_category) }));
          return headingHtml(s) + '<ul class="m4p-cblock__list">' + pages.pages.slice(0, s.limit).map(function (x) { return '<li>' + ic('file-text') + nm(x) + '</li>'; }).join('') + '</ul>';
        case 'heading':
          return '<p class="m4p-cblock__lead">' + (txt(s.text) ? esc(txt(s.text)) : '<span class="m4p-cblock__empty">' + esc(T.heading_empty) + '</span>') + '</p>' + (s.separator ? '<hr class="m4p-cblock__rule">' : '');
      }
      if (EXT[b.type]) return EXT[b.type].body(b, it, api());
      return locked(b.type) ? empty(T.pro_block) : '';
    }
    function imageUrl(v) { var u = urlOk(v); return u && /\.(jpe?g|png|webp|gif)$/i.test(u.split('?')[0]) ? u : ''; }
    function fmtDay(d) { return String(d || '').slice(0, 10).split('-').reverse().join('.'); }
    function dateRange(s) {
      if (s.date_from && s.date_to) return fmtDay(s.date_from) + '–' + fmtDay(s.date_to);
      return s.date_from ? tx('range_from', { date: fmtDay(s.date_from) }) : tx('range_to', { date: fmtDay(s.date_to) });
    }
    function datesBad(s) { return !!(s.date_from && s.date_to && String(s.date_to).slice(0, 10) < String(s.date_from).slice(0, 10)); }
    /* Marks of a link that is not shown always, everywhere and to everyone, like the marks of the bar entries. */
    function itemMarks(x) {
      var m = [];
      if (itemOff(x)) m.push(['eye-off', T.lv_off]);
      else if (!(x.devices & 2)) m.push(['monitor', T.mark_desktop]);
      else if (!(x.devices & 1)) m.push(['smartphone', T.mark_phone]);
      if (x.date_from || x.date_to) m.push(['calendar', dateRange(x)]);
      if (x.groups && x.groups.length) m.push(['users', T.mark_groups]);
      return m;
    }
    function itemOff(x) { return !x.active || !(x.devices & 3); }
    function marksHtml(m) { return m.map(function (k) { return '<span class="m4p-entry__mark">' + ic(k[0]) + ' ' + esc(k[1]) + '</span>'; }).join(''); }

    /* ---------- canvas ---------- */
    function devName(b) { return !(b.devices & 3) ? T.dev_hidden : (!(b.devices & 2) ? T.dev_desk_only : (!(b.devices & 1) ? T.dev_phone_only : '')); }
    function blockCard(b, it, layout) {
      var selected = P.node && P.node.id === b.uid, bit = P.device === 'phone' ? 2 : 1, ghost = !(b.devices & bit), ov = isOv(it, b);
      var mk = '';
      if (errorsOf(b.uid).length) mk += '<span class="m4p-entry__mark m4p-entry__mark--error">' + ic('circle-alert') + ' ' + esc(T.mark_error) + '</span>';
      if (ov) {
        mk += '<span class="m4p-ovmark" title="' + esc(T.ov_mark_long) + '">' + ic('pencil') + ' ' + esc(T.ov_mark) + '<span class="m4p-sr"> ' + esc(T.ov_mark_sr) + '</span></span>';
        mk += '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--text" data-pa="restore" data-id="' + esc(b.uid) + '" data-fk="rs:' + esc(b.uid) + '" title="' + esc(T.ov_restore) + '">' + ic('history') + ' ' + esc(T.ov_restore_short) + '<span class="m4p-sr"> ' + esc(T.ov_restore_sr) + '</span></button>';
      }
      if (locked(b.type)) mk += proBadge();
      var dev = devName(b);
      if (dev) mk += '<span class="m4p-entry__mark">' + ic(!(b.devices & 2) && (b.devices & 1) ? 'monitor' : (!(b.devices & 1) && (b.devices & 2) ? 'smartphone' : 'eye-off')) + ' ' + esc(dev) + '</span>';
      return '<div class="m4p-cblock' + (selected ? ' is-selected' : '') + (ghost ? ' is-ghost' : '') + '" data-blk="' + esc(b.uid) + '" data-item' + (layout ? ' draggable="true"' : '') + '>' +
        '<div class="m4p-cblock__bar">' + (layout ? '<span class="m4p-cblock__grip" aria-hidden="true">' + ic('grip-vertical') + '</span>' : '') +
        '<button type="button" class="m4p-cblock__pick" data-pa="node" data-k="block" data-id="' + esc(b.uid) + '" data-fk="n:' + esc(b.uid) + '" aria-pressed="' + !!selected + '"' + (layout ? ' aria-keyshortcuts="Alt+ArrowUp Alt+ArrowDown Alt+ArrowLeft Alt+ArrowRight"' : '') + '>' + ic(ICONS[b.type]) + nm(bname(b.type)) + '</button>' +
        (mk ? '<span class="m4p-cblock__marks">' + mk + '</span>' : '') + '</div>' +
        '<div class="m4p-cblock__body" data-body="' + esc(b.uid) + '">' + (ghost ? empty(P.device === 'phone' ? T.ghost_phone : T.ghost_desk) : '') + bodyHtml(b, it) + '</div></div>';
    }
    /* seq numbers the rows inside the columns of a row; null for the columns of such a row, which hold blocks only. */
    function colHtml(c, ci, rn, it, layout, rows, seq) {
      var selected = P.node && P.node.id === c.uid, ph = P.device === 'phone';
      var items = c.blocks.map(function (x, xi) {
        if (x.type !== ROW) return blockCard(x, it, layout);
        if (!seq) return '';
        var irn = rn + '.' + (++seq.n);
        if (ph) return x.cols.map(function (y) { return y.blocks.map(function (b) { return blockCard(b, it, false); }).join(''); }).join('');
        return innerRowHtml(x, irn, xi, c, it, layout, rows);
      }).join('');
      var emptyCol = c.blocks.length ? '' : '<p class="m4p-ccol__empty">' + esc(layout ? T.col_empty_drop : T.col_empty) + '</p>';
      var handle = layout && !ph ? '<button type="button" class="m4p-ccol__handle" data-pa="resize" data-id="' + esc(c.uid) + '" data-fk="h:' + esc(c.uid) + '" aria-label="' + esc(tx('col_handle', { col: ci + 1, row: rn, width: c.width })) + '" title="' + esc(T.col_handle_title) + '"></button>' : '';
      return '<div class="m4p-ccol' + (selected ? ' is-selected' : '') + '" data-span="' + c.width + '" data-col="' + esc(c.uid) + '"><button type="button" class="m4p-ccol__pick" data-pa="node" data-k="col" data-id="' + esc(c.uid) + '" data-fk="n:' + esc(c.uid) + '" aria-pressed="' + !!selected + '"' + (layout ? ' aria-keyshortcuts="Alt+ArrowLeft Alt+ArrowRight"' : '') + '>' + ic('columns-2') + ' <span data-colname>' + esc(tx('col_name', { n: ci + 1 }) + (ph ? '' : ' | ' + tx('of_12', { n: c.width }))) + '</span></button>' +
        '<div class="m4p-ccol__blocks">' + items + emptyCol + '</div>' + (layout ? colAddHtml(c, rows, !seq) : '') + handle + '</div>';
    }
    /* The dashed area at the bottom of a column: a block of a chosen type and, outside the rows inside columns, a row. */
    function colAddHtml(c, rows, inner) {
      var open = P.colAdd && P.colAdd.id === c.uid ? P.colAdd.kind : '', id = esc(c.uid);
      var noBlock = blockRoom(c, rows), noRow = innerCount(c) >= L.innerRows ? tx('limit_inner', { max: L.innerRows }) : '';
      var h = '<div class="m4p-ccol__add"><button type="button" class="m4p-btn m4p-btn--sm" data-pa="cz-ask" data-v="block" data-id="' + id + '" data-fk="czb:' + id + '" aria-expanded="' + (open === 'block') + '"' + (noBlock ? ' disabled' : '') + '>' + ic('plus') + '<span class="m4p-ccol__addlbl">' + esc(T.block_add) + '</span></button>';
      if (!inner) h += '<button type="button" class="m4p-btn m4p-btn--sm" data-pa="cz-ask" data-v="row" data-id="' + id + '" data-fk="czr:' + id + '" aria-expanded="' + (open === 'row') + '"' + (noRow ? ' disabled' : '') + '>' + ic('rows-2') + '<span class="m4p-ccol__addlbl">' + esc(T.row_add) + '</span></button>';
      if (noBlock) h += '<p class="m4p-help">' + esc(noBlock) + '</p>';
      if (noRow && !inner) h += '<p class="m4p-help">' + esc(noRow) + '</p>';
      if (open === 'block' && !noBlock) {
        h += '<ul class="m4p-ccol__types" aria-label="' + esc(T.block_types) + '">' + GROUPS.map(function (g) {
          return g[1].map(function (type) { return typeItem(type, 'data-pa="cz-block" data-id="' + id + '" data-type="' + type + '" data-fk="czt:' + id + ':' + type + '"', nm(bname(type))); }).join('');
        }).join('') + '</ul>';
      }
      if (open === 'row' && !noRow && !inner) {
        h += '<div class="m4p-ccol__presets"><p class="m4p-help">' + esc(T.inner_presets) + '</p><ul class="m4p-presets">' + PRESETS.map(function (pr, i) {
          return pr[1].length > c.width ? '' : '<li><button type="button" class="m4p-preset" data-pa="cz-row" data-id="' + id + '" data-v="' + i + '" data-fk="czp:' + id + ':' + i + '"><span class="m4p-preset__map" aria-hidden="true">' + pr[1].map(function (w) { return '<span data-span="' + w + '"></span>'; }).join('') + '</span>' + esc(pr[0]) + '</button></li>';
        }).join('') + '</ul></div>';
      }
      return h + '</div>';
    }
    function rowTools(r, rn, first, last) {
      var id = esc(r.uid), full = r.cols.length >= L.cols, addLabel = full ? tx('limit_cols', { max: L.cols }) : tx('col_add_row', { n: rn });
      return '<span class="m4p-crow__tools">' +
        '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="row-mv" data-id="' + id + '" data-v="-1" data-fk="rm:' + id + ':-1" aria-label="' + esc(tx('row_up', { n: rn })) + '" title="' + esc(tx('row_up', { n: rn })) + '"' + (first ? ' disabled' : '') + '>' + ic('arrow-up') + '</button>' +
        '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="row-mv" data-id="' + id + '" data-v="1" data-fk="rm:' + id + ':1" aria-label="' + esc(tx('row_down', { n: rn })) + '" title="' + esc(tx('row_down', { n: rn })) + '"' + (last ? ' disabled' : '') + '>' + ic('arrow-down') + '</button>' +
        '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="col-new" data-id="' + id + '" data-fk="cn:' + id + '" aria-label="' + esc(addLabel) + '" title="' + esc(addLabel) + '"' + (full ? ' disabled' : '') + '>' + ic('plus') + '</button></span>';
    }
    function rowBody(r, rn, it, layout, rows, seq) {
      var free = L.grid - used(r);
      var cols = r.cols.map(function (c, ci) { return colHtml(c, ci, rn, it, layout, rows, seq); }).join('');
      if (free > 0 && layout) cols += '<div class="m4p-crow__free" data-free="' + free + '"><button type="button" class="m4p-btn m4p-btn--sm" data-pa="col-add" data-id="' + esc(r.uid) + '" data-fk="ca:' + esc(r.uid) + '">' + ic('plus') + ' ' + esc(T.col_add_short) + '</button></div>';
      return '<div class="m4p-crow__cols">' + cols + '</div>';
    }
    function rowHead(r, rn, layout, tools) {
      var u = used(r), free = L.grid - u, selected = P.node && P.node.id === r.uid;
      return '<div class="m4p-crow__head"><button type="button" class="m4p-crow__pick" data-pa="node" data-k="row" data-id="' + esc(r.uid) + '" data-fk="n:' + esc(r.uid) + '" aria-pressed="' + !!selected + '"' + (layout ? ' aria-keyshortcuts="Alt+ArrowUp Alt+ArrowDown"' : '') + '>' + ic('rows-2') + ' ' + esc(tx('row_name', { n: rn })) + '</button>' +
        '<span class="m4p-crow__units">' + esc(P.device === 'phone' ? T.row_phone : (free === 0 ? T.row_full : tx('row_units', { used: u, free: free }))) + '</span>' + (layout ? tools : '') + '</div>';
    }
    function innerRowHtml(x, rn, xi, c, it, layout, rows) {
      var selected = P.node && P.node.id === x.uid;
      return '<div class="m4p-crow m4p-crow--inner' + (selected ? ' is-selected' : '') + '" data-row="' + esc(x.uid) + '" data-item>' + rowHead(x, rn, layout, rowTools(x, rn, xi === 0, xi === c.blocks.length - 1)) +
        rowBody(x, rn, it, layout, rows, null) + '</div>';
    }
    function rowHtml(r, ri, rows, it, layout) {
      var selected = P.node && P.node.id === r.uid, rn = String(ri + 1);
      return '<div class="m4p-crow' + (selected ? ' is-selected' : '') + '" data-row="' + esc(r.uid) + '">' + rowHead(r, rn, layout, rowTools(r, rn, ri === 0, ri === rows.length - 1)) +
        rowBody(r, rn, it, layout, rows, { n: 0 }) + '</div>';
    }
    function notesHtml() {
      var notice = P.msg ? '<p class="m4p-canvas__notice" role="status" data-notice>' + ic('triangle-alert') + '<span>' + esc(P.msg) + '</span></p>' : '';
      var undo = P.undo ? '<p class="m4p-canvas__notice m4p-mm__undo" role="status">' + ic('info') + '<span>' + esc(P.undo.label) + '</span><button type="button" class="m4p-btn m4p-btn--sm" data-pa="undo" data-fk="undo">' + ic('history') + ' ' + esc(T.undo) + '</button></p>' : '';
      return undo + notice;
    }
    function canvasHtml() {
      var it = cur(), rows = effRows(it), layout = canLayout(it) && P.device === 'desk';
      var body = rows.length ? rows.map(function (r, ri) { return rowHtml(r, ri, rows, it, layout); }).join('')
        : (layout ? '' : '<div class="m4p-ccol__empty">' + esc(canLayout(it) ? T.canvas_empty_phone : T.canvas_empty_tpl) + '</div>');
      return '<div class="m4p-canvas__stage" data-device="' + P.device + '">' + body + (layout ? addZone(rows) : '') + '</div>';
    }
    function addZone(rows) {
      var last = rows[rows.length - 1], free = last ? L.grid - used(last) : 0, full = rows.length >= L.rows;
      var h = '<div class="m4p-mm__addzone" data-addzone>' + (rows.length ? '' : '<p class="m4p-mm__addnote">' + esc(T.canvas_empty) + '</p>') + '<div class="m4p-mm__addbtns">' +
        '<button type="button" class="m4p-btn m4p-mm__addbtn" data-pa="row-ask" data-fk="ra" aria-expanded="' + P.addRow + '"' + (full ? ' disabled' : '') + '>' + ic('plus') + ' ' + esc(T.row_add) + '</button>';
      if (last && free > 0 && last.cols.length < L.cols) h += '<button type="button" class="m4p-btn m4p-mm__addbtn" data-pa="col-add" data-id="' + esc(last.uid) + '" data-fk="caz:' + esc(last.uid) + '">' + ic('plus') + ' ' + esc(tx('col_add_to', { n: rows.length, free: free })) + '</button>';
      else if (last && last.cols.length < L.cols) h += '<button type="button" class="m4p-btn m4p-mm__addbtn" data-pa="col-new" data-id="' + esc(last.uid) + '" data-fk="cnz:' + esc(last.uid) + '">' + ic('plus') + ' ' + esc(tx('col_add_row', { n: rows.length })) + '</button>';
      h += '</div>' + (full ? '<p class="m4p-help m4p-mm__flush">' + esc(tx('limit_rows', { max: L.rows })) + '</p>' : '');
      if (P.addRow && !full) {
        h += '<div class="m4p-mm__presets" data-presets><p class="m4p-palette__label m4p-mm__flush">' + esc(T.row_presets) + '</p><ul class="m4p-presets">' + PRESETS.map(function (pr, i) {
          return '<li><button type="button" class="m4p-preset" data-pa="row-add" data-v="' + i + '" data-fk="pr:' + i + '"><span class="m4p-preset__map" aria-hidden="true">' + pr[1].map(function (w) { return '<span data-span="' + w + '"></span>'; }).join('') + '</span>' + esc(pr[0]) + '</button></li>';
        }).join('') + '</ul></div>';
      }
      return h + '</div>';
    }
    function canvasBar() {
      var h = '<div class="m4p-canvas__bar"><div class="m4p-seg" role="group" aria-label="' + esc(T.device_group) + '">' +
        '<button type="button" class="m4p-btn m4p-btn--sm' + (P.device === 'desk' ? ' is-selected' : '') + '" data-pa="device" data-v="desk" data-fk="dv:desk" aria-pressed="' + (P.device === 'desk') + '">' + ic('monitor') + ' ' + esc(T.dev_computer) + '</button>' +
        '<button type="button" class="m4p-btn m4p-btn--sm' + (P.device === 'phone' ? ' is-selected' : '') + '" data-pa="device" data-v="phone" data-fk="dv:phone" aria-pressed="' + (P.device === 'phone') + '">' + ic('smartphone') + ' ' + esc(T.dev_phone_view) + '</button></div>';
      h += '</div>';
      return h;
    }

    /* ---------- template bar and palette ---------- */
    function tplBar() {
      var it = cur(), t = tplOf(it), h = '<section class="m4p-tplbar" data-tplbar aria-label="' + esc(T.tb_label) + '"><div class="m4p-tplbar__main">';
      if (t) {
        var ov = Object.keys(ovOf(it)).length;
        h += '<div><span class="m4p-tplbar__name">' + ic('layout-template') + ' ' + esc(tx('tb_template', { name: t.name })) + '</span><p class="m4p-tplbar__meta" data-tbmeta>' +
          esc((P.tplEdit ? plural(usage(t), 'n_uses') + '. ' + T.tb_editing : T.tb_follow) + (ov ? ' ' + tx('tb_overrides', { count: ov }) : '')) + '</p></div>' +
          '<div class="m4p-tplbar__actions"><button type="button" class="m4p-btn m4p-btn--sm' + (P.tplEdit ? ' m4p-btn--primary' : '') + '" data-pa="tpl-edit" data-fk="te" aria-pressed="' + P.tplEdit + '">' + ic('pencil') + ' ' + esc(P.tplEdit ? T.tb_edit_end : T.tb_edit) + '</button>' +
          '<button type="button" class="m4p-btn m4p-btn--sm" data-pa="tpl-rename-ask" data-fk="tr" aria-expanded="' + P.tplForm + '">' + esc(T.tb_rename) + '</button>' +
          '<button type="button" class="m4p-btn m4p-btn--sm" data-pa="tpl-detach" data-fk="td">' + ic('unlink') + ' ' + esc(T.tb_detach) + '</button></div>';
      } else {
        var none = !(panelOf(it).layout && panelOf(it).layout.rows.length);
        h += '<div><span class="m4p-tplbar__name">' + ic('layout-grid') + ' ' + esc(T.tb_own) + '</span><p class="m4p-tplbar__meta">' + esc(T.tb_own_note + (none && it.type === 'category' ? ' ' + T.pb_none_catalogue : '')) + '</p></div>' +
          '<div class="m4p-tplbar__actions"><button type="button" class="m4p-btn m4p-btn--sm" data-pa="tpl-save-ask" data-fk="ts" aria-expanded="' + P.tplForm + '">' + ic('bookmark') + ' ' + esc(T.tb_save_as) + '</button></div>';
      }
      h += '</div>';
      if (P.tplForm) {
        h += '<div class="m4p-tplbar__form"><div class="m4p-field' + (P.tplNameError ? ' is-error' : '') + '"><label class="m4p-label" for="mm-tplname">' + esc(T.tb_name) + '</label><input id="mm-tplname" class="m4p-input" type="text" maxlength="' + L.templateName + '" data-ptplname value="' + esc(P.tplName) + '"' + (P.tplNameError ? ' aria-invalid="true" aria-describedby="mm-tplname-e"' : '') + '>' +
          (P.tplNameError ? '<p class="m4p-error" id="mm-tplname-e">' + ic('circle-alert') + '<span>' + esc(P.tplNameError) + '</span></p>' : '') + '</div>' +
          (t ? '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--primary" data-pa="tpl-rename" data-fk="trv">' + esc(T.tb_rename_save) + '</button><button type="button" class="m4p-btn m4p-btn--sm" data-pa="tpl-rename-cancel" data-fk="trc">' + esc(T.cancel) + '</button>'
            : '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--primary" data-pa="tpl-save" data-fk="tsv">' + esc(T.tb_save) + '</button><button type="button" class="m4p-btn m4p-btn--sm" data-pa="tpl-save-cancel" data-fk="tsc">' + esc(T.cancel) + '</button>') + '</div>';
      }
      if (P.confirm) {
        var ct = tplByKey(P.confirm);
        h += '<div class="m4p-confirm" role="alertdialog" aria-labelledby="mm-bind-t">' + ic('triangle-alert', 'm4p-icon--lg m4p-confirm__icon') + '<p class="m4p-confirm__text" id="mm-bind-t"><strong>' + esc(tx('bind_ask', { name: ct ? ct.name : '' })) + '</strong> ' + esc(T.bind_note) + '</p>' +
          '<div class="m4p-confirm__actions"><button type="button" class="m4p-btn m4p-btn--sm" data-pa="bind-cancel" data-fk="bc">' + esc(T.cancel) + '</button><button type="button" class="m4p-btn m4p-btn--sm m4p-btn--danger-solid" data-pa="bind-ok" data-fk="bo">' + esc(T.bind_ok) + '</button></div></div>';
      }
      h += errorsOf().concat(S.errors.filter(function (e) { return e.entry === it.key && e.field === 'template'; })).map(function (e) {
        return '<p class="m4p-error">' + ic('circle-alert') + '<span>' + esc(e.message) + '</span></p>';
      }).join('');
      return h + '</section>';
    }
    /* Shows the error of a template name and returns true when the name cannot be used. */
    function tplNameRefused(name, own) {
      var taken = S.tpls.some(function (o) { return o !== own && o.name.trim().toLowerCase() === name.toLowerCase(); });
      P.tplNameError = !name ? T.tb_name_required : (taken ? T.tb_name_taken : false);
      if (!P.tplNameError) return false;
      render(); restore({ fk: '' }); var ti = $('[data-ptplname]', host); if (ti) ti.focus();
      return true;
    }
    function miniMap(t) {
      var row = t.layout.rows[0];
      return '<span class="m4p-preset__map" aria-hidden="true">' + (row ? row.cols : []).map(function (c) { return '<span data-span="' + c.width + '"></span>'; }).join('') + '</span>';
    }
    function paletteHtml() {
      var it = cur(), layout = canLayout(it), cu = tplOf(it);
      var h = '<div class="m4p-palette"><div><p class="m4p-palette__label">' + esc(T.pal_title) + '</p>' + (layout ? '' : '<p class="m4p-help">' + esc(T.pal_locked) + '</p>') + '</div>' + GROUPS.map(function (g) {
        return '<div><p class="m4p-palette__label">' + esc(T[g[0]]) + '</p><ul class="m4p-palette__group">' + g[1].map(function (type) {
          return typeItem(type, 'draggable="' + layout + '" data-pa="pal-add" data-type="' + type + '" data-fk="pa:' + type + '"' + (layout ? '' : ' disabled'), ' ' + esc(bname(type)));
        }).join('') + '</ul></div>';
      }).join('');
      h += '<p class="m4p-help">' + esc(T.pal_help) + '</p>';
      h += '<div><p class="m4p-palette__label">' + esc(T.pal_templates) + '</p><ul class="m4p-palette__group">' + S.tpls.map(function (t) {
        var n = usage(t), here = cu && cu.key === t.key;
        var del = n === 0 && D.canDelete ? '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon m4p-mm__tpldel" data-pa="tpl-del-ask" data-key="' + esc(t.key) + '" data-fk="tdl:' + esc(t.key) + '" aria-label="' + esc(tx('tpl_delete', { name: t.name })) + '" title="' + esc(tx('tpl_delete', { name: t.name })) + '" aria-expanded="' + (P.tplDel === t.key) + '">' + ic('trash-2') + '</button>' : '';
        var ask = P.tplDel === t.key ? '<div class="m4p-confirm m4p-mm__tplconfirm" role="alertdialog" aria-labelledby="mm-tdel-' + esc(t.key) + '">' + ic('triangle-alert', 'm4p-icon--lg m4p-confirm__icon') + '<p class="m4p-confirm__text" id="mm-tdel-' + esc(t.key) + '"><strong>' + esc(tx('tpl_delete_ask', { name: t.name })) + '</strong> ' + esc(T.tpl_delete_note) + '</p>' +
          '<div class="m4p-confirm__actions"><button type="button" class="m4p-btn m4p-btn--sm" data-pa="tpl-del-cancel" data-key="' + esc(t.key) + '" data-fk="tdc">' + esc(T.cancel) + '</button><button type="button" class="m4p-btn m4p-btn--sm m4p-btn--danger-solid" data-pa="tpl-del-ok" data-key="' + esc(t.key) + '" data-fk="tdo">' + esc(T.tpl_delete_ok) + '</button></div></div>' : '';
        return '<li><div class="m4p-mm__tplrow"><button type="button" class="m4p-palette__item m4p-mm__tplitem" data-pa="tpl-use" data-key="' + esc(t.key) + '" data-fk="tu:' + esc(t.key) + '"' + (here ? ' disabled' : '') + '><span class="m4p-mm__tplbody"><strong>' + esc(t.name) + '</strong><small>' + esc((here ? T.tpl_here + ' ' : '') + plural(n, 'n_uses')) + '</small>' + miniMap(t) + '</span></button>' + del + '</div>' + ask + '</li>';
      }).join('') + '</ul></div>';
      return h + '</div>';
    }

    /* ---------- settings of the selected node ---------- */
    function fid() { return 'mm-p' + (++uid); }
    function fld(label, build, o) {
      o = o || {};
      var id = fid();
      return '<div class="m4p-field' + (o.err ? ' is-error' : '') + '" data-field>' + (o.group ? '<span class="m4p-label" id="' + id + '">' + esc(label) + '</span>' : '<label class="m4p-label" for="' + id + '">' + esc(label) + '</label>') +
        build(id) + (o.err ? '<p class="m4p-error">' + ic('circle-alert') + '<span>' + esc(o.err) + '</span></p>' : '') + (o.help ? '<p class="m4p-help">' + esc(o.help) + '</p>' : '') + '</div>';
    }
    function langMenu(map) {
      if (LANGS.length < 2) return '';
      var emptyN = LANGS.filter(function (l) { return !(map || {})[l.id]; }).length;
      var opts = LANGS.map(function (l) {
        var has = !!(map || {})[l.id];
        return '<li role="none"><button type="button" role="menuitem" class="m4p-ml__opt" data-pa="lang" data-v="' + l.id + '" aria-current="' + (l.id === S.lang) + '"><span>' + esc(l.name) + '</span><span class="m4p-status m4p-status--' + (has ? 'success' : 'warning') + '">' + esc(has ? T.filled : T.empty) + '</span></button></li>';
      }).join('');
      return '<button type="button" class="m4p-ml__lang" aria-haspopup="true" aria-expanded="false" aria-label="' + esc(T.field_language) + '"><span>' + esc(iso(S.lang)) + '</span>' +
        '<span class="m4p-ml__empty"' + (emptyN ? '' : ' hidden') + '>' + emptyN + '</span><span class="m4p-sr">' + esc(emptyN ? tx('empty_langs', { count: emptyN }) : T.all_filled) + '</span>' + ic('chevron-down') + '</button>' +
        '</div><ul class="m4p-ml__menu" role="menu">' + opts + '</ul>';
    }
    function mlBox(ctl, map) {
      return LANGS.length < 2 ? '<div class="m4p-ml"><div class="m4p-ml__box">' + ctl + '</div></div>' : '<div class="m4p-ml" data-mlwrap><div class="m4p-ml__box">' + ctl + langMenu(map);
    }
    function mlInput(id, path, b, o) {
      o = o || {};
      var map = get(b.settings, path) || {}, max = o.max || 128;
      var attrs = (id ? 'id="' + id + '" ' : '') + 'lang="' + esc(iso(S.lang).toLowerCase()) + '" data-pb="' + path + '" data-pml data-fk="b:' + esc(b.uid) + ':' + path + '" maxlength="' + max + '"' + (o.aria ? ' aria-label="' + esc(o.aria) + '"' : '') + (o.ph ? ' placeholder="' + esc(o.ph) + '"' : '');
      var ctl = o.multi ? '<textarea class="m4p-textarea" rows="3" ' + attrs + '>' + esc(map[S.lang] || '') + '</textarea>' : '<input class="m4p-input' + (o.sm ? ' m4p-input--sm' : '') + (o.bad ? ' is-error' : '') + '" type="text" ' + attrs + ' value="' + esc(map[S.lang] || '') + '">';
      return mlBox(ctl, map);
    }
    function mlf(label, path, b, o) { o = o || {}; return fld(label, function (id) { return mlInput(id, path, b, o); }, { help: o.help, err: o.err }); }
    function textMax(type, key) { var s = SPEC[type][key]; return s && s[0] === 'text' ? s[1][0] : 128; }
    function intRange(type, key) { var s = SPEC[type][key]; return { min: s[1][0], max: s[1][1] }; }
    function num(label, key, b, help) {
      var r = intRange(b.type, key);
      return fld(label, function (id) { return '<input id="' + id + '" class="m4p-input m4p-input--narrow" type="number" inputmode="numeric" min="' + r.min + '" max="' + r.max + '" step="1" data-pb="' + key + '" data-pnum data-fk="b:' + esc(b.uid) + ':' + key + '" value="' + esc(b.settings[key]) + '">'; }, { help: help });
    }
    function sel(label, key, b, opts, help) {
      return fld(label, function (id) {
        return '<div class="m4p-select"><select id="' + id + '" data-pb="' + key + '" data-psel data-fk="b:' + esc(b.uid) + ':' + key + '">' + opts.map(function (x) { return '<option value="' + esc(x[0]) + '"' + (String(b.settings[key]) === String(x[0]) ? ' selected' : '') + '>' + esc(x[1]) + '</option>'; }).join('') + '</select>' + ic('chevron-down') + '</div>';
      }, { help: help });
    }
    function chk(label, attrs, checked) { return '<div><label class="m4p-check"><input class="m4p-check__input" type="checkbox" ' + attrs + (checked ? ' checked' : '') + '><span>' + esc(label) + '</span></label></div>'; }
    function bchk(label, key, b) { return chk(label, 'data-pb="' + key + '" data-pbool data-fk="b:' + esc(b.uid) + ':' + key + '"', b.settings[key]); }
    function group(label, inner, help) { return fld(label, function () { return inner; }, { group: true, help: help }); }

    function pickState(scope) { if (!P.pk[scope]) P.pk[scope] = { open: false, q: '', items: null, loading: false, failed: false }; return P.pk[scope]; }
    function pickList(scope, kind) {
      var st = pickState(scope);
      if (st.loading && !st.items) return '<li><p class="m4p-picker__empty">' + esc(T.loading) + '</p></li>';
      if (st.failed) return '<li><p class="m4p-picker__empty">' + esc(T.search_error) + '</p></li>';
      var items = st.items || [];
      if (!items.length) return '<li><p class="m4p-picker__empty">' + esc(st.q ? tx('no_match', { query: st.q }) : T.pick_none) + '</p></li>';
      return items.map(function (x) {
        var sub = kind === 'category' ? (x.path ? tx('in_path', { path: x.path }) : T.top_category) : x.path;
        if (!x.active) sub = (sub ? sub + ' – ' : '') + T.inactive;
        return '<li><button type="button" class="m4p-picker__opt" role="option" aria-selected="false" data-pa="pp-choose" data-scope="' + esc(scope) + '" data-id="' + x.id + '" data-name="' + esc(x.label) + '"><span class="m4p-picker__opt-text"><span>' + esc(x.label) + '</span>' + (sub ? '<span class="m4p-picker__sub">' + esc(sub) + '</span>' : '') + '</span></button></li>';
      }).join('');
    }
    function pickPanel(scope, kind) {
      var st = pickState(scope);
      return '<div class="m4p-picker__panel"' + (st.open ? '' : ' hidden') + '><input class="m4p-input m4p-input--sm" type="search" placeholder="' + esc(T.search) + '" aria-label="' + esc(T.search_label) + '" data-ppq data-scope="' + esc(scope) + '" data-fk="q:' + esc(scope) + '" value="' + esc(st.q) + '">' +
        '<ul class="m4p-picker__list" role="listbox" aria-label="' + esc(T['kind_' + kind] || kind) + '" data-pplist="' + esc(scope) + '">' + pickList(scope, kind) + '</ul></div>';
    }
    function pickOne(id, b, key, kind, current) {
      var scope = b.uid + ':' + key, st = pickState(scope);
      return '<div class="m4p-picker" data-picker-p="' + esc(scope) + '"><button type="button" id="' + id + '" class="m4p-picker__value" data-pa="pp-toggle" data-scope="' + esc(scope) + '" data-kind="' + kind + '" data-fk="pt:' + esc(scope) + '" aria-expanded="' + st.open + '"><span class="m4p-picker__kind">' + esc(T['kind_' + kind] || kind) + '</span><span class="m4p-picker__name">' + esc(current || T.not_chosen) + '</span>' + ic('chevron-down') + '</button>' + pickPanel(scope, kind) + '</div>';
    }
    function pickMany(b, key, kind, max) {
      var scope = b.uid + ':' + key, st = pickState(scope), ids = b.settings[key];
      var rows = ids.length ? '<ul class="m4p-linklist__rows">' + ids.map(function (x, i) {
        var nm = name(kind, x) || ('#' + x);
        return '<li class="m4p-linklist__row"><span class="m4p-mm__pickname">' + esc(nm) + '</span><div class="m4p-linklist__actions">' +
          '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="ids-up" data-key="' + key + '" data-i="' + i + '" data-fk="iu:' + key + i + '" aria-label="' + esc(tx('move_up_item', { name: nm })) + '" title="' + esc(tx('move_up_item', { name: nm })) + '"' + (i === 0 ? ' disabled' : '') + '>' + ic('chevron-up') + '</button>' +
          '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="ids-del" data-key="' + key + '" data-i="' + i + '" data-fk="id:' + key + i + '" aria-label="' + esc(tx('remove_item', { name: nm })) + '" title="' + esc(tx('remove_item', { name: nm })) + '">' + ic('trash-2') + '</button></div></li>';
      }).join('') + '</ul>' : '<p class="m4p-linklist__empty">' + esc(T.ids_empty) + '</p>';
      var full = ids.length >= max;
      return '<div class="m4p-linklist" data-picker-p="' + esc(scope) + '">' + rows + '<div><button type="button" class="m4p-btn m4p-btn--sm" data-pa="pp-toggle" data-scope="' + esc(scope) + '" data-kind="' + kind + '" data-fk="pt:' + esc(scope) + '" aria-expanded="' + st.open + '"' + (full ? ' disabled' : '') + '>' + ic('plus') + ' ' + esc(T.ids_add) + '</button></div>' +
        (full ? '<p class="m4p-help">' + esc(tx('ids_full', { max: max })) + '</p>' : '') + pickPanel(scope, kind) + '</div>';
    }
    function catRef(label, b, it) {
      var v = b.settings.category, item = v === 'item';
      var seg = '<div class="m4p-seg" role="group" aria-label="' + esc(label) + '">' +
        '<button type="button" class="m4p-btn m4p-btn--sm' + (item ? ' is-selected' : '') + '" aria-pressed="' + item + '" data-pa="cat-mode" data-v="item" data-fk="cm:item">' + esc(T.cat_item) + '</button>' +
        '<button type="button" class="m4p-btn m4p-btn--sm' + (!item ? ' is-selected' : '') + '" aria-pressed="' + !item + '" data-pa="cat-mode" data-v="chosen" data-fk="cm:chosen">' + esc(T.cat_chosen) + '</button></div>';
      var help = item ? (it.type === 'category' ? tx('cat_item_help', { name: it.object_name }) : T.tree_no_item) : '';
      var o = group(label, seg, help);
      if (!item) o += fld(T.cat_pick, function (id) { return pickOne(id, b, 'category', 'category', name('category', v)); }, {});
      return o;
    }
    function listRows(b) {
      var items = b.settings.items;
      var rows = items.length ? '<ul class="m4p-linklist__rows">' + items.map(function (x, i) {
        var p = 'items.' + i, url = txt(x.url), bad = url && !urlOk(url);
        return '<li class="m4p-linklist__row"><div class="m4p-linklist__fields">' +
          mlInput('', p + '.label', b, { sm: true, aria: tx('link_label_n', { n: i + 1 }), ph: T.link_label }) +
          mlInput('', p + '.url', b, { sm: true, max: 500, aria: tx('link_url_n', { n: i + 1 }), ph: T.link_url, bad: bad }) +
          (bad ? '<p class="m4p-error">' + ic('circle-alert') + '<span>' + esc(T.url_invalid) + '</span></p>' : '') +
          '<div class="m4p-select"><select data-pb="' + p + '.icon" data-psel data-fk="b:' + esc(b.uid) + ':' + p + '.icon" aria-label="' + esc(tx('link_icon_n', { n: i + 1 })) + '"><option value="">' + esc(T.icon_none) + '</option>' +
          D.icons.map(function (o) { return '<option value="' + esc(o.slug) + '"' + (o.slug === x.icon ? ' selected' : '') + '>' + esc(o.name) + '</option>'; }).join('') + '</select>' + ic('chevron-down') + '</div>' +
          chk(T.blank, 'data-pb="' + p + '.target_blank" data-pbool data-fk="b:' + esc(b.uid) + ':' + p + '.tb"', x.target_blank) +
          chk(T.nofollow_short, 'data-pb="' + p + '.nofollow" data-pbool data-fk="b:' + esc(b.uid) + ':' + p + '.nf"', x.nofollow) + (PARTS.linkVisibility ? PARTS.linkVisibility(b, x, i, api()) : '') + '</div>' +
          '<div class="m4p-linklist__actions"><button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="item-up" data-i="' + i + '" data-fk="lu:' + i + '" aria-label="' + esc(tx('link_up_n', { n: i + 1 })) + '" title="' + esc(tx('link_up_n', { n: i + 1 })) + '"' + (i === 0 ? ' disabled' : '') + '>' + ic('chevron-up') + '</button>' +
          '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="item-del" data-i="' + i + '" data-fk="ld:' + i + '" aria-label="' + esc(tx('link_del_n', { n: i + 1 })) + '" title="' + esc(tx('link_del_n', { n: i + 1 })) + '">' + ic('trash-2') + '</button></div></li>';
      }).join('') + '</ul>' : '<p class="m4p-linklist__empty">' + esc(T.links_none) + '</p>';
      var full = items.length >= L.list;
      return '<div class="m4p-linklist">' + rows + '<div><button type="button" class="m4p-btn m4p-btn--sm" data-pa="item-add" data-fk="la"' + (full ? ' disabled' : '') + '>' + ic('plus') + ' ' + esc(T.link_add) + '</button></div>' + (full ? '<p class="m4p-help">' + esc(tx('list_full', { max: L.list })) + '</p>' : '') + '</div>' +
        (PARTS.linkVisibility ? '' : proLocked(T.pro_link_vis));
    }
    /* Keeps the open visibility sections with their links when the links move: order[new index] = old index. */
    function moveVis(blockUid, order) {
      var was = {};
      Object.keys(P.lvis).forEach(function (k) { if (k.indexOf(blockUid + ':') === 0) { was[k] = P.lvis[k]; delete P.lvis[k]; } });
      order.forEach(function (from, to) { if (was[blockUid + ':' + from]) P.lvis[blockUid + ':' + to] = true; });
    }
    function rte(id, b) {
      var map = b.settings.html || {};
      var btn = function (cmd, icon, label) { return '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="rte" data-v="' + cmd + '" aria-label="' + esc(label) + '" title="' + esc(label) + '">' + ic(icon) + '</button>'; };
      var link = P.link && P.link.uid === b.uid;
      var bar = '<div class="m4p-rte__bar" role="toolbar" aria-label="' + esc(T.rte_toolbar) + '">' + btn('bold', 'bold', T.rte_bold) + btn('italic', 'italic', T.rte_italic) + btn('insertUnorderedList', 'list', T.rte_ul) + btn('insertOrderedList', 'list-ordered', T.rte_ol) + btn('link', 'link', T.rte_link) + btn('unlink', 'unlink', T.rte_unlink) + '</div>';
      var form = link ? '<div class="m4p-rte__link"><label class="m4p-label" for="mm-rte-url">' + esc(T.rte_url) + '</label><input id="mm-rte-url" class="m4p-input m4p-input--sm" type="text" maxlength="500" data-prteurl data-fk="rteurl" value="' + esc(P.link.url) + '" placeholder="' + esc(T.link_url) + '">' +
        (P.link.bad ? '<p class="m4p-error">' + ic('circle-alert') + '<span>' + esc(T.url_invalid) + '</span></p>' : '') +
        '<div class="m4p-rte__linkact"><button type="button" class="m4p-btn m4p-btn--sm m4p-btn--primary" data-pa="rte-link-ok" data-fk="rtelok">' + esc(T.rte_link_ok) + '</button><button type="button" class="m4p-btn m4p-btn--sm" data-pa="rte-link-cancel" data-fk="rtelc">' + esc(T.cancel) + '</button></div></div>' : '';
      var area = '<div class="m4p-rte__area m4p-textarea" aria-labelledby="' + id + '" contenteditable="true" role="textbox" aria-multiline="true" lang="' + esc(iso(S.lang).toLowerCase()) + '" data-prte data-fk="rte:' + esc(b.uid) + '">' + cleanRich(map[S.lang] || '') + '</div>';
      return '<div class="m4p-rte">' + bar + form + mlBox(area, map) + '</div>';
    }
    function uploadHtml(b) {
      var img = imageUrl(b.settings.image), up = P.upload;
      return '<div class="m4p-upload' + (img ? '' : ' m4p-upload--empty') + (up.error ? ' is-error' : '') + (up.busy ? ' is-loading' : '') + '">' +
        '<div class="m4p-upload__thumb">' + (img ? '<img src="' + esc(img) + '" alt="">' : ic(up.busy ? 'loader-circle' : 'image', up.busy ? 'm4p-spin' : '')) + '</div>' +
        '<div class="m4p-upload__meta"><span class="m4p-upload__name">' + esc(img ? img.split('/').pop() : T.img_none) + '</span><span class="m4p-upload__info">' + esc(up.busy ? T.img_busy : T.img_info) + '</span></div>' +
        '<div class="m4p-upload__actions"><label class="m4p-btn m4p-btn--sm">' + ic('upload') + ' ' + esc(img ? T.img_change : T.img_choose) + '<input class="m4p-sr" type="file" accept="' + IMAGE_TYPES.join(',') + '" data-pupload data-fk="upl"' + (up.busy ? ' disabled' : '') + '></label>' +
        (img ? '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--danger" data-pa="img-remove" data-fk="imgrm">' + ic('trash-2') + ' ' + esc(T.img_remove) + '</button>' : '') + '</div></div>' +
        (up.error ? '<p class="m4p-error">' + ic('circle-alert') + '<span>' + esc(up.error) + '</span></p>' : '');
    }
    function blockForm(b, it) {
      var s = b.settings, o = '';
      var hd = function () { return mlf(T.f_heading, 'heading', b, { ph: T.no_title, max: textMax(b.type, 'heading') }); };
      switch (b.type) {
        case 'links':
          o += hd() + fld(T.f_links, function () { return listRows(b); }, { group: true });
          break;
        case 'category_tree':
          o += catRef(T.f_tree_from, b, it);
          o += sel(T.f_depth, 'depth', b, [['1', T.depth_1], ['2', T.depth_2]]);
          o += num(T.f_max_groups, 'max_groups', b, T.zero_no_limit);
          o += sel(T.f_columns, 'columns', b, [['1', T.cols_1], ['2', T.cols_2], ['3', T.cols_3], ['4', T.cols_4]]);
          o += PARTS.treeOptions ? PARTS.treeOptions(b, it, api()) : proLocked(T.pro_tree);
          o += group(T.f_counts, bchk(T.counts_label, 'show_count', b));
          o += hd();
          break;
        case 'brands':
          o += sel(T.f_brand_source, 'source', b, [['category', T.src_category], ['chosen', T.src_chosen]]);
          if (s.source === 'category') o += catRef(T.f_category, b, it);
          else o += fld(T.f_chosen_brands, function () { return pickMany(b, 'ids', 'manufacturer', SPEC.brands.ids[1][0]); }, { group: true });
          o += num(T.f_limit_brands, 'limit', b, tx('range_help', { min: 1, max: 24 })) + hd();
          break;
        case 'banner':
          var bad = txt(s.url) && !urlOk(txt(s.url));
          o += fld(T.f_image, function () { return uploadHtml(b); }, { group: true });
          o += mlf(T.f_alt, 'alt', b, { max: textMax('banner', 'alt'), help: T.f_alt_help });
          o += mlf(T.f_title, 'title', b, { max: textMax('banner', 'title') }) + mlf(T.f_text, 'text', b, { multi: true, max: textMax('banner', 'text') }) + mlf(T.f_cta, 'cta', b, { max: textMax('banner', 'cta') });
          o += mlf(T.f_cta_url, 'url', b, { max: 500, ph: T.link_url, bad: bad, err: bad ? T.url_invalid : '' });
          o += PARTS.bannerDates ? PARTS.bannerDates(b, api()) : proLocked(T.pro_banner_dates);
          break;
        case 'text':
          o += hd() + fld(T.f_text, function (id) { return rte(id, b); }, { group: true, help: T.rte_help });
          break;
        case 'info_pages':
          o += fld(T.f_cms_category, function (id) { return pickOne(id, b, 'id_cms_category', 'cms_category', name('cms_category', s.id_cms_category)); }, {});
          o += num(T.f_limit_pages, 'limit', b, tx('range_help', { min: 1, max: 20 })) + hd();
          break;
        case 'heading':
          o += mlf(T.f_heading_text, 'text', b, { ph: T.heading_ph, max: textMax('heading', 'text') }) + group(T.f_separator, bchk(T.separator_label, 'separator', b));
          break;
      }
      if (EXT[b.type]) return EXT[b.type].form(b, it, api());
      if (locked(b.type)) o += '<p class="m4p-help">' + esc(T.pro_block) + '</p><p>' + proLink('m4p-btn m4p-btn--sm') + '</p>';
      return o;
    }
    /* What a block type of another module needs from the builder to draw its body and its settings. */
    function api() {
      return {
        esc: esc, ic: ic, tx: tx, T: T, D: D, SPEC: SPEC, txt: txt, name: name, nm: nm, empty: empty, headingHtml: headingHtml,
        categoryOf: categoryOf, categoryName: categoryName, textMax: textMax, fld: fld, mlf: mlf, num: num, sel: sel, group: group,
        bchk: bchk, catRef: catRef, pickOne: pickOne, pickMany: pickMany, chk: chk, fid: fid, datesBad: datesBad, dateRange: dateRange,
        itemMarks: itemMarks, marksHtml: marksHtml, isOpen: function (key) { return !!P.lvis[key]; },
        heading: function (b) { return mlf(T.f_heading, 'heading', b, { ph: T.no_title, max: textMax(b.type, 'heading') }); }
      };
    }
    function widthCtl(c, r, locked) {
      var u = used(r), others = u - c.width, free = L.grid - u, id = fid(), cells = '';
      for (var i = 0; i < L.grid; i++) cells += '<span class="m4p-widthctl__cell' + (i < others ? ' is-used' : (i < others + c.width ? ' is-this' : '')) + '"></span>';
      return '<div class="m4p-widthctl"><div class="m4p-widthctl__row"><label class="m4p-label m4p-mm__flush" for="' + id + '">' + esc(tx('width_label', { n: c.width })) + '</label>' +
        '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="w-dec" data-id="' + esc(c.uid) + '" data-fk="wd:' + esc(c.uid) + '" aria-label="' + esc(T.width_dec) + '" title="' + esc(T.width_dec) + '"' + (locked || c.width <= 1 ? ' disabled' : '') + '>' + ic('minus') + '</button>' +
        '<input id="' + id + '" class="m4p-input m4p-input--sm" type="number" min="1" max="' + L.grid + '" value="' + c.width + '" data-pw="' + esc(c.uid) + '" data-fk="w:' + esc(c.uid) + '"' + (locked ? ' disabled' : '') + '>' +
        '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="w-inc" data-id="' + esc(c.uid) + '" data-fk="wi:' + esc(c.uid) + '" aria-label="' + esc(T.width_inc) + '" title="' + esc(T.width_inc) + '"' + (locked || free <= 0 ? ' disabled' : '') + '>' + ic('plus') + '</button></div>' +
        '<div class="m4p-widthctl__units" aria-hidden="true">' + cells + '</div>' +
        '<p class="m4p-help">' + esc(free > 0 ? tx('width_free', { n: free }) : tx('width_full', { n: others })) + '</p></div>';
    }
    /* The section of a row's sheet that adds a column of a chosen width, with the columns it narrows. */
    function addColHtml(row) {
      var n = row.cols.length, maxNew = L.grid - n, free = L.grid - used(row);
      if (n >= L.cols || maxNew < 1) return group(T.col_add, '<p class="m4p-help">' + esc(tx('limit_cols', { max: L.cols })) + '</p>');
      var w = P.addW[row.uid];
      if (!(w >= 1 && w <= maxNew)) w = free > 0 ? Math.min(free, maxNew) : Math.min(3, maxNew);
      var next = widen(row.cols.map(function (c) { return c.width; }), w, L.grid), opts = '';
      for (var i = 1; i <= maxNew; i++) opts += '<option value="' + i + '"' + (i === w ? ' selected' : '') + '>' + esc(tx('of_12', { n: i })) + '</option>';
      var lines = row.cols.map(function (c) { return c.width; }).concat([w]).map(function (from, ci) { return next[ci] !== from ? '<li>' + esc(tx('shrink_line', { n: ci + 1, from: from, to: next[ci] })) + '</li>' : ''; }).join('');
      return '<div class="m4p-mm__addcol">' + fld(T.col_add_width, function (id) {
        return '<div class="m4p-select"><select id="' + id + '" data-paddw="' + esc(row.uid) + '" data-fk="cw:' + esc(row.uid) + '">' + opts + '</select>' + ic('chevron-down') + '</div>';
      }) + '<div class="m4p-mm__shrink" role="status">' + (lines ? '<p class="m4p-help">' + esc(T.col_add_shrinks) + '</p><ul>' + lines + '</ul>' : '<p class="m4p-help">' + esc(T.col_add_fits) + '</p>') + '</div>' +
        '<p><button type="button" class="m4p-btn m4p-btn--sm" data-pa="col-add-w" data-id="' + esc(row.uid) + '" data-v="' + w + '" data-fk="caw:' + esc(row.uid) + '">' + ic('plus') + ' ' + esc(T.col_add) + '</button></p></div>';
    }
    function nodeTitle(f) {
      if (!f) return '';
      if (f.k === 'block') return bname(f.block.type);
      if (f.k === 'col') return tx('col_in_row', { col: f.ci + 1, row: f.rn });
      return tx('row_name', { n: f.rn });
    }
    function toolBtn(act, id, icon, label, dis, v) {
      return '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="' + act + '" data-id="' + esc(id) + '"' + (v != null ? ' data-v="' + v + '"' : '') + ' data-fk="t:' + act + ':' + esc(id) + ':' + (v == null ? '' : v) + '" aria-label="' + esc(label) + '" title="' + esc(label) + '"' + (dis ? ' disabled' : '') + '>' + ic(icon) + '</button>';
    }
    function nodeTools(f) {
      var it = cur(), lk = !canLayout(it), rows = effRows(it), flat = flatCols(rows), fi = f.col ? flat.indexOf(flat.filter(function (c) { return c.uid === f.col.uid; })[0]) : 0;
      if (f.k === 'block') {
        return toolBtn('b-mv', f.block.uid, 'arrow-up', T.b_up, lk || f.bi === 0, 'up') + toolBtn('b-mv', f.block.uid, 'arrow-down', T.b_down, lk || f.bi === f.col.blocks.length - 1, 'down') +
          toolBtn('b-mv', f.block.uid, 'arrow-left', T.b_prev, lk || fi === 0, 'prev') + toolBtn('b-mv', f.block.uid, 'arrow-right', T.b_next, lk || fi === flat.length - 1, 'next') + toolBtn('b-del', f.block.uid, 'trash-2', T.b_del, lk);
      }
      if (f.k === 'col') return toolBtn('c-mv', f.col.uid, 'arrow-left', T.c_left, lk || f.ci === 0, -1) + toolBtn('c-mv', f.col.uid, 'arrow-right', T.c_right, lk || f.ci === f.row.cols.length - 1, 1) + toolBtn('c-del', f.col.uid, 'trash-2', T.c_del, lk);
      var at = f.pcol ? f.ii : f.ri, count = f.pcol ? f.pcol.blocks.length : rows.length;
      return toolBtn('row-mv', f.row.uid, 'arrow-up', T.r_up, lk || at === 0, -1) + toolBtn('row-mv', f.row.uid, 'arrow-down', T.r_down, lk || at === count - 1, 1) + toolBtn('row-del', f.row.uid, 'trash-2', T.r_del, lk);
    }
    function ovNote(it, b) {
      if (!tplOf(it) || P.tplEdit) return '';
      var ov = isOv(it, b);
      return '<p class="m4p-help m4p-mm__setnote">' + esc(ov ? T.ov_note_changed : T.ov_note_from_tpl) + '</p>' + (ov ? '<p><button type="button" class="m4p-btn m4p-btn--sm" data-pa="restore" data-id="' + esc(b.uid) + '" data-fk="rs2:' + esc(b.uid) + '">' + ic('history') + ' ' + esc(T.ov_restore) + '</button></p>' : '');
    }
    function settingsHtml() {
      var it = cur(), f = nodeInfo(), layout = canLayout(it);
      if (!f) return '';
      var head = '<div class="m4p-mm__sethead"><h4 class="m4p-mm__seth">' + esc(nodeTitle(f)) + '</h4><span class="m4p-mm__setools">' + nodeTools(f) + '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-pa="node-close" data-fk="nc" aria-label="' + esc(T.sheet_close) + '" title="' + esc(T.sheet_close) + '">' + ic('x') + '</button></span></div>';
      var body = '';
      if (f.k === 'block') {
        var b = f.block;
        var errs = errorsOf(b.uid).map(function (e) { return '<p class="m4p-error">' + ic('circle-alert') + '<span>' + esc((e.lang && LANGS.length > 1 ? iso(e.lang) + ': ' : '') + e.message) + '</span></p>'; }).join('');
        body = errs + '<div data-ovnote>' + ovNote(it, b) + '</div><div class="m4p-mm__setgrid">' + blockForm(b, it) + '</div><div class="m4p-mm__showon">' +
          group(T.show_on, chk(T.show_desk, 'data-pdev="1" data-fk="dev1"', b.devices & 1) + chk(T.show_phone, 'data-pdev="2" data-fk="dev2"', b.devices & 2), T.show_help) + '</div>';
      } else if (f.k === 'col') {
        body = '<div class="m4p-mm__setgrid">' + widthCtl(f.col, f.row, !layout) + group(T.col_content, '<p class="m4p-help">' + esc(plural(f.col.blocks.length, 'n_blocks') + ' ' + T.col_content_note) + '</p>') + '</div>';
      } else {
        var u = used(f.row);
        body = '<div class="m4p-mm__setgrid">' + (f.pcol ? '<p class="m4p-help m4p-mm__setnote">' + esc(tx('inner_note', { col: f.pci + 1, row: f.ri + 1 })) + '</p>' : '') +
          group(T.row_width, '<p class="m4p-help">' + esc(u < L.grid ? tx('row_width_free', { used: u, free: L.grid - u }) : T.row_full) + '</p>') + (layout ? addColHtml(f.row) : '') + '</div>';
      }
      if (!layout) body += '<p class="m4p-help m4p-mm__setnote">' + esc(f.k === 'block' ? T.lock_block : (f.k === 'col' ? T.lock_col : T.lock_row)) + '</p>';
      return head + body;
    }

    /* ---------- render ---------- */
    function applyVars(el) {
      $$('[data-span]', el).forEach(function (n) { n.style.setProperty('--w', n.getAttribute('data-span')); });
      $$('[data-free]', el).forEach(function (n) { n.style.setProperty('--free', n.getAttribute('data-free')); });
      $$('[data-gcols]', el).forEach(function (n) { n.style.setProperty('--cols', n.getAttribute('data-gcols')); });
    }
    function focusKey() {
      var a = document.activeElement;
      if (!a || !host.contains(a)) return null;
      var f = { fk: a.getAttribute('data-fk'), id: a.id };
      try { if (a.selectionStart != null) f.sel = a.selectionStart; } catch (e) { f.sel = null; }
      return f;
    }
    function restore(f) {
      if (!f) return;
      var el = f.fk ? $('[data-fk="' + f.fk.replace(/"/g, '') + '"]', host) : null;
      if (!el || el.disabled) return;
      el.focus({ preventScroll: true });
      if (f.sel != null && el.setSelectionRange) { try { el.setSelectionRange(f.sel, f.sel); } catch (e) { f.sel = null; } }
    }
    function sync() {
      var it = cur();
      if (it && P.key !== it.key) {
        P.key = it.key; P.node = null; P.lvis = {}; P.sheetShown = false; P.colAdd = null; P.addW = {}; P.tplEdit = false; P.msg = null; P.undo = null; P.addRow = false; P.tplForm = false; P.tplNameError = false; P.confirm = null; P.tplDel = null; P.pk = {}; P.link = null; P.upload = { busy: false, error: '' };
      }
    }
    function signature() { var it = cur(); return S.adding || !it ? 'none' : [it.key, it.has_panel, it.type, it.id_object].join('|'); }
    function render(keep) {
      var f = keep ? focusKey() : null, it = cur();
      P.sig = signature();
      if (!it || S.adding) { host.innerHTML = ''; P.sheetShown = false; return; }
      sync();
      if (!it.has_panel) {
        P.sheetShown = false;
        host.innerHTML = '<div class="m4p-empty m4p-mm__nopanel"><span class="m4p-empty__icon">' + ic('layout-template', 'm4p-icon--lg') + '</span><p class="m4p-empty__title">' + esc(T.nopanel_title) + '</p><p class="m4p-empty__text">' + esc(tx('nopanel_text', { field: T.f_panel })) + '</p></div>';
        return;
      }
      if (P.node && !nodeInfo()) P.node = null;
      var entering = !!P.node && !P.sheetShown;
      P.sheetShown = !!P.node;
      host.innerHTML = tplBar() + '<div class="m4p-mm__builder"><aside class="m4p-mm__rail" aria-label="' + esc(T.rail_label) + '">' + paletteHtml() + '</aside>' +
        '<div class="m4p-mm__main m4p-canvas" data-canvas-wrap>' + canvasBar() + '<div class="m4p-mm__notes" data-notes>' + notesHtml() + '</div><div class="m4p-mm__stagewrap"><div class="m4p-mm__canvas" data-canvas>' + canvasHtml() + '</div>' +
        (P.node ? '<div class="m4p-mm__sheetwrap"><aside class="m4p-sheet m4p-mm__sheet' + (entering ? ' is-entering' : '') + '" aria-label="' + esc(T.sheet_label) + '" data-sheet><div class="m4p-sheet__body" data-settings>' + settingsHtml() + '</div></aside></div>' : '') + '</div></div></div>';
      applyVars(host);
      restore(f);
    }
    function refreshCanvas() {
      var c = $('[data-canvas]', host);
      if (!c) return;
      var f = focusKey(), n = $('[data-notes]', host);
      c.innerHTML = canvasHtml();
      if (n) n.innerHTML = notesHtml();
      applyVars(c);
      if (f && f.fk && host.querySelector('[data-fk="' + f.fk.replace(/"/g, '') + '"]') && !host.contains(document.activeElement)) restore(f);
    }
    function refreshTplMeta() {
      var it = cur(), t = tplOf(it), m = $('[data-tbmeta]', host);
      if (m && t) { var ov = Object.keys(ovOf(it)).length; m.textContent = (P.tplEdit ? plural(usage(t), 'n_uses') + '. ' + T.tb_editing : T.tb_follow) + (ov ? ' ' + tx('tb_overrides', { count: ov }) : ''); }
      var n = $('[data-ovnote]', host), f = nodeInfo();
      if (n && f && f.k === 'block') n.innerHTML = ovNote(it, f.block);
    }
    function refreshSheet() {
      var s = $('[data-settings]', host);
      if (!s) { render(true); return; }
      var f = focusKey();
      s.innerHTML = settingsHtml();
      restore(f);
    }
    function msg(t) { P.msg = t; if (t) say(t); }
    function commit(keep) { P.msg = null; render(keep); ctx.changed(); }

    /* ---------- actions ---------- */
    function snapshot(label) { var it = cur(); P.undo = { label: label, key: it.key, panel: clone(it.panel), tpls: clone(S.tpls), node: P.node }; }
    function setWidth(id, w) {
      var rows = lay(true); if (!rows) return false;
      var f = find(rows, id); if (!f) return false;
      var others = used(f.row) - f.col.width, max = L.grid - others;
      if (w < 1) { msg(T.width_min); render(true); return false; }
      if (w > max) { msg(tx('width_max', { others: others, max: max })); render(true); return false; }
      f.col.width = w; P.msg = null; render(true); ctx.changed(); say(tx('width_now', { n: w }));
      return true;
    }
    function addBlock(type, colId, idx) {
      var rows = lay(true);
      if (!rows) { msg(T.pal_locked); render(true); return; }
      var f = find(rows, colId); if (!f || f.k !== 'col') return;
      var room = blockRoom(f.col, rows);
      if (room) { msg(room); render(true); return; }
      var b = mkBlock(type);
      f.col.blocks.splice(idx == null ? f.col.blocks.length : idx, 0, b);
      P.node = { k: 'block', id: b.uid }; P.colAdd = null;
      commit();
      say(tx('live_block_added', { name: bname(type), col: f.ci + 1, row: f.rn }));
      var el = $('[data-fk="n:' + b.uid + '"]', host); if (el) el.focus({ preventScroll: true });
    }
    function targetCol() {
      var rows = lay(false); if (!rows || !rows.length) return null;
      var f = P.node ? find(rows, P.node.id) : null;
      if (f && f.col) return f.col;
      if (f && f.k === 'row') return f.row.cols[0] || null;
      return rows[0].cols[0] || null;
    }
    function moveBlock(id, dir) {
      var rows = lay(true); if (!rows) return;
      var f = find(rows, id); if (!f) return;
      var b = f.block;
      if (dir === 'up' && f.bi > 0) { f.col.blocks.splice(f.bi, 1); f.col.blocks.splice(f.bi - 1, 0, b); }
      else if (dir === 'down' && f.bi < f.col.blocks.length - 1) { f.col.blocks.splice(f.bi, 1); f.col.blocks.splice(f.bi + 1, 0, b); }
      else if (dir === 'prev' || dir === 'next') {
        var flat = flatCols(rows), j = flat.indexOf(f.col) + (dir === 'prev' ? -1 : 1);
        if (j < 0 || j >= flat.length) return;
        if (blockCount(flat[j]) >= L.blocks) { msg(tx('limit_blocks', { max: L.blocks })); render(true); return; }
        f.col.blocks.splice(f.bi, 1); flat[j].blocks.push(b);
      } else return;
      P.node = { k: 'block', id: id };
      commit(true);
      blockAt(id);
    }
    function blockAt(id) {
      var nf = find(lay(false), id);
      say(tx('live_block_at', { name: bname(nf.block.type), col: nf.ci + 1, row: nf.rn, pos: nf.bi + 1, count: nf.col.blocks.length }));
    }
    function dropBlock(src, colId, idx) {
      var rows = lay(true); if (!rows) return;
      var f = find(rows, colId); if (!f || f.k !== 'col') return;
      if (src.kind === 'new') { addBlock(src.type, colId, idx); return; }
      var s = find(rows, src.id); if (!s || s.k !== 'block') return;
      if (s.col !== f.col && blockCount(f.col) >= L.blocks) { msg(tx('limit_blocks', { max: L.blocks })); render(true); return; }
      var b = s.block;
      s.col.blocks.splice(s.bi, 1);
      if (s.col === f.col && s.bi < idx) idx--;
      f.col.blocks.splice(idx, 0, b);
      P.node = { k: 'block', id: b.uid };
      commit();
      blockAt(b.uid);
    }
    /* A row moves among the rows of the panel, a row inside a column among the items of that column. */
    function moveRow(id, d) {
      var rows = lay(true), rf = rows && find(rows, id); if (!rf || rf.k !== 'row') return;
      var list = rf.pcol ? rf.pcol.blocks : rows, at = rf.pcol ? rf.ii : rf.ri, j = at + d;
      if (j < 0 || j >= list.length) return;
      list.splice(at, 1); list.splice(j, 0, rf.row);
      P.node = { k: 'row', id: id }; commit(true); say(tx(rf.pcol ? 'live_place_at' : 'live_row_at', { n: j + 1, count: list.length }));
    }
    function addInnerRow(colId, preset) {
      var rows = lay(true), f = rows && find(rows, colId); if (!f || f.k !== 'col' || f.pcol) return;
      if (innerCount(f.col) >= L.innerRows) { msg(tx('limit_inner', { max: L.innerRows })); render(true); return; }
      var x = mkRow(PRESETS[preset][1], true);
      f.col.blocks.push(x); P.colAdd = null; P.node = { k: 'row', id: x.uid }; commit();
      say(tx('live_row_added', { n: find(lay(false), x.uid).rn, layout: PRESETS[preset][0] })); restore({ fk: 'n:' + x.uid });
    }
    function addColumn(rowId, width) {
      var rows = lay(true), f = rows && find(rows, rowId); if (!f || f.k !== 'row') return;
      var next = f.row.cols.length < L.cols ? widen(f.row.cols.map(function (c) { return c.width; }), width, L.grid) : null;
      if (!next) { msg(tx('limit_cols', { max: L.cols })); render(true); return; }
      snapshot(tx('undo_col_added', { n: f.rn }));
      f.row.cols.forEach(function (c, i) { c.width = next[i]; });
      var nc = { uid: newUid('c'), width: next[next.length - 1], blocks: [] };
      f.row.cols.push(nc); delete P.addW[rowId]; P.node = { k: 'col', id: nc.uid }; commit();
      restore({ fk: 'n:' + nc.uid }); say(tx('live_col_added', { n: nc.width }));
    }
    function moveCol(id, d) {
      var rows = lay(true), cf = rows && find(rows, id); if (!cf) return;
      var j = cf.ci + d; if (j < 0 || j >= cf.row.cols.length) return;
      cf.row.cols.splice(cf.ci, 1); cf.row.cols.splice(j, 0, cf.col);
      P.node = { k: 'col', id: id }; commit(true); say(tx('live_col_at', { n: j + 1, count: cf.row.cols.length }));
    }
    function bind(key) {
      var it = cur(), t = tplByKey(key); if (!t) return;
      it.panel = { id_template: refOf(t), layout: null, overrides: null };
      P.confirm = null; P.node = null; P.tplEdit = false; P.tplForm = false; P.msg = null;
      commit();
      say(tx('live_bound', { name: t.name }));
    }
    function setValue(path, val, opts) {
      var it = cur(), id = P.node && P.node.id, wasOv = !!ovOf(it)[id];
      var b = id && blockForEdit(it, id); if (!b) return;
      setPath(b.settings, path, val);
      if (tplOf(it) && !P.tplEdit) pruneOverride(it, id);
      clearBlockErrors(id);
      refreshCanvas();
      if (!!ovOf(it)[id] !== wasOv) refreshTplMeta();
      if (opts && opts.sheet) refreshSheet();
      ctx.changed();
    }
    function setDevices(bit) {
      var it = cur(), id = P.node.id, b = blockForEdit(it, id), wasOv = !!ovOf(it)[id];
      b.devices = b.devices ^ bit;
      if (tplOf(it) && !P.tplEdit) pruneOverride(it, id);
      refreshCanvas();
      if (!!ovOf(it)[id] !== wasOv) refreshTplMeta();
      ctx.changed();
    }
    function curBlock() { var f = nodeInfo(); return f && f.k === 'block' ? f.block : null; }
    function search(scope, kind) {
      var st = pickState(scope), q = st.q;
      st.loading = true; st.failed = false;
      var body = new FormData();
      body.append('ajax', '1'); body.append('action', 'search'); body.append('token', D.token); body.append('kind', kind); body.append('q', q);
      fetch(D.url, { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (st.q !== q) return;
          st.loading = false; st.items = json && json.ok ? json.items : []; st.failed = !(json && json.ok);
          var list = $('[data-pplist="' + scope.replace(/"/g, '') + '"]', host);
          if (list) list.innerHTML = pickList(scope, kind);
        })
        .catch(function () { st.loading = false; st.failed = true; var list = $('[data-pplist="' + scope.replace(/"/g, '') + '"]', host); if (list) list.innerHTML = pickList(scope, kind); });
    }
    function choose(scope, id, label) {
      var b = curBlock(); if (!b) return;
      var key = scope.slice(scope.indexOf(':') + 1), kind = key === 'ids' ? idsKind(b.type) : PICK_KIND[key];
      if (!D.names[kind] || Array.isArray(D.names[kind])) D.names[kind] = {};
      D.names[kind][id] = label;
      var st = pickState(scope);
      if (key === 'ids') {
        var ids = b.settings.ids.slice();
        if (ids.indexOf(id) < 0) ids.push(id);
        st.open = true;
        setValue('ids', ids, { sheet: true });
        say(tx('live_added_item', { name: label }));
        return;
      }
      st.open = false;
      setValue(key, id, { sheet: true });
      restore({ fk: 'pt:' + scope });
    }
    function upload(input) {
      var file = input.files && input.files[0];
      if (!file) return;
      if (IMAGE_TYPES.indexOf(file.type) < 0) { P.upload = { busy: false, error: T.img_type }; refreshSheet(); return; }
      if (file.size > L.imageBytes) { P.upload = { busy: false, error: T.img_big }; refreshSheet(); return; }
      var target = P.node.id;
      P.upload = { busy: true, error: '' }; refreshSheet();
      var body = new FormData();
      body.append('ajax', '1'); body.append('action', 'uploadImage'); body.append('token', D.token); body.append('image', file);
      fetch(D.url, { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          P.upload = { busy: false, error: json && json.ok ? '' : ((json && json.message) || T.img_failed) };
          if (json && json.ok && P.node && P.node.id === target) { setValue('image', json.url, { sheet: true }); say(T.live_img); }
          else refreshSheet();
          restore({ fk: 'upl' });
        })
        .catch(function () { P.upload = { busy: false, error: T.img_failed }; refreshSheet(); });
    }

    /* ---------- rich text ---------- */
    function rteSync(area) { setValue('html.' + S.lang, cleanRich(area.innerHTML)); }
    var savedRange = null;
    function rteRange() { var s = window.getSelection(); return s && s.rangeCount ? s.getRangeAt(0).cloneRange() : null; }
    function rteCommand(cmd) {
      var area = $('[data-prte]', host); if (!area) return;
      if (cmd === 'link') { savedRange = rteRange(); P.link = { uid: P.node.id, url: '', bad: false }; refreshSheet(); var u = $('[data-prteurl]', host); if (u) u.focus(); return; }
      area.focus();
      document.execCommand(cmd, false, null);
      rteSync(area);
    }
    function rteLink() {
      var input = $('[data-prteurl]', host), area = $('[data-prte]', host); if (!input || !area) return;
      var url = urlOk(input.value);
      if (!url) { P.link.url = input.value; P.link.bad = true; refreshSheet(); restore({ fk: 'rteurl' }); return; }
      P.link = null;
      area.focus();
      if (savedRange) { var s = window.getSelection(); s.removeAllRanges(); s.addRange(savedRange); }
      document.execCommand('createLink', false, url);
      rteSync(area);
      refreshSheet();
      restore({ fk: 'rte:' + P.node.id });
    }

    /* ---------- events ---------- */
    host.addEventListener('mousedown', function (e) { if (e.target.closest('[data-pa="rte"]')) e.preventDefault(); });
    host.addEventListener('click', function (e) {
      var body = e.target.closest('[data-body]');
      if (body && !e.target.closest('button, a, input, select')) { P.node = { k: 'block', id: body.getAttribute('data-body') }; render(); return; }
      var t = e.target.closest('[data-pa]');
      if (!t || !host.contains(t)) return;
      var act = t.getAttribute('data-pa'), it = cur(), v = t.getAttribute('data-v'), id = t.getAttribute('data-id'), rows, f, b;
      switch (act) {
        case 'node': P.node = { k: t.getAttribute('data-k'), id: id }; P.addRow = false; P.link = null; P.upload = { busy: false, error: '' }; render(true); say(tx('live_selected_node', { name: nodeTitle(nodeInfo()) })); break;
        case 'node-close': var back = P.node && P.node.id; P.node = null; render(); restore({ fk: 'n:' + back }); break;
        case 'device': P.device = v; render(true); say(v === 'phone' ? T.live_phone : T.live_desk); break;
        case 'pal-add':
          var tc = targetCol();
          if (!tc) { msg(T.need_row); render(true); return; }
          addBlock(t.getAttribute('data-type'), tc.uid); break;
        case 'row-ask': P.addRow = !P.addRow; render(true); break;
        case 'row-add':
          rows = lay(true);
          if (rows.length >= L.rows) { P.addRow = false; msg(tx('limit_rows', { max: L.rows })); render(); restore({ fk: 'ra' }); return; }
          var rw = mkRow(PRESETS[+v][1]); rows.push(rw); P.addRow = false; P.node = { k: 'row', id: rw.uid }; commit();
          say(tx('live_row_added', { n: rows.length, layout: PRESETS[+v][0] })); restore({ fk: 'n:' + rw.uid }); break;
        case 'row-mv': moveRow(id, +v); break;
        case 'row-del':
          f = find(lay(true), id); snapshot(tx('undo_row', { n: f.rn }));
          if (f.pcol) f.pcol.blocks.splice(f.ii, 1); else lay(true).splice(f.ri, 1);
          P.node = null; commit(); restore({ fk: 'undo' }); say(T.live_row_deleted); break;
        case 'col-new': P.node = { k: 'row', id: id }; P.addRow = false; render(); restore({ fk: 'cw:' + id }); say(tx('live_selected_node', { name: nodeTitle(nodeInfo()) })); break;
        case 'col-add-w': addColumn(id, +v); break;
        case 'cz-ask':
          P.colAdd = P.colAdd && P.colAdd.id === id && P.colAdd.kind === v ? null : { id: id, kind: v };
          refreshCanvas(); restore({ fk: (v === 'row' ? 'czr:' : 'czb:') + id }); break;
        case 'cz-block': addBlock(t.getAttribute('data-type'), id); break;
        case 'cz-row': addInnerRow(id, +v); break;
        case 'col-add':
          f = find(lay(true), id);
          var fr = L.grid - used(f.row);
          if (f.row.cols.length >= L.cols) { msg(tx('limit_cols', { max: L.cols })); render(true); return; }
          if (fr <= 0) { msg(T.row_full_add); render(true); return; }
          var nc = { uid: newUid('c'), width: Math.min(fr, 3), blocks: [] }; f.row.cols.push(nc); P.node = { k: 'col', id: nc.uid }; commit();
          restore({ fk: 'n:' + nc.uid }); say(tx('live_col_added', { n: nc.width })); break;
        case 'c-mv': moveCol(id, +v); break;
        case 'c-del': f = find(lay(true), id); snapshot(tx('undo_col', { n: f.ci + 1, blocks: plural(deepCount(f.col), 'n_blocks') })); f.row.cols.splice(f.ci, 1); P.node = null; commit(); restore({ fk: 'undo' }); say(T.live_col_deleted); break;
        case 'b-mv': moveBlock(id, v); break;
        case 'b-del': f = find(lay(true), id); snapshot(tx('undo_block', { name: bname(f.block.type) })); f.col.blocks.splice(f.bi, 1); P.node = null; commit(); restore({ fk: 'undo' }); say(T.live_block_deleted); break;
        case 'w-dec': case 'w-inc': f = find(lay(true), id); setWidth(id, f.col.width + (act === 'w-inc' ? 1 : -1)); break;
        case 'undo':
          var u = P.undo; if (!u || u.key !== it.key) return;
          it.panel = u.panel; S.tpls = u.tpls; P.node = u.node; P.undo = null; commit(); say(T.live_undone); break;
        case 'restore':
          var p = panelOf(it); if (p.overrides) { delete p.overrides[id]; if (!Object.keys(p.overrides).length) p.overrides = null; }
          clearBlockErrors(id); P.msg = null; render(true); restore({ fk: 'n:' + id }); ctx.changed(); say(T.live_restored); break;
        case 'tpl-edit': P.tplEdit = !P.tplEdit; P.msg = null; render(true); say(P.tplEdit ? T.live_tpl_edit : T.live_tpl_edit_end); break;
        case 'tpl-detach':
          var rowsNow = clone(effRows(it));
          it.panel = { id_template: 0, layout: { rows: rowsNow }, overrides: null };
          P.tplEdit = false; P.tplForm = false; P.msg = null; commit(); restore({ fk: 'ts' }); say(T.live_detached); break;
        case 'tpl-save-ask': P.tplForm = !P.tplForm; P.tplNameError = false; if (P.tplForm) P.tplName = tx('tb_name_default', { name: ctx.lab(it) }).slice(0, L.templateName); render(); var tn = $('[data-ptplname]', host); if (tn) { tn.focus(); tn.select(); } else restore({ fk: 'ts' }); break;
        case 'tpl-save-cancel': P.tplForm = false; render(); restore({ fk: 'ts' }); break;
        case 'tpl-rename-ask':
          P.tplForm = !P.tplForm; P.tplNameError = false; if (P.tplForm) P.tplName = tplOf(it).name;
          render(); var rn = $('[data-ptplname]', host); if (rn) { rn.focus(); rn.select(); } else restore({ fk: 'tr' }); break;
        case 'tpl-rename-cancel': P.tplForm = false; render(); restore({ fk: 'tr' }); break;
        case 'tpl-rename':
          var rt = tplOf(it), rnm = P.tplName.trim();
          if (tplNameRefused(rnm, rt)) return;
          rt.name = rnm; P.tplForm = false; commit(); restore({ fk: 'tr' }); say(tx('live_tpl_renamed', { name: rnm })); break;
        case 'tpl-save':
          var nm = P.tplName.trim();
          if (tplNameRefused(nm, null)) return;
          var key; do { key = 'tn' + (++P.seq); } while (tplByKey(key));
          S.tpls.push({ id: 0, key: key, name: nm, code: '', layout: clone(panelOf(it).layout || { rows: [] }) });
          it.panel = { id_template: key, layout: null, overrides: null };
          P.tplForm = false; P.node = null; commit(); restore({ fk: 'te' }); say(tx('live_tpl_saved', { name: nm })); break;
        case 'tpl-use':
          var tk = t.getAttribute('data-key'), cu = tplOf(it);
          if (cu && cu.key === tk) return;
          if (!cu && panelOf(it).layout && panelOf(it).layout.rows.length) { P.confirm = tk; render(); restore({ fk: 'bc' }); return; }
          bind(tk); restore({ fk: 'te' }); break;
        case 'tpl-del-ask': P.tplDel = P.tplDel === t.getAttribute('data-key') ? null : t.getAttribute('data-key'); render(); restore({ fk: P.tplDel ? 'tdc' : 'tdl:' + t.getAttribute('data-key') }); break;
        case 'tpl-del-cancel': var dk = P.tplDel; P.tplDel = null; render(); restore({ fk: 'tdl:' + dk }); break;
        case 'tpl-del-ok':
          var gone = tplByKey(t.getAttribute('data-key'));
          if (!gone || usage(gone)) { P.tplDel = null; render(); return; }
          S.tpls.splice(S.tpls.indexOf(gone), 1); P.tplDel = null; commit(); restore({ fk: 'te' }); say(tx('live_tpl_deleted', { name: gone.name })); break;
        case 'bind-ok': bind(P.confirm); restore({ fk: 'te' }); break;
        case 'bind-cancel': var was = P.confirm; P.confirm = null; render(); restore({ fk: 'tu:' + was }); break;
        case 'lang': S.lang = +v; ctx.onLang(); render(true); break;
        case 'cat-mode': setValue('category', v === 'item' ? 'item' : 0, { sheet: true }); break;
        case 'pp-toggle':
          var sc = t.getAttribute('data-scope'), st = pickState(sc);
          st.open = !st.open;
          if (st.open && !st.items) search(sc, t.getAttribute('data-kind'));
          refreshSheet(); if (st.open) { var q = $('[data-ppq][data-scope="' + sc.replace(/"/g, '') + '"]', host); if (q) q.focus(); } break;
        case 'pp-choose': choose(t.getAttribute('data-scope'), +id, t.getAttribute('data-name')); break;
        case 'ids-del': b = curBlock(); var dl = b.settings[t.getAttribute('data-key')].slice(); dl.splice(+t.getAttribute('data-i'), 1); setValue(t.getAttribute('data-key'), dl, { sheet: true }); restore({ fk: 'pt:' + b.uid + ':ids' }); break;
        case 'ids-up': b = curBlock(); var ul = b.settings[t.getAttribute('data-key')].slice(), ui = +t.getAttribute('data-i'); ul.splice(ui - 1, 0, ul.splice(ui, 1)[0]); setValue(t.getAttribute('data-key'), ul, { sheet: true }); break;
        case 'item-add':
          b = curBlock(); if (b.settings.items.length >= L.list) { msg(tx('list_full', { max: L.list })); refreshCanvas(); return; }
          var items = clone(b.settings.items), blank = {};
          LANGS.forEach(function (l) { blank[l.id] = ''; });
          items.push({ label: clone(blank), url: clone(blank), icon: '', target_blank: false, nofollow: false, active: true, devices: 3, groups: [], date_from: '', date_to: '' });
          setValue('items', items, { sheet: true });
          var rowsEl = $$('.m4p-linklist__row', host), last = rowsEl[rowsEl.length - 1]; if (last) $('input', last).focus(); break;
        case 'item-del':
          b = curBlock(); var di = clone(b.settings.items), dix = +t.getAttribute('data-i');
          di.splice(dix, 1); moveVis(b.uid, di.map(function (x, k) { return k < dix ? k : k + 1; }));
          setValue('items', di, { sheet: true }); restore({ fk: 'la' }); break;
        case 'item-up':
          b = curBlock(); var mi = clone(b.settings.items), ix = +t.getAttribute('data-i');
          mi.splice(ix - 1, 0, mi.splice(ix, 1)[0]); moveVis(b.uid, mi.map(function (x, k) { return k === ix - 1 ? ix : (k === ix ? ix - 1 : k); }));
          setValue('items', mi, { sheet: true }); break;
        case 'item-dates-clear':
          var dc = 'items.' + t.getAttribute('data-i');
          setValue(dc + '.date_from', ''); setValue(dc + '.date_to', '', { sheet: true }); restore({ fk: t.getAttribute('data-fk').replace(/\.dc$/, '.df') }); break;
        case 'img-remove': P.upload = { busy: false, error: '' }; setValue('image', '', { sheet: true }); restore({ fk: 'upl' }); say(T.live_img_removed); break;
        case 'rte': rteCommand(v); break;
        case 'rte-link-ok': rteLink(); break;
        case 'rte-link-cancel': P.link = null; refreshSheet(); restore({ fk: 'rte:' + P.node.id }); break;
      }
    });

    var searchTimer = null;
    host.addEventListener('input', function (e) {
      var t = e.target;
      if (t.hasAttribute('data-ppq')) {
        var sc = t.getAttribute('data-scope'), st = pickState(sc), b = curBlock();
        var key = sc.slice(sc.indexOf(':') + 1), kind = key === 'ids' ? idsKind(b.type) : PICK_KIND[key];
        st.q = t.value;
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(function () { search(sc, kind); }, 200);
        return;
      }
      if (t.hasAttribute('data-prte')) { rteSync(t); return; }
      if (t.hasAttribute('data-prteurl')) { if (P.link) P.link.url = t.value; return; }
      if (t.hasAttribute('data-ptplname')) { P.tplName = t.value; return; }
      if (t.hasAttribute('data-pml')) {
        var path = t.getAttribute('data-pb') + '.' + S.lang;
        setValue(path, t.value);
        var box = t.closest('[data-mlwrap]');
        if (box) {
          var map = get(curBlock().settings, t.getAttribute('data-pb')) || {};
          var n = LANGS.filter(function (l) { return !map[l.id]; }).length, badge = $('.m4p-ml__empty', box);
          badge.textContent = n; badge.hidden = !n;
        }
        if (/\.url$|^url$/.test(t.getAttribute('data-pb'))) {
          var bad = t.value && !urlOk(t.value), wrap = t.closest('.m4p-linklist__fields') || t.closest('[data-field]');
          t.classList.toggle('is-error', !!bad);
          var errEl = wrap && $('.m4p-error', wrap);
          if (bad && !errEl && wrap) { errEl = document.createElement('p'); errEl.className = 'm4p-error'; errEl.innerHTML = ic('circle-alert') + '<span>' + esc(T.url_invalid) + '</span>'; t.closest('.m4p-ml').insertAdjacentElement('afterend', errEl); }
          if (!bad) { $$('.m4p-error', wrap).forEach(function (x) { x.remove(); }); }
        }
      }
    });
    host.addEventListener('change', function (e) {
      var t = e.target, b = curBlock();
      if (t.hasAttribute('data-pw')) { var w = parseInt(t.value, 10); setWidth(t.getAttribute('data-pw'), isNaN(w) ? 0 : w); return; }
      if (t.hasAttribute('data-paddw')) { P.addW[t.getAttribute('data-paddw')] = +t.value; refreshSheet(); return; }
      if (t.hasAttribute('data-pupload')) { upload(t); return; }
      if (!b) return;
      if (t.hasAttribute('data-pdev')) { setDevices(+t.getAttribute('data-pdev')); return; }
      if (t.hasAttribute('data-pidev')) {
        var di = +t.getAttribute('data-pidev');
        setValue('items.' + di + '.devices', b.settings.items[di].devices ^ +t.getAttribute('data-v'), { sheet: true });
        return;
      }
      if (t.hasAttribute('data-pigrp')) {
        var gi = +t.getAttribute('data-pigrp'), gid = +t.getAttribute('data-v'), gs = b.settings.items[gi].groups.filter(function (g) { return g !== gid; });
        if (t.checked) gs.push(gid);
        setValue('items.' + gi + '.groups', gs.sort(function (x, y) { return x - y; }), { sheet: true });
        return;
      }
      var key = t.getAttribute('data-pb');
      if (!key) return;
      if (t.hasAttribute('data-pbool')) { setValue(key, t.checked, { sheet: t.hasAttribute('data-psheet') }); return; }
      if (t.hasAttribute('data-pnum')) {
        var r = intRange(b.type, key), n = parseInt(t.value, 10);
        n = isNaN(n) ? b.settings[key] : Math.max(r.min, Math.min(r.max, n));
        setValue(key, n, { sheet: true });
        return;
      }
      if (t.hasAttribute('data-pdate')) { setValue(key, t.value, { sheet: true }); return; }
      if (t.hasAttribute('data-psel')) {
        var spec = SPEC[b.type][key];
        setValue(key, spec && spec[0] === 'int' ? +t.value : t.value, { sheet: !/\.icon$/.test(key) });
      }
    });
    host.addEventListener('paste', function (e) {
      var area = e.target.closest && e.target.closest('[data-prte]');
      if (!area) return;
      e.preventDefault();
      var cd = e.clipboardData, html = cd.getData('text/html');
      var clean = html ? cleanRich(html) : escText(cd.getData('text/plain')).replace(/\r?\n/g, '<br>');
      document.execCommand('insertHTML', false, clean);
      rteSync(area);
    });
    host.addEventListener('toggle', function (e) {
      var d = e.target;
      if (d.hasAttribute && d.hasAttribute('data-lvis')) { if (d.open) P.lvis[d.getAttribute('data-lvis')] = true; else delete P.lvis[d.getAttribute('data-lvis')]; }
    }, true);
    host.addEventListener('focusin', function (e) { if (e.target.hasAttribute && e.target.hasAttribute('data-prte')) document.execCommand('defaultParagraphSeparator', false, 'p'); });
    host.addEventListener('focusout', function (e) {
      var area = e.target.hasAttribute && e.target.hasAttribute('data-prte') ? e.target : null;
      if (area && !host.contains(e.relatedTarget)) { var clean = cleanRich(area.innerHTML); if (clean !== area.innerHTML) area.innerHTML = clean; }
    });

    host.addEventListener('keydown', function (e) {
      var t = e.target;
      if (e.key === 'Escape' && P.node && !(t.closest && t.closest('.m4p-ml'))) {
        var back = P.node.id; P.node = null; render(); restore({ fk: 'n:' + back }); return;
      }
      if (e.key === 'Enter' && t.hasAttribute && t.hasAttribute('data-prteurl')) { e.preventDefault(); rteLink(); return; }
      if (e.key === 'Enter' && t.hasAttribute && t.hasAttribute('data-ptplname')) { e.preventDefault(); $('[data-pa="tpl-save"], [data-pa="tpl-rename"]', host).click(); return; }
      var h = t.closest && t.closest('[data-pa="resize"]');
      if (h && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
        e.preventDefault();
        var cf = find(lay(true), h.getAttribute('data-id'));
        setWidth(cf.col.uid, cf.col.width + (e.key === 'ArrowRight' ? 1 : -1));
        restore({ fk: 'h:' + cf.col.uid });
        return;
      }
      var nd = t.closest && t.closest('[data-pa="node"]');
      if (nd && e.altKey && canLayout(cur()) && P.device === 'desk') {
        var map = { ArrowUp: ['up', -1], ArrowDown: ['down', 1], ArrowLeft: ['prev', -1], ArrowRight: ['next', 1] }, k = nd.getAttribute('data-k'), nid = nd.getAttribute('data-id');
        if (!map[e.key]) return;
        e.preventDefault();
        if (k === 'block') moveBlock(nid, map[e.key][0]);
        else if (k === 'row' && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) moveRow(nid, map[e.key][1]);
        else if (k === 'col' && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) moveCol(nid, map[e.key][1]);
        restore({ fk: 'n:' + nid });
      }
    });

    /* ---------- drag and drop of blocks and palette items, pointer resize ---------- */
    function clearDrop() { $$('.is-drop-before, .is-drop-after, .is-drop', host).forEach(function (n) { n.classList.remove('is-drop-before', 'is-drop-after', 'is-drop'); }); }
    function dropPoint(e) {
      var col = e.target.closest && e.target.closest('[data-col]'); if (!col) return null;
      var cards = $$(':scope > .m4p-ccol__blocks > [data-item]', col), idx = cards.length, ref = null, before = true;
      for (var i = 0; i < cards.length; i++) { var r = cards[i].getBoundingClientRect(); if (e.clientY < r.top + r.height / 2) { idx = i; ref = cards[i]; break; } }
      if (!ref && cards.length) { ref = cards[cards.length - 1]; before = false; }
      return { col: col, idx: idx, ref: ref, before: before };
    }
    host.addEventListener('dragstart', function (e) {
      if (!canLayout(cur())) return;
      var pal = e.target.closest && e.target.closest('[data-pa="pal-add"]');
      if (pal) { P.drag = { kind: 'new', type: pal.getAttribute('data-type') }; e.dataTransfer.effectAllowed = 'copy'; e.dataTransfer.setData('text/plain', 'p'); pal.classList.add('is-dragging'); return; }
      var bl = e.target.closest && e.target.closest('[data-blk]');
      if (bl) { P.drag = { kind: 'block', id: bl.getAttribute('data-blk') }; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', 'b'); bl.classList.add('is-dragging'); }
    });
    host.addEventListener('dragover', function (e) {
      if (!P.drag) return;
      var dp = dropPoint(e); if (!dp) return;
      e.preventDefault(); clearDrop();
      if (dp.ref) dp.ref.classList.add(dp.before ? 'is-drop-before' : 'is-drop-after'); else dp.col.classList.add('is-drop');
    });
    host.addEventListener('drop', function (e) {
      if (!P.drag) return;
      var d = P.drag; P.drag = null;
      var dp = dropPoint(e); clearDrop(); if (!dp) return;
      e.preventDefault(); dropBlock(d, dp.col.getAttribute('data-col'), dp.idx);
    });
    host.addEventListener('dragend', function () { P.drag = null; clearDrop(); $$('.is-dragging', host).forEach(function (n) { n.classList.remove('is-dragging'); }); });

    function showNotice() {
      var wrap = $('[data-notes]', host); if (!wrap) return;
      var n = $('[data-notice]', wrap);
      if (!P.msg) { if (n) n.remove(); return; }
      if (!n) { n = document.createElement('p'); n.className = 'm4p-canvas__notice'; n.setAttribute('data-notice', ''); n.setAttribute('role', 'status'); wrap.insertBefore(n, wrap.firstChild); }
      n.textContent = P.msg;
    }
    host.addEventListener('pointerdown', function (e) {
      var h = e.target.closest && e.target.closest('[data-pa="resize"]'); if (!h || e.button) return;
      var f = find(lay(true), h.getAttribute('data-id')); if (!f) return;
      var colEl = h.closest('.m4p-ccol'), cols = colEl.parentElement, cs = getComputedStyle(cols);
      var gap = parseFloat(cs.columnGap) || 0, inner = cols.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
      P.rz = { id: f.col.uid, w0: f.col.width, x0: e.clientX, unit: (inner - gap * (L.grid - 1)) / L.grid + gap, max: L.grid - (used(f.row) - f.col.width), el: colEl, h: h, last: f.col.width };
      h.setPointerCapture(e.pointerId); h.classList.add('is-active'); e.preventDefault();
    });
    host.addEventListener('pointermove', function (e) {
      var rz = P.rz; if (!rz) return;
      var w = Math.round(rz.w0 + (e.clientX - rz.x0) / rz.unit), c = Math.max(1, Math.min(rz.max, w));
      if (w > rz.max) { P.msg = tx('width_max', { others: L.grid - rz.max, max: rz.max }); showNotice(); } else if (P.msg) { P.msg = null; showNotice(); }
      if (c !== rz.last) {
        rz.last = c; rz.el.style.setProperty('--w', c);
        var nm = $('[data-colname]', rz.el); if (nm) nm.textContent = nm.textContent.replace(/\| .*$/, '| ' + tx('of_12', { n: c }));
      }
    });
    function endResize() {
      var r = P.rz; if (!r) return;
      P.rz = null; r.h.classList.remove('is-active');
      var keepMsg = P.msg;
      if (r.last !== r.w0) setWidth(r.id, r.last); else render(true);
      if (keepMsg) { P.msg = keepMsg; showNotice(); say(keepMsg); }
      restore({ fk: 'h:' + r.id });
    }
    host.addEventListener('pointerup', endResize);
    host.addEventListener('pointercancel', endResize);

    /* ---------- api for menu-editor.js ---------- */
    return {
      render: function (keep) { render(keep); },
      sync: function () { if (signature() !== P.sig) render(); },
      reset: function () { P.key = null; P.undo = null; render(); },
      saved: function () { P.undo = null; P.msg = null; P.confirm = null; P.tplForm = false; P.pk = {}; },
      addNames: function (names) { Object.keys(names || {}).forEach(function (k) { if (!D.names[k] || Array.isArray(D.names[k])) D.names[k] = {}; Object.keys(names[k]).forEach(function (id) { D.names[k][id] = names[k][id]; }); }); },
      showError: function (e) {
        var it = cur();
        if (!it || e.entry !== it.key || !e.block) return;
        var t = tplOf(it);
        if (e.template && t && t.key === e.template) P.tplEdit = true;
        if (find(effRows(it), e.block)) P.node = { k: 'block', id: e.block };
        render();
        var sh = $('[data-sheet]', host) || host;
        sh.scrollIntoView({ block: 'nearest' });
      }
    };
  };
  window.M4pMenuPanel.walk = walk;
})();
