{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-b m4p-b--brands">
  {if $block.heading}<p class="m4p-b__h" role="heading" aria-level="3">{$block.heading|escape:'html':'UTF-8'}</p>{/if}
  <ul class="m4p-b__brands">
    {foreach from=$block.items item=brand}
      <li>
        <a href="{$brand.url|escape:'html':'UTF-8'}" title="{$brand.name|escape:'html':'UTF-8'}">
          {if $brand.image}
            <picture>
              {if $brand.image_webp}<source type="image/webp" srcset="{$brand.image_webp|escape:'html':'UTF-8'}{if $brand.image_webp_2x} 1x, {$brand.image_webp_2x|escape:'html':'UTF-8'} 2x{/if}">{/if}
              <img src="{$brand.image|escape:'html':'UTF-8'}"{if $brand.image_2x} srcset="{$brand.image|escape:'html':'UTF-8'} 1x, {$brand.image_2x|escape:'html':'UTF-8'} 2x"{/if} alt="{$brand.name|escape:'html':'UTF-8'}" width="98" height="98" loading="lazy" decoding="async">
            </picture>
          {else}
            <span>{$brand.name|escape:'html':'UTF-8'}</span>
          {/if}
        </a>
      </li>
    {/foreach}
  </ul>
</div>
