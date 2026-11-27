{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="panel">
  <div class="panel-heading">
    <i class="icon-sitemap"></i> {l s='Shop menu' d='Modules.M4pmegamenu.Admin'}
    <span class="badge">{$m4p_menu_items|intval}</span>
  </div>

  <div class="m4p-menu">
    <div class="m4p-menu__tree">
      <div class="m4p-menu__toolbar">
        <button type="button" class="btn btn-primary" id="m4p-menu-add">
          <i class="icon-plus"></i> {l s='Add an entry' d='Modules.M4pmegamenu.Admin'}
        </button>
        <span class="text-muted">{l s='Drag an entry to move it or change its order. Three levels: menu bar, column, link.' d='Modules.M4pmegamenu.Admin'}</span>
      </div>
      <div id="m4p-menu-tree"></div>
      <p class="text-muted m4p-menu__empty" id="m4p-menu-empty">
        {l s='The menu is empty. Add an entry, or fill it from ps_mainmenu in the module configuration.' d='Modules.M4pmegamenu.Admin'}
      </p>
    </div>

    <div class="m4p-menu__side">
      <div id="m4p-menu-form"></div>
      <p class="text-muted" id="m4p-menu-form-empty">{l s='Pick an entry to edit it.' d='Modules.M4pmegamenu.Admin'}</p>
    </div>
  </div>
</div>

<template id="m4p-menu-form-tpl">
  <form class="m4p-menu-form">
    <div class="m4p-menu-form__head">
      <strong class="m4p-menu-form__title"></strong>
      <span class="m4p-menu-form__where text-muted"></span>
    </div>

    <div class="m4p-menu-form__errors alert alert-danger" hidden></div>

    <div class="form-group">
      <label>{l s='Entry type' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control" data-field="type">
        <option value="category">{l s='Category' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="cms">{l s='CMS page' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="cms_category">{l s='CMS category' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="product">{l s='Product' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="manufacturer">{l s='Brand' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="supplier">{l s='Supplier' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="all_manufacturers">{l s='All brands' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="all_suppliers">{l s='All suppliers' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="link">{l s='Link' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="label">{l s='Heading without a link' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
    </div>

    <div class="form-group m4p-menu-form__object">
      <label>{l s='Points at' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control" data-field="id_object"></select>
      <input type="number" class="form-control m4p-menu-form__object-id" data-field="id_object_number" min="1" hidden>
    </div>

    <div class="form-group m4p-menu-form__source">
      <label>{l s='Entries below' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control" data-field="source">
        <option value="manual">{l s='The ones added here' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="children">{l s='Taken from the catalogue' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="products">{l s='Products of this category' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
      <input type="number" class="form-control" data-field="source_limit" min="0" max="60"
        placeholder="{l s='How many at most, 0 for no limit' d='Modules.M4pmegamenu.Admin'}">
    </div>

    <div class="m4p-menu-form__langs"></div>

    <div class="form-group">
      <label>{l s='Icon' d='Modules.M4pmegamenu.Admin'}</label>
      <div class="m4p-menu-form__icon">
        <button type="button" class="m4p-mm-col__icon m4p-mm-col__icon--empty m4p-menu-form__icon-button"
          aria-haspopup="dialog" aria-expanded="false"
          title="{l s='Change the icon' d='Modules.M4pmegamenu.Admin'}"
          aria-label="{l s='Change the icon' d='Modules.M4pmegamenu.Admin'}"></button>
        <span class="m4p-menu-form__icon-name text-muted"></span>
        <button type="button" class="btn btn-default btn-xs m4p-menu-form__icon-clear">
          {l s='No icon' d='Modules.M4pmegamenu.Admin'}
        </button>
        <input type="hidden" data-field="icon" value="">
      </div>
    </div>

    <div class="form-group m4p-menu-form__panel">
      <label class="m4p-menu-check">
        <input type="checkbox" data-field="has_panel">
        <span>{l s='Opens a panel' d='Modules.M4pmegamenu.Admin'}</span>
      </label>
      <select class="form-control" data-field="layout">
        <option value="classic">{l s='Layout: classic' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="split">{l s='Layout: columns and a promo' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="tabs">{l s='Layout: sections on hover' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
    </div>

    <fieldset class="m4p-menu-form__row">
      <legend>{l s='Panel in the category row' d='Modules.M4pmegamenu.Admin'}</legend>

      <label class="m4p-menu-check">
        <input type="checkbox" data-field="show_count">
        <span>{l s='Number of products next to the category name' d='Modules.M4pmegamenu.Admin'}</span>
      </label>

      <div class="form-group">
        <label>{l s='Products listed under each subcategory' d='Modules.M4pmegamenu.Admin'}</label>
        <input type="number" class="form-control fixed-width-sm" data-field="group_products" min="0" max="12">
        <p class="help-block">{l s='0 shows the subcategory names only. To pick the products yourself, set the entries below to the ones added here, add the subcategories under this entry and the products under each of them.' d='Modules.M4pmegamenu.Admin'}</p>
      </div>

      <label class="m4p-menu-check">
        <input type="checkbox" data-field="promo_product">
        <span>{l s='Recommended product' d='Modules.M4pmegamenu.Admin'}</span>
      </label>

      <div class="m4p-menu-form__product">
        <div class="form-group">
          <label>{l s='Product' d='Modules.M4pmegamenu.Admin'}</label>
          <div class="m4p-menu-form__product-picked">
            <strong class="m4p-menu-form__product-name" data-auto="{l s='First product with a photo' d='Modules.M4pmegamenu.Admin'}"></strong>
            <button type="button" class="btn btn-default btn-xs m4p-menu-form__product-clear">{l s='Pick automatically' d='Modules.M4pmegamenu.Admin'}</button>
          </div>
          <input type="search" class="form-control m4p-menu-form__product-search" autocomplete="off"
            placeholder="{l s='Type a name or reference' d='Modules.M4pmegamenu.Admin'}">
          <ul class="m4p-menu-form__product-results" hidden></ul>
          <input type="hidden" data-field="id_product_promo" value="0">
          <p class="help-block">{l s='Without a pick the panel shows the first product with a photo in this category.' d='Modules.M4pmegamenu.Admin'}</p>
        </div>

        <div class="form-group">
          <label>{l s='Links under the product' d='Modules.M4pmegamenu.Admin'}</label>
          <div class="m4p-menu-form__links"></div>
          <button type="button" class="btn btn-default btn-xs m4p-menu-form__link-add">
            <i class="icon-plus"></i> {l s='Add a link' d='Modules.M4pmegamenu.Admin'}
          </button>
        </div>
      </div>
    </fieldset>

    <div class="m4p-menu-form__promo">
      <label class="m4p-menu-check">
        <input type="checkbox" data-field="promo_enabled">
        <span>{l s='Promo block in the panel' d='Modules.M4pmegamenu.Admin'}</span>
      </label>

      <div class="m4p-menu-form__promo-fields">
        <div class="m4p-menu-form__promo-langs"></div>

        <div class="form-group">
          <label>{l s='Image address' d='Modules.M4pmegamenu.Admin'}</label>
          <input type="text" class="form-control" data-field="promo_image" maxlength="255">
        </div>

        <div class="form-group m4p-menu-form__dates">
          <label>{l s='Shown from' d='Modules.M4pmegamenu.Admin'}</label>
          <input type="datetime-local" class="form-control" data-field="promo_date_from">
          <label>{l s='until' d='Modules.M4pmegamenu.Admin'}</label>
          <input type="datetime-local" class="form-control" data-field="promo_date_to">
        </div>
      </div>
    </div>

    <div class="form-group">
      <label>{l s='Badge' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control" data-field="badge_type">
        <option value="">{l s='None' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="new">{l s='New' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="free">{l s='Free' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="custom">{l s='Text of its own' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
    </div>

    <div class="form-group">
      <label>{l s='Shown on' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control" data-field="devices">
        <option value="3">{l s='Desktop and mobile' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="1">{l s='Desktop only' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="2">{l s='Mobile only' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
    </div>

    <div class="form-group m4p-menu-form__dates">
      <label>{l s='Shown from' d='Modules.M4pmegamenu.Admin'}</label>
      <input type="datetime-local" class="form-control" data-field="date_from">
      <label>{l s='until' d='Modules.M4pmegamenu.Admin'}</label>
      <input type="datetime-local" class="form-control" data-field="date_to">
    </div>

    <div class="form-group">
      <label>{l s='Customer groups' d='Modules.M4pmegamenu.Admin'}</label>
      <div class="m4p-menu-form__groups"></div>
      <p class="help-block">{l s='Nothing ticked means every group.' d='Modules.M4pmegamenu.Admin'}</p>
    </div>

    <div class="form-group m4p-menu-form__flags">
      <label class="m4p-menu-check"><input type="checkbox" data-field="active"> <span>{l s='Active' d='Modules.M4pmegamenu.Admin'}</span></label>
      <label class="m4p-menu-check"><input type="checkbox" data-field="target_blank"> <span>{l s='Opens in a new tab' d='Modules.M4pmegamenu.Admin'}</span></label>
      <label class="m4p-menu-check"><input type="checkbox" data-field="nofollow"> <span>nofollow</span></label>
    </div>

    <div class="m4p-menu-form__actions">
      <button type="submit" class="btn btn-primary"><i class="process-icon-save"></i> {l s='Save' d='Modules.M4pmegamenu.Admin'}</button>
      <button type="button" class="btn btn-default m4p-menu-form__cancel">{l s='Cancel' d='Modules.M4pmegamenu.Admin'}</button>
      <button type="button" class="btn btn-danger m4p-menu-form__delete">
        <i class="icon-trash"></i> {l s='Delete' d='Modules.M4pmegamenu.Admin'}
      </button>
    </div>
  </form>
</template>

<template id="m4p-menu-lang-tpl">
  <div class="m4p-menu-lang">
    <p class="m4p-menu-lang__iso"></p>
    <label>{l s='Label' d='Modules.M4pmegamenu.Admin'}
      <input type="text" class="form-control" data-lang-field="label" maxlength="128">
    </label>
    <label>{l s='Subtitle in the panel' d='Modules.M4pmegamenu.Admin'}
      <input type="text" class="form-control" data-lang-field="description" maxlength="255">
    </label>
    <label>{l s='Address' d='Modules.M4pmegamenu.Admin'}
      <input type="text" class="form-control" data-lang-field="url" maxlength="500" placeholder="/promocje">
    </label>
    <label>{l s='Badge text' d='Modules.M4pmegamenu.Admin'}
      <input type="text" class="form-control" data-lang-field="badge_text" maxlength="60">
    </label>
    <label class="m4p-menu-lang__kicker">{l s='Line above the recommended product' d='Modules.M4pmegamenu.Admin'}
      <input type="text" class="form-control" data-lang-field="promo_kicker" maxlength="128"
        placeholder="{l s='Recommended in this category' d='Modules.M4pmegamenu.Shop'}">
    </label>
  </div>
</template>

<template id="m4p-menu-link-tpl">
  <div class="m4p-menu-link">
    <button type="button" class="m4p-mm-col__icon m4p-mm-col__icon--empty m4p-menu-link__icon"
      aria-haspopup="dialog" aria-expanded="false"
      title="{l s='Change the icon' d='Modules.M4pmegamenu.Admin'}"
      aria-label="{l s='Change the icon' d='Modules.M4pmegamenu.Admin'}"></button>
    <div class="m4p-menu-link__langs"></div>
    <button type="button" class="btn btn-default btn-xs m4p-menu-link__remove"
      title="{l s='Remove the link' d='Modules.M4pmegamenu.Admin'}"
      aria-label="{l s='Remove the link' d='Modules.M4pmegamenu.Admin'}"><i class="icon-trash"></i></button>
  </div>
</template>

<template id="m4p-menu-link-lang-tpl">
  <div class="m4p-menu-link__lang">
    <span class="m4p-menu-lang__iso"></span>
    <input type="text" class="form-control" data-link-field="label" maxlength="128"
      aria-label="{l s='Label' d='Modules.M4pmegamenu.Admin'}" placeholder="{l s='Label' d='Modules.M4pmegamenu.Admin'}">
    <input type="text" class="form-control" data-link-field="url" maxlength="500"
      aria-label="{l s='Address' d='Modules.M4pmegamenu.Admin'}" placeholder="/promocje">
  </div>
</template>

<template id="m4p-menu-item-tpl">
  <li class="m4p-menu-item">
    <div class="m4p-menu-item__row">
      <span class="m4p-menu-handle" title="{l s='Move' d='Modules.M4pmegamenu.Admin'}">⠿</span>
      <span class="m4p-menu-item__icon"></span>
      <button type="button" class="m4p-menu-item__name"></button>
      <span class="m4p-menu-item__meta"></span>
      <button type="button" class="btn btn-default btn-xs m4p-menu-item__add"
        title="{l s='Add below' d='Modules.M4pmegamenu.Admin'}"><i class="icon-plus"></i></button>
    </div>
    <ul class="m4p-menu-list"></ul>
  </li>
</template>

<template id="m4p-menu-promo-lang-tpl">
  <div class="m4p-menu-lang">
    <p class="m4p-menu-lang__iso"></p>
    <label>{l s='Heading' d='Modules.M4pmegamenu.Admin'}
      <input type="text" class="form-control" data-promo-field="title" maxlength="128">
    </label>
    <label>{l s='Text' d='Modules.M4pmegamenu.Admin'}
      <textarea class="form-control" data-promo-field="description" rows="2" maxlength="400"></textarea>
    </label>
    <label>{l s='Button text' d='Modules.M4pmegamenu.Admin'}
      <input type="text" class="form-control" data-promo-field="cta" maxlength="60">
    </label>
    <label>{l s='Address' d='Modules.M4pmegamenu.Admin'}
      <input type="text" class="form-control" data-promo-field="url" maxlength="500" placeholder="/pakiet-startowy">
    </label>
  </div>
</template>

<div id="m4p-menu-icon-modal" class="m4p-mm-modal" hidden>
  <div class="m4p-mm-modal__backdrop"></div>
  <div class="m4p-mm-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="m4p-menu-icon-title">
    <div class="m4p-mm-modal__head">
      <strong id="m4p-menu-icon-title">{l s='Pick an icon' d='Modules.M4pmegamenu.Admin'}</strong>
      <button type="button" class="m4p-mm-modal__close" aria-label="{l s='Close' d='Modules.M4pmegamenu.Admin'}">&times;</button>
    </div>
    <div class="m4p-mm-modal__search">
      <input type="search" id="m4p-menu-icon-search" class="form-control"
        aria-label="{l s='Filter by name' d='Modules.M4pmegamenu.Admin'}"
        placeholder="{l s='Filter by name' d='Modules.M4pmegamenu.Admin'}">
    </div>
    <div class="m4p-mm-modal__grid" id="m4p-menu-icon-grid"></div>
    <p class="text-muted m4p-mm-modal__empty" id="m4p-menu-icon-empty" hidden>
      {l s='No icon matches.' d='Modules.M4pmegamenu.Admin'}
    </p>
  </div>
</div>
