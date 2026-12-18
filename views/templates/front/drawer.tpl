{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="m4p-menu__drawer" id="m4p-menu-drawer" hidden>
  <div class="m4p-menu__drawer-head">
    <button type="button" class="m4p-menu__drawer-back" hidden>
      <svg class="m4p-menu__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 6-6 6 6 6"></path></svg> <span class="m4p-menu__drawer-back-label"></span>
    </button>
    <strong class="m4p-menu__drawer-title" data-root="{l s='Menu' d='Modules.M4pmegamenu.Shop'}">{l s='Menu' d='Modules.M4pmegamenu.Shop'}</strong>
    <button type="button" class="m4p-menu__drawer-close" aria-label="{l s='Close the menu' d='Modules.M4pmegamenu.Shop'}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"></path></svg></button>
  </div>

  <div class="m4p-menu__drawer-body">
    <ul class="m4p-menu__drawer-list" data-level="0">
      {foreach from=$entries item=entry}
        {if $entry.devices != 1}
          <li class="m4p-menu__drawer-item">
            {if ($entry.panel && $entry.panel.phone) || ($entry.children && !$entry.has_panel)}
              <button type="button" class="m4p-menu__drawer-open" aria-expanded="false">
                <span>{$entry.label|escape:'html':'UTF-8'}</span><svg class="m4p-menu__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
              </button>
              <ul class="m4p-menu__drawer-list" data-level="1" hidden>
                {if $entry.url}
                  <li class="m4p-menu__drawer-item">
                    <a class="m4p-menu__drawer-link m4p-menu__drawer-link--all" href="{$entry.url|escape:'html':'UTF-8'}">
                      {l s='Everything in %s' sprintf=[$entry.label|htmlspecialchars] d='Modules.M4pmegamenu.Shop'}
                    </a>
                  </li>
                {/if}
                {if $entry.panel}
                  {foreach from=$entry.panel.blocks item=block}
                    {if !$block.phone}{continue}{/if}
                    {if $block.type == 'category_tree'}
                      {foreach from=$block.groups item=group}
                        {if $group.products}
                          <li class="m4p-menu__drawer-item">
                            <button type="button" class="m4p-menu__drawer-open" aria-expanded="false">
                              <span>{$group.label|escape:'html':'UTF-8'}</span><svg class="m4p-menu__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
                            </button>
                            <ul class="m4p-menu__drawer-list" data-level="2" hidden>
                              <li class="m4p-menu__drawer-item">
                                <a class="m4p-menu__drawer-link m4p-menu__drawer-link--all" href="{$group.url|escape:'html':'UTF-8'}">
                                  {l s='Everything in %s' sprintf=[$group.label|htmlspecialchars] d='Modules.M4pmegamenu.Shop'}
                                </a>
                              </li>
                              {foreach from=$group.products item=link}
                                <li class="m4p-menu__drawer-item"><a class="m4p-menu__drawer-link" href="{$link.url|escape:'html':'UTF-8'}"><span class="m4p-menu__label">{$link.label|escape:'html':'UTF-8'}</span></a></li>
                              {/foreach}
                            </ul>
                          </li>
                        {else}
                          <li class="m4p-menu__drawer-item"><a class="m4p-menu__drawer-link" href="{$group.url|escape:'html':'UTF-8'}"><span class="m4p-menu__label">{$group.label|escape:'html':'UTF-8'}</span></a></li>
                        {/if}
                      {/foreach}
                    {else}
                      <li class="m4p-menu__drawer-item m4p-dwb m4p-dwb--{$block.type|escape:'html':'UTF-8'}">
                        {include file=$block.tpl|default:"module:m4p_megamenu/views/templates/front/blocks/`$block.type`.tpl" block=$block entry=$entry m4p_phone=true}
                      </li>
                    {/if}
                  {/foreach}
                {else}
                  {foreach from=$entry.children item=link}
                    {if $link.devices != 1}
                      <li class="m4p-menu__drawer-item">{include file="module:m4p_megamenu/views/templates/front/link.tpl" node=$link class="m4p-menu__drawer-link"}</li>
                    {/if}
                  {/foreach}
                {/if}
              </ul>
            {else}
              {include file="module:m4p_megamenu/views/templates/front/link.tpl" node=$entry class="m4p-menu__drawer-link"}
            {/if}
          </li>
        {/if}
      {/foreach}
    </ul>
  </div>
</div>
