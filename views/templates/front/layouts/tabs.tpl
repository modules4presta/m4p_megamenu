{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-panel m4p-panel--tabs">
  <div class="m4p-panel__rail" role="tablist" aria-orientation="vertical"
    aria-label="{l s='Sections' d='Modules.M4pmegamenu.Shop'}">
    {foreach from=$entry.children item=column name=tabs}
      {assign var=index value=$smarty.foreach.tabs.index}
      <button type="button" class="m4p-panel__tab{if $column.devices == 1} m4p-menu--desktop-only{/if}{if $column.devices == 2} m4p-menu--mobile-only{/if}"
        role="tab" id="m4p-tab-{$entry.id|intval}-{$index|intval}"
        aria-controls="m4p-pane-{$entry.id|intval}-{$index|intval}"
        aria-selected="{if $index == 0}true{else}false{/if}" tabindex="{if $index == 0}0{else}-1{/if}">
        {if $column.icon_svg}{$column.icon_svg nofilter}{/if}
        <span class="m4p-menu__label">{$column.label|escape:'html':'UTF-8'}</span>
      </button>
    {/foreach}
  </div>

  <div class="m4p-panel__panes">
    {foreach from=$entry.children item=column name=panes}
      {assign var=index value=$smarty.foreach.panes.index}
      <div class="m4p-panel__pane" role="tabpanel" id="m4p-pane-{$entry.id|intval}-{$index|intval}"
        aria-labelledby="m4p-tab-{$entry.id|intval}-{$index|intval}"{if $index != 0} hidden{/if}>
        <div class="m4p-panel__pane-head">
          {if $column.url}
            <a class="m4p-panel__pane-title" href="{$column.url|escape:'html':'UTF-8'}">{$column.label|escape:'html':'UTF-8'}</a>
          {else}
            <strong class="m4p-panel__pane-title">{$column.label|escape:'html':'UTF-8'}</strong>
          {/if}
          {if $column.description}<p class="m4p-panel__pane-desc">{$column.description|escape:'html':'UTF-8'}</p>{/if}
        </div>

        {if $column.children}
          <ul class="m4p-panel__links m4p-panel__links--cards">
            {foreach from=$column.children item=link}
              <li{if $link.devices == 1} class="m4p-menu--desktop-only"{/if}{if $link.devices == 2} class="m4p-menu--mobile-only"{/if}>{include file="module:m4p_megamenu/views/templates/front/link.tpl" node=$link class="m4p-panel__link"}</li>
            {/foreach}
          </ul>
        {/if}
      </div>
    {/foreach}
  </div>

  {if $entry.promo}
    <aside class="m4p-panel__side">{include file="module:m4p_megamenu/views/templates/front/zones/promo.tpl" promo=$entry.promo}</aside>
  {/if}
  {hook h='displayM4pMenuPanelZone' id_menu_item=$entry.id}
</div>
