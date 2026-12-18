{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{assign var=tt value=$tools.text}
<div class="m4p-page-stack m4p-mmt" role="tabpanel" id="m4p-megamenu-panel-tools" aria-labelledby="m4p-megamenu-tab-tools" data-m4p-panel="tools" data-mm-tools="{$tools.data|escape:'html':'UTF-8'}" hidden>
  {foreach $tools.cards as $ext}
    {include file=$ext.template tools=$tools ext=$ext}
  {foreachelse}
  <section class="m4p-card" aria-labelledby="m4p-mmt-backup" data-mm-latest>
    <div class="m4p-card__head">
      <div class="m4p-card__heading">
        <h3 class="m4p-card__title" id="m4p-mmt-backup">{$tt.backup|escape:'html':'UTF-8'}</h3>
        <p class="m4p-card__desc">{$tt.backup_desc|escape:'html':'UTF-8'}</p>
      </div>
    </div>
    <div class="m4p-card__body m4p-mmt__body">
      <div class="m4p-mmt__msg" data-mm-latest-msg aria-live="polite"></div>
      <p data-mm-latest-text>{$tt.loading|escape:'html':'UTF-8'}</p>
      <div class="m4p-mmt__actions" data-mm-confirm-host>
        <button type="button" class="m4p-btn" data-mm-latest-restore disabled><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-history"/></svg> {$tt.restore_latest|escape:'html':'UTF-8'}</button>
      </div>
    </div>
  </section>

  <section class="m4p-card m4p-mmt__pro" aria-labelledby="m4p-mmt-pro">
    <div class="m4p-card__head">
      <div class="m4p-card__heading">
        <h3 class="m4p-card__title" id="m4p-mmt-pro">{$tt.pro_tools|escape:'html':'UTF-8'} <span class="m4p-probadge">{$tt.pro_badge|escape:'html':'UTF-8'}</span></h3>
        <p class="m4p-card__desc">{$tt.pro_tools_desc|escape:'html':'UTF-8'}</p>
      </div>
    </div>
    <div class="m4p-card__body m4p-mmt__body">
      <div class="m4p-mmt__actions">
        {if $tt.pro_url}
          <a class="m4p-btn" href="{$tt.pro_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener noreferrer">{$tt.pro_more|escape:'html':'UTF-8'}</a>
        {else}
          <span class="m4p-btn m4p-prolink--soon" aria-disabled="true">{$tt.pro_more|escape:'html':'UTF-8'} <span class="m4p-probadge m4p-probadge--soon">{$tt.pro_soon|escape:'html':'UTF-8'}</span></span>
        {/if}
      </div>
    </div>
  </section>
  {/foreach}

  <section class="m4p-card" aria-labelledby="m4p-mmt-moving" data-mm-moving>
    <div class="m4p-card__head">
      <div class="m4p-card__heading">
        <h3 class="m4p-card__title" id="m4p-mmt-moving">{$tt.moving|escape:'html':'UTF-8'}</h3>
        <p class="m4p-card__desc">{$tt.moving_desc|escape:'html':'UTF-8'}</p>
      </div>
    </div>
    <div class="m4p-card__body m4p-mmt__body">
      <h4 class="m4p-mmt__h">{$tt.state|escape:'html':'UTF-8'}</h4>
      <dl class="m4p-mmt__status" data-mm-status></dl>
      <div data-mm-status-warning></div>
      <div class="m4p-mmt__msg" data-mm-moving-msg aria-live="polite"></div>
      <div class="m4p-mmt__actions m4p-mmt__actions--wrap" data-mm-confirm-host>
        <button type="button" class="m4p-btn" data-mm-task="mainmenu" data-mm-ask="ask_mainmenu" data-mm-yes="yes_replace">{$tt.fill_mainmenu|escape:'html':'UTF-8'}</button>
        <button type="button" class="m4p-btn" data-mm-task="migrate" data-mm-ask="ask_migrate" data-mm-yes="yes_replace">{$tt.migrate|escape:'html':'UTF-8'}</button>
        <button type="button" class="m4p-btn" data-mm-task="unhook" data-mm-ask="ask_unhook" data-mm-yes="yes_unhook">{$tt.unhook|escape:'html':'UTF-8'}</button>
        <button type="button" class="m4p-btn" data-mm-task="rehook">{$tt.rehook|escape:'html':'UTF-8'}</button>
        <button type="button" class="m4p-btn" data-mm-task="repair">{$tt.repair|escape:'html':'UTF-8'}</button>
      </div>
    </div>
  </section>
</div>
