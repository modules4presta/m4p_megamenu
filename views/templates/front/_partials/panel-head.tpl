{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-mega__h" role="heading" aria-level="2">
  <a class="m4p-mega__all" href="{$head_url|escape:'html':'UTF-8'}">
    {$head_label|escape:'html':'UTF-8'}
    {if $head_show_count}<span>({$head_count|intval})</span>{/if}
    {include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='chevron-right'}
  </a>
</div>
