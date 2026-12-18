{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{if $m4p_phone|default:false}
  <ul class="dw-rows">
    {if $block.category.url}<li class="all"><a href="{$block.category.url|escape:'html':'UTF-8'}">{if $block.own}{l s='Show the whole category' d='Modules.M4pmegamenu.Shop'}{else}{$block.category.label|escape:'html':'UTF-8'}{/if}</a></li>{/if}
    {foreach from=$block.groups item=group}
      <li><a href="{$group.url|escape:'html':'UTF-8'}">{$group.label|escape:'html':'UTF-8'}{if $block.show_count}<small>{$group.count|intval}</small>{/if}</a></li>
    {/foreach}
  </ul>
{else}
<div class="m4p-b m4p-b--tree">
  {if $block.heading}{assign var=m4p_head_label value=$block.heading}{else}{assign var=m4p_head_label value=$block.category.label}{/if}
  {include file="module:m4p_megamenu/views/templates/front/_partials/panel-head.tpl" head_url=$block.category.url head_label=$m4p_head_label head_count=$block.category.count head_show_count=$block.show_count}
  <div class="m4p-mega__groups m4p-tree--cols-{$block.columns|intval}">
    {foreach from=$block.groups item=group}
      <section class="m4p-mg">
        <div role="heading" aria-level="3">
          <a class="m4p-mg__h" href="{$group.url|escape:'html':'UTF-8'}">
            <span>
              {$group.label|escape:'html':'UTF-8'}
              {if $block.show_count}<small>{include file="module:m4p_megamenu/views/templates/front/_partials/product-count.tpl" count=$group.count}</small>{/if}
            </span>
          </a>
        </div>
        {if $group.products}
          <ul>
            {foreach from=$group.products item=link}
              <li><a href="{$link.url|escape:'html':'UTF-8'}">{$link.label|escape:'html':'UTF-8'}</a></li>
            {/foreach}
          </ul>
        {/if}
      </section>
    {/foreach}
  </div>
</div>
{/if}
