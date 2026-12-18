{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<p class="dw-h">{l s='Categories' d='Modules.M4pmegamenu.Shop'}</p>
<ul class="dw-cats">
  {foreach from=$m4p_menu item=entry}
    {if $entry.devices == 1 || !$entry.has_panel || (!($entry.panel && $entry.panel.phone) && !$entry.url)}{continue}{/if}
    <li>
      {if $entry.panel && $entry.panel.phone}
        <button type="button" data-dl="{$entry.id|intval}">
      {else}
        <a href="{$entry.url|escape:'html':'UTF-8'}">
      {/if}
        {if !empty($entry.image)}<picture>{if !empty($entry.image_webp)}<source srcset="{$entry.image_webp|escape:'html':'UTF-8'}" type="image/webp">{/if}<img src="{$entry.image|escape:'html':'UTF-8'}" alt="" width="40" height="40" loading="lazy" decoding="async"></picture>{/if}
        <span>{if empty($entry.image)}{include file="module:m4p_megamenu/views/templates/front/_partials/menu-icon.tpl" node=$entry}{/if}{$entry.label|escape:'html':'UTF-8'}{include file="module:m4p_megamenu/views/templates/front/_partials/badge.tpl" node=$entry}</span>
        {include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='chevron-right'}
      {if $entry.panel && $entry.panel.phone}</button>{else}</a>{/if}
    </li>
  {/foreach}
</ul>
{capture name=m4p_hot}
  {foreach from=$m4p_menu item=entry}
    {if $entry.devices == 1 || $entry.has_panel || !$entry.url}{continue}{/if}
    <li><a href="{$entry.url|escape:'html':'UTF-8'}">{include file="module:m4p_megamenu/views/templates/front/_partials/menu-icon.tpl" node=$entry}{$entry.label|escape:'html':'UTF-8'}{include file="module:m4p_megamenu/views/templates/front/_partials/badge.tpl" node=$entry}</a></li>
  {/foreach}
{/capture}
{if $smarty.capture.m4p_hot|trim}<ul class="dw-hot">{$smarty.capture.m4p_hot nofilter}</ul>{/if}
