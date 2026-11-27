{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *
 * The categories of the phone drawer: the entries with a panel, each opening
 * its level (row-drawer-levels.tpl, [data-dl] = its id), and the other entries
 * as links. The drawer itself and the switching between levels belong to the theme.
 *}
<p class="dw-h">{l s='Categories' d='Modules.M4pmegamenu.Shop'}</p>
<ul class="dw-cats">
  {foreach from=$m4p_menu item=entry}
    {if $entry.devices == 1 || !$entry.has_panel}{continue}{/if}
    <li>
      {if $entry.children}
        <button type="button" data-dl="{$entry.id|intval}">
      {else}
        <a href="{$entry.url|escape:'html':'UTF-8'}">
      {/if}
        {if !empty($entry.image)}<picture>{if !empty($entry.image_webp)}<source srcset="{$entry.image_webp|escape:'html':'UTF-8'}" type="image/webp">{/if}<img src="{$entry.image|escape:'html':'UTF-8'}" alt="" width="40" height="40" loading="lazy" decoding="async"></picture>{/if}
        <span>{$entry.label|escape:'html':'UTF-8'}</span>
        {include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='chevron-right'}
      {if $entry.children}</button>{else}</a>{/if}
    </li>
  {/foreach}
</ul>
{capture name=m4p_hot}
  {foreach from=$m4p_menu item=entry}
    {if $entry.devices == 1 || $entry.has_panel || !$entry.url}{continue}{/if}
    <li><a href="{$entry.url|escape:'html':'UTF-8'}">{include file="module:m4p_megamenu/views/templates/front/_partials/menu-icon.tpl" node=$entry}{$entry.label|escape:'html':'UTF-8'}</a></li>
  {/foreach}
{/capture}
{if $smarty.capture.m4p_hot|trim}<ul class="dw-hot">{$smarty.capture.m4p_hot nofilter}</ul>{/if}
