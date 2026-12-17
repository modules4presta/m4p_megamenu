{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-b m4p-b--products">
  {if $block.heading}<p class="m4p-b__h" role="heading" aria-level="3">{$block.heading|escape:'html':'UTF-8'}</p>{/if}
  <div class="m4p-b__products">
    {foreach from=$block.items item=product}
      {include file='catalog/_partials/miniatures/product.tpl' product=$product}
    {/foreach}
  </div>
</div>
