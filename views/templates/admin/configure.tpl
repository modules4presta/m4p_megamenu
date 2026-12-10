{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="panel m4p-mm-status">
  <div class="panel-heading">
    <i class="icon-sitemap"></i> {l s='Shop menu' d='Modules.M4pmegamenu.Admin'}
  </div>

  <table class="table">
    <tbody>
      <tr>
        <th>{l s='Module role' d='Modules.M4pmegamenu.Admin'}</th>
        <td>
          {if $m4p_mm_status.mode == 'menu'}
            {l s='Draws the menu and its panels' d='Modules.M4pmegamenu.Admin'}
          {else}
            {l s='Publishes the menu data for the theme' d='Modules.M4pmegamenu.Admin'}
          {/if}
        </td>
      </tr>
      <tr>
        <th>{l s='Items in this shop menu' d='Modules.M4pmegamenu.Admin'}</th>
        <td>
          {if $m4p_mm_status.schema}
            {$m4p_mm_status.items|intval}
          {else}
            <span class="badge badge-danger">{l s='the menu tables are missing' d='Modules.M4pmegamenu.Admin'}</span>
          {/if}
        </td>
      </tr>
      <tr>
        <th>ps_mainmenu</th>
        <td>
          {if $m4p_mm_status.mainmenu}
            {l s='Installed' d='Modules.M4pmegamenu.Admin'}
            {if $m4p_mm_status.hooks}
              <span class="badge badge-warning">{l s='draws the menu on' d='Modules.M4pmegamenu.Admin'} {$m4p_mm_status.hooks|escape:'html':'UTF-8'}</span>
            {else}
              <span class="badge badge-success">{l s='off the storefront hooks' d='Modules.M4pmegamenu.Admin'}</span>
            {/if}
            · {$m4p_mm_status.entries|intval} {l s='entries to import' d='Modules.M4pmegamenu.Admin'}
          {else}
            {l s='Not installed' d='Modules.M4pmegamenu.Admin'}
          {/if}
        </td>
      </tr>
    </tbody>
  </table>

  <form method="post" class="m4p-mm-settings">
    <div class="form-group">
      <label>{l s='Module role' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_mode">
        <option value="menu"{if $m4p_mm_status.mode == 'menu'} selected{/if}>{l s='Draws the menu and its panels' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="data"{if $m4p_mm_status.mode != 'menu'} selected{/if}>{l s='Publishes the menu data for the theme' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
    </div>

    <div class="form-group">
      <label>{l s='Look of the menu' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_style">
        <option value="bar"{if $m4p_mm_status.style == 'bar'} selected{/if}>{l s='Menu bar with a panel under each entry' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="row"{if $m4p_mm_status.style == 'row'} selected{/if}>{l s='Category row with a full-width panel and a recommended product' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
      <p class="help-block">{l s='In the category row, entries with a panel open it and the others stand on the right as links. The look comes from the theme.' d='Modules.M4pmegamenu.Admin'}</p>
    </div>

    <div class="form-group">
      <label>{l s='Pack of the recommended product' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_feature_pack">
        <option value="0">{l s='Not shown' d='Modules.M4pmegamenu.Admin'}</option>
        {foreach from=$m4p_mm_status.features item=feature}
          <option value="{$feature.id_feature|intval}"{if $m4p_mm_status.feature_pack == $feature.id_feature} selected{/if}>{$feature.name|escape:'html':'UTF-8'}</option>
        {/foreach}
      </select>
    </div>

    <div class="form-group">
      <label>{l s='Unit of the price' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_feature_unit">
        <option value="0">{l s='Not shown' d='Modules.M4pmegamenu.Admin'}</option>
        {foreach from=$m4p_mm_status.features item=feature}
          <option value="{$feature.id_feature|intval}"{if $m4p_mm_status.feature_unit == $feature.id_feature} selected{/if}>{$feature.name|escape:'html':'UTF-8'}</option>
        {/foreach}
      </select>
      <p class="help-block">{l s='Product features shown with the recommended product: the pack next to the reference, the unit after the price, for example "/ kg".' d='Modules.M4pmegamenu.Admin'}</p>
    </div>

    <div class="form-group">
      <label>{l s='Hook the theme draws it on' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_hook">
        {foreach from=$m4p_mm_status.mounts item=mount}
          <option value="{$mount|escape:'html':'UTF-8'}"{if $m4p_mm_status.hook == $mount} selected{/if}>{$mount|escape:'html':'UTF-8'}</option>
        {/foreach}
      </select>
      <p class="help-block">
        {l s='A theme that calls no hook from this list places the menu itself with {widget name=\'m4p_megamenu\'}.' d='Modules.M4pmegamenu.Admin'}
      </p>
    </div>

    <div class="form-group">
      <label>{l s='Opening' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_trigger">
        <option value="hover"{if $m4p_mm_status.trigger == 'hover'} selected{/if}>{l s='On hover and on keyboard focus' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="click"{if $m4p_mm_status.trigger == 'click'} selected{/if}>{l s='On click' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
    </div>

    <div class="form-group m4p-mm-settings__delays">
      <label>{l s='Opens after' d='Modules.M4pmegamenu.Admin'}</label>
      <input type="number" class="form-control" name="m4p_open_delay" min="0" max="2000" value="{$m4p_mm_status.open_delay|intval}">
      <label>{l s='Closes after' d='Modules.M4pmegamenu.Admin'}</label>
      <input type="number" class="form-control" name="m4p_close_delay" min="0" max="2000" value="{$m4p_mm_status.close_delay|intval}">
      <span class="help-block">{l s='milliseconds' d='Modules.M4pmegamenu.Admin'}</span>
    </div>

    <div class="form-group">
      <label>{l s='Animation' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_anim">
        <option value="none"{if $m4p_mm_status.anim == 'none'} selected{/if}>{l s='None' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="fade"{if $m4p_mm_status.anim == 'fade'} selected{/if}>{l s='Fade in' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="slide"{if $m4p_mm_status.anim == 'slide'} selected{/if}>{l s='Slide down' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
    </div>

    <div class="form-group">
      <label>{l s='Panel width' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_align">
        <option value="entry"{if $m4p_mm_status.align == 'entry'} selected{/if}>{l s='As wide as its contents, from the entry' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="full"{if $m4p_mm_status.align == 'full'} selected{/if}>{l s='Across the menu' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
    </div>

    <div class="form-group">
      <label>{l s='Menu bar position' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_bar_position">
        <option value="content"{if $m4p_mm_status.bar_position == 'content'} selected{/if}>{l s='In line with the page content' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="center"{if $m4p_mm_status.bar_position == 'center'} selected{/if}>{l s='Centred' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
    </div>

    <div class="form-group">
      <label>{l s='Subtitle of a category in a panel' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_cat_lead">
        <option value=""{if $m4p_mm_status.cat_lead == ''} selected{/if}>{l s='Only what the menu editor holds' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="description"{if $m4p_mm_status.cat_lead == 'description'} selected{/if}>{l s='Category description' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="additional_description"{if $m4p_mm_status.cat_lead == 'additional_description'} selected{/if}>{l s='Additional description of the category' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="meta_description"{if $m4p_mm_status.cat_lead == 'meta_description'} selected{/if}>{l s='Meta description of the category' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
      <p class="help-block">{l s='Tags are removed and the text is cut to 160 characters. A subtitle entered in the menu editor is kept.' d='Modules.M4pmegamenu.Admin'}</p>
    </div>

    <div class="form-group">
      <label>{l s='Subtitle of a product in a panel' d='Modules.M4pmegamenu.Admin'}</label>
      <select class="form-control fixed-width-xxl" name="m4p_product_lead">
        <option value=""{if $m4p_mm_status.product_lead == ''} selected{/if}>{l s='Only what the menu editor holds' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="description_short"{if $m4p_mm_status.product_lead == 'description_short'} selected{/if}>{l s='Short description of the product' d='Modules.M4pmegamenu.Admin'}</option>
        <option value="meta_description"{if $m4p_mm_status.product_lead == 'meta_description'} selected{/if}>{l s='Meta description of the product' d='Modules.M4pmegamenu.Admin'}</option>
      </select>
    </div>

    <button type="submit" name="m4p_mm_settings" value="1" class="btn btn-primary">
      <i class="process-icon-save"></i> {l s='Save the settings' d='Modules.M4pmegamenu.Admin'}
    </button>
  </form>

  {if !$m4p_mm_status.schema}
    <div class="alert alert-danger">
      {l s='This shop has the module files but not its tables, which happens when a database from before this version is restored. Use the button below; nothing else works until the tables are there.' d='Modules.M4pmegamenu.Admin'}
    </div>
  {/if}

  {if $m4p_mm_status.mainmenu && $m4p_mm_status.hooks && $m4p_mm_status.mode == 'menu'}
    <div class="alert alert-warning">
      {l s='Two menus are on the storefront. Take ps_mainmenu off its hooks once this menu is the one you want.' d='Modules.M4pmegamenu.Admin'}
    </div>
  {/if}

  <form method="post">
    <label class="m4p-mm-confirm">
      <input type="checkbox" name="m4p_mm_confirm" value="1">
      <span>{l s='I know these actions replace the menu of this shop.' d='Modules.M4pmegamenu.Admin'}</span>
    </label>

    <div class="m4p-mm-actions">
      {if $m4p_mm_status.editor}
        <a href="{$m4p_mm_status.editor|escape:'html':'UTF-8'}" class="btn btn-primary">
          <i class="icon-sitemap"></i> {l s='Open the menu editor' d='Modules.M4pmegamenu.Admin'}
        </a>
      {/if}
      <button type="submit" name="m4p_mm_import" value="1" class="btn btn-default"{if !$m4p_mm_status.mainmenu} disabled{/if}>
        <i class="icon-download"></i> {l s='Fill the menu from ps_mainmenu' d='Modules.M4pmegamenu.Admin'}
      </button>
      <button type="submit" name="m4p_mm_migrate" value="1" class="btn btn-default">
        <i class="icon-random"></i> {l s='Move the configured panels into the menu' d='Modules.M4pmegamenu.Admin'}
      </button>
      <button type="submit" name="m4p_mm_repair" value="1" class="btn btn-default" formnovalidate>
        <i class="icon-wrench"></i> {l s='Add missing tables, hooks and the back-office page' d='Modules.M4pmegamenu.Admin'}
      </button>
      <button type="submit" name="m4p_mm_unhook" value="1" class="btn btn-default"{if !$m4p_mm_status.hooks} disabled{/if}>
        <i class="icon-unlink"></i> {l s='Take ps_mainmenu off the storefront' d='Modules.M4pmegamenu.Admin'}
      </button>
    </div>
  </form>
</div>
