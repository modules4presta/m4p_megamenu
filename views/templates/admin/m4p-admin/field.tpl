{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{* m4p-admin-kit 1.5.1 – one settings field; $field from the module, $page = $m4p_page, $layout = fields|rows *}
{assign var=fid value="`$page.id`-`$field.name`"}
{assign var=type value=$field.type}
{assign var=ml value=false}{if $type == 'ml_text' || $type == 'ml_textarea'}{assign var=ml value=true}{/if}
{assign var=multi_lang value=false}{if $page.languages|sizeof > 1}{assign var=multi_lang value=true}{/if}
{if $type == 'html'}
  <div class="m4p-field m4p-field--wide">{$field.html nofilter}</div>
{elseif $type == 'checklist'}
  <div class="m4p-field m4p-field--wide">
    <span class="m4p-label" id="{$fid|escape:'html':'UTF-8'}-label">{$field.label|escape:'html':'UTF-8'}</span>
    <div class="m4p-checklist" data-m4p-checklist role="group" aria-labelledby="{$fid|escape:'html':'UTF-8'}-label">
      <div class="m4p-checklist__head">
        <label class="m4p-check"><input class="m4p-check__input" type="checkbox" data-m4p-checklist-all><span>{$page.i18n.select_all|escape:'html':'UTF-8'}</span></label>
        <span class="m4p-checklist__count" aria-live="polite" data-m4p-checklist-count></span>
      </div>
      <div class="m4p-checklist__items">
        {foreach $field.items as $item}
          <label class="m4p-check" data-m4p-field><input class="m4p-check__input" type="checkbox" name="{$item.name|escape:'html':'UTF-8'}" value="1"{if $item.checked} checked{/if}><span>{$item.label|escape:'html':'UTF-8'}</span></label>
        {/foreach}
      </div>
    </div>
    {if !empty($field.marker)}<input type="hidden" name="{$field.marker|escape:'html':'UTF-8'}" value="1">{/if}
    {if !empty($field.help)}<p class="m4p-help">{$field.help|escape:'html':'UTF-8'}</p>{/if}
  </div>
{elseif $type == 'repeat'}
  {assign var=rid value=$fid}
  <div class="m4p-field m4p-field--wide m4p-repeat" data-m4p-repeat data-min="{$field.min|default:0|intval}" data-max="{$field.max|intval}" data-lang="{$page.lang_id|intval}"
    data-i18n-item="{$field.i18n.item|escape:'html':'UTF-8'}" data-i18n-count="{$field.i18n.count|escape:'html':'UTF-8'}" data-i18n-untitled="{$field.i18n.untitled|escape:'html':'UTF-8'}">
    {if !empty($field.label)}<span class="m4p-label" id="{$rid|escape:'html':'UTF-8'}-label">{$field.label|escape:'html':'UTF-8'}</span>{/if}
    <ol class="m4p-repeat__list"{if !empty($field.label)} aria-labelledby="{$rid|escape:'html':'UTF-8'}-label"{/if}>
      {foreach $field.items as $item}
        {assign var=iid value="`$rid`-`$item.id`"}
        <li class="m4p-repeat__item" data-m4p-repeat-item="{$item.id|escape:'html':'UTF-8'}" data-m4p-repeat-summary="{$item.summary_name|default:''|escape:'html':'UTF-8'}"{if !$item.used} hidden{/if}>
          <fieldset class="m4p-repeat__set"{if !$item.used} disabled{/if} aria-labelledby="{$iid|escape:'html':'UTF-8'}-label">
            <div class="m4p-repeat__head">
              <button type="button" class="m4p-repeat__toggle" aria-expanded="false" aria-controls="{$iid|escape:'html':'UTF-8'}-body" data-m4p-repeat-toggle>
                <svg class="m4p-icon m4p-repeat__chevron" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg>
                <span class="m4p-repeat__label" id="{$iid|escape:'html':'UTF-8'}-label" data-m4p-repeat-label>{$item.label|escape:'html':'UTF-8'}</span>
                <span class="m4p-repeat__name{if $item.summary == ''} is-empty{/if}" data-m4p-repeat-name>{if $item.summary != ''}{$item.summary|escape:'html':'UTF-8'}{else}{$field.i18n.untitled|escape:'html':'UTF-8'}{/if}</span>
                {if !empty($item.note)}<span class="m4p-repeat__note">{$item.note|escape:'html':'UTF-8'}</span>{/if}
                <span class="m4p-repeat__changed" data-m4p-changes-of="{$iid|escape:'html':'UTF-8'}-body" hidden>{$field.i18n.changed|escape:'html':'UTF-8'}</span>
              </button>
              <div class="m4p-repeat__actions">
                <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-m4p-repeat-move="up" aria-label="{$field.i18n.up|escape:'html':'UTF-8'}" title="{$field.i18n.up|escape:'html':'UTF-8'}"><svg class="m4p-icon m4p-repeat__up" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg></button>
                <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon" data-m4p-repeat-move="down" aria-label="{$field.i18n.down|escape:'html':'UTF-8'}" title="{$field.i18n.down|escape:'html':'UTF-8'}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg></button>
                <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--icon m4p-btn--danger" data-m4p-repeat-remove aria-label="{$field.i18n.remove|escape:'html':'UTF-8'}" title="{$field.i18n.remove|escape:'html':'UTF-8'}"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-x"/></svg></button>
              </div>
            </div>
            <div class="m4p-repeat__fields" id="{$iid|escape:'html':'UTF-8'}-body" data-m4p-repeat-body hidden>
              {foreach $item.fields as $sub}
                {include file="`$smarty.current_dir`/field.tpl" field=$sub page=$page layout='fields'}
              {/foreach}
            </div>
          </fieldset>
        </li>
      {/foreach}
    </ol>
    {if !empty($field.i18n.empty)}<p class="m4p-repeat__empty" data-m4p-repeat-empty hidden>{$field.i18n.empty|escape:'html':'UTF-8'}</p>{/if}
    <div class="m4p-repeat__foot">
      <button type="button" class="m4p-btn" data-m4p-repeat-add><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-plus"/></svg> {$field.i18n.add|escape:'html':'UTF-8'}</button>
      <span class="m4p-repeat__count" data-m4p-repeat-count aria-live="polite"></span>
    </div>
    <div data-m4p-field hidden><input type="text" name="{$field.name|escape:'html':'UTF-8'}" value="{$field.value|escape:'html':'UTF-8'}" data-m4p-repeat-order tabindex="-1" aria-hidden="true"></div>
    {if !empty($field.help)}<p class="m4p-help">{$field.help|escape:'html':'UTF-8'}</p>{/if}
  </div>
{elseif $type == 'table'}
  <div class="m4p-field m4p-field--wide" data-m4p-field>
    <span class="m4p-label" id="{$fid|escape:'html':'UTF-8'}-label">{$field.label|escape:'html':'UTF-8'}</span>
    <div class="m4p-etable-wrap">
      <table class="m4p-etable" aria-labelledby="{$fid|escape:'html':'UTF-8'}-label"{if !empty($field.help)} aria-describedby="{$fid|escape:'html':'UTF-8'}-help"{/if}>
        <thead><tr>{foreach $field.columns as $col}<th scope="col">{$col.label|escape:'html':'UTF-8'}</th>{/foreach}</tr></thead>
        <tbody>
          {foreach $field.rows as $row}
            {assign var=rid value=$row.id}
            <tr>
              {foreach $field.columns as $col}
                {assign var=cid value="`$fid`-`$rid`-`$col.key`"}
                {assign var=cname value="`$field.name`[`$rid`][`$col.key`]"}
                {assign var=cval value=''}{if isset($row.values[$col.key])}{assign var=cval value=$row.values[$col.key]}{/if}
                {assign var=caria value="`$col.label` – `$row.label`"}
                <td>
                  {if $col@first}
                    {if !empty($row.hidden)}{foreach $row.hidden as $hidden_key => $hidden_value}<input type="hidden" name="{$field.name|escape:'html':'UTF-8'}[{$rid|escape:'html':'UTF-8'}][{$hidden_key|escape:'html':'UTF-8'}]" value="{$hidden_value|escape:'html':'UTF-8'}">{/foreach}{/if}
                  {else}
                    <span class="m4p-etable__cell-label" aria-hidden="true">{$col.label|escape:'html':'UTF-8'}</span>
                  {/if}
                  {if isset($row.static[$col.key])}
                    {if $col@first}
                      <span class="m4p-etable__title">{$row.static[$col.key]|escape:'html':'UTF-8'}</span>
                      {if !empty($row.sub)}<span class="m4p-etable__sub">{$row.sub|escape:'html':'UTF-8'}</span>{/if}
                    {else}
                      <span class="m4p-etable__static">{$row.static[$col.key]|escape:'html':'UTF-8'}</span>
                    {/if}
                  {elseif $col.type == 'switch'}
                    <input type="hidden" name="{$cname|escape:'html':'UTF-8'}" value="0">
                    <label class="m4p-switch"><input class="m4p-switch__input" type="checkbox" role="switch" id="{$cid|escape:'html':'UTF-8'}" name="{$cname|escape:'html':'UTF-8'}" value="1"{if $cval} checked{/if} aria-label="{$caria|escape:'html':'UTF-8'}"><span class="m4p-switch__text" aria-hidden="true"><span class="m4p-switch__on">{$col.on_label|default:$page.i18n.on|escape:'html':'UTF-8'}</span><span class="m4p-switch__off">{$col.off_label|default:$page.i18n.off|escape:'html':'UTF-8'}</span></span></label>
                  {elseif $col.type == 'select'}
                    <div class="m4p-select">
                      <select id="{$cid|escape:'html':'UTF-8'}" name="{$cname|escape:'html':'UTF-8'}" aria-label="{$caria|escape:'html':'UTF-8'}">
                        {foreach $col.options as $option}
                          <option value="{$option.value|escape:'html':'UTF-8'}"{if $option.value == $cval} selected{/if}>{$option.label|escape:'html':'UTF-8'}</option>
                        {/foreach}
                      </select>
                      <svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg>
                    </div>
                  {else}
                    {capture name=m4p_cell}<input class="m4p-input m4p-input--sm" type="{if $col.type == 'number'}number{else}text{/if}" id="{$cid|escape:'html':'UTF-8'}" name="{$cname|escape:'html':'UTF-8'}" value="{$cval|escape:'html':'UTF-8'}" aria-label="{$caria|escape:'html':'UTF-8'}"{if isset($col.min)} min="{$col.min|escape:'html':'UTF-8'}"{/if}{if isset($col.max)} max="{$col.max|escape:'html':'UTF-8'}"{/if}{if isset($col.maxlength)} maxlength="{$col.maxlength|intval}"{/if}>{/capture}
                    {if !empty($col.unit)}<div class="m4p-unit">{$smarty.capture.m4p_cell nofilter}<span class="m4p-unit__suffix">{$col.unit|escape:'html':'UTF-8'}</span></div>{else}{$smarty.capture.m4p_cell nofilter}{/if}
                  {/if}
                </td>
              {/foreach}
            </tr>
          {/foreach}
        </tbody>
      </table>
    </div>
    <input type="hidden" name="{$field.name|escape:'html':'UTF-8'}[_sent]" value="1">
    {if !empty($field.help)}<p class="m4p-help" id="{$fid|escape:'html':'UTF-8'}-help">{$field.help|escape:'html':'UTF-8'}</p>{/if}
  </div>
{elseif $type == 'position'}
  {assign var=pos_dir value=$smarty.current_dir}
  <div class="m4p-field m4p-field--wide" data-m4p-field data-m4p-dynamic data-m4p-pos data-max-rows="{if !empty($field.add.max)}{$field.add.max|intval}{else}0{/if}" data-max-height="{$field.frame_height|default:320|intval}">
    <span class="m4p-label" id="{$fid|escape:'html':'UTF-8'}-label">{$field.label|escape:'html':'UTF-8'}</span>
    <div class="m4p-pos">
      <div class="m4p-pos__widths"{if count($field.widths) < 2 && empty($field.add)} hidden{/if}>
        <div class="m4p-seg" role="group" aria-labelledby="{$fid|escape:'html':'UTF-8'}-label" data-m4p-pos-tabs>
          {foreach $field.widths as $width}
            <button type="button" class="m4p-btn m4p-btn--sm{if $width@first} is-selected{/if}" aria-pressed="{if $width@first}true{else}false{/if}" aria-controls="{$fid|escape:'html':'UTF-8'}-w-{$width.index|escape:'html':'UTF-8'}" data-m4p-pos-tab="{$width.index|escape:'html':'UTF-8'}"><span data-m4p-pos-tab-label>{$width.label|escape:'html':'UTF-8'}</span></button>
          {/foreach}
        </div>
        {if !empty($field.add)}
          <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--text" data-m4p-pos-add><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-plus"/></svg> {$field.add.label|escape:'html':'UTF-8'}</button>
        {/if}
      </div>
      {foreach $field.widths as $width}
        {include file="`$pos_dir`/position-panel.tpl" width=$width field=$field fid=$fid selected=$width@first}
      {/foreach}
      <input type="hidden" name="{$field.name|escape:'html':'UTF-8'}[_sent]" value="1" data-m4p-pos-end>
    </div>
    {if !empty($field.add)}
      <template data-m4p-pos-template-tab><button type="button" class="m4p-btn m4p-btn--sm" aria-pressed="false" aria-controls="{$fid|escape:'html':'UTF-8'}-w-__ROW__" data-m4p-pos-tab="__ROW__"><span data-m4p-pos-tab-label>{$field.add.width.label|escape:'html':'UTF-8'}</span></button></template>
      <template data-m4p-pos-template-panel>{include file="`$pos_dir`/position-panel.tpl" width=$field.add.width field=$field fid=$fid selected=false}</template>
    {/if}
    {if !empty($field.help)}<p class="m4p-help">{$field.help|escape:'html':'UTF-8'}</p>{/if}
    {if !empty($field.link)}<p class="m4p-help"><a class="m4p-link" href="{$field.link.url|escape:'html':'UTF-8'}">{$field.link.label|escape:'html':'UTF-8'}</a></p>{/if}
  </div>
{else}
  {capture name=m4p_control}
    {if $type == 'switch'}
      <input type="hidden" name="{$field.name|escape:'html':'UTF-8'}" value="0">
      <label class="m4p-switch"><input class="m4p-switch__input" type="checkbox" role="switch" id="{$fid|escape:'html':'UTF-8'}" name="{$field.name|escape:'html':'UTF-8'}" value="1"{if $field.value} checked{/if} aria-labelledby="{$fid|escape:'html':'UTF-8'}-label"{if !empty($field.help)} aria-describedby="{$fid|escape:'html':'UTF-8'}-help"{/if}><span class="m4p-switch__text" aria-hidden="true"><span class="m4p-switch__on">{$field.on_label|default:$page.i18n.on|escape:'html':'UTF-8'}</span><span class="m4p-switch__off">{$field.off_label|default:$page.i18n.off|escape:'html':'UTF-8'}</span></span></label>
    {elseif $type == 'select'}
      <div class="m4p-select">
        <select id="{$fid|escape:'html':'UTF-8'}" name="{$field.name|escape:'html':'UTF-8'}"{if !empty($field.help)} aria-describedby="{$fid|escape:'html':'UTF-8'}-help"{/if}>
          {foreach $field.options as $option}
            <option value="{$option.value|escape:'html':'UTF-8'}"{if $option.value == $field.value} selected{/if}>{$option.label|escape:'html':'UTF-8'}</option>
          {/foreach}
        </select>
        <svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg>
      </div>
    {elseif $ml && $multi_lang}
      <div class="m4p-ml" data-m4p-ml>
        <div class="m4p-ml__box">
          {foreach $page.languages as $lang}
            {if $type == 'ml_textarea'}
              <textarea class="m4p-textarea" rows="{$field.rows|default:3|intval}" id="{$fid|escape:'html':'UTF-8'}_{$lang.id|intval}" name="{$field.name|escape:'html':'UTF-8'}_{$lang.id|intval}" lang="{$lang.iso|escape:'html':'UTF-8'}" data-m4p-lang="{$lang.id|intval}"{if $lang.id != $page.lang_id} hidden{/if}{if !empty($field.help)} aria-describedby="{$fid|escape:'html':'UTF-8'}-help"{/if}>{$field.value[$lang.id]|default:''|escape:'html':'UTF-8'}</textarea>
            {else}
              <input class="m4p-input" type="text" id="{$fid|escape:'html':'UTF-8'}_{$lang.id|intval}" name="{$field.name|escape:'html':'UTF-8'}_{$lang.id|intval}" value="{$field.value[$lang.id]|default:''|escape:'html':'UTF-8'}" lang="{$lang.iso|escape:'html':'UTF-8'}" data-m4p-lang="{$lang.id|intval}"{if $lang.id != $page.lang_id} hidden{/if}{if !empty($field.placeholder)} placeholder="{$field.placeholder|escape:'html':'UTF-8'}"{/if}{if !empty($field.help)} aria-describedby="{$fid|escape:'html':'UTF-8'}-help"{/if}>
            {/if}
          {/foreach}
          <button type="button" class="m4p-ml__lang" aria-haspopup="true" aria-expanded="false" aria-label="{$page.i18n.field_language|escape:'html':'UTF-8'}"><span data-m4p-ml-iso></span><span class="m4p-ml__empty" hidden>0</span><span class="m4p-sr" data-m4p-ml-sr></span><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg></button>
        </div>
        <ul class="m4p-ml__menu" role="menu">
          {foreach $page.languages as $lang}
            <li role="none"><button type="button" role="menuitem" class="m4p-ml__opt" data-m4p-lang="{$lang.id|intval}" data-iso="{$lang.iso|upper|escape:'html':'UTF-8'}"><span>{$lang.name|escape:'html':'UTF-8'}</span><span class="m4p-status"></span></button></li>
          {/foreach}
        </ul>
      </div>
    {elseif $ml}
      {assign var=only_lang value=$page.languages[0]}
      {if $type == 'ml_textarea'}
        <textarea class="m4p-textarea" rows="{$field.rows|default:3|intval}" id="{$fid|escape:'html':'UTF-8'}_{$only_lang.id|intval}" name="{$field.name|escape:'html':'UTF-8'}_{$only_lang.id|intval}"{if !empty($field.help)} aria-describedby="{$fid|escape:'html':'UTF-8'}-help"{/if}>{$field.value[$only_lang.id]|default:''|escape:'html':'UTF-8'}</textarea>
      {else}
        <input class="m4p-input" type="text" id="{$fid|escape:'html':'UTF-8'}_{$only_lang.id|intval}" name="{$field.name|escape:'html':'UTF-8'}_{$only_lang.id|intval}" value="{$field.value[$only_lang.id]|default:''|escape:'html':'UTF-8'}"{if !empty($field.help)} aria-describedby="{$fid|escape:'html':'UTF-8'}-help"{/if}>
      {/if}
    {elseif $type == 'textarea'}
      <textarea class="m4p-textarea" rows="{$field.rows|default:3|intval}" id="{$fid|escape:'html':'UTF-8'}" name="{$field.name|escape:'html':'UTF-8'}"{if !empty($field.help)} aria-describedby="{$fid|escape:'html':'UTF-8'}-help"{/if}>{$field.value|escape:'html':'UTF-8'}</textarea>
    {else}
      {capture name=m4p_input}<input class="m4p-input{if !empty($field.narrow) || $type == 'number'} m4p-input--narrow{/if}" type="{if $type == 'email' || $type == 'number'}{$type}{else}text{/if}" id="{$fid|escape:'html':'UTF-8'}" name="{$field.name|escape:'html':'UTF-8'}" value="{$field.value|escape:'html':'UTF-8'}"{if isset($field.min)} min="{$field.min|escape:'html':'UTF-8'}"{/if}{if isset($field.max)} max="{$field.max|escape:'html':'UTF-8'}"{/if}{if !empty($field.placeholder)} placeholder="{$field.placeholder|escape:'html':'UTF-8'}"{/if}{if !empty($field.help)} aria-describedby="{$fid|escape:'html':'UTF-8'}-help"{/if}>{/capture}
      {if !empty($field.unit)}
        <div class="m4p-unit">{$smarty.capture.m4p_input nofilter}<span class="m4p-unit__suffix">{$field.unit|escape:'html':'UTF-8'}</span></div>
      {else}
        {$smarty.capture.m4p_input nofilter}
      {/if}
    {/if}
  {/capture}
  {if $type == 'switch'}
    {assign var=label_tag value='span'}
  {else}
    {assign var=label_tag value='label'}
  {/if}
  {assign var=label_for value=$fid}
  {if $ml}{assign var=label_for value="`$fid`_`$page.lang_id`"}{/if}
  {if $ml && !$multi_lang}{assign var=only_lang value=$page.languages[0]}{assign var=label_for value="`$fid`_`$only_lang.id`"}{/if}
  {if $layout == 'rows'}
    <div class="m4p-row" data-m4p-field>
      <div>
        <{$label_tag} class="m4p-row__label" id="{$fid|escape:'html':'UTF-8'}-label"{if $label_tag == 'label'} for="{$label_for|escape:'html':'UTF-8'}"{/if}{if $ml} data-m4p-ml-label{/if}>{$field.label|escape:'html':'UTF-8'}</{$label_tag}>
        {if !empty($field.help)}<span class="m4p-row__desc" id="{$fid|escape:'html':'UTF-8'}-help">{$field.help|escape:'html':'UTF-8'}</span>{/if}
      </div>
      <div class="m4p-row__control">{$smarty.capture.m4p_control nofilter}</div>
    </div>
  {else}
    <div class="m4p-field{if !empty($field.wide)} m4p-field--wide{/if}" data-m4p-field>
      <{$label_tag} class="m4p-label" id="{$fid|escape:'html':'UTF-8'}-label"{if $label_tag == 'label'} for="{$label_for|escape:'html':'UTF-8'}"{/if}{if $ml} data-m4p-ml-label{/if}>{$field.label|escape:'html':'UTF-8'}</{$label_tag}>
      {$smarty.capture.m4p_control nofilter}
      {if !empty($field.help)}<p class="m4p-help" id="{$fid|escape:'html':'UTF-8'}-help">{$field.help|escape:'html':'UTF-8'}</p>{/if}
    </div>
  {/if}
{/if}
