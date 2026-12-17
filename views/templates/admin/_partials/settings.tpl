{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{assign var=kit_dir value="`$smarty.current_dir`/../m4p-admin"}
<div class="m4p-page-stack" role="tabpanel" id="m4p-megamenu-panel-settings" aria-labelledby="m4p-megamenu-tab-settings" data-m4p-panel="settings" hidden>
  <form class="m4p-page__form m4p-stack" method="post" action="{$m4p_page.action|escape:'html':'UTF-8'}" data-m4p-form novalidate>
    <input type="hidden" name="{$m4p_page.submit_name|escape:'html':'UTF-8'}" value="1">
    {foreach $m4p_page.cards as $card}
      {assign var=card_id value="m4p-megamenu-card-settings-`$card@iteration`"}
      <section class="m4p-card" aria-labelledby="{$card_id|escape:'html':'UTF-8'}">
        <div class="m4p-card__head">
          <div class="m4p-card__heading">
            <h3 class="m4p-card__title" id="{$card_id|escape:'html':'UTF-8'}">{$card.title|escape:'html':'UTF-8'}</h3>
          </div>
        </div>
        <div class="m4p-card__body m4p-card__body--flush">
          {foreach $card.fields as $field}
            {include file="`$kit_dir`/field.tpl" field=$field page=$m4p_page layout='rows'}
          {/foreach}
        </div>
      </section>
    {/foreach}
    <div class="m4p-savebar">
      <div class="m4p-savebar__inner">
        <span class="m4p-savebar__status">
          <span class="m4p-savebar__changed" aria-live="polite"></span>
          <span class="m4p-savebar__busy"><svg class="m4p-icon m4p-spin" aria-hidden="true" focusable="false"><use href="#m4pi-loader-circle"/></svg> {$m4p_page.i18n.saving|escape:'html':'UTF-8'}</span>
        </span>
        <div class="m4p-savebar__actions">
          <button type="button" class="m4p-btn" data-m4p-discard>{$m4p_page.i18n.discard|escape:'html':'UTF-8'}</button>
          <button type="submit" class="m4p-btn m4p-btn--accent" data-m4p-save>{$m4p_page.i18n.save|escape:'html':'UTF-8'}</button>
        </div>
      </div>
    </div>
  </form>
</div>
