{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-b m4p-b--links">
  {if $block.heading}<p class="m4p-b__h" role="heading" aria-level="3">{$block.heading|escape:'html':'UTF-8'}</p>{/if}
  <ul class="m4p-b__list">
    {foreach from=$block.items item=link}
      {if ($m4p_phone && !$link.phone) || (!$m4p_phone && !$link.desktop)}{continue}{/if}
      <li><a href="{$link.url|escape:'html':'UTF-8'}"{if $link.target_blank} target="_blank"{/if}{if $link.target_blank || $link.nofollow} rel="{if $link.target_blank}noopener{/if}{if $link.target_blank && $link.nofollow} {/if}{if $link.nofollow}nofollow{/if}"{/if}>{include file="module:m4p_megamenu/views/templates/front/_partials/menu-icon.tpl" node=$link}<span>{$link.label|escape:'html':'UTF-8'}</span></a></li>
    {/foreach}
  </ul>
</div>
