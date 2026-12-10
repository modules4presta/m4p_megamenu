{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<nav class="m4p-menu m4p-menu--align-{$m4p_align|escape:'html':'UTF-8'} m4p-menu--bar-{$m4p_bar_position|escape:'html':'UTF-8'} m4p-menu--anim-{$m4p_anim|escape:'html':'UTF-8'}"
  data-open-delay="{$m4p_open_delay|intval}"
  data-close-delay="{$m4p_close_delay|intval}"
  data-trigger="{$m4p_trigger|escape:'html':'UTF-8'}"
  aria-label="{l s='Main menu' d='Modules.M4pmegamenu.Shop'}">
  <div class="m4p-menu__wrap">
    <button type="button" class="m4p-menu__burger" aria-expanded="false" aria-controls="m4p-menu-drawer">
      <span class="m4p-menu__burger-bars" aria-hidden="true"></span>
      <span>{l s='Menu' d='Modules.M4pmegamenu.Shop'}</span>
    </button>

    <ul class="m4p-menu__bar">
      {foreach from=$m4p_menu item=entry}
        <li class="m4p-menu__entry{if $entry.has_panel} m4p-menu__entry--panel{/if}{if $entry.devices == 1} m4p-menu--desktop-only{/if}{if $entry.devices == 2} m4p-menu--mobile-only{/if}"
          data-entry="{$entry.id|intval}">
          {include file="module:m4p_megamenu/views/templates/front/link.tpl" node=$entry class="m4p-menu__link" desc=false}

          {if $entry.has_panel && ($entry.children || $entry.promo)}
            <button type="button" class="m4p-menu__toggle" aria-expanded="false" aria-controls="m4p-panel-{$entry.id|intval}">
              <span class="sr-only">{l s='Open the panel' d='Modules.M4pmegamenu.Shop'}</span>
              <span class="m4p-menu__chevron" aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg></span>
            </button>
            <div class="m4p-menu__panel" id="m4p-panel-{$entry.id|intval}" hidden>
              {if $entry.layout == 'split'}
                {include file="module:m4p_megamenu/views/templates/front/layouts/split.tpl" entry=$entry}
              {elseif $entry.layout == 'tabs'}
                {include file="module:m4p_megamenu/views/templates/front/layouts/tabs.tpl" entry=$entry}
              {else}
                {include file="module:m4p_megamenu/views/templates/front/layouts/classic.tpl" entry=$entry}
              {/if}
            </div>
          {elseif $entry.children}
            <ul class="m4p-menu__dropdown" hidden>
              {foreach from=$entry.children item=child}
                <li{if $child.devices == 1} class="m4p-menu--desktop-only"{/if}{if $child.devices == 2} class="m4p-menu--mobile-only"{/if}>{include file="module:m4p_megamenu/views/templates/front/link.tpl" node=$child class="m4p-menu__dropdown-link"}</li>
              {/foreach}
            </ul>
          {/if}
        </li>
      {/foreach}
    </ul>
    <span class="m4p-menu__ind" aria-hidden="true"></span>
  </div>

  {include file="module:m4p_megamenu/views/templates/front/drawer.tpl" entries=$m4p_menu}
</nav>
