/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

(function () {
  'use strict';

  var DATA = window.m4pMenu;
  if (!DATA) {
    return;
  }

  var treeRoot = null;
  var formRoot = null;
  var formEmpty = null;
  var treeEmpty = null;
  var addButton = null;

  var tree = DATA.tree || [];
  var byId = {};
  var selected = null;

  // Panel wkłada ten plik do <head>, więc znaczników jeszcze nie ma w chwili
  // wykonania; start czeka na dokument.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }

  function start() {
    treeRoot = document.getElementById('m4p-menu-tree');
    formRoot = document.getElementById('m4p-menu-form');
    formEmpty = document.getElementById('m4p-menu-form-empty');
    treeEmpty = document.getElementById('m4p-menu-empty');
    addButton = document.getElementById('m4p-menu-add');

    if (!treeRoot || !formRoot) {
      return;
    }

    addButton.addEventListener('click', function () {
      openForm(null, 0);
    });

    render();
  }

  function post(action, params) {
    var body = new FormData();
    Object.keys(params).forEach(function (key) {
      var value = params[key];
      if (Array.isArray(value)) {
        value.forEach(function (one) { body.append(key + '[]', one); });
      } else if (value !== null && typeof value === 'object') {
        Object.keys(value).forEach(function (inner) { body.append(key + '[' + inner + ']', value[inner]); });
      } else {
        body.append(key, value);
      }
    });

    return fetch(DATA.url + '&ajax=1&action=' + action, { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (response) { return response.json(); });
  }

  function index(items, parent) {
    items.forEach(function (item) {
      item.parent = parent;
      byId[item.id] = item;
      index(item.children || [], item);
    });
  }

  function render() {
    byId = {};
    index(tree, null);

    treeRoot.innerHTML = '';
    treeRoot.appendChild(buildList(tree, 0));
    treeEmpty.hidden = tree.length > 0;

    initSortable();

    if (selected && selected.id && !byId[selected.id]) {
      closeForm();
    }
  }

  function buildList(items, idParent) {
    var list = document.createElement('ul');
    list.className = 'm4p-menu-list';
    list.setAttribute('data-parent', String(idParent));

    items.forEach(function (item) {
      list.appendChild(buildItem(item));
    });

    return list;
  }

  function buildItem(item) {
    var node = document.getElementById('m4p-menu-item-tpl').content.cloneNode(true).firstElementChild;
    node.setAttribute('data-id', String(item.id));
    if (selected && selected.id === item.id) {
      node.classList.add('is-selected');
    }
    if (!item.active) {
      node.classList.add('is-off');
    }

    node.querySelector('.m4p-menu-item__icon').innerHTML = item.icon_svg || '';
    node.querySelector('.m4p-menu-item__name').textContent = nameOf(item);
    node.querySelector('.m4p-menu-item__meta').textContent = metaOf(item);

    node.querySelector('.m4p-menu-item__name').addEventListener('click', function () {
      openForm(item, item.id_parent);
    });
    node.querySelector('.m4p-menu-item__add').addEventListener('click', function () {
      openForm(null, item.id);
    });

    var children = buildList(item.children || [], item.id);
    node.replaceChild(children, node.querySelector('.m4p-menu-list'));

    return node;
  }

  function nameOf(item) {
    var texts = item.texts && item.texts[DATA.defaultLang];
    if (texts && texts.label) {
      return texts.label;
    }

    return item.object_name || '(' + item.type + ')';
  }

  function metaOf(item) {
    var parts = [item.type];
    if (item.has_panel) {
      parts.push('panel: ' + item.layout);
    }
    if (item.source === 'children') {
      parts.push('z katalogu');
    }
    if (item.source === 'products') {
      parts.push('produkty z kategorii');
    }
    if (item.groups && item.groups.length) {
      parts.push('grupy: ' + item.groups.length);
    }
    if (item.devices === 1) {
      parts.push('desktop');
    }
    if (item.devices === 2) {
      parts.push('mobile');
    }
    if (!item.active) {
      parts.push('wyłączona');
    }

    return parts.join(' · ');
  }

  function initSortable() {
    if (!window.jQuery || !window.jQuery.fn.sortable) {
      return;
    }

    window.jQuery('.m4p-menu-list').sortable({
      items: '> li',
      handle: '.m4p-menu-handle',
      connectWith: '.m4p-menu-list',
      placeholder: 'm4p-menu-placeholder',
      tolerance: 'pointer',
      stop: function () { saveOrder(); }
    });
  }

  function saveOrder() {
    var order = [];
    Array.prototype.forEach.call(treeRoot.querySelectorAll('.m4p-menu-list'), function (list) {
      var idParent = parseInt(list.getAttribute('data-parent'), 10) || 0;
      Array.prototype.forEach.call(list.children, function (node, position) {
        order.push({
          id: parseInt(node.getAttribute('data-id'), 10),
          id_parent: idParent,
          position: position
        });
      });
    });

    post('reorder', { order: JSON.stringify(order) }).then(function (result) {
      if (result.ok) {
        tree = result.tree;
      } else {
        window.alert((result.errors || []).join('\n'));
      }
      render();
    });
  }

  function openForm(item, idParent) {
    selected = item ? { id: item.id } : { id: 0, id_parent: idParent };

    var form = document.getElementById('m4p-menu-form-tpl').content.cloneNode(true).firstElementChild;
    formRoot.innerHTML = '';
    formRoot.appendChild(form);
    formEmpty.hidden = true;

    form.querySelector('.m4p-menu-form__title').textContent = item ? nameOf(item) : 'Nowa pozycja';
    form.querySelector('.m4p-menu-form__where').textContent = whereOf(item, idParent);
    form.querySelector('.m4p-menu-form__delete').hidden = !item;

    fillIcons(form, item);
    fillLangs(form, item);
    fillGroups(form, item);
    fillFields(form, item);
    fillPromo(form, item);
    fillRow(form, item);

    form.querySelector('[data-field="has_panel"]').addEventListener('change', function () {
      togglePromo(form);
    });

    form.querySelector('[data-field="type"]').addEventListener('change', function () {
      applyType(form);
    });
    applyType(form);
    togglePromo(form);

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      submit(form, item, idParent);
    });
    form.querySelector('.m4p-menu-form__cancel').addEventListener('click', closeForm);
    form.querySelector('.m4p-menu-form__delete').addEventListener('click', function () {
      remove(item);
    });

    render();
  }

  function whereOf(item, idParent) {
    var parent = byId[item ? item.id_parent : idParent];

    return parent ? 'w „' + nameOf(parent) + '”' : 'na pasku menu';
  }

  function closeForm() {
    selected = null;
    formRoot.innerHTML = '';
    formEmpty.hidden = false;
    render();
  }

  function fillIcons(form, item) {
    var field = form.querySelector('[data-field="icon"]');
    var button = form.querySelector('.m4p-menu-form__icon-button');
    var name = form.querySelector('.m4p-menu-form__icon-name');

    setIcon(form, item ? item.icon : '');

    button.addEventListener('click', function () {
      openIcons(button, function (slug) { setIcon(form, slug); });
    });
    form.querySelector('.m4p-menu-form__icon-clear').addEventListener('click', function () {
      setIcon(form, '');
    });

    if (!field.value) {
      name.textContent = '';
    }
  }

  function setIcon(form, slug) {
    var field = form.querySelector('[data-field="icon"]');
    var button = form.querySelector('.m4p-menu-form__icon-button');
    var name = form.querySelector('.m4p-menu-form__icon-name');
    var found = DATA.icons.filter(function (icon) { return icon.slug === slug; })[0];

    field.value = found ? found.slug : '';
    button.innerHTML = found ? found.svg : '';
    button.classList.toggle('m4p-mm-col__icon--empty', !found);
    name.textContent = found ? found.slug : '';
  }

  var iconTrigger = null;

  /** The picker: every icon next to its name, filtered as you type. */
  function openIcons(trigger, onPick) {
    var modal = document.getElementById('m4p-menu-icon-modal');
    var grid = document.getElementById('m4p-menu-icon-grid');
    var search = document.getElementById('m4p-menu-icon-search');
    var empty = document.getElementById('m4p-menu-icon-empty');

    grid.innerHTML = '';
    DATA.icons.forEach(function (icon) {
      var option = document.createElement('button');
      option.type = 'button';
      option.className = 'm4p-mm-icon-opt';
      option.setAttribute('data-slug', icon.slug);
      option.innerHTML = icon.svg + '<span>' + icon.slug + '</span>';
      option.addEventListener('click', function () {
        onPick(icon.slug);
        closeIcons();
      });
      grid.appendChild(option);
    });

    search.value = '';
    empty.hidden = true;
    modal.hidden = false;
    iconTrigger = trigger;
    trigger.setAttribute('aria-expanded', 'true');
    search.focus();

    search.oninput = function () {
      var needle = search.value.trim().toLowerCase();
      var shown = 0;
      Array.prototype.forEach.call(grid.children, function (option) {
        var match = option.getAttribute('data-slug').indexOf(needle) !== -1;
        option.hidden = !match;
        shown += match ? 1 : 0;
      });
      empty.hidden = shown > 0;
    };

    modal.querySelector('.m4p-mm-modal__close').onclick = closeIcons;
    modal.querySelector('.m4p-mm-modal__backdrop').onclick = closeIcons;
    document.addEventListener('keydown', onIconKey);
  }

  function closeIcons() {
    var modal = document.getElementById('m4p-menu-icon-modal');
    modal.hidden = true;
    document.removeEventListener('keydown', onIconKey);
    if (iconTrigger && document.body.contains(iconTrigger)) {
      iconTrigger.setAttribute('aria-expanded', 'false');
      iconTrigger.focus();
    }
    iconTrigger = null;
  }

  function onIconKey(event) {
    if (event.key === 'Escape') {
      closeIcons();
    }
  }

  function fillLangs(form, item) {
    var holder = form.querySelector('.m4p-menu-form__langs');
    DATA.languages.forEach(function (language) {
      var block = document.getElementById('m4p-menu-lang-tpl').content.cloneNode(true).firstElementChild;
      block.setAttribute('data-id-lang', String(language.id));
      block.querySelector('.m4p-menu-lang__iso').textContent = language.iso.toUpperCase() + ' · ' + language.name;

      var texts = (item && item.texts && item.texts[language.id]) || {};
      Array.prototype.forEach.call(block.querySelectorAll('[data-lang-field]'), function (input) {
        input.value = texts[input.getAttribute('data-lang-field')] || '';
      });

      holder.appendChild(block);
    });
  }

  function fillPromo(form, item) {
    var holder = form.querySelector('.m4p-menu-form__promo-langs');
    var promo = (item && item.promo) || null;

    DATA.languages.forEach(function (language) {
      var block = document.getElementById('m4p-menu-promo-lang-tpl').content.cloneNode(true).firstElementChild;
      block.setAttribute('data-id-lang', String(language.id));
      block.querySelector('.m4p-menu-lang__iso').textContent = language.iso.toUpperCase() + ' · ' + language.name;

      var texts = (promo && promo.texts && promo.texts[language.id]) || {};
      Array.prototype.forEach.call(block.querySelectorAll('[data-promo-field]'), function (input) {
        input.value = texts[input.getAttribute('data-promo-field')] || '';
      });

      holder.appendChild(block);
    });

    check(form, 'promo_enabled', !!promo);
    set(form, 'promo_image', promo ? promo.image : '');
    set(form, 'promo_date_from', promo ? isoLocal(promo.date_from) : '');
    set(form, 'promo_date_to', promo ? isoLocal(promo.date_to) : '');

    form.querySelector('[data-field="promo_enabled"]').addEventListener('change', function () {
      togglePromo(form);
    });
  }

  /** Settings of the panel in the category row: count, products per group, recommended product and its links. */
  function fillRow(form, item) {
    check(form, 'show_count', item ? item.show_count : true);
    set(form, 'group_products', item ? item.group_products : 4);
    check(form, 'promo_product', item ? item.promo_product : true);
    pickProduct(form, item ? item.id_product_promo : 0, item ? item.product_promo_name : '');

    form.querySelector('[data-field="promo_product"]').addEventListener('change', function () {
      togglePromo(form);
    });
    form.querySelector('.m4p-menu-form__product-clear').addEventListener('click', function () {
      pickProduct(form, 0, '');
    });

    var search = form.querySelector('.m4p-menu-form__product-search');
    var results = form.querySelector('.m4p-menu-form__product-results');
    var timer = null;
    search.addEventListener('input', function () {
      clearTimeout(timer);
      var phrase = search.value.trim();
      if (phrase.length < 2) {
        results.hidden = true;

        return;
      }
      timer = setTimeout(function () {
        post('search_products', { q: phrase }).then(function (result) {
          results.innerHTML = '';
          (result.products || []).forEach(function (product) {
            var row = document.createElement('li');
            var button = document.createElement('button');
            button.type = 'button';
            button.textContent = product.name + ' ';
            var ref = document.createElement('small');
            ref.textContent = product.reference ? product.reference + ' | #' + product.id : '#' + product.id;
            button.appendChild(ref);
            button.addEventListener('click', function () {
              pickProduct(form, product.id, product.name);
              search.value = '';
              results.hidden = true;
            });
            row.appendChild(button);
            results.appendChild(row);
          });
          results.hidden = !results.children.length;
        });
      }, 250);
    });

    var holder = form.querySelector('.m4p-menu-form__links');
    ((item && item.links) || []).forEach(function (link) { addLink(holder, link); });
    form.querySelector('.m4p-menu-form__link-add').addEventListener('click', function () {
      addLink(holder, null).querySelector('[data-link-field="label"]').focus();
    });
  }

  function pickProduct(form, id, name) {
    set(form, 'id_product_promo', id || 0);
    var label = form.querySelector('.m4p-menu-form__product-name');
    label.textContent = id ? name + ' (#' + id + ')' : label.getAttribute('data-auto');
    form.querySelector('.m4p-menu-form__product-clear').hidden = !id;
  }

  function addLink(holder, link) {
    var row = document.getElementById('m4p-menu-link-tpl').content.cloneNode(true).firstElementChild;
    var icon = row.querySelector('.m4p-menu-link__icon');
    var langs = row.querySelector('.m4p-menu-link__langs');

    DATA.languages.forEach(function (language) {
      var block = document.getElementById('m4p-menu-link-lang-tpl').content.cloneNode(true).firstElementChild;
      block.setAttribute('data-id-lang', String(language.id));
      block.querySelector('.m4p-menu-lang__iso').textContent = language.iso.toUpperCase();
      block.querySelector('[data-link-field="label"]').value = (link && link.label && link.label[language.id]) || '';
      block.querySelector('[data-link-field="url"]').value = (link && link.url && link.url[language.id]) || '';
      langs.appendChild(block);
    });

    setLinkIcon(row, link ? link.icon : '');
    icon.addEventListener('click', function () {
      openIcons(icon, function (slug) { setLinkIcon(row, slug); });
    });
    row.querySelector('.m4p-menu-link__remove').addEventListener('click', function () {
      row.parentNode.removeChild(row);
    });
    holder.appendChild(row);

    return row;
  }

  function setLinkIcon(row, slug) {
    var found = DATA.icons.filter(function (icon) { return icon.slug === slug; })[0];
    var button = row.querySelector('.m4p-menu-link__icon');
    row.setAttribute('data-icon', found ? found.slug : '');
    button.innerHTML = found ? found.svg : '';
    button.classList.toggle('m4p-mm-col__icon--empty', !found);
  }

  function linksOf(form) {
    var out = [];
    Array.prototype.forEach.call(form.querySelectorAll('.m4p-menu-link'), function (row) {
      var link = { icon: row.getAttribute('data-icon') || '', label: {}, url: {} };
      Array.prototype.forEach.call(row.querySelectorAll('.m4p-menu-link__lang'), function (block) {
        var idLang = block.getAttribute('data-id-lang');
        link.label[idLang] = block.querySelector('[data-link-field="label"]').value;
        link.url[idLang] = block.querySelector('[data-link-field="url"]').value;
      });
      out.push(link);
    });

    return out;
  }

  function togglePromo(form) {
    var panel = form.querySelector('[data-field="has_panel"]').checked;
    var enabled = form.querySelector('[data-field="promo_enabled"]').checked;

    form.querySelector('.m4p-menu-form__row').hidden = !panel;
    form.querySelector('.m4p-menu-form__product').hidden = !form.querySelector('[data-field="promo_product"]').checked;
    Array.prototype.forEach.call(form.querySelectorAll('.m4p-menu-lang__kicker'), function (label) {
      label.hidden = !panel;
    });

    form.querySelector('.m4p-menu-form__promo').hidden = !panel;
    form.querySelector('.m4p-menu-form__promo-fields').hidden = !enabled;
  }

  function fillGroups(form, item) {
    var holder = form.querySelector('.m4p-menu-form__groups');
    DATA.groups.forEach(function (group) {
      var label = document.createElement('label');
      label.className = 'm4p-menu-check';
      var input = document.createElement('input');
      input.type = 'checkbox';
      input.value = String(group.id);
      input.checked = !!(item && item.groups && item.groups.indexOf(group.id) !== -1);
      var text = document.createElement('span');
      text.textContent = group.name;
      label.appendChild(input);
      label.appendChild(text);
      holder.appendChild(label);
    });
  }

  function fillFields(form, item) {
    set(form, 'type', item ? item.type : 'category');
    set(form, 'source', item ? item.source : 'manual');
    set(form, 'source_limit', item ? item.source_limit : 0);
    set(form, 'layout', item ? item.layout : 'classic');
    set(form, 'badge_type', item ? item.badge_type : '');
    set(form, 'devices', item ? item.devices : 3);
    set(form, 'date_from', item ? isoLocal(item.date_from) : '');
    set(form, 'date_to', item ? isoLocal(item.date_to) : '');
    check(form, 'has_panel', item ? item.has_panel : false);
    check(form, 'active', item ? item.active : true);
    check(form, 'target_blank', item ? item.target_blank : false);
    check(form, 'nofollow', item ? item.nofollow : false);
  }

  function applyType(form) {
    var type = form.querySelector('[data-field="type"]').value;
    var isObject = DATA.objectTypes.indexOf(type) !== -1;
    var choices = DATA.choices[type] && DATA.choices[type].length ? DATA.choices[type] : null;
    var select = form.querySelector('[data-field="id_object"]');
    var number = form.querySelector('[data-field="id_object_number"]');
    var current = currentObjectId(form);

    form.querySelector('.m4p-menu-form__object').hidden = !isObject;
    form.querySelector('.m4p-menu-form__source').hidden = ['category', 'cms_category'].indexOf(type) === -1;

    var source = form.querySelector('[data-field="source"]');
    var products = source.querySelector('option[value="products"]');
    products.hidden = type !== 'category';
    if (products.hidden && source.value === 'products') {
      source.value = 'manual';
    }

    var item = selected && selected.id ? byId[selected.id] : null;
    var parent = item ? item.id_parent : (selected ? selected.id_parent : 0);
    form.querySelector('.m4p-menu-form__panel').hidden = !!parent;

    select.hidden = !choices;
    number.hidden = !isObject || !!choices;

    if (choices) {
      select.innerHTML = '';
      choices.forEach(function (choice) {
        var option = document.createElement('option');
        option.value = String(choice.id);
        option.textContent = choice.name;
        select.appendChild(option);
      });
      select.value = String(current || (choices[0] ? choices[0].id : ''));
    } else if (isObject) {
      number.value = current ? String(current) : '';
    }
  }

  function currentObjectId(form) {
    var item = selected && selected.id ? byId[selected.id] : null;
    if (item && item.id_object) {
      return item.id_object;
    }

    var select = form.querySelector('[data-field="id_object"]');
    var number = form.querySelector('[data-field="id_object_number"]');

    return parseInt(select.hidden ? number.value : select.value, 10) || 0;
  }

  function submit(form, item, idParent) {
    var errors = form.querySelector('.m4p-menu-form__errors');
    var type = form.querySelector('[data-field="type"]').value;
    var select = form.querySelector('[data-field="id_object"]');
    var number = form.querySelector('[data-field="id_object_number"]');

    var params = {
      id_item: item ? item.id : 0,
      id_parent: item ? item.id_parent : idParent,
      type: type,
      id_object: parseInt(select.hidden ? number.value : select.value, 10) || 0,
      source: form.querySelector('[data-field="source"]').value,
      source_limit: form.querySelector('[data-field="source_limit"]').value || 0,
      layout: form.querySelector('[data-field="layout"]').value,
      icon: form.querySelector('[data-field="icon"]').value,
      badge_type: form.querySelector('[data-field="badge_type"]').value,
      devices: form.querySelector('[data-field="devices"]').value,
      date_from: sqlDate(form.querySelector('[data-field="date_from"]').value),
      date_to: sqlDate(form.querySelector('[data-field="date_to"]').value),
      has_panel: form.querySelector('[data-field="has_panel"]').checked ? 1 : 0,
      active: form.querySelector('[data-field="active"]').checked ? 1 : 0,
      target_blank: form.querySelector('[data-field="target_blank"]').checked ? 1 : 0,
      nofollow: form.querySelector('[data-field="nofollow"]').checked ? 1 : 0,
      show_count: form.querySelector('[data-field="show_count"]').checked ? 1 : 0,
      group_products: form.querySelector('[data-field="group_products"]').value || 0,
      promo_product: form.querySelector('[data-field="promo_product"]').checked ? 1 : 0,
      id_product_promo: form.querySelector('[data-field="id_product_promo"]').value || 0,
      links: JSON.stringify(linksOf(form)),
      links_sent: 1,
      groups: []
    };

    Array.prototype.forEach.call(form.querySelectorAll('.m4p-menu-form__groups input:checked'), function (input) {
      params.groups.push(input.value);
    });

    ['label', 'description', 'url', 'badge_text', 'promo_kicker'].forEach(function (field) {
      params[field] = {};
    });
    Array.prototype.forEach.call(form.querySelectorAll('.m4p-menu-form__langs .m4p-menu-lang'), function (block) {
      var idLang = block.getAttribute('data-id-lang');
      Array.prototype.forEach.call(block.querySelectorAll('[data-lang-field]'), function (input) {
        params[input.getAttribute('data-lang-field')][idLang] = input.value;
      });
    });

    params['promo[enabled]'] = form.querySelector('[data-field="promo_enabled"]').checked ? 1 : 0;
    params['promo[active]'] = 1;
    params['promo[image]'] = form.querySelector('[data-field="promo_image"]').value;
    params['promo[date_from]'] = sqlDate(form.querySelector('[data-field="promo_date_from"]').value);
    params['promo[date_to]'] = sqlDate(form.querySelector('[data-field="promo_date_to"]').value);

    ['title', 'description', 'cta', 'url'].forEach(function (field) {
      params['promo[' + field + ']'] = {};
    });
    Array.prototype.forEach.call(form.querySelectorAll('.m4p-menu-form__promo-langs .m4p-menu-lang'), function (block) {
      var idLang = block.getAttribute('data-id-lang');
      Array.prototype.forEach.call(block.querySelectorAll('[data-promo-field]'), function (input) {
        params['promo[' + input.getAttribute('data-promo-field') + ']'][idLang] = input.value;
      });
    });

    post('save_item', params).then(function (result) {
      if (!result.ok) {
        errors.hidden = false;
        errors.textContent = (result.errors || []).join(' ');

        return;
      }

      tree = result.tree;
      selected = { id: result.id };
      render();
      var saved = byId[result.id];
      if (saved) {
        openForm(saved, saved.id_parent);
      }
    });
  }

  function remove(item) {
    if (!item || !window.confirm('Usunąć tę pozycję razem z gałęzią pod nią?')) {
      return;
    }

    post('delete_item', { id_item: item.id }).then(function (result) {
      if (!result.ok) {
        window.alert((result.errors || []).join('\n'));

        return;
      }

      tree = result.tree;
      closeForm();
    });
  }

  function set(form, field, value) {
    var input = form.querySelector('[data-field="' + field + '"]');
    if (input) {
      input.value = value === null || value === undefined ? '' : value;
    }
  }

  function check(form, field, value) {
    var input = form.querySelector('[data-field="' + field + '"]');
    if (input) {
      input.checked = !!value;
    }
  }

  /** The datetime-local control takes "2026-10-16T08:30", the database "2026-10-16 08:30:00". */
  function isoLocal(value) {
    return value ? value.replace(' ', 'T').substring(0, 16) : '';
  }

  function sqlDate(value) {
    return value ? value.replace('T', ' ') + ':00' : '';
  }
})();
