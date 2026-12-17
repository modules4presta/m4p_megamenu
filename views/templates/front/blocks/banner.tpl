{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{if $block.url}<a class="m4p-b m4p-b--banner" href="{$block.url|escape:'html':'UTF-8'}">{else}<div class="m4p-b m4p-b--banner">{/if}
  {if $block.image}
    <picture class="m4p-banner__img">
      {if $block.image.avif}<source type="image/avif" srcset="{$block.image.avif|escape:'html':'UTF-8'}">{/if}
      {if $block.image.webp}<source type="image/webp" srcset="{$block.image.webp|escape:'html':'UTF-8'}">{/if}
      <img src="{$block.image.src|escape:'html':'UTF-8'}" alt="{$block.alt|default:''|escape:'html':'UTF-8'}"{if $block.image.width} width="{$block.image.width|intval}" height="{$block.image.height|intval}"{/if} loading="lazy" decoding="async">
    </picture>
  {/if}
  {if $block.title || $block.text || $block.cta}
    <span class="m4p-banner__body">
      {if $block.title}<span class="m4p-banner__title">{$block.title|escape:'html':'UTF-8'}</span>{/if}
      {if $block.text}<span class="m4p-banner__text">{$block.text|escape:'html':'UTF-8'}</span>{/if}
      {if $block.cta && $block.url}<span class="m4p-banner__cta">{$block.cta|escape:'html':'UTF-8'}</span>{/if}
    </span>
  {/if}
{if $block.url}</a>{else}</div>{/if}
