{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{if $promo.url}<a class="m4p-panel__promo" href="{$promo.url|escape:'html':'UTF-8'}">{else}<div class="m4p-panel__promo">{/if}
  {if $promo.image}
    <img class="m4p-panel__promo-image" src="{$promo.image|escape:'html':'UTF-8'}" alt="" loading="lazy" width="340" height="220">
  {/if}
  {if $promo.title}<span class="m4p-panel__promo-title">{$promo.title|escape:'html':'UTF-8'}</span>{/if}
  {if $promo.description}<span class="m4p-panel__promo-desc">{$promo.description|escape:'html':'UTF-8'}</span>{/if}
  {if $promo.cta}<span class="m4p-panel__promo-cta">{$promo.cta|escape:'html':'UTF-8'}</span>{/if}
{if $promo.url}</a>{else}</div>{/if}
