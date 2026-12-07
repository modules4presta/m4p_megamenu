{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *
 * The category row: entries with a panel open one shared full-width shell, the
 * other entries stand at the end of the row as links. Every link is in the page
 * source; views/js/row.js adds hover, the motion and the keyboard.
 *}
<nav class="m4p-cats" aria-label="{l s='Categories' d='Modules.M4pmegamenu.Shop'}"
  data-open-delay="{$m4p_open_delay|intval}" data-close-delay="{$m4p_close_delay|intval}">
  <div class="m4p-cats__wrap">
    <ul class="m4p-cats__list">
      {foreach from=$m4p_menu item=entry}
        {if $entry.devices == 2}{continue}{/if}
        {if $entry.has_panel && $entry.children}
          <li class="m4p-cats__item">
            <button class="m4p-cats__tab" type="button" aria-expanded="false" aria-controls="m4p-mega-{$entry.id|intval}">
              {$entry.label|escape:'html':'UTF-8'}
              {include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='chevron-down' icon_class='m4p-cats__cv'}
            </button>
          </li>
        {elseif $entry.url}
          <li class="m4p-cats__hot">
            <a href="{$entry.url|escape:'html':'UTF-8'}"{if $entry.target_blank} target="_blank" rel="noopener{if $entry.nofollow} nofollow{/if}"{elseif $entry.nofollow} rel="nofollow"{/if}>
              {include file="module:m4p_megamenu/views/templates/front/_partials/menu-icon.tpl" node=$entry}
              {$entry.label|escape:'html':'UTF-8'}
            </a>
          </li>
        {/if}
      {/foreach}
    </ul>
    <span class="m4p-cats__ind" aria-hidden="true"></span>
  </div>

  <div class="m4p-mshell" hidden>
    {foreach from=$m4p_menu item=entry}
      {if $entry.devices == 2 || !$entry.has_panel || !$entry.children}{continue}{/if}
      {assign var=m4p_side value=($entry.product || $entry.links)}
      <div class="m4p-mega" id="m4p-mega-{$entry.id|intval}" data-scroll-panel role="region" aria-label="{$entry.label|escape:'html':'UTF-8'}" hidden>
        <div class="m4p-mega__in{if !$m4p_side} m4p-mega__in--full{/if}">
          {if $entry.url}
            <div class="m4p-mega__h">
              <a class="m4p-mega__all" href="{$entry.url|escape:'html':'UTF-8'}">
                {$entry.label|escape:'html':'UTF-8'}
                {if $entry.show_count && isset($entry.count)}<span>({$entry.count|intval})</span>{/if}
                {include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='chevron-right'}
              </a>
            </div>
          {/if}

          <div class="m4p-mega__groups">
            {foreach from=$entry.children item=group}
              {if $group.devices == 2}{continue}{/if}
              <section class="m4p-mg">
                {if $group.url}<a class="m4p-mg__h" href="{$group.url|escape:'html':'UTF-8'}">{else}<span class="m4p-mg__h">{/if}
                  <span>
                    {$group.label|escape:'html':'UTF-8'}
                    {if isset($group.count)}<small>{include file="module:m4p_megamenu/views/templates/front/_partials/product-count.tpl" count=$group.count}</small>{/if}
                  </span>
                {if $group.url}</a>{else}</span>{/if}
                {if $group.children}
                  <ul>
                    {foreach from=$group.children item=link}
                      {if $link.devices == 2 || !$link.url}{continue}{/if}
                      <li><a href="{$link.url|escape:'html':'UTF-8'}">{$link.label|escape:'html':'UTF-8'}</a></li>
                    {/foreach}
                  </ul>
                {/if}
              </section>
            {/foreach}
          </div>

          {if $m4p_side}
            <aside class="m4p-mp" aria-label="{l s='Recommended product' d='Modules.M4pmegamenu.Shop'}">
              {if $entry.product}
                {assign var=m4p_p value=$entry.product}
                <div class="m4p-mp__i">
                  {if $m4p_p.image}
                    <picture>
                      {if $m4p_p.image_webp}<source srcset="{$m4p_p.image_webp|escape:'html':'UTF-8'}" type="image/webp">{/if}
                      <img src="{$m4p_p.image|escape:'html':'UTF-8'}" alt="" width="452" height="452" loading="lazy" decoding="async">
                    </picture>
                  {/if}
                </div>
                <div class="m4p-mp__b">
                  <span class="m4p-mp__k">{if $entry.promo_kicker}{$entry.promo_kicker|escape:'html':'UTF-8'}{else}{l s='Recommended in this category' d='Modules.M4pmegamenu.Shop'}{/if}</span>
                  <a class="m4p-mp__n" href="{$m4p_p.url|escape:'html':'UTF-8'}">{$m4p_p.name|escape:'html':'UTF-8'}</a>
                  {if $m4p_p.reference || $m4p_p.pack}
                    <span class="m4p-mp__m">{if $m4p_p.reference}<span class="m4p-mp__ref">{$m4p_p.reference|escape:'html':'UTF-8'}</span>{/if}{if $m4p_p.reference && $m4p_p.pack} | {/if}{$m4p_p.pack|escape:'html':'UTF-8'}</span>
                  {/if}
                  <span class="m4p-mp__p">
                    {if $m4p_p.show_price}
                      <b>{$m4p_p.price|escape:'html':'UTF-8'}</b>
                      <small>{if $m4p_p.unit}/ {$m4p_p.unit|escape:'html':'UTF-8'} {/if}{if $m4p_p.tax_excluded}{l s='net' d='Modules.M4pmegamenu.Shop'}{else}{l s='gross' d='Modules.M4pmegamenu.Shop'}{/if}</small>
                    {else}
                      <a class="m4p-mp__login" href="{$m4p_login_url|escape:'html':'UTF-8'}?back={$m4p_p.url|escape:'url'}" rel="nofollow">{l s='Price after logging in' d='Modules.M4pmegamenu.Shop'}</a>
                    {/if}
                  </span>
                  {if $m4p_p.can_add}
                    <form class="m4p-mp__qa" action="{$m4p_cart_url|escape:'html':'UTF-8'}" method="post">
                      <input type="hidden" name="token" value="{$m4p_static_token|escape:'html':'UTF-8'}">
                      <input type="hidden" name="id_product" value="{$m4p_p.id|intval}">
                      <input type="hidden" name="add" value="1">
                      <span class="m4p-qty">
                        <button type="button" data-m4p-step="-1" aria-label="{l s='Less' d='Modules.M4pmegamenu.Shop'}">{include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='minus'}</button>
                        <input type="text" inputmode="numeric" name="qty" value="{$m4p_p.minimal_quantity|intval}" min="{$m4p_p.minimal_quantity|intval}"
                          aria-label="{l s='Quantity: %product%' sprintf=['%product%' => $m4p_p.name|escape:'html':'UTF-8'] d='Modules.M4pmegamenu.Shop'}">
                        <button type="button" data-m4p-step="1" aria-label="{l s='More' d='Modules.M4pmegamenu.Shop'}">{include file="module:m4p_megamenu/views/templates/front/_partials/ui-icon.tpl" icon='plus'}</button>
                      </span>
                      <button class="m4p-mp__add" type="submit" data-button-action="add-to-cart" data-delay-replay>{l s='Add' d='Modules.M4pmegamenu.Shop'}</button>
                    </form>
                  {/if}
                </div>
              {/if}
              {if $entry.links}
                <ul class="m4p-mp__l">
                  {foreach from=$entry.links item=link}
                    <li><a href="{$link.url|escape:'html':'UTF-8'}">{include file="module:m4p_megamenu/views/templates/front/_partials/menu-icon.tpl" node=$link}{$link.label|escape:'html':'UTF-8'}</a></li>
                  {/foreach}
                </ul>
              {/if}
            </aside>
          {/if}
        </div>
      </div>
    {/foreach}
  </div>
  {if $m4p_scrim}<div class="m4p-cats__scrim" hidden></div>{/if}
</nav>
