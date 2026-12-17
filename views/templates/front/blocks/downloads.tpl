{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-b m4p-b--downloads">
  {if $block.heading}<p class="m4p-b__h" role="heading" aria-level="3">{$block.heading|escape:'html':'UTF-8'}</p>{/if}
  <ul class="m4p-b__list">
    {foreach from=$block.items item=file}
      <li><a href="{$file.url|escape:'html':'UTF-8'}" rel="nofollow">{include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='file-text' icon_class='m4p-menu__icon'}<span>{$file.name|escape:'html':'UTF-8'}<small>{if $file.extension}{$file.extension|escape:'html':'UTF-8'}, {/if}{$file.size|escape:'html':'UTF-8'}</small></span></a></li>
    {/foreach}
  </ul>
</div>
