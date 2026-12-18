{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-pl">
  {if $entry.panel.head}
    {include file="module:m4p_megamenu/views/templates/front/_partials/panel-head.tpl" head_url=$entry.url head_label=$entry.label head_count=$entry.count|default:0 head_show_count=isset($entry.count)}
  {/if}
  {foreach from=$entry.panel.rows item=m4p_row}
    {if !$m4p_row.desktop}{continue}{/if}
    <div class="m4p-pl__row">
      {foreach from=$m4p_row.cols item=m4p_col}
        <div class="m4p-pl__col m4p-col--span-{$m4p_col.width|intval}">
          {foreach from=$m4p_col.blocks item=block}
            {if $block.type == 'row'}
              {if $block.desktop}
                <div class="m4p-pl__row m4p-pl__row--inner">
                  {foreach from=$block.cols item=m4p_inner}
                    <div class="m4p-pl__col m4p-col--span-{$m4p_inner.width|intval}">
                      {foreach from=$m4p_inner.blocks item=m4p_block}
                        {if $m4p_block.desktop}
                          {include file=$m4p_block.tpl|default:"module:m4p_megamenu/views/templates/front/blocks/`$m4p_block.type`.tpl" block=$m4p_block entry=$entry m4p_phone=false}
                        {/if}
                      {/foreach}
                    </div>
                  {/foreach}
                </div>
              {/if}
            {elseif $block.desktop}
              {include file=$block.tpl|default:"module:m4p_megamenu/views/templates/front/blocks/`$block.type`.tpl" block=$block entry=$entry m4p_phone=false}
            {/if}
          {/foreach}
        </div>
      {/foreach}
    </div>
  {/foreach}
  {hook h='displayM4pMenuPanelZone' id_menu_item=$entry.id}
</div>
