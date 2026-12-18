{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<nav class="m4p-cats" aria-label="{l s='Categories' d='Modules.M4pmegamenu.Shop'}"
  data-open-delay="{$m4p_open_delay|intval}" data-close-delay="{$m4p_close_delay|intval}">
  <div class="m4p-cats__wrap">
    <ul class="m4p-cats__list">
      {foreach from=$m4p_menu item=entry}
        {if $entry.devices == 2}{continue}{/if}
        {if $entry.panel && $entry.panel.desktop}
          <li class="m4p-cats__item">
            <button class="m4p-cats__tab" type="button" aria-expanded="false" aria-controls="m4p-mega-{$entry.id|intval}">
              {include file="module:m4p_megamenu/views/templates/front/_partials/menu-icon.tpl" node=$entry}
              {$entry.label|escape:'html':'UTF-8'}
              {include file="module:m4p_megamenu/views/templates/front/_partials/badge.tpl" node=$entry}
              {include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='chevron-down' icon_class='m4p-cats__cv'}
            </button>
          </li>
        {elseif $entry.url}
          <li class="m4p-cats__hot">
            <a href="{$entry.url|escape:'html':'UTF-8'}"{if $entry.target_blank} target="_blank" rel="noopener{if $entry.nofollow} nofollow{/if}"{elseif $entry.nofollow} rel="nofollow"{/if}>
              {include file="module:m4p_megamenu/views/templates/front/_partials/menu-icon.tpl" node=$entry}
              {$entry.label|escape:'html':'UTF-8'}
              {include file="module:m4p_megamenu/views/templates/front/_partials/badge.tpl" node=$entry}
            </a>
          </li>
        {/if}
      {/foreach}
    </ul>
    <span class="m4p-cats__ind" aria-hidden="true"></span>
  </div>

  <div class="m4p-mshell" hidden>
    {foreach from=$m4p_menu item=entry}
      {if $entry.devices == 2 || !$entry.panel || !$entry.panel.desktop}{continue}{/if}
      <div class="m4p-mega" id="m4p-mega-{$entry.id|intval}" data-scroll-panel role="region" aria-label="{$entry.label|escape:'html':'UTF-8'}" hidden>
        <div class="m4p-mega__in">
          {include file="module:m4p_megamenu/views/templates/front/_partials/panel.tpl" entry=$entry}
        </div>
      </div>
    {/foreach}
  </div>
  {if $m4p_scrim}<div class="m4p-cats__scrim" hidden></div>{/if}
</nav>
