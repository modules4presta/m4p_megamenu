{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *
 * One drawer level per category with a panel: back, its name, the whole
 * category and its groups with the number of products.
 *}
{foreach from=$m4p_menu item=entry}
  {if $entry.devices == 1 || !$entry.has_panel || !$entry.children}{continue}{/if}
  <div class="dw-lv" data-lv="{$entry.id|intval}" hidden>
    <button class="dw-back" type="button" data-back>{include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='chevron-left'}{l s='Back' d='Modules.M4pmegamenu.Shop'}</button>
    <p class="dw-t">{$entry.label|escape:'html':'UTF-8'}</p>
    <ul class="dw-rows">
      {if $entry.url}<li class="all"><a href="{$entry.url|escape:'html':'UTF-8'}">{l s='Show the whole category' d='Modules.M4pmegamenu.Shop'}</a></li>{/if}
      {foreach from=$entry.children item=group}
        {if $group.devices == 1 || !$group.url}{continue}{/if}
        <li><a href="{$group.url|escape:'html':'UTF-8'}">{$group.label|escape:'html':'UTF-8'}{if isset($group.count)}<small>{$group.count|intval}</small>{/if}</a></li>
      {/foreach}
    </ul>
  </div>
{/foreach}
