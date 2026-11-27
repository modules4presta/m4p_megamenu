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
            {if $entry.children}
              <button type="button" class="m4p-menu__drawer-open" aria-expanded="false">
                <span>{$entry.label|escape:'html':'UTF-8'}</span><svg class="m4p-menu__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
              </button>
              <ul class="m4p-menu__drawer-list" data-level="1" hidden>
                {if $entry.url}
                  <li class="m4p-menu__drawer-item">
                    <a class="m4p-menu__drawer-link m4p-menu__drawer-link--all" href="{$entry.url|escape:'html':'UTF-8'}">
                      {l s='Everything in %s' sprintf=[$entry.label|escape:'html':'UTF-8'] d='Modules.M4pmegamenu.Shop'}
                    </a>
                  </li>
                {/if}
                {foreach from=$entry.children item=column}
                  {if $column.devices == 1}{continue}{/if}
                  {if $column.children}
                    <li class="m4p-menu__drawer-item">
                      <button type="button" class="m4p-menu__drawer-open" aria-expanded="false">
                        <span>{$column.label|escape:'html':'UTF-8'}</span><svg class="m4p-menu__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"></path></svg>
                      </button>
                      <ul class="m4p-menu__drawer-list" data-level="2" hidden>
                        {if $column.url}
                          <li class="m4p-menu__drawer-item">
                            <a class="m4p-menu__drawer-link m4p-menu__drawer-link--all" href="{$column.url|escape:'html':'UTF-8'}">
                              {l s='Everything in %s' sprintf=[$column.label|escape:'html':'UTF-8'] d='Modules.M4pmegamenu.Shop'}
                            </a>
                          </li>
                        {/if}
                        {foreach from=$column.children item=link}
                          {if $link.devices != 1}
                            <li class="m4p-menu__drawer-item">{include file="module:m4p_megamenu/views/templates/front/link.tpl" node=$link class="m4p-menu__drawer-link"}</li>
                          {/if}
                        {/foreach}
                      </ul>
                    </li>
                  {else}
                    <li class="m4p-menu__drawer-item">{include file="module:m4p_megamenu/views/templates/front/link.tpl" node=$column class="m4p-menu__drawer-link"}</li>
                  {/if}
                {/foreach}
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
