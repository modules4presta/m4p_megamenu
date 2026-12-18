{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-b m4p-b--heading{if $block.separator} m4p-b--line{/if}">
  {if $block.text}<p class="m4p-b__title" role="heading" aria-level="3">{$block.text|escape:'html':'UTF-8'}</p>{/if}
</div>
