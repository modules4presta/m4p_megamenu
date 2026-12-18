{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{assign var=head value=$m4p_mm.header}
{assign var=t value=$m4p_mm.text}
<div class="m4p-admin m4p-mm" data-m4p-page="m4p-megamenu" data-m4p-lang="{$m4p_page.lang_id|intval}" data-i18n-changed="{$m4p_page.i18n.changed|escape:'html':'UTF-8'}" data-mm-data="{$m4p_mm.data|escape:'html':'UTF-8'}">
  {include file="`$smarty.current_dir`/m4p-admin/sprite.tpl"}
  {include file="`$smarty.current_dir`/_partials/icons.tpl" icons=$m4p_mm.icons}
  <div class="m4p-page">
    <header class="m4p-modhead m4p-modhead--compact">
      <div class="m4p-mark" aria-hidden="true">MM</div>
      <div class="m4p-modhead__main">
        <div class="m4p-modhead__top">
          <h2 class="m4p-modhead__name">{$head.name|escape:'html':'UTF-8'}</h2>
          <span class="m4p-chip">v{$head.version|escape:'html':'UTF-8'}</span>
        </div>
        <p class="m4p-modhead__purpose">{$head.purpose|escape:'html':'UTF-8'}</p>
      </div>
      <div class="m4p-modhead__side">
        <span class="m4p-status{if $head.enabled} m4p-status--success{/if}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-{if $head.enabled}circle-check{else}minus{/if}"/></svg> {$head.status|escape:'html':'UTF-8'}</span>
        <ul class="m4p-modhead__links">
          <li><a href="{$head.settings|escape:'html':'UTF-8'}" data-mm-tab-link="m4p-megamenu-tab-settings"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-settings"/></svg> {$t.settings|escape:'html':'UTF-8'}</a></li>
          {foreach $head.links as $link}
            <li><a href="{$link.url|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{$link.label|escape:'html':'UTF-8'}<svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-external-link"/></svg></a></li>
          {/foreach}
        </ul>
      </div>
    </header>

    <section aria-label="{$t.state|escape:'html':'UTF-8'}">
      <div class="m4p-tiles m4p-tiles--compact">
        {foreach ['bar' => $t.tile_bar, 'panels' => $t.tile_panels, 'devices' => $t.tile_devices, 'templates' => $t.tile_templates] as $tile => $label}
          <div class="m4p-tile m4p-tile--ok">
            <div class="m4p-tile__head">
              <span>{$label|escape:'html':'UTF-8'}</span>
              <span class="m4p-tile__icon"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-circle-check"/></svg><span class="m4p-sr">{$t.tile_ok|escape:'html':'UTF-8'}</span></span>
            </div>
            <div class="m4p-tile__body">
              <p class="m4p-tile__value" data-mm-tile="{$tile|escape:'html':'UTF-8'}"></p>
              <p class="m4p-tile__note" data-mm-tile-note="{$tile|escape:'html':'UTF-8'}"></p>
            </div>
          </div>
        {/foreach}
      </div>
    </section>

    <div class="m4p-tabs" role="tablist" aria-label="{$t.tasks|escape:'html':'UTF-8'}">
      <button class="m4p-tab" role="tab" type="button" id="m4p-megamenu-tab-menu" aria-controls="m4p-megamenu-panel-menu" aria-selected="true">{$t.tab_menu|escape:'html':'UTF-8'} <span class="m4p-tab__count" data-mm-count hidden>0</span></button>
      <button class="m4p-tab" role="tab" type="button" id="m4p-megamenu-tab-settings" aria-controls="m4p-megamenu-panel-settings" aria-selected="false" tabindex="-1">{$t.tab_settings|escape:'html':'UTF-8'} <span class="m4p-tab__count" data-m4p-count-for="settings" hidden>0</span></button>
      <button class="m4p-tab" role="tab" type="button" id="m4p-megamenu-tab-tools" aria-controls="m4p-megamenu-panel-tools" aria-selected="false" tabindex="-1">{$t.tab_tools|escape:'html':'UTF-8'}</button>
    </div>
    <div class="m4p-page-stack" role="tabpanel" id="m4p-megamenu-panel-menu" aria-labelledby="m4p-megamenu-tab-menu" data-m4p-panel="menu">
      <div class="m4p-mm__editor" data-mm-editor>
        <div>
          <h3 class="m4p-mm__h">{$t.bar|escape:'html':'UTF-8'}</h3>
          <p class="m4p-mm__hint">{$t.bar_hint|escape:'html':'UTF-8'}</p>
          <div data-mm-strip></div>
        </div>
        <div class="m4p-alert m4p-alert--danger" role="alert" data-mm-alert hidden>
          <svg class="m4p-icon m4p-icon--lg m4p-alert__icon" aria-hidden="true" focusable="false"><use href="#m4pi-circle-alert"/></svg>
          <div class="m4p-alert__body"><p class="m4p-alert__text" data-mm-alert-text></p></div>
        </div>
        <section class="m4p-card m4p-card--wide" data-mm-card aria-label="{$t.card|escape:'html':'UTF-8'}"></section>
        <div>
          <h3 class="m4p-mm__h">{$t.panel|escape:'html':'UTF-8'}</h3>
          <p class="m4p-mm__hint">{$t.panel_hint|escape:'html':'UTF-8'}</p>
          <div class="m4p-mm__panel" data-mm-builder></div>
        </div>
        <p class="m4p-sr" aria-live="polite" data-mm-live></p>
      </div>
    </div>
    {include file="`$smarty.current_dir`/_partials/settings.tpl"}
    {include file="`$smarty.current_dir`/_partials/tools.tpl" tools=$m4p_tools}

    <div class="m4p-savebar" data-mm-savebar>
      <div class="m4p-savebar__inner">
        <span class="m4p-savebar__status">
          <span class="m4p-savebar__changed" aria-live="polite"></span>
          <span class="m4p-savebar__busy"><svg class="m4p-icon m4p-spin" aria-hidden="true" focusable="false"><use href="#m4pi-loader-circle"/></svg> {$t.saving|escape:'html':'UTF-8'}</span>
          <span class="m4p-savebar__done"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-circle-check"/></svg> {$t.saved|escape:'html':'UTF-8'}</span>
        </span>
        <div class="m4p-savebar__actions" data-mm-actions>
          <button type="button" class="m4p-btn" data-mm-discard>{$t.discard|escape:'html':'UTF-8'}</button>
          <button type="button" class="m4p-btn m4p-btn--accent" data-mm-save>{$t.save|escape:'html':'UTF-8'}</button>
        </div>
      </div>
    </div>
  </div>
</div>
