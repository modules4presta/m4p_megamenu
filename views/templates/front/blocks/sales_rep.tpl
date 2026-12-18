{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-b m4p-b--rep">
  {if $block.heading}<p class="m4p-b__h" role="heading" aria-level="3">{$block.heading|escape:'html':'UTF-8'}</p>{/if}
  <ul class="m4p-b__list">
    {if $block.phone}<li><a href="tel:{$block.phone_href|escape:'html':'UTF-8'}">{include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='phone' icon_class='m4p-menu__icon'}<span>{$block.phone|escape:'html':'UTF-8'}</span></a></li>{/if}
    {if $block.email}<li><a href="mailto:{$block.email|escape:'html':'UTF-8'}">{include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='mail' icon_class='m4p-menu__icon'}<span>{$block.email|escape:'html':'UTF-8'}</span></a></li>{/if}
  </ul>
</div>
