{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{* m4p-admin-kit 1.5.1 – module settings page; every string comes translated from the module in $m4p_page *}
{assign var=kit_dir value=$smarty.current_dir}
{assign var=i18n value=$m4p_page.i18n}
<div class="m4p-admin" data-m4p-page="{$m4p_page.id|escape:'html':'UTF-8'}" data-m4p-lang="{$m4p_page.lang_id|intval}"
  data-i18n-changed="{$i18n.changed|escape:'html':'UTF-8'}"
  data-i18n-selected="{$i18n.selected|escape:'html':'UTF-8'}"
  data-i18n-filled="{$i18n.filled|escape:'html':'UTF-8'}"
  data-i18n-empty="{$i18n.empty|escape:'html':'UTF-8'}"
  data-i18n-empty-languages="{$i18n.empty_languages|escape:'html':'UTF-8'}"
  data-i18n-cancel="{$i18n.cancel|default:''|escape:'html':'UTF-8'}"
  data-i18n-saved-now="{$i18n.saved_now|default:''|escape:'html':'UTF-8'}"
  data-i18n-order-saved="{$i18n.order_saved|default:''|escape:'html':'UTF-8'}"
  data-i18n-action-error="{$i18n.action_error|default:''|escape:'html':'UTF-8'}"
  data-i18n-file-pending="{$i18n.file_pending|default:''|escape:'html':'UTF-8'}">
  {include file="`$kit_dir`/sprite.tpl"}
  <div class="m4p-page">
    {assign var=head value=$m4p_page.header}
    <header class="m4p-modhead m4p-modhead--compact">
      {if !empty($head.logo)}
        <img class="m4p-mark m4p-mark--logo" src="{$head.logo|escape:'html':'UTF-8'}" alt="" width="40" height="40">
      {else}
        <div class="m4p-mark" aria-hidden="true">{$head.mark|escape:'html':'UTF-8'}</div>
      {/if}
      <div class="m4p-modhead__main">
        <div class="m4p-modhead__top">
          <h2 class="m4p-modhead__name">{$head.name|escape:'html':'UTF-8'}</h2>
          <span class="m4p-chip">v{$head.version|escape:'html':'UTF-8'}</span>
          {if !empty($head.update)}
            {if !empty($head.update.url)}
              <a class="m4p-chip m4p-chip--link" href="{$head.update.url|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-circle-arrow-up"/></svg> {$head.update.label|escape:'html':'UTF-8'}</a>
            {else}
              <span class="m4p-chip{if $head.update.type == 'success'} m4p-status--success{/if}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-{if $head.update.type == 'success'}circle-check{else}info{/if}"/></svg> {$head.update.label|escape:'html':'UTF-8'}</span>
            {/if}
          {/if}
        </div>
        <p class="m4p-modhead__purpose">{$head.purpose|escape:'html':'UTF-8'}</p>
      </div>
      <div class="m4p-modhead__side">
        <span class="m4p-status{if $head.enabled} m4p-status--success{/if}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-{if $head.enabled}circle-check{else}minus{/if}"/></svg> {$head.status|escape:'html':'UTF-8'}</span>
        {if !empty($head.links)}
          <ul class="m4p-modhead__links">
            {foreach $head.links as $link}
              <li><a href="{$link.url|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{$link.label|escape:'html':'UTF-8'}<svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-external-link"/></svg></a></li>
            {/foreach}
          </ul>
        {/if}
      </div>
    </header>

    {if !empty($m4p_page.tiles)}
      <section aria-label="{$i18n.state|escape:'html':'UTF-8'}">
        <div class="m4p-tiles m4p-tiles--compact">
          {foreach $m4p_page.tiles as $tile}
            <div class="m4p-tile m4p-tile--{$tile.state|escape:'html':'UTF-8'}">
              <div class="m4p-tile__head">
                <span>{if !empty($tile.url)}<a class="m4p-link" href="{$tile.url|escape:'html':'UTF-8'}">{$tile.label|escape:'html':'UTF-8'}</a>{else}{$tile.label|escape:'html':'UTF-8'}{/if}</span>
                <span class="m4p-tile__icon"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-{if $tile.state == 'ok'}circle-check{elseif $tile.state == 'warning'}triangle-alert{else}minus{/if}"/></svg><span class="m4p-sr">{$tile.state_label|escape:'html':'UTF-8'}</span></span>
              </div>
              <div class="m4p-tile__body">
                <p class="m4p-tile__value">{$tile.value|escape:'html':'UTF-8'}{if !empty($tile.suffix)} <small>{$tile.suffix|escape:'html':'UTF-8'}</small>{/if}</p>
                {if !empty($tile.note)}<p class="m4p-tile__note">{$tile.note|escape:'html':'UTF-8'}</p>{/if}
              </div>
            </div>
          {/foreach}
        </div>
      </section>
    {/if}

    {foreach $m4p_page.alerts as $alert}
      <div class="m4p-alert{if $alert.type != 'info'} m4p-alert--{$alert.type|escape:'html':'UTF-8'}{/if}" role="{if $alert.type == 'danger'}alert{else}status{/if}">
        <svg class="m4p-icon m4p-icon--lg m4p-alert__icon" aria-hidden="true" focusable="false"><use href="#m4pi-{if $alert.type == 'success'}circle-check{elseif $alert.type == 'danger'}circle-alert{elseif $alert.type == 'warning'}triangle-alert{else}info{/if}"/></svg>
        <div class="m4p-alert__body"><p class="m4p-alert__text">{$alert.text|escape:'html':'UTF-8'}</p></div>
      </div>
    {/foreach}

    <form class="m4p-page__form" method="post" action="{$m4p_page.action|escape:'html':'UTF-8'}" data-m4p-form novalidate{if !empty($m4p_page.multipart)} enctype="multipart/form-data"{/if}>
      <input type="hidden" name="{$m4p_page.submit_name|escape:'html':'UTF-8'}" value="1">
      <div class="m4p-tabs" role="tablist" aria-label="{$i18n.tasks|escape:'html':'UTF-8'}">
        {foreach $m4p_page.tabs as $tab}
          <button class="m4p-tab" role="tab" type="button" id="{$m4p_page.id|escape:'html':'UTF-8'}-tab-{$tab.id|escape:'html':'UTF-8'}" aria-controls="{$m4p_page.id|escape:'html':'UTF-8'}-panel-{$tab.id|escape:'html':'UTF-8'}" aria-selected="{if $tab@first}true{else}false{/if}"{if !$tab@first} tabindex="-1"{/if}>{$tab.label|escape:'html':'UTF-8'} <span class="m4p-tab__count" data-m4p-count-for="{$tab.id|escape:'html':'UTF-8'}" hidden>0</span></button>
        {/foreach}
      </div>
      {foreach $m4p_page.tabs as $tab}
        <div class="m4p-page-stack" role="tabpanel" id="{$m4p_page.id|escape:'html':'UTF-8'}-panel-{$tab.id|escape:'html':'UTF-8'}" aria-labelledby="{$m4p_page.id|escape:'html':'UTF-8'}-tab-{$tab.id|escape:'html':'UTF-8'}" data-m4p-panel="{$tab.id|escape:'html':'UTF-8'}"{if !$tab@first} hidden{/if}>
          {foreach $tab.cards as $card}
            {assign var=card_id value="`$m4p_page.id`-card-`$tab.id`-`$card@iteration`"}
            <section class="m4p-card{if !empty($card.wide)} m4p-card--wide{/if}" aria-labelledby="{$card_id|escape:'html':'UTF-8'}">
              <div class="m4p-card__head{if !empty($card.action)} m4p-card__head--action{/if}">
                <div class="m4p-card__heading">
                  <h3 class="m4p-card__title" id="{$card_id|escape:'html':'UTF-8'}">{$card.title|escape:'html':'UTF-8'}</h3>
                  {if !empty($card.desc)}<p class="m4p-card__desc">{$card.desc|escape:'html':'UTF-8'}</p>{/if}
                </div>
                {if !empty($card.action)}
                  <button type="button" class="m4p-btn m4p-btn--primary m4p-btn--sm" data-m4p-modal-open="{$card.action.dialog|escape:'html':'UTF-8'}">{if !empty($card.action.icon)}<svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-{$card.action.icon|escape:'html':'UTF-8'}"/></svg> {/if}{$card.action.label|escape:'html':'UTF-8'}</button>
                {/if}
              </div>
              <div class="m4p-card__body{if $card.layout|default:'' == 'rows'} m4p-card__body--flush{/if}">
                {foreach $card.fields as $field}
                  {include file="`$kit_dir`/field.tpl" field=$field page=$m4p_page layout=$card.layout|default:'fields'}
                {/foreach}
              </div>
            </section>
          {/foreach}
        </div>
      {/foreach}
      <div class="m4p-savebar">
        <div class="m4p-savebar__inner">
          <span class="m4p-savebar__status">
            <span class="m4p-savebar__changed" aria-live="polite"></span>
            <span class="m4p-savebar__busy"><svg class="m4p-icon m4p-spin" aria-hidden="true" focusable="false"><use href="#m4pi-loader-circle"/></svg> {$i18n.saving|escape:'html':'UTF-8'}</span>
          </span>
          <div class="m4p-savebar__actions">
            <button type="button" class="m4p-btn" data-m4p-discard>{$i18n.discard|escape:'html':'UTF-8'}</button>
            <button type="submit" class="m4p-btn m4p-btn--accent" data-m4p-save>{$i18n.save|escape:'html':'UTF-8'}</button>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
