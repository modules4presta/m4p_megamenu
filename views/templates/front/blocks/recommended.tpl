{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<aside class="m4p-mp" aria-label="{l s='Recommended product' d='Modules.M4pmegamenu.Shop'}">
  <p class="m4p-mp__k">{if $block.kicker}{$block.kicker|escape:'html':'UTF-8'}{elseif $entry.type == 'category'}{l s='Recommended in this category' d='Modules.M4pmegamenu.Shop'}{else}{l s='Recommended product' d='Modules.M4pmegamenu.Shop'}{/if}</p>
  {include file='catalog/_partials/miniatures/product.tpl' product=$block.product compact=true}
</aside>
