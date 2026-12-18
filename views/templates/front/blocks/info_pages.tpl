{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-b m4p-b--pages">
  {if $block.heading}<p class="m4p-b__h" role="heading" aria-level="3">{$block.heading|escape:'html':'UTF-8'}</p>{/if}
  <ul class="m4p-b__list">
    {foreach from=$block.items item=page}
      <li><a href="{$page.url|escape:'html':'UTF-8'}"><span>{$page.label|escape:'html':'UTF-8'}</span></a></li>
    {/foreach}
  </ul>
</div>
