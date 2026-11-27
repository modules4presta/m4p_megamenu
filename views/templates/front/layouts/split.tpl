{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-panel m4p-panel--split">
  {include file="module:m4p_megamenu/views/templates/front/zones/columns.tpl" columns=$entry.children}
  {if $entry.promo}
    <aside class="m4p-panel__side">{include file="module:m4p_megamenu/views/templates/front/zones/promo.tpl" promo=$entry.promo}</aside>
  {/if}
  {hook h='displayM4pMenuPanelZone' id_menu_item=$entry.id}
</div>
