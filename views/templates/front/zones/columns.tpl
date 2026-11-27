{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-panel__cols">
  {foreach from=$columns item=column}
    <div class="m4p-panel__col{if $column.devices == 1} m4p-menu--desktop-only{/if}{if $column.devices == 2} m4p-menu--mobile-only{/if}">
      {include file="module:m4p_megamenu/views/templates/front/link.tpl" node=$column class="m4p-panel__col-head"}
      {if $column.children}
        <ul class="m4p-panel__links">
          {foreach from=$column.children item=link}
            <li{if $link.devices == 1} class="m4p-menu--desktop-only"{/if}{if $link.devices == 2} class="m4p-menu--mobile-only"{/if}>{include file="module:m4p_megamenu/views/templates/front/link.tpl" node=$link class="m4p-panel__link"}</li>
          {/foreach}
        </ul>
      {/if}
    </div>
  {/foreach}
</div>
