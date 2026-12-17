/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

(function () {
  'use strict';

  var OBJECT_KINDS = ['category', 'cms', 'cms_category', 'product', 'manufacturer', 'supplier'];
  var MAIN_KINDS = ['category', 'cms', 'manufacturer', 'link'];
  var OTHER_KINDS = ['product', 'supplier', 'cms_category', 'all_manufacturers', 'all_suppliers', 'label'];
  var BADGES = ['', 'new', 'sale', 'hot'];
  var FIELDS = ['type', 'id_object', 'icon', 'badge_type', 'has_panel', 'active', 'devices', 'date_from', 'date_to', 'target_blank', 'nofollow'];
  var TEXTS = ['label', 'description', 'url', 'badge_text'];

  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function clone(o) { return JSON.parse(JSON.stringify(o)); }
  function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function ic(slug, cls) { return '<svg class="m4p-icon' + (cls ? ' ' + cls : '') + '" aria-hidden="true" focusable="false"><use href="#m4pi-' + slug + '"/></svg>'; }
  function menuIc(slug) { return '<svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pmi-' + esc(slug) + '"/></svg>'; }
  function isObject(type) { return OBJECT_KINDS.indexOf(type) > -1; }

  function boot(root) {
    var D = JSON.parse(root.getAttribute('data-mm-data'));
    var T = D.text;
    var LANGS = D.languages;
    var ed = $('[data-mm-editor]', root);
    var live = $('[data-mm-live]', root);
    var uid = 0;
    var S = {
      items: clone(D.state.entries), init: clone(D.state.entries), tpls: clone(D.state.templates), initT: clone(D.state.templates), sel: null, adding: false, confirmRemove: false,
      lang: D.langFirst, open: { vis: false }, pk: {}, icon: false, errors: [], general: '', hl: [], hlHover: [],
      seq: 0, drag: null, saving: false
    };
    S.sel = S.items.length ? S.items[0].key : null;

    function tx(key, map) {
      var s = T[key] || key;
      Object.keys(map || {}).forEach(function (k) { s = s.split('%' + k + '%').join(map[k]); });
      return s;
    }
    function say(text) { live.textContent = text; }
    function byKey(key, list) { return (list || S.items).filter(function (x) { return x.key === key; })[0] || null; }
    function cur() { return byKey(S.sel); }
    function initOf(it) { return byKey(it.key, S.init); }
    function iso(idLang) { var l = LANGS.filter(function (x) { return x.id === +idLang; })[0]; return l ? l.iso.toUpperCase() : ''; }
    function text(it, field, idLang) { var t = it.texts[idLang || S.lang]; return t ? t[field] : ''; }
    function kindName(type) { return T['kind_' + type] || type; }
    function lab(it) {
      return text(it, 'label') || text(it, 'label', D.langDefault) || it.object_name
        || (it.type === 'link' ? text(it, 'url', D.langDefault) : '')
        || (it.type === 'all_manufacturers' || it.type === 'all_suppliers' ? kindName(it.type) : '') || T.new_entry;
    }
    function badgeName(type) { return T['badge_' + (type || 'none')] || type; }
    function day(v) { return String(v || '').slice(0, 10); }
    function fmtDay(v) { return day(v).split('-').reverse().join('.'); }
    function dateText(it) {
      if (it.date_from && it.date_to) return fmtDay(it.date_from) + '–' + fmtDay(it.date_to);
      if (it.date_from) return tx('range_from', { date: fmtDay(it.date_from) });
      if (it.date_to) return tx('range_to', { date: fmtDay(it.date_to) });
      return '';
    }
    function datesBad(it) { return !!(it.date_from && it.date_to && day(it.date_to) < day(it.date_from)); }
    function devText(it) { return it.devices === 1 ? T.dev_desk_only : (it.devices === 2 ? T.dev_phone_only : T.dev_both); }
    function errorsOf(key, field) { return S.errors.filter(function (e) { return e.entry === key && (field == null || e.field === field); }); }

    /* ---------- change tracking ---------- */
    function sameGroups(a, b) { return a.slice().sort().join(',') === b.slice().sort().join(','); }
    function isCh(it, path) {
      var i0 = initOf(it);
      if (!i0) return false;
      if (path === 'groups') return !sameGroups(it.groups, i0.groups);
      if (path.indexOf('texts.') === 0) {
        var f = path.slice(6);
        return LANGS.some(function (l) { return (it.texts[l.id] || {})[f] !== (i0.texts[l.id] || {})[f]; });
      }
      return it[path] !== i0[path];
    }
    /* A panel counts as its structure, its template reference and each of its blocks. */
    function panelUnits(layout, overrides, ref) {
      var shape = [], u = { ref: JSON.stringify(ref || 0) };
      window.M4pMenuPanel.walk(layout ? layout.rows : [], function (n) {
        if (n.k === 'block') { shape.push([n.block.uid, !!n.pcol]); u['b:' + n.block.uid] = JSON.stringify(n.block); }
        else shape.push(n.k === 'col' ? [n.col.uid, n.col.width, !!n.pcol] : [n.row.uid, !!n.pcol]);
      });
      u.s = JSON.stringify(shape);
      Object.keys(overrides || {}).forEach(function (k) { u['o:' + k] = JSON.stringify(overrides[k]); });
      return u;
    }
    function unitDiff(a, b) {
      var n = 0, k;
      for (k in a) if (a[k] !== b[k]) n++;
      for (k in b) if (!(k in a)) n++;
      return n;
    }
    function panelChanges(it, i0) {
      var p = it.panel || {}, q = i0.panel || {};
      return unitDiff(panelUnits(p.layout, p.overrides, p.id_template), panelUnits(q.layout, q.overrides, q.id_template));
    }
    function templateChanges() {
      var n = 0;
      S.tpls.forEach(function (t) {
        var t0 = S.initT.filter(function (x) { return x.key === t.key; })[0];
        if (!t0) { n++; return; }
        n += unitDiff(panelUnits(t.layout), panelUnits(t0.layout)) + (t.name !== t0.name ? 1 : 0);
      });
      S.initT.forEach(function (t0) { if (!S.tpls.some(function (x) { return x.key === t0.key; })) n++; });
      return n;
    }
    function changeCount() {
      var n = templateChanges();
      S.items.forEach(function (it) {
        var i0 = initOf(it);
        if (!i0) { n++; return; }
        FIELDS.forEach(function (f) { if (it[f] !== i0[f]) n++; });
        if (!sameGroups(it.groups, i0.groups)) n++;
        LANGS.forEach(function (l) { TEXTS.forEach(function (f) { if ((it.texts[l.id] || {})[f] !== (i0.texts[l.id] || {})[f]) n++; }); });
        n += panelChanges(it, i0);
      });
      S.init.forEach(function (i0) { if (!byKey(i0.key)) n++; });
      var kept = S.items.filter(initOf).map(function (x) { return x.key; }).join();
      var was = S.init.filter(function (x) { return byKey(x.key); }).map(function (x) { return x.key; }).join();
      if (kept !== was) n++;
      return n;
    }

    /* ---------- field builders ---------- */
    function errHtml(key, field) {
      return errorsOf(key, field).map(function (e) {
        return '<p class="m4p-error">' + ic('circle-alert') + '<span>' + (e.lang && LANGS.length > 1 ? esc(iso(e.lang)) + ': ' : '') + esc(e.message) + '</span></p>';
      }).join('');
    }
    function fld(label, build, o) {
      o = o || {};
      var id = 'mm-f' + (++uid);
      var it = cur();
      return '<div class="m4p-field' + (o.ch ? ' is-changed' : '') + '" data-field' + (o.hl ? ' data-hl="' + o.hl + '"' : '') + (o.path ? ' data-path="' + o.path + '"' : '') + '>' +
        (o.group ? '<span class="m4p-label" id="' + id + '">' + esc(label) + '</span>' : '<label class="m4p-label" for="' + id + '">' + esc(label) + '</label>') +
        build(id) + (o.err ? errHtml(it.key, o.err) : '') +
        (o.fx ? '<p class="m4p-help" data-fx="' + o.fx + '">' + esc(fxText(o.fx, it)) + '</p>' : '') +
        (o.help ? '<p class="m4p-help">' + esc(o.help) + '</p>' : '') + '</div>';
    }
    function mlf(label, field, it, o) {
      o = o || {};
      return fld(label, function (id) {
        var value = text(it, field);
        var attrs = 'id="' + id + '" lang="' + esc(iso(S.lang).toLowerCase()) + '" data-ml="' + field + '" maxlength="' + (o.max || 255) + '"';
        var ctl = o.multi
          ? '<textarea class="m4p-textarea" rows="3" ' + attrs + '>' + esc(value) + '</textarea>'
          : '<input class="m4p-input" type="text" ' + attrs + ' value="' + esc(value) + '"' + (o.placeholder ? ' placeholder="' + esc(o.placeholder) + '"' : '') + '>';
        if (LANGS.length < 2) return '<div class="m4p-ml"><div class="m4p-ml__box">' + ctl + '</div></div>';
        var empty = LANGS.filter(function (l) { return !(it.texts[l.id] || {})[field]; }).length;
        var opts = LANGS.map(function (l) {
          var has = !!(it.texts[l.id] || {})[field];
          return '<li role="none"><button type="button" role="menuitem" class="m4p-ml__opt" data-act="lang" data-v="' + l.id + '" aria-current="' + (l.id === S.lang) + '"><span>' + esc(l.name) + '</span><span class="m4p-status m4p-status--' + (has ? 'success' : 'warning') + '">' + esc(has ? T.filled : T.empty) + '</span></button></li>';
        }).join('');
        return '<div class="m4p-ml" data-mlwrap><div class="m4p-ml__box">' + ctl +
          '<button type="button" class="m4p-ml__lang" aria-haspopup="true" aria-expanded="false" aria-label="' + esc(T.field_language) + '"><span>' + esc(iso(S.lang)) + '</span>' +
          '<span class="m4p-ml__empty"' + (empty ? '' : ' hidden') + '>' + empty + '</span><span class="m4p-sr">' + esc(empty ? tx('empty_langs', { count: empty }) : T.all_filled) + '</span>' + ic('chevron-down') + '</button></div>' +
          '<ul class="m4p-ml__menu" role="menu">' + opts + '</ul></div>';
      }, { fx: o.fx, hl: o.hl, ch: isCh(it, 'texts.' + field), path: 'texts.' + field, err: field, help: o.help });
    }
    function sw(label, path, it, on, off, o) {
      return fld(label, function (id) {
        return '<label class="m4p-switch"><input class="m4p-switch__input" type="checkbox" role="switch" id="' + id + '" data-k="' + path + '"' + (it[path] ? ' checked' : '') + '><span class="m4p-switch__text" aria-hidden="true"><span class="m4p-switch__on">' + esc(on) + '</span><span class="m4p-switch__off">' + esc(off) + '</span></span></label>';
      }, { fx: o.fx, hl: o.hl, ch: isCh(it, path), path: path });
    }
    function chk(label, attrs, checked) {
      return '<label class="m4p-check"><input class="m4p-check__input" type="checkbox" ' + attrs + (checked ? ' checked' : '') + '><span>' + esc(label) + '</span></label>';
    }

    /* ---------- effect sentences ---------- */
    function fxText(key, it) {
      if (!it) return '';
      var name = text(it, 'label');
      switch (key) {
        case 'target':
          if (isObject(it.type)) return it.object_name ? tx('fx_target_' + it.type, { name: it.object_name }) : T.fx_target_missing;
          if (it.type === 'link') { var url = text(it, 'url') || text(it, 'url', D.langDefault); return url ? tx('fx_target_link', { url: url }) : T.fx_target_link_empty; }
          return T['fx_target_' + it.type] || '';
        case 'name':
          if (name) return tx('fx_name_set', { name: name });
          if (isObject(it.type) && it.object_name) return tx('fx_name_object', { name: it.object_name });
          if (it.type === 'all_manufacturers' || it.type === 'all_suppliers') return tx('fx_name_object', { name: kindName(it.type) });
          return T.fx_name_required;
        case 'sub':
          if (text(it, 'description')) return T.fx_sub_set + (it.has_panel ? '' : ' ' + T.fx_sub_nopanel);
          return (it.type === 'category' && D.leads.category) || (it.type === 'product' && D.leads.product) ? T.fx_sub_catalogue : T.fx_sub_empty;
        case 'icon': return it.icon ? T.fx_icon_set : T.fx_icon_none;
        case 'badge': return it.badge_type ? tx('fx_badge_set', { name: text(it, 'badge_text') || badgeName(it.badge_type) }) : T.fx_badge_none;
        case 'panel': return it.has_panel ? T.fx_panel_on : tx('fx_panel_off', { name: lab(it) });
        case 'active': return it.active ? T.fx_active_on : T.fx_active_off;
      }
      return '';
    }

    /* ---------- pickers ---------- */
    function pickState(scope) {
      if (!S.pk[scope]) S.pk[scope] = { open: false, kind: 'category', q: '', items: null, loading: false, failed: false, custom: '' };
      return S.pk[scope];
    }
    function kindButtons(scope, kinds, st) {
      return '<div class="m4p-seg" role="group" aria-label="' + esc(T.kinds) + '">' + kinds.map(function (k) {
        return '<button type="button" class="m4p-btn m4p-btn--sm' + (st.kind === k ? ' is-selected' : '') + '" aria-pressed="' + (st.kind === k) + '" data-act="pk-kind" data-scope="' + scope + '" data-v="' + k + '">' + esc(kindName(k)) + '</button>';
      }).join('') + '</div>';
    }
    function pickerHtml(scope, it) {
      var st = pickState(scope);
      var value = '';
      if (it) {
        var name = isObject(it.type) ? (it.object_name || T.not_chosen) : (it.type === 'link' ? (text(it, 'url', D.langDefault) || T.not_chosen) : kindName(it.type));
        value = '<button type="button" class="m4p-picker__value" data-act="pk-toggle" data-scope="' + scope + '" aria-expanded="' + st.open + '"><span class="m4p-picker__kind">' + esc(kindName(it.type)) + '</span><span class="m4p-picker__name">' + esc(name) + '</span>' + ic('chevron-down') + '</button>';
      }
      return '<div class="m4p-picker" data-picker="' + scope + '">' + value +
        '<div class="m4p-picker__panel"' + (st.open ? '' : ' hidden') + '><div class="m4p-mm__kinds">' + kindButtons(scope, MAIN_KINDS, st) +
        '<span class="m4p-mm__more">' + esc(T.more_kinds) + '</span>' + kindButtons(scope, OTHER_KINDS, st) + '</div>' +
        '<div data-pk-body>' + pickBody(scope, st) + '</div></div></div>';
    }
    function pickBody(scope, st) {
      if (st.kind === 'link') {
        return '<div class="m4p-picker__custom"><label class="m4p-label" for="mm-pkc-' + scope + '">' + esc(T.custom_label) + '</label><input id="mm-pkc-' + scope + '" class="m4p-input m4p-input--sm" type="text" maxlength="500" data-pk-custom value="' + esc(st.custom) + '"><div><button type="button" class="m4p-btn m4p-btn--sm" data-act="pk-custom" data-scope="' + scope + '">' + esc(T.custom_use) + '</button></div></div>';
      }
      if (!isObject(st.kind)) {
        return '<div class="m4p-mm__use"><button type="button" class="m4p-btn m4p-btn--sm" data-act="pk-use" data-scope="' + scope + '">' + esc(tx('use_kind', { kind: kindName(st.kind) })) + '</button></div>';
      }
      return '<input class="m4p-input m4p-input--sm" type="search" placeholder="' + esc(T.search) + '" aria-label="' + esc(T.search_label) + '" data-pk-q data-scope="' + scope + '" value="' + esc(st.q) + '">' +
        '<ul class="m4p-picker__list" role="listbox" aria-label="' + esc(kindName(st.kind)) + '" data-pk-list>' + listHtml(scope, st) + '</ul>';
    }
    function listHtml(scope, st) {
      if (st.loading && !st.items) return '<li><p class="m4p-picker__empty">' + esc(T.loading) + '</p></li>';
      if (st.failed) return '<li><p class="m4p-picker__empty">' + esc(T.search_error) + '</p></li>';
      var items = st.items || [];
      if (!items.length) return '<li><p class="m4p-picker__empty">' + esc(tx('no_match', { query: st.q })) + '</p></li>';
      var it = scope === 'entry' ? cur() : null;
      return items.map(function (x) {
        var sub = st.kind === 'category' ? (x.path ? tx('in_path', { path: x.path }) : T.top_category) : x.path;
        if (!x.active) sub = (sub ? sub + ' – ' : '') + T.inactive;
        var selected = !!(it && it.type === st.kind && it.id_object === x.id);
        return '<li><button type="button" class="m4p-picker__opt" role="option" aria-selected="' + selected + '" data-act="pk-choose" data-scope="' + scope + '" data-id="' + x.id + '" data-name="' + esc(x.label) + '"><span class="m4p-picker__opt-text"><span>' + esc(x.label) + '</span>' + (sub ? '<span class="m4p-picker__sub">' + esc(sub) + '</span>' : '') + '</span></button></li>';
      }).join('');
    }
    var searchTimer = null;
    function search(scope) {
      var st = pickState(scope);
      if (!isObject(st.kind)) return;
      var kind = st.kind, q = st.q;
      st.loading = true; st.failed = false;
      var body = new FormData();
      body.append('ajax', '1'); body.append('action', 'search'); body.append('token', D.token);
      body.append('kind', kind); body.append('q', q);
      fetch(D.url, { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (st.kind !== kind || st.q !== q) return;
          st.loading = false; st.items = json && json.ok ? json.items : []; st.failed = !(json && json.ok);
          paintList(scope);
        })
        .catch(function () { st.loading = false; st.failed = true; paintList(scope); });
    }
    function paintList(scope) {
      var list = $('[data-picker="' + scope + '"] [data-pk-list]', ed);
      if (list) list.innerHTML = listHtml(scope, pickState(scope));
    }
    function iconPick(it) {
      var name = it.icon ? ((D.icons.filter(function (i) { return i.slug === it.icon; })[0] || { name: it.icon }).name) : T.icon_none;
      var opts = D.icons.map(function (i) {
        return '<li data-q="' + esc((i.name + ' ' + i.slug).toLowerCase()) + '"><button type="button" class="m4p-iconpick__opt" aria-pressed="' + (i.slug === it.icon) + '" data-act="icon-set" data-v="' + esc(i.slug) + '">' + menuIc(i.slug) + esc(i.name) + '</button></li>';
      }).join('');
      return function (id) {
        return '<div class="m4p-iconpick"><button type="button" id="' + id + '" class="m4p-btn m4p-iconpick__value" data-act="icon-toggle" aria-expanded="' + S.icon + '">' + (it.icon ? menuIc(it.icon) + ' ' : '') + esc(name) + '<span class="m4p-mm__push">' + ic('chevron-down') + '</span></button>' +
          '<div class="m4p-iconpick__panel"' + (S.icon ? '' : ' hidden') + '><input class="m4p-input m4p-input--sm" type="search" placeholder="' + esc(T.icon_search) + '" aria-label="' + esc(T.icon_search) + '" data-iconfilter>' +
          '<ul class="m4p-iconpick__grid"><li><button type="button" class="m4p-btn m4p-btn--text m4p-iconpick__none" data-act="icon-set" data-v="">' + esc(T.icon_none) + '</button></li>' + opts + '</ul>' +
          '<p class="m4p-iconpick__empty" hidden>' + esc(T.icon_empty) + '</p></div></div>';
      };
    }

    /* ---------- strip ---------- */
    function marks(it) {
      var m = [];
      if (errorsOf(it.key).length) m.push(['circle-alert', T.mark_error, 'error']);
      if (!it.active) m.push(['eye-off', T.mark_hidden]);
      if (it.devices === 2) m.push(['smartphone', T.mark_phone]);
      if (it.devices === 1) m.push(['monitor', T.mark_desktop]);
      if (dateText(it)) m.push(['calendar', dateText(it)]);
      if (it.groups.length) m.push(['users', T.mark_groups]);
      if (it.badge_type) m.push([null, text(it, 'badge_text') || badgeName(it.badge_type)]);
      return m;
    }
    function renderStrip() {
      var el = $('[data-mm-strip]', ed);
      el.innerHTML = '<ul class="m4p-entrystrip" aria-label="' + esc(T.strip_label) + '">' + S.items.map(function (it) {
        var on = S.sel === it.key && !S.adding;
        var mk = marks(it).map(function (m) { return '<span class="m4p-entry__mark' + (m[2] ? ' m4p-entry__mark--' + m[2] : '') + '">' + (m[0] ? ic(m[0]) + ' ' : '') + esc(m[1]) + '</span>'; }).join('');
        return '<li class="m4p-entry' + (it.active ? '' : ' is-hidden-item') + (errorsOf(it.key).length ? ' is-error' : '') + '" data-key="' + esc(it.key) + '" draggable="true"' + (on ? ' aria-current="true"' : '') + '>' +
          '<span class="m4p-entry__grip" aria-hidden="true">' + ic('grip-vertical') + '</span>' +
          '<button type="button" class="m4p-entry__pick" data-act="sel" data-key="' + esc(it.key) + '" aria-pressed="' + on + '" aria-keyshortcuts="Alt+ArrowLeft Alt+ArrowRight">' + (it.icon ? menuIc(it.icon) : '') +
          '<span class="m4p-entry__label">' + esc(lab(it)) + '</span>' + (mk ? '<span class="m4p-entry__marks">' + mk + '</span>' : '') + '</button></li>';
      }).join('') + '<li class="m4p-entry m4p-entry--add"><button type="button" class="m4p-entry__pick" data-act="add">' + ic('plus') + ' ' + esc(T.add) + '</button></li></ul>';
    }

    /* ---------- card ---------- */
    function visSum(it) {
      return (it.active ? devText(it) : T.mark_hidden) + (dateText(it) ? ', ' + dateText(it) : '') + (it.groups.length ? ', ' + tx('groups_count', { count: it.groups.length }) : '');
    }
    function visibility(it) {
      var o = fld(T.vis_on, function () {
        return '<div>' + chk(T.dev_desktop, 'data-dev="1"', it.devices & 1) + '</div><div>' + chk(T.dev_phone, 'data-dev="2"', it.devices & 2) + '</div>' +
          (it.devices === 0 ? '<p class="m4p-error">' + ic('circle-alert') + '<span>' + esc(T.dev_none_error) + '</span></p>' : '');
      }, { group: true, ch: isCh(it, 'devices'), hl: 'vis', path: 'devices', err: 'devices' });
      var part = (window.M4pMenuParts || {}).entryVisibility;
      o += part ? part(it, { esc: esc, ic: ic, tx: tx, T: T, D: D, fld: fld, chk: chk, isCh: isCh, dateRange: dateRange }) : proLocked(T.pro_entry_vis);
      o += fld(T.link, function () {
        return '<div>' + chk(T.blank, 'data-k="target_blank"', it.target_blank) + '</div><div>' + chk(T.nofollow, 'data-k="nofollow"', it.nofollow) + '</div>';
      }, { group: true, ch: isCh(it, 'target_blank') || isCh(it, 'nofollow') });
      return o;
    }
    /* A setting of the paid add-on: its name with the PRO mark and the link to the add-on, greyed out until it has a page. */
    function proLocked(label) {
      var more = D.proUrl ? '<a class="m4p-btn m4p-btn--sm" href="' + esc(D.proUrl) + '" target="_blank" rel="noopener noreferrer">' + esc(T.pro_more) + ' ' + ic('external-link') + '</a>'
        : '<span class="m4p-btn m4p-btn--sm m4p-prolink--soon" aria-disabled="true">' + esc(T.pro_more) + '<span class="m4p-probadge m4p-probadge--soon">' + esc(T.pro_soon) + '</span></span>';
      return '<div class="m4p-prolock"><p class="m4p-prolock__label">' + esc(label) + '<span class="m4p-probadge">' + esc(T.pro_badge) + '</span></p>' + more + '</div>';
    }
    function dateRange(it) {
      var bad = datesBad(it);
      var f = function (key, label) {
        return '<div class="m4p-daterange__field' + (isCh(it, key) ? ' is-changed' : '') + '"><label class="m4p-label" for="mm-' + key + '">' + esc(label) + '</label><input id="mm-' + key + '" class="m4p-input" type="date" data-date="' + key + '" value="' + esc(day(it[key])) + '"></div>';
      };
      var note = dateText(it) ? tx('dates_note', { range: dateText(it) }) : T.dates_none;
      return '<div class="m4p-daterange' + (bad ? ' is-error' : '') + '">' + f('date_from', T.date_from) + f('date_to', T.date_to) +
        (it.date_from || it.date_to ? '<button type="button" class="m4p-btn m4p-btn--text" data-act="dates-clear">' + esc(T.dates_clear) + '</button>' : '') +
        (bad ? '<p class="m4p-error">' + ic('circle-alert') + '<span>' + esc(T.date_order) + '</span></p>' : '<p class="m4p-daterange__note">' + esc(note) + '</p>') +
        errHtml(it.key, 'date_from') + (bad ? '' : errHtml(it.key, 'date_to')) + '</div>';
    }
    function seg(label, it) {
      var opts = BADGES.slice();
      if (opts.indexOf(it.badge_type) < 0) opts.push(it.badge_type);
      return fld(label, function () {
        return '<div class="m4p-seg" role="group" aria-label="' + esc(label) + '">' + opts.map(function (v) {
          var on = it.badge_type === v;
          return '<button type="button" class="m4p-btn m4p-btn--sm' + (on ? ' is-selected' : '') + '" aria-pressed="' + on + '" data-act="badge" data-v="' + esc(v) + '">' + esc(badgeName(v)) + '</button>';
        }).join('') + '</div>';
      }, { group: true, fx: 'badge', hl: 'badge', ch: isCh(it, 'badge_type'), path: 'badge_type', err: 'badge_type' });
    }
    function renderCard() {
      var el = $('[data-mm-card]', ed);
      var it = cur();
      S.uidStart = uid;
      if (S.adding || !it) {
        el.innerHTML = '<div class="m4p-card__head"><div class="m4p-card__heading"><h4 class="m4p-card__title">' + esc(S.adding ? T.add_title : T.strip_empty) + '</h4>' +
          (S.adding ? '<p class="m4p-card__desc">' + esc(T.add_desc) + '</p>' : '') + '</div></div>' +
          (S.adding ? '<div class="m4p-card__body">' + pickerHtml('new', null) + '<p class="m4p-mm__cancel"><button type="button" class="m4p-btn m4p-btn--sm" data-act="add-cancel">' + esc(T.cancel) + '</button></p></div>' : '');
        return;
      }
      var idx = S.items.indexOf(it);
      var target = fld(T.f_target, function (id) { return pickerHtml('entry', it).replace('class="m4p-picker__value"', 'id="' + id + '" class="m4p-picker__value"'); }, { fx: 'target', hl: 'target', ch: isCh(it, 'type') || isCh(it, 'id_object'), path: 'target', err: 'target' });
      if (it.type === 'link') target += mlf(T.f_url, 'url', it, { max: 500, hl: 'target' });
      el.innerHTML = '<div class="m4p-card__head m4p-mm__cardhead"><div><h4 class="m4p-card__title" data-card-title>' + esc(tx('entry_title', { name: lab(it) })) + '</h4></div><div class="m4p-mm__tools">' +
        '<button type="button" class="m4p-btn m4p-btn--sm" data-act="move" data-v="-1"' + (idx === 0 ? ' disabled' : '') + '>' + ic('arrow-left') + ' ' + esc(T.move_left) + '</button>' +
        '<button type="button" class="m4p-btn m4p-btn--sm" data-act="move" data-v="1"' + (idx === S.items.length - 1 ? ' disabled' : '') + '>' + esc(T.move_right) + ' ' + ic('arrow-right') + '</button>' +
        (S.confirmRemove ? '' : '<button type="button" class="m4p-btn m4p-btn--sm m4p-btn--danger" data-act="rm-ask">' + ic('trash-2') + ' ' + esc(T.remove) + '</button>') + '</div></div>' +
        (S.confirmRemove ? '<div class="m4p-card__body m4p-mm__confirm"><div class="m4p-confirm" role="alertdialog" aria-labelledby="mm-rm-t">' + ic('triangle-alert', 'm4p-icon--lg m4p-confirm__icon') +
          '<p class="m4p-confirm__text" id="mm-rm-t"><strong>' + esc(tx('remove_ask', { name: lab(it) })) + '</strong> ' + esc(T.remove_note) + '</p><div class="m4p-confirm__actions">' +
          '<button type="button" class="m4p-btn m4p-btn--sm" data-act="rm-cancel">' + esc(T.cancel) + '</button><button type="button" class="m4p-btn m4p-btn--sm m4p-btn--danger-solid" data-act="rm-ok">' + esc(T.remove_ok) + '</button></div></div></div>' : '') +
        '<div class="m4p-card__body"><div class="m4p-mm__entry"><div class="m4p-mm__form"><div class="m4p-mm__grid">' + target +
        mlf(T.f_name, 'label', it, { max: 128, fx: 'name', hl: 'name', placeholder: isObject(it.type) ? it.object_name : '' }) +
        mlf(T.f_sub, 'description', it, { max: 255, multi: true, fx: 'sub', hl: 'sub' }) +
        fld(T.f_icon, iconPick(it), { fx: 'icon', hl: 'icon', ch: isCh(it, 'icon'), path: 'icon', err: 'icon' }) +
        seg(T.f_badge, it) + (it.badge_type ? mlf(T.f_badge_text, 'badge_text', it, { max: 60, hl: 'badge', help: tx('badge_text_help', { name: badgeName(it.badge_type) }) }) : '') +
        sw(T.f_panel, 'has_panel', it, T.on_panel, T.off_panel, { fx: 'panel', hl: 'panel' }) +
        sw(T.f_active, 'active', it, T.on_active, T.off_active, { fx: 'active', hl: 'active' }) + '</div>' +
        '<details class="m4p-sheet__section m4p-mm__vis" data-sec="vis"' + (S.open.vis || hasVisError(it) ? ' open' : '') + '><summary class="m4p-sheet__summary"><span>' + esc(T.vis_title) + '</span><span class="m4p-sheet__sum" data-sum="vis">' + esc(visSum(it)) + '</span><span class="m4p-sheet__chev">' + ic('chevron-down') + '</span></summary>' +
        '<div class="m4p-mm__grid" data-hl="vis">' + visibility(it) + '</div></details></div>' +
        '<aside class="m4p-livepreview m4p-mm__preview" data-lp aria-label="' + esc(T.lp_aria) + '">' + previewHtml(it) + '</aside></div></div>';
      applyHl();
    }
    function hasVisError(it) { return errorsOf(it.key).some(function (e) { return ['devices', 'groups', 'date_from', 'date_to'].indexOf(e.field) > -1; }); }

    /* ---------- live preview ---------- */
    function previewHtml(it) {
      var i = S.items.indexOf(it), prev = S.items[i - 1], next = S.items[i + 1];
      var name = lab(it);
      var badge = it.badge_type ? '<span class="m4p-menubar__badge m4p-menubar__badge--' + esc(it.badge_type) + '" data-hl-t="badge">' + esc(text(it, 'badge_text') || badgeName(it.badge_type)) + '</span>' : '';
      var icon = it.icon ? '<span data-hl-t="icon">' + menuIc(it.icon) + '</span>' : '';
      var neigh = function (x) { return x ? '<span class="m4p-livepreview__item">' + esc(lab(x)) + '</span>' : ''; };
      var row = function (x) { return x ? '<div class="m4p-livepreview__row">' + (x.icon ? menuIc(x.icon) : '') + '<span class="m4p-livepreview__label">' + esc(lab(x)) + '</span></div>' : ''; };
      var off = it.active ? '' : ' is-off';
      var head;
      if (it.has_panel) {
        var sub = text(it, 'description') || ((it.type === 'category' && D.leads.category) || (it.type === 'product' && D.leads.product) ? T.lp_sub_catalogue : T.lp_sub_none);
        head = '<div class="m4p-livepreview__phead"><span class="m4p-livepreview__pname" data-hl-t="target"><span data-hl-t="name">' + esc(name) + '</span>' + ic('chevron-right') + '</span><p class="m4p-livepreview__psub" data-hl-t="sub">' + esc(sub) + '</p></div>';
      } else {
        head = '<p class="m4p-livepreview__plain" data-hl-t="panel target">' + esc(tx('lp_plain', { name: name })) + '</p>';
      }
      return '<h4 class="m4p-livepreview__title">' + esc(T.lp_title) + '</h4>' +
        '<div class="m4p-livepreview__part"><p class="m4p-livepreview__cap">' + esc(T.lp_bar) + '</p><div class="m4p-livepreview__box"><div class="m4p-livepreview__bar">' + neigh(prev) +
        '<span class="m4p-livepreview__item m4p-livepreview__item--cur' + off + (it.devices & 1 ? '' : ' is-ghost') + '" data-hl-t="active vis">' + icon + '<span data-hl-t="name">' + esc(name) + '</span>' + badge + (it.has_panel ? '<span data-hl-t="panel">' + ic('chevron-down') + '</span>' : '') + '</span>' + neigh(next) + '</div></div></div>' +
        '<div class="m4p-livepreview__part"><p class="m4p-livepreview__cap">' + esc(T.lp_panel) + '</p><div class="m4p-livepreview__box">' + head + '</div></div>' +
        '<div class="m4p-livepreview__part"><p class="m4p-livepreview__cap">' + esc(T.lp_phone) + '</p><div class="m4p-livepreview__box">' + row(prev) +
        '<div class="m4p-livepreview__row' + off + (it.devices & 2 ? '' : ' is-ghost') + '" data-hl-t="active vis">' + icon + '<span class="m4p-livepreview__label" data-hl-t="name">' + esc(name) + '</span>' + badge + (it.has_panel ? '<span data-hl-t="panel">' + ic('chevron-right') + '</span>' : '') + '</div>' + row(next) + '</div></div>' +
        '<p class="m4p-livepreview__note" data-lp-note>' + esc(lpNote(it)) + '</p>';
    }
    function lpNote(it) {
      if (S.hl.length || S.hlHover.length) return T.lp_hl;
      if (!it.active) return T.lp_hidden;
      if (it.devices === 1) return T.lp_no_phone;
      if (it.devices === 2) return T.lp_no_desktop;
      return T.lp_pick;
    }
    function applyHl() {
      var lp = $('[data-lp]', ed);
      if (!lp) return;
      var names = S.hlHover.length ? S.hlHover : S.hl;
      $$('.is-hl', lp).forEach(function (e) { e.classList.remove('is-hl'); });
      names.forEach(function (n) { $$('[data-hl-t~="' + n + '"]', lp).forEach(function (e) { e.classList.add('is-hl'); }); });
      var note = $('[data-lp-note]', lp);
      if (note && cur()) note.textContent = lpNote(cur());
    }

    /* ---------- panel builder (menu-panel.js) ---------- */
    var panel = window.M4pMenuPanel({
      D: D, T: T, S: S, host: $('[data-mm-builder]', ed), esc: esc, ic: ic, tx: tx, say: say, lab: lab,
      cur: function () { return S.adding ? null : cur(); },
      changed: function (strip) { if (strip) renderStrip(); updateMeta(); },
      onLang: function () { rerenderCard(); }
    });

    /* ---------- tiles, save bar ---------- */
    function setTile(key, value, suffix, note) {
      var v = $('[data-mm-tile="' + key + '"]', root), n = $('[data-mm-tile-note="' + key + '"]', root);
      v.textContent = value;
      if (suffix) { var s = document.createElement('small'); s.textContent = suffix; v.appendChild(document.createTextNode(' ')); v.appendChild(s); }
      n.textContent = note;
    }
    function updateMeta() {
      var all = S.items.length, act = S.items.filter(function (i) { return i.active; }).length;
      setTile('bar', String(act), tx('tile_of', { count: all }), all - act ? tx('tile_hidden', { count: all - act }) : T.tile_all_visible);
      var panels = S.items.filter(function (i) { return i.active && i.has_panel; });
      var own = panels.filter(function (i) { return !(i.panel && i.panel.id_template); }).length;
      setTile('panels', String(panels.length), '', own ? tx('panels_own', { count: own }) : T.panels_tpl);
      var desk = S.items.filter(function (i) { return i.devices === 1; }).length, ph = S.items.filter(function (i) { return i.devices === 2; }).length;
      var mix = [desk ? tx('dev_mix_desktop', { count: desk }) : '', ph ? tx('dev_mix_phone', { count: ph }) : ''].filter(Boolean).join(', ');
      setTile('devices', mix || T.dev_both, '', mix ? T.dev_rest : T.dev_all_note);
      var used = {};
      S.items.forEach(function (i) { if (i.panel && i.panel.id_template) used[i.panel.id_template] = true; });
      setTile('templates', String(S.tpls.length), '', tx('tpl_used', { count: Object.keys(used).length }));

      var n = changeCount();
      var badge = $('[data-mm-count]', root);
      badge.textContent = String(n); badge.hidden = !n;
      var bar = $('[data-mm-savebar]', root);
      $('.m4p-savebar__changed', bar).textContent = tx('changed', { count: n });
      if (!S.saving && !bar.classList.contains('is-saved')) bar.classList.toggle('is-visible', n > 0);
      S.dirty = n > 0;
      placeBar();
    }
    function placeBar() {
      var bar = $('[data-mm-savebar]', root), page = $('.m4p-page', root);
      var box = page.getBoundingClientRect();
      var shown = bar.classList.contains('is-visible') || bar.classList.contains('is-saving') || bar.classList.contains('is-saved');
      var left = 0, menu = document.querySelector('.nav-bar');
      if (menu && getComputedStyle(menu).position === 'fixed') {
        var right = menu.getBoundingClientRect().right;
        left = right > 0 && right <= box.left ? right : 0;
      }
      bar.style.setProperty('--m4p-savebar-left', left + 'px');
      bar.style.setProperty('--m4p-savebar-pad-left', (box.left - left) + 'px');
      bar.style.setProperty('--m4p-savebar-pad-right', (document.documentElement.clientWidth - box.right) + 'px');
      bar.style.setProperty('--m4p-savebar-space', shown ? bar.firstElementChild.offsetHeight + 'px' : '0px');
      root.style.setProperty('--m4p-mm-top', headerBottom() + 'px');
      root.style.setProperty('--m4p-mm-bottom', (shown ? bar.firstElementChild.offsetHeight : 0) + 'px');
    }
    /* The back office pins its top bar and the page title; sticky columns of the editor start below them. */
    function headerBottom() {
      var vw = document.documentElement.clientWidth, vh = window.innerHeight, bottom = 0;
      $$('#header_infos, .page-head, .header-toolbar, #header').forEach(function (el) {
        var pos = getComputedStyle(el).position, r = el.getBoundingClientRect();
        if ((pos === 'fixed' || pos === 'sticky') && r.height > 0 && r.height < vh / 2 && r.width > vw / 2 && r.top < vh / 3) bottom = Math.max(bottom, r.bottom);
      });
      return Math.round(bottom);
    }
    function markChanged() {
      var it = cur();
      if (!it) return;
      $$('[data-path]', ed).forEach(function (f) {
        var p = f.getAttribute('data-path');
        f.classList.toggle('is-changed', p === 'target' ? isCh(it, 'type') || isCh(it, 'id_object') : isCh(it, p));
      });
      $$('[data-date]', ed).forEach(function (input) { input.parentNode.classList.toggle('is-changed', isCh(it, input.getAttribute('data-date'))); });
    }
    function showAlert(message) {
      var box = $('[data-mm-alert]', ed);
      $('[data-mm-alert-text]', box).textContent = message || '';
      box.hidden = !message;
    }

    /* ---------- render, focus ---------- */
    function focusKey() {
      var a = document.activeElement;
      if (!a || !ed.contains(a)) return null;
      return { k: a.getAttribute('data-k'), ml: a.getAttribute('data-ml'), act: a.getAttribute('data-act'), v: a.getAttribute('data-v'), date: a.getAttribute('data-date'), dev: a.getAttribute('data-dev'), grp: a.getAttribute('data-grp'), scope: a.getAttribute('data-scope'), id: a.id && a.id.indexOf('mm-f') === 0 ? null : a.id };
    }
    function restore(f) {
      if (!f) return;
      var sel = f.ml ? '[data-ml="' + f.ml + '"]' : f.date ? '[data-date="' + f.date + '"]' : f.dev ? '[data-dev="' + f.dev + '"]' : f.grp ? '[data-grp="' + f.grp + '"]'
        : f.k ? '[data-k="' + f.k + '"]' : f.act ? '[data-act="' + f.act + '"]' + (f.v != null ? '[data-v="' + f.v + '"]' : '') + (f.scope ? '[data-scope="' + f.scope + '"]' : '') : (f.id ? '#' + f.id : null);
      var el = sel ? $(sel, ed) : null;
      if (el) el.focus({ preventScroll: true });
    }
    function renderAll(keep) {
      var f = keep ? focusKey() : null;
      renderStrip(); renderCard(); panel.render(); updateMeta(); restore(f);
    }
    function redrawEntry() {
      var it = cur();
      renderStrip();
      var lp = $('[data-lp]', ed);
      if (lp) { lp.innerHTML = previewHtml(it); applyHl(); }
      $$('[data-fx]', ed).forEach(function (e) { e.textContent = fxText(e.getAttribute('data-fx'), it); });
      var title = $('[data-card-title]', ed);
      if (title) title.textContent = tx('entry_title', { name: lab(it) });
      var sum = $('[data-sum="vis"]', ed);
      if (sum) sum.textContent = visSum(it);
      panel.sync(); updateMeta(); markChanged();
    }
    function rerenderCard() { var f = focusKey(); renderCard(); redrawEntry(); restore(f); }
    function clearErrors(key, field) {
      var before = S.errors.length;
      S.errors = S.errors.filter(function (e) { return !(e.entry === key && (field == null || e.field === field)); });
      return before !== S.errors.length;
    }

    /* ---------- actions ---------- */
    function select(key) {
      S.sel = key; S.adding = false; S.confirmRemove = false; S.icon = false; S.pk.entry = null;
      renderAll();
      say(tx('live_selected', { name: lab(cur()) }));
    }
    function moveBy(key, d) {
      var i = S.items.findIndex(function (x) { return x.key === key; }), j = i + d;
      if (i < 0 || j < 0 || j >= S.items.length) return;
      var it = S.items.splice(i, 1)[0];
      S.items.splice(j, 0, it);
      var f = focusKey();
      renderStrip(); renderCard(); panel.sync(); updateMeta();
      if (f && f.act === 'move') restore(f);
      else { var b = $('[data-act="sel"][data-key="' + key + '"]', ed); if (b) b.focus(); }
      say(tx('live_moved', { name: lab(it), position: j + 1, count: S.items.length }));
    }
    function emptyTexts() {
      var t = {};
      LANGS.forEach(function (l) { t[l.id] = { label: '', description: '', url: '', badge_text: '' }; });
      return t;
    }
    function starterId(code) {
      var found = S.tpls.filter(function (t) { return t.code === code && t.id > 0; })[0];
      return found ? found.id : 0;
    }
    function choose(scope, kind, id, name, custom) {
      if (scope === 'new') {
        var it = {
          id: 0, key: 'n' + (++S.seq), type: kind, id_object: id || 0, object_name: name || '', object_active: true, texts: emptyTexts(),
          icon: '', badge_type: '', has_panel: kind === 'category', active: true, devices: 3, date_from: '', date_to: '',
          target_blank: false, nofollow: false, groups: [], source: '', source_limit: 0, panel: { id_template: kind === 'category' ? starterId('category_featured') : 0, layout: null, overrides: null }
        };
        if (kind === 'link') it.texts[D.langDefault].url = custom;
        S.items.push(it);
        S.pk['new'] = null;
        select(it.key);
        say(tx('live_added', { name: lab(it) }));
        return;
      }
      var cu = cur();
      cu.type = kind; cu.id_object = id || 0; cu.object_name = name || '';
      if (kind === 'link') cu.texts[D.langDefault].url = custom;
      clearErrors(cu.key, 'target');
      if (kind === 'link') clearErrors(cu.key, 'url');
      pickState('entry').open = false;
      renderCard(); redrawEntry();
      var v = $('[data-act="pk-toggle"]', ed);
      if (v) v.focus();
    }
    function openPicker(scope) {
      var st = pickState(scope);
      st.open = true;
      if (isObject(st.kind) && !st.items) search(scope);
    }

    /* ---------- save ---------- */
    function save() {
      if (S.saving) return;
      var bar = $('[data-mm-savebar]', root);
      S.saving = true;
      bar.classList.remove('is-visible'); bar.classList.add('is-saving');
      var body = new FormData();
      body.append('ajax', '1'); body.append('action', 'saveMenu'); body.append('token', D.token);
      body.append('state', JSON.stringify({ entries: S.items, templates: S.tpls })); body.append('key', D.key);
      fetch(D.url, { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (json) { saved(json); })
        .catch(function () { saved({ ok: false, errors: [{ entry: '', field: '', lang: 0, message: T.save_error }] }); });
    }
    function saved(json) {
      var bar = $('[data-mm-savebar]', root);
      S.saving = false;
      bar.classList.remove('is-saving');
      if (!json || !json.ok) {
        S.errors = (json && json.errors) || [];
        var general = S.errors.filter(function (e) { return !e.entry; })[0];
        showAlert(general ? general.message : T.save_failed);
        var first = S.errors.filter(function (e) { return e.entry && byKey(e.entry); })[0];
        if (first) { S.sel = first.entry; S.adding = false; }
        renderAll();
        if (first && first.field === 'panel' && first.block) { panel.showError(first); return; }
        if (first) { var fld = $(first.field === 'panel' || first.field === 'template' ? '[data-mm-builder]' : '[data-path="' + (first.field === 'target' ? 'target' : (TEXTS.indexOf(first.field) > -1 ? 'texts.' + first.field : first.field)) + '"]', ed); if (fld) fld.scrollIntoView({ block: 'center' }); }
        return;
      }
      var selKey = S.sel;
      if (selKey && json.ids && json.ids[selKey]) selKey = 'e' + json.ids[selKey];
      D.key = json.key;
      S.items = clone(json.state.entries);
      S.init = clone(json.state.entries);
      S.tpls = clone(json.state.templates);
      S.initT = clone(json.state.templates);
      panel.addNames(json.names);
      panel.saved();
      S.errors = [];
      S.sel = byKey(selKey) ? selKey : (S.items[0] ? S.items[0].key : null);
      showAlert('');
      bar.classList.add('is-saved');
      renderAll(true);
      say(T.live_saved);
      window.setTimeout(function () { bar.classList.remove('is-saved'); updateMeta(); }, 1800);
    }

    /* ---------- events ---------- */
    root.addEventListener('click', function (e) {
      var mlBtn = e.target.closest('.m4p-ml__lang');
      $$('[data-mlwrap].is-open', root).forEach(function (m) { if (!mlBtn || m !== mlBtn.closest('.m4p-ml')) { m.classList.remove('is-open'); $('.m4p-ml__lang', m).setAttribute('aria-expanded', 'false'); } });
      if (mlBtn) {
        var m = mlBtn.closest('.m4p-ml'), open = !m.classList.contains('is-open');
        m.classList.toggle('is-open', open); mlBtn.setAttribute('aria-expanded', String(open));
        return;
      }
      var t = e.target.closest('[data-act]');
      if (!t || !ed.contains(t)) return;
      var act = t.getAttribute('data-act'), v = t.getAttribute('data-v'), it = cur();
      if (act === 'sel') select(t.getAttribute('data-key'));
      else if (act === 'add') { S.adding = true; S.pk['new'] = null; openPicker('new'); renderAll(); var q = $('[data-pk-q]', ed); if (q) q.focus(); }
      else if (act === 'add-cancel') { S.adding = false; renderAll(); }
      else if (act === 'move') moveBy(it.key, +v);
      else if (act === 'rm-ask') { S.confirmRemove = true; renderCard(); var c = $('[data-act="rm-cancel"]', ed); if (c) c.focus(); }
      else if (act === 'rm-cancel') { S.confirmRemove = false; renderCard(); var r = $('[data-act="rm-ask"]', ed); if (r) r.focus(); }
      else if (act === 'rm-ok') {
        var i = S.items.indexOf(it);
        S.items.splice(i, 1); S.confirmRemove = false; clearErrors(it.key);
        var n = S.items[Math.min(i, S.items.length - 1)];
        S.sel = n ? n.key : null;
        renderAll();
        say(tx('live_removed', { name: lab(it) }));
      } else if (act === 'lang') { S.lang = +v; rerenderCard(); panel.render(); }
      else if (act === 'badge') { it.badge_type = v; clearErrors(it.key, 'badge_type'); rerenderCard(); }
      else if (act === 'pk-toggle') { var st = pickState(t.getAttribute('data-scope')); if (st.open) st.open = false; else openPicker(t.getAttribute('data-scope')); rerenderCard(); }
      else if (act === 'pk-kind') {
        var sc = t.getAttribute('data-scope'), st2 = pickState(sc);
        st2.kind = v; st2.q = ''; st2.items = null; openPicker(sc);
        if (sc === 'new') renderCard(); else rerenderCard();
        restore({ act: 'pk-kind', v: v, scope: sc });
      } else if (act === 'pk-choose') choose(t.getAttribute('data-scope'), pickState(t.getAttribute('data-scope')).kind, +t.getAttribute('data-id'), t.getAttribute('data-name'));
      else if (act === 'pk-use') choose(t.getAttribute('data-scope'), pickState(t.getAttribute('data-scope')).kind, 0, '');
      else if (act === 'pk-custom') {
        var input = $('[data-pk-custom]', t.closest('[data-picker]'));
        if (!input.value.trim()) { input.focus(); return; }
        choose(t.getAttribute('data-scope'), 'link', 0, '', input.value.trim());
      } else if (act === 'icon-toggle') { S.icon = !S.icon; rerenderCard(); if (S.icon) { var fi = $('[data-iconfilter]', ed); if (fi) fi.focus(); } }
      else if (act === 'icon-set') { it.icon = v; S.icon = false; clearErrors(it.key, 'icon'); renderCard(); redrawEntry(); var ib = $('[data-act="icon-toggle"]', ed); if (ib) ib.focus(); }
      else if (act === 'dates-clear') { it.date_from = ''; it.date_to = ''; clearErrors(it.key, 'date_from'); clearErrors(it.key, 'date_to'); rerenderCard(); }
    });

    root.addEventListener('input', function (e) {
      var t = e.target, it = cur();
      if (t.hasAttribute('data-ml') && it) {
        var field = t.getAttribute('data-ml');
        it.texts[S.lang][field] = t.value;
        var box = t.closest('[data-mlwrap]');
        if (box) {
          var empty = LANGS.filter(function (l) { return !(it.texts[l.id] || {})[field]; }).length, b = $('.m4p-ml__empty', box);
          b.textContent = empty; b.hidden = !empty;
        }
        if (clearErrors(it.key, field) || (field === 'url' && clearErrors(it.key, 'target'))) {
          var f = t.closest('[data-field]');
          $$('.m4p-error', f).forEach(function (x) { x.remove(); });
        }
        redrawEntry();
        return;
      }
      if (t.hasAttribute('data-pk-q')) {
        var scope = t.getAttribute('data-scope'), st = pickState(scope);
        st.q = t.value;
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(function () { search(scope); }, 200);
        return;
      }
      if (t.hasAttribute('data-pk-custom')) { pickState(t.closest('[data-picker]').getAttribute('data-picker')).custom = t.value; return; }
      if (t.hasAttribute('data-iconfilter')) {
        var q = t.value.trim().toLowerCase(), shown = 0, panel = t.closest('.m4p-iconpick__panel');
        $$('.m4p-iconpick__grid > li[data-q]', panel).forEach(function (li) { var on = !q || li.getAttribute('data-q').indexOf(q) > -1; li.hidden = !on; if (on) shown++; });
        $('.m4p-iconpick__empty', panel).hidden = shown > 0;
      }
    });

    root.addEventListener('change', function (e) {
      var t = e.target, it = cur();
      if (!it || !ed.contains(t)) return;
      if (t.hasAttribute('data-dev')) { it.devices = it.devices ^ (+t.getAttribute('data-dev')); clearErrors(it.key, 'devices'); rerenderCard(); return; }
      if (t.hasAttribute('data-grp')) {
        var g = +t.getAttribute('data-grp'), i = it.groups.indexOf(g);
        if (i > -1) it.groups.splice(i, 1); else it.groups.push(g);
        clearErrors(it.key, 'groups'); rerenderCard(); return;
      }
      if (t.hasAttribute('data-date')) {
        var key = t.getAttribute('data-date'), was = it[key];
        if (day(was) !== t.value) it[key] = t.value;
        clearErrors(it.key, 'date_from'); clearErrors(it.key, 'date_to');
        rerenderCard(); return;
      }
      if (t.hasAttribute('data-k')) {
        var k = t.getAttribute('data-k');
        it[k] = t.checked;
        if (k === 'has_panel' || k === 'active') rerenderCard(); else redrawEntry();
      }
    });

    root.addEventListener('toggle', function (e) {
      if (e.target.matches && e.target.matches('details[data-sec]')) S.open[e.target.getAttribute('data-sec')] = e.target.open;
    }, true);

    function hlOf(el) { var f = el && el.closest && el.closest('[data-hl]'); return f ? f.getAttribute('data-hl').split(' ') : null; }
    ed.addEventListener('focusin', function (e) { S.hl = hlOf(e.target) || []; applyHl(); });
    ed.addEventListener('focusout', function (e) { if (!e.relatedTarget || !hlOf(e.relatedTarget)) { S.hl = []; applyHl(); } });
    ed.addEventListener('pointerover', function (e) { var n = hlOf(e.target); if (n) { S.hlHover = n; applyHl(); } });
    ed.addEventListener('pointerout', function (e) { if (S.hlHover.length && !hlOf(e.relatedTarget)) { S.hlHover = []; applyHl(); } });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        $$('[data-mlwrap].is-open', root).forEach(function (m) { m.classList.remove('is-open'); $('.m4p-ml__lang', m).setAttribute('aria-expanded', 'false'); });
        if (S.icon) { S.icon = false; rerenderCard(); restore({ act: 'icon-toggle' }); }
        return;
      }
      var en = e.target.closest && e.target.closest('[data-act="sel"]');
      if (en && e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) {
        e.preventDefault();
        moveBy(en.getAttribute('data-key'), e.key === 'ArrowLeft' ? -1 : 1);
      }
    });

    function clearDrop() { $$('.is-drop-before, .is-drop-after', ed).forEach(function (n) { n.classList.remove('is-drop-before', 'is-drop-after'); }); }
    ed.addEventListener('dragstart', function (e) {
      var li = e.target.closest && e.target.closest('li.m4p-entry[data-key]');
      if (!li) return;
      S.drag = li.getAttribute('data-key');
      e.dataTransfer.effectAllowed = 'move';
      e.dataTransfer.setData('text/plain', S.drag);
      li.classList.add('is-dragging');
    });
    ed.addEventListener('dragover', function (e) {
      if (!S.drag) return;
      var li = e.target.closest && e.target.closest('li.m4p-entry[data-key]');
      if (!li) return;
      e.preventDefault();
      var r = li.getBoundingClientRect();
      var before = li.closest('.m4p-entrystrip').getBoundingClientRect().width - r.width < 4 ? e.clientY < r.top + r.height / 2 : e.clientX < r.left + r.width / 2;
      clearDrop();
      li.classList.add(before ? 'is-drop-before' : 'is-drop-after');
    });
    ed.addEventListener('drop', function (e) {
      if (!S.drag) return;
      e.preventDefault();
      var li = $('.is-drop-before, .is-drop-after', ed), key = S.drag;
      S.drag = null;
      if (!li) { renderStrip(); return; }
      var target = li.getAttribute('data-key'), after = li.classList.contains('is-drop-after');
      var from = S.items.findIndex(function (x) { return x.key === key; });
      var it = S.items.splice(from, 1)[0];
      var to = S.items.findIndex(function (x) { return x.key === target; }) + (after ? 1 : 0);
      S.items.splice(to, 0, it);
      renderStrip(); renderCard(); panel.sync(); updateMeta();
      say(tx('live_moved', { name: lab(it), position: to + 1, count: S.items.length }));
    });
    ed.addEventListener('dragend', function () { S.drag = null; clearDrop(); $$('.is-dragging', ed).forEach(function (n) { n.classList.remove('is-dragging'); }); });

    var actions = $('[data-mm-actions]', root), original = actions.innerHTML;
    actions.addEventListener('click', function (e) {
      var t = e.target.closest('button');
      if (!t) return;
      if (t.hasAttribute('data-mm-save')) { save(); return; }
      if (t.hasAttribute('data-mm-discard')) {
        actions.innerHTML = '<span class="m4p-savebar__ask">' + esc(T.discard_ask) + '</span><button type="button" class="m4p-btn" data-mm-back>' + esc(T.back) + '</button><button type="button" class="m4p-btn m4p-btn--danger-solid" data-mm-discard-yes>' + esc(T.discard_yes) + '</button>';
        $('[data-mm-back]', actions).focus();
        return;
      }
      if (t.hasAttribute('data-mm-back')) { actions.innerHTML = original; $('[data-mm-discard]', actions).focus(); return; }
      if (t.hasAttribute('data-mm-discard-yes')) {
        actions.innerHTML = original;
        S.items = clone(S.init); S.tpls = clone(S.initT); S.errors = []; S.adding = false; S.confirmRemove = false; showAlert('');
        if (!byKey(S.sel)) S.sel = S.items[0] ? S.items[0].key : null;
        panel.reset();
        renderAll();
        say(T.live_discarded);
      }
    });

    window.addEventListener('beforeunload', function (e) {
      if (!S.dirty || S.saving) return undefined;
      e.preventDefault();
      e.returnValue = '';
      return '';
    });
    window.addEventListener('resize', placeBar);
    if (window.ResizeObserver) {
      var ro = new ResizeObserver(placeBar);
      ro.observe($('.m4p-page', root));
      $$('#header_infos, .page-head, .header-toolbar').forEach(function (el) { ro.observe(el); });
    }

    renderAll();
  }

  function start() { $$('.m4p-mm[data-mm-data]').forEach(boot); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
