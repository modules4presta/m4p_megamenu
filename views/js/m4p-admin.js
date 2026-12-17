/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

/*!
 * m4p-admin-kit 1.5.1
 * Behaviour of the Modules4Presta back office pages: task tabs, language picker of multilingual fields,
 * changed-field tracking with the save bar, checkbox lists, the position editor, the unsaved-changes warning,
 * modals, dropdown menus, sortable rows, instant switches and deletions, and file pickers.
 * Source: guidelines/m4p-admin-kit (copy into a module with sync.sh, do not edit the copy).
 */
(function () {
  'use strict';

  // Not an element id, so the browser does not scroll to the tab and alerts above it stay in view.
  var HASH_PREFIX = 'tab=';

  function all(selector, root) {
    return Array.prototype.slice.call((root || document).querySelectorAll(selector));
  }

  function text(root, key, values) {
    var value = root.getAttribute('data-i18n-' + key) || '';
    Object.keys(values || {}).forEach(function (name) {
      value = value.split('%' + name + '%').join(String(values[name]));
    });
    return value;
  }

  function tracked(form) {
    return all('input, select, textarea', form).filter(function (el) {
      return el.name && el.type !== 'hidden' && el.type !== 'submit' && el.type !== 'button' && !el.disabled;
    });
  }

  function currentValue(el) {
    if (el.type === 'checkbox' || el.type === 'radio') {
      return el.checked;
    }
    if (el.multiple) {
      return all('option', el).filter(function (o) { return o.selected; }).map(function (o) { return o.value; }).join('\n');
    }
    return el.value;
  }

  function restore(el) {
    if (el.type === 'checkbox' || el.type === 'radio') {
      el.checked = el.m4pInitial;
    } else if (el.multiple) {
      var values = el.m4pInitial.split('\n');
      all('option', el).forEach(function (o) { o.selected = values.indexOf(o.value) >= 0; });
    } else {
      el.value = el.m4pInitial;
    }
  }

  function isChanged(el) {
    return currentValue(el) !== el.m4pInitial;
  }

  function initTabs(root) {
    var tablist = root.querySelector('[role="tablist"]');
    if (!tablist) {
      return function () { return ''; };
    }
    var tabs = all('[role="tab"]', tablist);
    var active = tabs[0];

    function select(tab, focus) {
      tabs.forEach(function (other) {
        var selected = other === tab;
        other.setAttribute('aria-selected', String(selected));
        other.tabIndex = selected ? 0 : -1;
        var panel = document.getElementById(other.getAttribute('aria-controls'));
        if (panel) {
          panel.hidden = !selected;
        }
      });
      active = tab;
      root.dispatchEvent(new CustomEvent('m4p:tab-shown'));
      if (focus) {
        tab.focus();
      }
      if (window.history && window.history.replaceState) {
        window.history.replaceState(null, '', '#' + HASH_PREFIX + tab.id);
      }
    }

    tabs.forEach(function (tab, index) {
      tab.addEventListener('click', function () { select(tab); });
      tab.addEventListener('keydown', function (event) {
        var next = null;
        if (event.key === 'ArrowRight') { next = tabs[(index + 1) % tabs.length]; }
        if (event.key === 'ArrowLeft') { next = tabs[(index + tabs.length - 1) % tabs.length]; }
        if (event.key === 'Home') { next = tabs[0]; }
        if (event.key === 'End') { next = tabs[tabs.length - 1]; }
        if (next) {
          event.preventDefault();
          select(next, true);
        }
      });
    });

    var hash = window.location.hash.slice(1);
    var fromHash = hash.indexOf(HASH_PREFIX) === 0 ? document.getElementById(hash.slice(HASH_PREFIX.length)) : null;
    if (fromHash && tabs.indexOf(fromHash) >= 0) {
      select(fromHash);
    }

    return function () { return active.id; };
  }

  function initLanguages(root, onChange) {
    var fields = all('[data-m4p-ml]', root);
    if (!fields.length) {
      return function () {};
    }
    var current = root.getAttribute('data-m4p-lang') || '';

    function sync() {
      fields.forEach(function (field) {
        var inputs = all('[data-m4p-lang]', field).filter(function (el) { return !el.classList.contains('m4p-ml__opt'); });
        var empty = 0;
        var filled = {};
        inputs.forEach(function (input) {
          var lang = input.getAttribute('data-m4p-lang');
          var on = lang === current;
          input.hidden = !on;
          filled[lang] = input.value.trim() !== '';
          if (!filled[lang]) {
            empty += 1;
          }
          if (on) {
            var label = field.parentNode.querySelector('label[data-m4p-ml-label]');
            if (label) {
              label.htmlFor = input.id;
            }
          }
        });
        all('.m4p-ml__opt', field).forEach(function (option) {
          var lang = option.getAttribute('data-m4p-lang');
          option.setAttribute('aria-current', String(lang === current));
          if (lang === current) {
            field.querySelector('[data-m4p-ml-iso]').textContent = option.getAttribute('data-iso');
          }
          var status = option.querySelector('.m4p-status');
          status.textContent = filled[lang] ? text(root, 'filled') : text(root, 'empty');
          status.className = 'm4p-status ' + (filled[lang] ? 'm4p-status--success' : 'm4p-status--warning');
        });
        var badge = field.querySelector('.m4p-ml__empty');
        badge.textContent = String(empty);
        badge.hidden = !empty;
        field.querySelector('[data-m4p-ml-sr]').textContent = empty ? text(root, 'empty-languages', { count: empty }) : '';
      });
    }

    function close() {
      fields.forEach(function (field) {
        field.classList.remove('is-open');
        field.querySelector('.m4p-ml__lang').setAttribute('aria-expanded', 'false');
      });
    }

    fields.forEach(function (field) {
      var toggle = field.querySelector('.m4p-ml__lang');
      toggle.addEventListener('click', function (event) {
        event.stopPropagation();
        var open = !field.classList.contains('is-open');
        close();
        field.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
          field.querySelector('.m4p-ml__opt[aria-current="true"]').focus();
        }
      });
      all('.m4p-ml__opt', field).forEach(function (option) {
        option.addEventListener('click', function () {
          current = option.getAttribute('data-m4p-lang');
          root.setAttribute('data-m4p-lang', current);
          close();
          sync();
          toggle.focus();
          onChange();
        });
      });
      all('textarea, input', field).forEach(function (input) {
        input.addEventListener('input', sync);
      });
    });

    document.addEventListener('click', close);
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        close();
      }
    });
    sync();

    return sync;
  }

  function initChecklists(root, onChange) {
    var lists = all('[data-m4p-checklist]', root);

    function sync() {
      lists.forEach(function (list) {
        var selectAll = list.querySelector('[data-m4p-checklist-all]');
        var boxes = all('.m4p-checklist__items input[type="checkbox"]', list);
        var checked = boxes.filter(function (box) { return box.checked; }).length;
        selectAll.checked = checked === boxes.length;
        selectAll.indeterminate = checked > 0 && checked < boxes.length;
        list.querySelector('[data-m4p-checklist-count]').textContent = text(root, 'selected', { checked: checked, total: boxes.length });
      });
    }

    lists.forEach(function (list) {
      var selectAll = list.querySelector('[data-m4p-checklist-all]');
      var boxes = all('.m4p-checklist__items input[type="checkbox"]', list);
      selectAll.addEventListener('change', function () {
        boxes.forEach(function (box) { box.checked = selectAll.checked; });
        sync();
        onChange();
      });
      boxes.forEach(function (box) { box.addEventListener('change', sync); });
    });
    sync();

    return sync;
  }

  // Fields that add or remove rows (data-m4p-dynamic) count as changed when their list of rows differs from the
  // first one, and Discard puts their first markup back.
  function rowIds(field) {
    return all('[data-m4p-row]', field).map(function (row) { return row.getAttribute('data-m4p-row'); }).join('|');
  }

  function initPositions(root, onChange) {
    var editors = all('[data-m4p-pos]', root);
    var created = 0;
    var CORNERS = ['top-left', 'top-right', 'bottom-left', 'bottom-right'];

    function number(input) {
      var value = parseInt(input.value, 10);
      var max = parseInt(input.getAttribute('max'), 10);
      if (isNaN(value) || value < 0) {
        return 0;
      }
      return isNaN(max) ? value : Math.min(value, max);
    }

    function sizes(panel, name) {
      return (panel.getAttribute(name) || '0x0').split('x').map(function (part) { return parseInt(part, 10) || 0; });
    }

    // The frame keeps the proportions of the screen width; the target sits at its offsets, scaled like the frame.
    function layout(panel) {
      if (panel.hidden) {
        return;
      }
      var editor = panel.closest('[data-m4p-pos]');
      var stage = panel.querySelector('[data-m4p-pos-stage]');
      var frame = panel.querySelector('[data-m4p-pos-frame]');
      var screen = panel.querySelector('[data-m4p-pos-screen]');
      var target = panel.querySelector('[data-m4p-pos-target]');
      var viewport = sizes(panel, 'data-viewport');
      var box = sizes(panel, 'data-target');
      var maxHeight = parseInt(editor.getAttribute('data-max-height'), 10) || 320;
      var narrow = window.matchMedia('(max-width: 640px)').matches;
      var side = panel.querySelector('.m4p-pos__side--left');
      var gap = parseFloat(window.getComputedStyle(stage).columnGap) || 12;
      var bezel = frame.offsetWidth - frame.clientWidth + parseFloat(window.getComputedStyle(frame).paddingLeft) * 2 + 2;
      var room = stage.clientWidth - bezel - (narrow ? 0 : 2 * (side.offsetWidth + gap));
      var scale = Math.min(Math.max(room, 120) / viewport[0], maxHeight / viewport[1], 1);
      screen.style.width = Math.round(viewport[0] * scale) + 'px';
      screen.style.height = Math.round(viewport[1] * scale) + 'px';
      target.style.width = Math.max(12, Math.round(box[0] * scale)) + 'px';
      target.style.height = Math.max(12, Math.round(box[1] * scale)) + 'px';
      all('[data-m4p-pos-side]', panel).forEach(function (input) {
        target.style[input.getAttribute('data-m4p-pos-side')] = input.disabled ? 'auto' : Math.round(number(input) * scale) + 'px';
      });
    }

    function setCorner(panel, corner) {
      if (CORNERS.indexOf(corner) < 0) {
        return;
      }
      var parts = corner.split('-');
      var inputs = all('[data-m4p-pos-side]', panel);
      var kept = {};
      inputs.forEach(function (input) {
        var axis = /top|bottom/.test(input.getAttribute('data-m4p-pos-side')) ? 'y' : 'x';
        if (!input.disabled) {
          kept[axis] = input.value;
        }
      });
      inputs.forEach(function (input) {
        var name = input.getAttribute('data-m4p-pos-side');
        var active = name === parts[0] || name === parts[1];
        if (active && input.disabled) {
          input.disabled = false;
          input.value = kept[/top|bottom/.test(name) ? 'y' : 'x'] || '0';
        } else if (!active && !input.disabled) {
          input.disabled = true;
          input.value = '';
        }
      });
      panel.querySelector('[data-m4p-pos-corner]').value = corner;
      panel.querySelector('[data-m4p-pos-frame]').setAttribute('data-corner', corner);
      all('[data-m4p-pos-pick]', panel).forEach(function (pick) {
        pick.setAttribute('aria-pressed', String(pick.getAttribute('data-m4p-pos-pick') === corner));
      });
      layout(panel);
    }

    function tabOf(editor, index) {
      return all('[data-m4p-pos-tab]', editor).filter(function (tab) { return tab.getAttribute('data-m4p-pos-tab') === index; })[0];
    }

    function select(editor, index) {
      all('[data-m4p-pos-tab]', editor).forEach(function (tab) {
        var on = tab.getAttribute('data-m4p-pos-tab') === index;
        tab.classList.toggle('is-selected', on);
        tab.setAttribute('aria-pressed', String(on));
      });
      all('[data-m4p-pos-panel]', editor).forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-m4p-pos-panel') !== index;
        layout(panel);
      });
    }

    function updateAdd(editor) {
      var add = editor.querySelector('[data-m4p-pos-add]');
      var max = parseInt(editor.getAttribute('data-max-rows'), 10) || 0;
      if (add) {
        add.disabled = max > 0 && all('[data-m4p-pos-panel]', editor).length >= max;
      }
    }

    function fromTemplate(editor, name, index) {
      var holder = document.createElement('div');
      holder.innerHTML = editor.querySelector('[data-m4p-pos-template-' + name + ']').innerHTML.split('__ROW__').join(index);
      return holder.firstElementChild;
    }

    function add(editor) {
      created += 1;
      var index = 'n' + created;
      editor.querySelector('[data-m4p-pos-tabs]').appendChild(fromTemplate(editor, 'tab', index));
      var end = editor.querySelector('[data-m4p-pos-end]');
      end.parentNode.insertBefore(fromTemplate(editor, 'panel', index), end);
      select(editor, index);
      updateAdd(editor);
      var name = editor.querySelector('[data-m4p-pos-panel="' + index + '"] [data-m4p-pos-label]');
      if (name) {
        name.focus();
        name.select();
      }
    }

    function remove(editor, panel) {
      var index = panel.getAttribute('data-m4p-pos-panel');
      var tab = tabOf(editor, index);
      if (tab) {
        tab.remove();
      }
      panel.remove();
      var first = editor.querySelector('[data-m4p-pos-tab]');
      if (first) {
        select(editor, first.getAttribute('data-m4p-pos-tab'));
        first.focus();
      }
      updateAdd(editor);
    }

    editors.forEach(function (editor) {
      editor.addEventListener('click', function (event) {
        var tab = event.target.closest('[data-m4p-pos-tab]');
        var pick = event.target.closest('[data-m4p-pos-pick]');
        var removeButton = event.target.closest('[data-m4p-pos-remove]');
        if (tab) {
          select(editor, tab.getAttribute('data-m4p-pos-tab'));
        } else if (pick) {
          setCorner(pick.closest('[data-m4p-pos-panel]'), pick.getAttribute('data-m4p-pos-pick'));
          onChange();
        } else if (event.target.closest('[data-m4p-pos-add]')) {
          add(editor);
          onChange();
        } else if (removeButton) {
          remove(editor, removeButton.closest('[data-m4p-pos-panel]'));
          onChange();
        }
      });
      editor.addEventListener('input', function (event) {
        var panel = event.target.closest('[data-m4p-pos-panel]');
        if (!panel) {
          return;
        }
        if (event.target.hasAttribute('data-m4p-pos-label')) {
          var tab = tabOf(editor, panel.getAttribute('data-m4p-pos-panel'));
          tab.querySelector('[data-m4p-pos-tab-label]').textContent = event.target.value.trim() || '–';
        }
        layout(panel);
      });
      editor.addEventListener('change', function (event) {
        var panel = event.target.closest('[data-m4p-pos-panel]');
        if (!panel) {
          return;
        }
        if (event.target.hasAttribute('data-m4p-pos-corner')) {
          setCorner(panel, event.target.value);
        }
        if (event.target.hasAttribute('data-m4p-pos-show')) {
          panel.classList.toggle('is-hidden-target', !event.target.checked);
        }
      });
      updateAdd(editor);
    });

    function relayout() {
      editors.forEach(function (editor) {
        all('[data-m4p-pos-panel]', editor).forEach(layout);
        updateAdd(editor);
      });
    }

    var frame = 0;
    window.addEventListener('resize', function () {
      if (!frame) {
        frame = window.requestAnimationFrame(function () { frame = 0; relayout(); });
      }
    });
    root.addEventListener('m4p:tab-shown', relayout);
    relayout();

    return relayout;
  }

  function post(url, data) {
    var body = new URLSearchParams();
    Object.keys(data).forEach(function (key) {
      [].concat(data[key]).forEach(function (value) { body.append(key, value); });
    });
    return fetch(url, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (response) { return response.ok ? response.json() : { ok: false }; })
      .then(function (json) {
        if (!json || !json.ok) {
          throw new Error((json && json.message) || '');
        }
        return json;
      });
  }

  function toast(root, message, failed) {
    var old = root.querySelector('.m4p-toast--fixed');
    if (old) {
      old.remove();
    }
    var box = document.createElement('div');
    box.className = 'm4p-toast m4p-toast--fixed' + (failed ? ' m4p-toast--danger' : '');
    box.setAttribute('role', failed ? 'alert' : 'status');
    box.innerHTML = '<svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-' + (failed ? 'circle-alert' : 'circle-check') + '"/></svg><span></span>';
    box.querySelector('span').textContent = message;
    root.appendChild(box);
    window.setTimeout(function () { box.remove(); }, failed ? 8000 : 3000);
  }

  function failed(root, error) {
    toast(root, (error && error.message) || text(root, 'action-error'), true);
  }

  // Confirmation in a modal built on demand; resolves true on the confirm button.
  function confirmAction(root, message, okLabel) {
    return new Promise(function (resolve) {
      var dialog = document.createElement('dialog');
      dialog.className = 'm4p-modal m4p-modal--confirm';
      dialog.innerHTML = '<div class="m4p-modal__body"><p class="m4p-modal__text"></p></div>'
        + '<div class="m4p-modal__foot"><button type="button" class="m4p-btn" value="no"></button>'
        + '<button type="button" class="m4p-btn m4p-btn--danger" value="yes"></button></div>';
      dialog.querySelector('.m4p-modal__text').textContent = message;
      dialog.querySelector('[value="no"]').textContent = text(root, 'cancel');
      dialog.querySelector('[value="yes"]').textContent = okLabel;
      var answer = false;
      all('button', dialog).forEach(function (button) {
        button.addEventListener('click', function () {
          answer = button.value === 'yes';
          dialog.close();
        });
      });
      dialog.addEventListener('close', function () {
        dialog.remove();
        resolve(answer);
      });
      root.appendChild(dialog);
      dialog.showModal();
      dialog.querySelector('[value="no"]').focus();
    });
  }

  // Modals: [data-m4p-modal-open="id"] opens, [data-m4p-modal-close] closes, dialog[data-m4p-open] opens on load.
  function initModals(root) {
    var openers = {};
    root.addEventListener('click', function (event) {
      var opener = event.target.closest('[data-m4p-modal-open]');
      if (opener) {
        var dialog = document.getElementById(opener.getAttribute('data-m4p-modal-open'));
        if (dialog && !dialog.open) {
          openers[dialog.id] = opener;
          dialog.showModal();
        }
        return;
      }
      var closer = event.target.closest('[data-m4p-modal-close]');
      if (closer) {
        closer.closest('dialog').close();
      }
    });
    all('dialog.m4p-modal', root).forEach(function (dialog) {
      dialog.addEventListener('close', function () {
        var opener = openers[dialog.id];
        if (opener && document.contains(opener)) {
          opener.focus();
        }
      });
    });
    all('dialog[data-m4p-open]', root).forEach(function (dialog) {
      var panel = dialog.closest('[data-m4p-panel]');
      var tab = panel ? document.getElementById(panel.getAttribute('aria-labelledby')) : null;
      if (tab && tab.getAttribute('aria-selected') !== 'true') {
        tab.click();
      }
      dialog.showModal();
    });
  }

  function initDropdowns(root) {
    function closeAll(except) {
      all('.m4p-dropdown.is-open', root).forEach(function (dropdown) {
        if (dropdown !== except) {
          dropdown.classList.remove('is-open');
          dropdown.querySelector('[aria-haspopup]').setAttribute('aria-expanded', 'false');
        }
      });
    }
    document.addEventListener('click', function (event) {
      var toggle = event.target.closest('.m4p-dropdown > [aria-haspopup]');
      if (!toggle || !root.contains(toggle)) {
        closeAll();
        return;
      }
      var dropdown = toggle.parentNode;
      var open = !dropdown.classList.contains('is-open');
      closeAll(dropdown);
      dropdown.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', String(open));
      if (open) {
        var first = dropdown.querySelector('.m4p-menu__item');
        if (first) {
          first.focus();
        }
      }
    });
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape') {
        return;
      }
      var open = root.querySelector('.m4p-dropdown.is-open');
      if (open) {
        closeAll();
        open.querySelector('[aria-haspopup]').focus();
      }
    });
  }

  // Rows of tbody[data-m4p-sortable] move by dragging their .m4p-handle or with the arrow keys on it; the new
  // order (data-id of the rows) is posted as ids[] to data-m4p-url.
  function initSortables(root) {
    all('[data-m4p-sortable]', root).forEach(function (list) {
      var dragged = null;
      var before = '';

      function order() {
        return all(':scope > [data-id]', list).map(function (row) { return row.getAttribute('data-id'); });
      }

      function save() {
        var now = order();
        if (now.join() === before) {
          return;
        }
        var previous = before.split(',');
        before = now.join();
        post(list.getAttribute('data-m4p-url'), { 'ids[]': now }).then(function () {
          toast(root, text(root, 'order-saved'));
        }).catch(function (error) {
          previous.forEach(function (id) { list.appendChild(list.querySelector(':scope > [data-id="' + id + '"]')); });
          before = previous.join();
          failed(root, error);
        });
      }

      before = order().join();
      list.addEventListener('mousedown', function (event) {
        var handle = event.target.closest('.m4p-handle');
        all(':scope > [data-id]', list).forEach(function (row) { row.draggable = !!handle && row.contains(handle); });
      });
      list.addEventListener('dragstart', function (event) {
        dragged = event.target.closest('[data-id]');
        if (!dragged) {
          return;
        }
        dragged.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', dragged.getAttribute('data-id'));
      });
      list.addEventListener('dragover', function (event) {
        var row = event.target.closest('[data-id]');
        if (!dragged || !row || row === dragged) {
          return;
        }
        event.preventDefault();
        var box = row.getBoundingClientRect();
        list.insertBefore(dragged, event.clientY > box.top + box.height / 2 ? row.nextSibling : row);
      });
      list.addEventListener('drop', function (event) { event.preventDefault(); });
      list.addEventListener('dragend', function () {
        if (!dragged) {
          return;
        }
        dragged.classList.remove('is-dragging');
        dragged.draggable = false;
        dragged = null;
        save();
      });
      list.addEventListener('keydown', function (event) {
        var handle = event.target.closest('.m4p-handle');
        if (!handle || (event.key !== 'ArrowUp' && event.key !== 'ArrowDown')) {
          return;
        }
        event.preventDefault();
        var row = handle.closest('[data-id]');
        var sibling = event.key === 'ArrowUp' ? row.previousElementSibling : row.nextElementSibling;
        if (!sibling) {
          return;
        }
        list.insertBefore(row, event.key === 'ArrowUp' ? sibling : sibling.nextSibling);
        handle.focus();
        save();
      });
    });
  }

  // Controls that act at once, outside the save bar: a switch with data-m4p-instant posts value 1/0 to its URL,
  // a button with data-m4p-delete asks first, posts to its URL and removes the row (and data-m4p-delete-also).
  function initInstantActions(root) {
    root.addEventListener('change', function (event) {
      var input = event.target.closest('[data-m4p-instant]');
      if (!input) {
        return;
      }
      input.disabled = true;
      var row = input.closest('[data-id]');
      post(input.getAttribute('data-m4p-instant'), { value: input.checked ? 1 : 0 }).then(function () {
        if (row) {
          row.classList.toggle('is-hidden-item', !input.checked);
        }
        toast(root, input.getAttribute('data-m4p-done-' + (input.checked ? 'on' : 'off')) || text(root, 'saved-now'));
      }).catch(function (error) {
        input.checked = !input.checked;
        failed(root, error);
      }).then(function () {
        input.disabled = false;
      });
    });
    root.addEventListener('click', function (event) {
      var button = event.target.closest('[data-m4p-delete]');
      if (!button) {
        return;
      }
      var dropdown = button.closest('.m4p-dropdown');
      if (dropdown) {
        dropdown.classList.remove('is-open');
      }
      confirmAction(root, button.getAttribute('data-m4p-confirm'), button.getAttribute('data-m4p-confirm-ok') || button.textContent.trim()).then(function (yes) {
        if (!yes) {
          return;
        }
        post(button.getAttribute('data-m4p-delete'), {}).then(function () {
          var also = button.getAttribute('data-m4p-delete-also');
          var extra = also ? document.getElementById(also) : null;
          if (extra) {
            extra.remove();
          }
          var row = button.closest('[data-id]');
          if (row) {
            row.remove();
          }
          root.dispatchEvent(new CustomEvent('m4p:changed'));
          toast(root, button.getAttribute('data-m4p-done') || text(root, 'saved-now'));
        }).catch(function (error) { failed(root, error); });
      });
    });
  }

  // File fields inside .m4p-upload show the chosen file name, its size and, for a photo, a preview.
  function initUploads(root) {
    all('.m4p-upload input[type="file"]', root).forEach(function (input) {
      var box = input.closest('.m4p-upload');
      var name = box.querySelector('.m4p-upload__name');
      var info = box.querySelector('.m4p-upload__info');
      var thumb = box.querySelector('.m4p-upload__thumb');
      var first = { name: name ? name.textContent : '', info: info ? info.textContent : '', thumb: thumb ? thumb.innerHTML : '', empty: box.classList.contains('m4p-upload--empty') };
      input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!file) {
          if (name) { name.textContent = first.name; }
          if (info) { info.textContent = first.info; }
          if (thumb) { thumb.innerHTML = first.thumb; }
          box.classList.toggle('m4p-upload--empty', first.empty);
          return;
        }
        box.classList.remove('m4p-upload--empty');
        if (name) { name.textContent = file.name; }
        if (info) { info.textContent = (file.size / 1048576).toFixed(1).replace('.', ',') + ' MB – ' + text(root, 'file-pending'); }
        if (thumb && /^image\//.test(file.type)) {
          var img = document.createElement('img');
          img.alt = '';
          img.src = URL.createObjectURL(file);
          thumb.innerHTML = '';
          thumb.appendChild(img);
        }
      });
      input.m4pResetUpload = function () {
        input.value = '';
        input.dispatchEvent(new Event('change'));
      };
    });
  }

  // [data-m4p-changes-of="id"] shows while the element with that id holds changed fields.
  // A list of items (type repeat): every slot is in the page from the start, unused ones hidden and disabled, so the
  // language fields and change tracking work for each of them. The order field lists the slots in use, in their
  // order; Discard restores it and the list follows.
  function initRepeats(root, onChange) {
    var repeats = all('[data-m4p-repeat]', root);

    repeats.forEach(function (repeat) {
      var list = repeat.querySelector('.m4p-repeat__list');
      var order = repeat.querySelector('[data-m4p-repeat-order]');
      var add = repeat.querySelector('[data-m4p-repeat-add]');
      var min = parseInt(repeat.getAttribute('data-min'), 10) || 0;
      var max = parseInt(repeat.getAttribute('data-max'), 10) || 0;
      var lang = repeat.getAttribute('data-lang');

      function items() {
        return all(':scope > [data-m4p-repeat-item]', list);
      }

      function used() {
        return items().filter(function (item) { return !item.hidden; });
      }

      function setUsed(item, on) {
        item.hidden = !on;
        item.querySelector('fieldset').disabled = !on;
      }

      function setOpen(item, open) {
        item.querySelector('[data-m4p-repeat-toggle]').setAttribute('aria-expanded', String(open));
        item.querySelector('[data-m4p-repeat-body]').hidden = !open;
        item.classList.toggle('is-open', open);
      }

      function summarize(item) {
        var source = item.getAttribute('data-m4p-repeat-summary');
        if (!source) {
          return;
        }
        var input = item.querySelector('[name="' + source + '_' + lang + '"]') || item.querySelector('[name="' + source + '"]');
        var name = item.querySelector('[data-m4p-repeat-name]');
        var value = input ? input.value.trim() : '';
        name.textContent = value || text(repeat, 'untitled');
        name.classList.toggle('is-empty', !value);
      }

      function render() {
        var current = used();
        current.forEach(function (item, index) {
          item.querySelector('[data-m4p-repeat-label]').textContent = text(repeat, 'item', { number: index + 1 });
          item.querySelector('[data-m4p-repeat-move="up"]').disabled = index === 0;
          item.querySelector('[data-m4p-repeat-move="down"]').disabled = index === current.length - 1;
          item.querySelector('[data-m4p-repeat-remove]').disabled = current.length <= min;
        });
        add.disabled = current.length >= max;
        repeat.querySelector('[data-m4p-repeat-count]').textContent = text(repeat, 'count', { count: current.length, total: max });
        var empty = repeat.querySelector('[data-m4p-repeat-empty]');
        if (empty) {
          empty.hidden = current.length > 0;
        }
        list.hidden = current.length === 0;
      }

      function changed() {
        order.value = used().map(function (item) { return item.getAttribute('data-m4p-repeat-item'); }).join(',');
        render();
        onChange();
      }

      function clear(item) {
        all('input, textarea, select', item).forEach(function (input) {
          if (input.type === 'hidden') {
            return;
          }
          if (input.type === 'checkbox' || input.type === 'radio') {
            input.checked = false;
          } else if (input.tagName === 'SELECT') {
            input.selectedIndex = 0;
          } else {
            input.value = '';
          }
        });
        summarize(item);
      }

      repeat.m4pSync = function () {
        var ids = order.value === '' ? [] : order.value.split(',');
        items().forEach(function (item) { setUsed(item, false); });
        ids.forEach(function (id) {
          var item = list.querySelector(':scope > [data-m4p-repeat-item="' + id + '"]');
          if (item) {
            list.appendChild(item);
            setUsed(item, true);
          }
        });
        items().forEach(function (item) {
          if (item.hidden) {
            list.appendChild(item);
          }
          summarize(item);
        });
        render();
      };

      add.addEventListener('click', function () {
        var item = items().filter(function (candidate) { return candidate.hidden; })[0];
        if (!item || used().length >= max) {
          return;
        }
        list.appendChild(item);
        setUsed(item, true);
        clear(item);
        changed();
        setOpen(item, true);
        var first = item.querySelector('[data-m4p-repeat-body] input:not([type="hidden"]):not([hidden]), [data-m4p-repeat-body] textarea:not([hidden])');
        if (first) {
          first.focus();
        }
      });

      list.addEventListener('click', function (event) {
        var toggle = event.target.closest('[data-m4p-repeat-toggle]');
        if (toggle) {
          setOpen(toggle.closest('[data-m4p-repeat-item]'), toggle.getAttribute('aria-expanded') !== 'true');
          return;
        }
        var button = event.target.closest('[data-m4p-repeat-move], [data-m4p-repeat-remove]');
        if (!button) {
          return;
        }
        var item = button.closest('[data-m4p-repeat-item]');
        var current = used();
        var index = current.indexOf(item);
        if (button.hasAttribute('data-m4p-repeat-remove')) {
          if (current.length <= min) {
            return;
          }
          setUsed(item, false);
          list.appendChild(item);
          changed();
          var next = current[index + 1] || current[index - 1];
          (next ? next.querySelector('[data-m4p-repeat-toggle]') : add).focus();
          return;
        }
        var up = button.getAttribute('data-m4p-repeat-move') === 'up';
        var other = current[up ? index - 1 : index + 1];
        if (!other) {
          return;
        }
        list.insertBefore(item, up ? other : other.nextSibling);
        changed();
        var same = item.querySelector('[data-m4p-repeat-move="' + (up ? 'up' : 'down') + '"]');
        (same.disabled ? item.querySelector('[data-m4p-repeat-move="' + (up ? 'down' : 'up') + '"]') : same).focus();
      });

      list.addEventListener('input', function (event) {
        var item = event.target.closest('[data-m4p-repeat-item]');
        if (item) {
          summarize(item);
        }
      });

      render();
    });

    return function () {
      repeats.forEach(function (repeat) { repeat.m4pSync(); });
    };
  }

  function syncChangeMarkers(root) {
    all('[data-m4p-changes-of]', root).forEach(function (marker) {
      var scope = document.getElementById(marker.getAttribute('data-m4p-changes-of'));
      marker.hidden = !scope || !scope.querySelector('.is-changed');
    });
  }

  function init(root) {
    if (root.m4pAdminReady) {
      return;
    }
    root.m4pAdminReady = true;

    initModals(root);
    initDropdowns(root);
    initSortables(root);
    initInstantActions(root);
    initUploads(root);
    var form = root.querySelector('form[data-m4p-form]');
    if (!form) {
      initTabs(root);
      return;
    }
    var controls = tracked(form);
    controls.forEach(function (el) { el.m4pInitial = currentValue(el); });
    var dynamic = all('[data-m4p-dynamic]', form);
    dynamic.forEach(function (field) {
      field.m4pSnapshot = field.innerHTML;
      field.m4pRows = rowIds(field);
    });

    var bar = root.querySelector('.m4p-savebar');
    var barText = root.querySelector('.m4p-savebar__changed');
    var saveButton = root.querySelector('[data-m4p-save]');
    var submitting = false;
    var dirty = 0;

    function refresh() {
      var counts = {};
      dirty = 0;
      all('[data-m4p-field]', form).forEach(function (field) {
        var changed = tracked(field).some(isChanged) || (field.m4pRows !== undefined && rowIds(field) !== field.m4pRows);
        field.classList.toggle('is-changed', changed);
        if (changed) {
          dirty += 1;
          var panel = field.closest('[data-m4p-panel]');
          if (panel) {
            var id = panel.getAttribute('data-m4p-panel');
            counts[id] = (counts[id] || 0) + 1;
          }
        }
      });
      all('[data-m4p-count-for]', root).forEach(function (badge) {
        var count = counts[badge.getAttribute('data-m4p-count-for')] || 0;
        badge.textContent = String(count);
        badge.hidden = !count;
      });
      if (barText) {
        barText.textContent = text(root, 'changed', { count: dirty });
      }
      if (bar && !submitting) {
        bar.classList.toggle('is-visible', dirty > 0);
      }
      placeBar();
      syncChangeMarkers(root);
    }

    function placeBar() {
      if (!bar) {
        return;
      }
      var box = form.getBoundingClientRect();
      var shown = bar.classList.contains('is-visible') || bar.classList.contains('is-saving') || bar.classList.contains('is-saved');
      // The bar starts where the back office menu ends (a menu folded away on a phone leaves the whole width).
      var left = 0;
      var menu = document.querySelector('.nav-bar');
      if (menu && getComputedStyle(menu).position === 'fixed') {
        var menuRight = menu.getBoundingClientRect().right;
        left = menuRight > 0 && menuRight <= box.left ? menuRight : 0;
      }
      bar.style.setProperty('--m4p-savebar-left', left + 'px');
      bar.style.setProperty('--m4p-savebar-pad-left', (box.left - left) + 'px');
      bar.style.setProperty('--m4p-savebar-pad-right', (document.documentElement.clientWidth - box.right) + 'px');
      bar.style.setProperty('--m4p-savebar-space', shown ? bar.firstElementChild.offsetHeight + 'px' : '0px');
    }
    window.addEventListener('resize', placeBar);
    if (window.ResizeObserver) {
      new ResizeObserver(placeBar).observe(form);
    }

    var activeTab = initTabs(root);
    var syncLanguages = initLanguages(root, refresh);
    var syncChecklists = initChecklists(root, refresh);
    var syncPositions = initPositions(root, refresh);
    var syncRepeats = initRepeats(root, refresh);

    form.addEventListener('input', refresh);
    root.addEventListener('m4p:changed', refresh);
    form.addEventListener('change', refresh);

    var discard = root.querySelector('[data-m4p-discard]');
    if (discard) {
      discard.addEventListener('click', function () {
        controls.forEach(function (el) {
          if (el.type === 'file') {
            if (el.m4pResetUpload) { el.m4pResetUpload(); } else { el.value = ''; }
            return;
          }
          restore(el);
        });
        dynamic.forEach(function (field) {
          field.innerHTML = field.m4pSnapshot;
          tracked(field).forEach(function (el) { el.m4pInitial = currentValue(el); });
        });
        syncLanguages();
        syncChecklists();
        syncPositions();
        syncRepeats();
        refresh();
      });
    }

    form.addEventListener('submit', function (event) {
      if (submitting) {
        event.preventDefault();
        return;
      }
      submitting = true;
      var tab = activeTab();
      if (tab) {
        form.action = form.action.split('#')[0] + '#' + HASH_PREFIX + tab;
      }
      if (bar) {
        bar.classList.remove('is-visible');
        bar.classList.add('is-saving');
        placeBar();
      }
      if (saveButton) {
        saveButton.classList.add('is-loading');
        saveButton.setAttribute('aria-busy', 'true');
      }
    });

    window.addEventListener('beforeunload', function (event) {
      if (!dirty || submitting) {
        return undefined;
      }
      event.preventDefault();
      event.returnValue = '';
      return '';
    });

    refresh();
  }

  function boot() {
    all('.m4p-admin[data-m4p-page]').forEach(init);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
