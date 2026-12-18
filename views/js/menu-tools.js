/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

(function () {
  'use strict';

  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function esc(s) { return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function ic(slug) { return '<svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-' + slug + '"/></svg>'; }

  function bootTabs(root) {
    var menuPanel = $('#m4p-megamenu-panel-menu', root);
    var menuBar = $('[data-mm-savebar]', root);
    function sync() {
      if (menuBar && menuPanel) menuBar.hidden = menuPanel.hidden;
    }
    root.addEventListener('m4p:tab-shown', sync);
    root.addEventListener('click', function (e) {
      var link = e.target.closest('[data-mm-tab-link]');
      if (!link) return;
      var tab = document.getElementById(link.getAttribute('data-mm-tab-link'));
      if (!tab) return;
      e.preventDefault();
      tab.click();
      tab.focus();
    });
    sync();
  }

  function bootTools(root, panel) {
    var D = JSON.parse(panel.getAttribute('data-mm-tools'));
    var T = D.text;
    var S = { key: '', file: null, busy: false };

    function tx(key, map) {
      var s = T[key] || key;
      Object.keys(map || {}).forEach(function (k) { s = s.split('%' + k + '%').join(map[k]); });
      return s;
    }

    function post(action, fields) {
      var body = new FormData();
      body.append('ajax', '1');
      body.append('action', action);
      body.append('token', D.token);
      Object.keys(fields || {}).forEach(function (k) {
        [].concat(fields[k]).forEach(function (v) { body.append(k, v); });
      });
      return fetch(D.url, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .catch(function () { return { ok: false, message: T.request_error }; });
    }

    function message(box, text, tone) {
      box.innerHTML = text
        ? '<div class="m4p-alert' + (tone ? ' m4p-alert--' + tone : '') + '" role="' + (tone === 'danger' ? 'alert' : 'status') + '">'
          + ic(tone === 'success' ? 'circle-check' : tone === 'danger' ? 'circle-alert' : tone === 'warning' ? 'triangle-alert' : 'info').replace('m4p-icon"', 'm4p-icon m4p-icon--lg m4p-alert__icon"')
          + '<div class="m4p-alert__body"><p class="m4p-alert__text">' + esc(text) + '</p></div></div>'
        : '';
    }

    function sections(list) {
      return (list || []).map(function (sec) {
        var tone = sec.tone === 'info' ? '' : ' m4p-alert--' + sec.tone;
        return '<div class="m4p-alert m4p-mmt__section' + tone + '">'
          + '<div class="m4p-alert__body">'
          + (sec.title ? '<strong class="m4p-alert__title">' + esc(sec.title) + '</strong>' : '')
          + '<ul class="m4p-mmt__items">' + sec.items.map(function (item) { return '<li>' + esc(item) + '</li>'; }).join('') + '</ul>'
          + '</div></div>';
      }).join('');
    }

    /* A confirmation in place of the buttons of a host; resolves with true on the confirm button. */
    function confirmIn(host, text, yes) {
      return new Promise(function (resolve) {
        var kids = $$(':scope > *', host).filter(function (el) { return !el.classList.contains('m4p-confirm'); });
        var box = document.createElement('div');
        box.className = 'm4p-confirm';
        box.setAttribute('role', 'group');
        box.innerHTML = '<span class="m4p-confirm__icon">' + ic('triangle-alert') + '</span><p class="m4p-confirm__text">' + esc(text) + '</p>'
          + '<div class="m4p-confirm__actions"><button type="button" class="m4p-btn" data-no>' + esc(T.back) + '</button>'
          + '<button type="button" class="m4p-btn m4p-btn--danger-solid" data-yes>' + esc(yes) + '</button></div>';
        kids.forEach(function (el) { el.hidden = true; });
        host.appendChild(box);
        $('[data-no]', box).focus();
        box.addEventListener('click', function (e) {
          var b = e.target.closest('button');
          if (!b) return;
          box.remove();
          kids.forEach(function (el) { el.hidden = false; });
          resolve(b.hasAttribute('data-yes'));
        });
      });
    }

    function busy(button, on) {
      if (!button) return;
      button.disabled = on;
      button.setAttribute('aria-busy', on ? 'true' : 'false');
    }

    /* ---------- lists ---------- */
    var renderers = [];
    function render(json) {
      if (json.key) S.key = json.key;
      if (json.status) renderStatus(json.status);
      renderLatest(json.latest);
      renderers.forEach(function (fn) { fn(json); });
    }

    function load() {
      return post('toolsState').then(function (json) {
        if (!json.ok) {
          message($('[data-mm-moving-msg]', panel), json.message || T.load_error, 'danger');
          return;
        }
        render(json);
      });
    }

    var latestCard = $('[data-mm-latest]', panel);
    function renderLatest(latest) {
      if (!latestCard || latest === undefined) return;
      var button = $('[data-mm-latest-restore]', latestCard);
      $('[data-mm-latest-text]', latestCard).textContent = latest ? tx('latest', { date: latest.date, reason: latest.reason, entries: latest.entries }) : T.backups_empty;
      button.setAttribute('data-name', latest ? latest.name : '');
      button.disabled = !latest || !D.canDelete;
    }

    function renderStatus(status) {
      $('[data-mm-status]', panel).innerHTML = status.rows.map(function (row) {
        return '<div class="m4p-mmt__statusrow"><dt>' + esc(row.label) + '</dt><dd>'
          + (row.tone ? '<span class="m4p-status m4p-status--' + esc(row.tone) + '">' + esc(row.value) + '</span>' : esc(row.value)) + '</dd></div>';
      }).join('');
      message($('[data-mm-status-warning]', panel), status.warning, 'warning');
      var can = { mainmenu: status.can_mainmenu, migrate: status.can_migrate, unhook: status.can_unhook, rehook: status.can_rehook, repair: true };
      $$('[data-mm-task]', panel).forEach(function (b) { b.disabled = !D.canEdit || !can[b.getAttribute('data-mm-task')]; });
    }

    /* ---------- newest backup ---------- */
    if (latestCard) {
      var latestMsg = $('[data-mm-latest-msg]', latestCard);
      latestCard.addEventListener('click', function (e) {
        var button = e.target.closest('[data-mm-latest-restore]');
        if (!button || S.busy) return;
        confirmIn(button.parentNode, T.ask_restore_latest, T.yes_restore).then(function (yes) {
          if (!yes) return;
          S.busy = true;
          busy(button, true);
          post('backupRestoreLatest', { name: button.getAttribute('data-name'), key: S.key }).then(function (json) {
            S.busy = false;
            busy(button, false);
            message(latestMsg, json.message || T.request_error, json.ok ? 'success' : 'danger');
            if (json.sections && json.sections.length) latestMsg.insertAdjacentHTML('beforeend', sections(json.sections));
            if (json.ok && json.replaced) S.replaced = true;
            render(json);
          });
        });
      });
    }

    /* ---------- moving and repair ---------- */
    var movingCard = $('[data-mm-moving]', panel);
    var movingMsg = $('[data-mm-moving-msg]', movingCard);
    movingCard.addEventListener('click', function (e) {
      var button = e.target.closest('[data-mm-task]');
      if (!button || S.busy) return;
      var task = button.getAttribute('data-mm-task');
      var ask = button.getAttribute('data-mm-ask');
      var go = function () {
        S.busy = true;
        busy(button, true);
        post('menuAction', { task: task, key: S.key }).then(function (json) {
          S.busy = false;
          busy(button, false);
          message(movingMsg, json.message || T.request_error, json.ok ? 'success' : 'danger');
          if (json.sections && json.sections.length) movingMsg.insertAdjacentHTML('beforeend', sections(json.sections));
          if (json.ok && json.replaced) S.replaced = true;
          render(json);
        });
      };
      if (!ask) { go(); return; }
      confirmIn(button.parentNode, T[ask], T[button.getAttribute('data-mm-yes')]).then(function (yes) { if (yes) go(); });
    });

    var api = {
      root: root, panel: panel, D: D, T: T, S: S, $: $, $$: $$, esc: esc, ic: ic, tx: tx, post: post, message: message,
      sections: sections, confirmIn: confirmIn, busy: busy, load: load, render: render,
      onRender: function (fn) { renderers.push(fn); }
    };
    (window.M4pMenuTools || []).forEach(function (boot) { boot(api); });

    function shown() {
      if (S.replaced && $('#m4p-megamenu-panel-menu', root) && !$('#m4p-megamenu-panel-menu', root).hidden) { window.setTimeout(function () { window.location.reload(); }, 0); return; }
      if (!panel.hidden) load();
    }
    root.addEventListener('m4p:tab-shown', shown);
    shown();
  }

  function start() {
    $$('.m4p-mm[data-m4p-page]').forEach(function (root) {
      bootTabs(root);
      var panel = $('[data-mm-tools]', root);
      if (panel) bootTools(root, panel);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
