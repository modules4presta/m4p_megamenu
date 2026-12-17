{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{foreach from=$entry.panel.blocks item=block}
  {if $block.phone}
    {if $block.type == 'category_tree'}
      {include file="module:m4p_megamenu/views/templates/front/blocks/category_tree.tpl" block=$block entry=$entry m4p_phone=true}
    {else}
      <div class="m4p-dwb m4p-dwb--{$block.type|escape:'html':'UTF-8'}">
        {include file=$block.tpl|default:"module:m4p_megamenu/views/templates/front/blocks/`$block.type`.tpl" block=$block entry=$entry m4p_phone=true}
      </div>
    {/if}
  {/if}
{/foreach}
