{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{foreach from=$m4p_menu item=entry}
  {if $entry.devices == 1 || !$entry.panel || !$entry.panel.phone}{continue}{/if}
  <div class="dw-lv" data-lv="{$entry.id|intval}" hidden>
    <button class="dw-back" type="button" data-back>{include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='chevron-left'}{l s='Back' d='Modules.M4pmegamenu.Shop'}</button>
    {if $entry.panel.title_link}
      <a class="dw-t" href="{$entry.url|escape:'html':'UTF-8'}"{if $entry.target_blank} target="_blank"{/if}{if $entry.target_blank || $entry.nofollow} rel="{if $entry.target_blank}noopener{/if}{if $entry.target_blank && $entry.nofollow} {/if}{if $entry.nofollow}nofollow{/if}"{/if}>{$entry.label|escape:'html':'UTF-8'}{include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='chevron-right'}</a>
    {else}
      <p class="dw-t">{$entry.label|escape:'html':'UTF-8'}</p>
    {/if}
    {include file="module:m4p_megamenu/views/templates/front/_partials/panel-phone.tpl" entry=$entry}
  </div>
{/foreach}
