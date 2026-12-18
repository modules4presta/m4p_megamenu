{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{* m4p-admin-kit 1.5.1 – one screen width of the position editor; $width, $field, $fid, $selected (from field.tpl) *}
{assign var=pid value="`$fid`-w-`$width.index`"}
{assign var=pname value="`$field.name`[`$width.index`]"}
{assign var=texts value=$field.i18n}
<div class="m4p-pos__panel{if !$width.show} is-hidden-target{/if}" id="{$pid|escape:'html':'UTF-8'}" role="group" aria-label="{$width.label|escape:'html':'UTF-8'}" data-m4p-pos-panel="{$width.index|escape:'html':'UTF-8'}" data-m4p-row="{$width.index|escape:'html':'UTF-8'}" data-viewport="{$width.viewport[0]|intval}x{$width.viewport[1]|intval}" data-target="{$width.target[0]|intval}x{$width.target[1]|intval}"{if !$selected} hidden{/if}>
  {foreach $width.hidden as $hidden_key => $hidden_value}<input type="hidden" name="{$pname|escape:'html':'UTF-8'}[{$hidden_key|escape:'html':'UTF-8'}]" value="{$hidden_value|escape:'html':'UTF-8'}">{/foreach}
  <div class="m4p-pos__meta">
    {if $width.own}
      <div class="m4p-pos__meta-field">
        <label class="m4p-label" for="{$pid|escape:'html':'UTF-8'}-label">{$texts.name|escape:'html':'UTF-8'}</label>
        <input class="m4p-input" type="text" id="{$pid|escape:'html':'UTF-8'}-label" name="{$pname|escape:'html':'UTF-8'}[label]" value="{$width.label|escape:'html':'UTF-8'}" maxlength="{$field.label_max|default:32|intval}" data-m4p-pos-label>
      </div>
      <div class="m4p-pos__meta-field">
        <label class="m4p-label" for="{$pid|escape:'html':'UTF-8'}-min">{$texts.from|escape:'html':'UTF-8'}</label>
        <div class="m4p-unit"><input class="m4p-input" type="number" id="{$pid|escape:'html':'UTF-8'}-min" name="{$pname|escape:'html':'UTF-8'}[min]" value="{$width.min|escape:'html':'UTF-8'}" min="0" max="{$field.width_max|default:3840|intval}"><span class="m4p-unit__suffix">px</span></div>
      </div>
      <button type="button" class="m4p-btn m4p-btn--sm m4p-btn--danger" data-m4p-pos-remove><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-trash-2"/></svg> {$texts.remove|escape:'html':'UTF-8'}</button>
    {else}
      <p class="m4p-pos__note">{$width.note|escape:'html':'UTF-8'}</p>
    {/if}
  </div>
  <div class="m4p-pos__stage" data-m4p-pos-stage>
    {foreach ['top', 'left', 'frame', 'right', 'bottom'] as $side}
      {if $side == 'frame'}
        <div class="m4p-pos__frame" data-m4p-pos-frame data-corner="{$width.corner|escape:'html':'UTF-8'}">
          <div class="m4p-pos__screen" data-m4p-pos-screen>
          <div class="m4p-pos__page" aria-hidden="true"><span class="m4p-pos__block m4p-pos__block--head"></span><span class="m4p-pos__block m4p-pos__block--hero"></span><span class="m4p-pos__grid"><span class="m4p-pos__block"></span><span class="m4p-pos__block"></span><span class="m4p-pos__block"></span></span><span class="m4p-pos__block m4p-pos__block--foot"></span></div>
          <div class="m4p-pos__target" data-m4p-pos-target aria-hidden="true"><span class="m4p-pos__target-label">{$field.target_label|escape:'html':'UTF-8'}</span></div>
          </div>
          {foreach $texts.corners as $corner => $corner_label}
            <button type="button" class="m4p-pos__corner m4p-pos__corner--{$corner|escape:'html':'UTF-8'}" data-m4p-pos-pick="{$corner|escape:'html':'UTF-8'}" aria-pressed="{if $corner == $width.corner}true{else}false{/if}" aria-label="{$corner_label|escape:'html':'UTF-8'}" title="{$corner_label|escape:'html':'UTF-8'}"></button>
          {/foreach}
        </div>
      {else}
        {assign var=active value=($side == $width.v_side || $side == $width.h_side)}
        {if $side == 'top' || $side == 'bottom'}{assign var=side_value value=$width.y}{assign var=side_max value=$field.max_y}{else}{assign var=side_value value=$width.x}{assign var=side_max value=$field.max_x}{/if}
        <div class="m4p-pos__side m4p-pos__side--{$side|escape:'html':'UTF-8'}">
          <label class="m4p-label" for="{$pid|escape:'html':'UTF-8'}-{$side|escape:'html':'UTF-8'}">{$texts[$side]|escape:'html':'UTF-8'}</label>
          <div class="m4p-unit"><input class="m4p-input" type="number" id="{$pid|escape:'html':'UTF-8'}-{$side|escape:'html':'UTF-8'}" name="{$pname|escape:'html':'UTF-8'}[{$side|escape:'html':'UTF-8'}]" min="0" max="{$side_max|intval}" value="{if $active}{$side_value|intval}{/if}" placeholder="{$texts.auto|escape:'html':'UTF-8'}" data-m4p-pos-side="{$side|escape:'html':'UTF-8'}"{if !$active} disabled{/if}><span class="m4p-unit__suffix">px</span></div>
        </div>
      {/if}
    {/foreach}
  </div>
  <div class="m4p-pos__controls">
    <div class="m4p-pos__control">
      <label class="m4p-label" for="{$pid|escape:'html':'UTF-8'}-corner">{$texts.corner|escape:'html':'UTF-8'}</label>
      <div class="m4p-select">
        <select id="{$pid|escape:'html':'UTF-8'}-corner" name="{$pname|escape:'html':'UTF-8'}[corner]" data-m4p-pos-corner>
          {foreach $texts.corners as $corner => $corner_label}
            <option value="{$corner|escape:'html':'UTF-8'}"{if $corner == $width.corner} selected{/if}>{$corner_label|escape:'html':'UTF-8'}</option>
          {/foreach}
        </select>
        <svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-chevron-down"/></svg>
      </div>
    </div>
    {if !isset($field.show_toggle) || $field.show_toggle}
    <div class="m4p-pos__control">
      <span class="m4p-label" id="{$pid|escape:'html':'UTF-8'}-show-label">{$texts.show|escape:'html':'UTF-8'}</span>
      <input type="hidden" name="{$pname|escape:'html':'UTF-8'}[show]" value="0">
      <label class="m4p-switch"><input class="m4p-switch__input" type="checkbox" role="switch" id="{$pid|escape:'html':'UTF-8'}-show" name="{$pname|escape:'html':'UTF-8'}[show]" value="1"{if $width.show} checked{/if} aria-labelledby="{$pid|escape:'html':'UTF-8'}-show-label" data-m4p-pos-show><span class="m4p-switch__text" aria-hidden="true"><span class="m4p-switch__on">{$field.on_label|default:$page.i18n.on|escape:'html':'UTF-8'}</span><span class="m4p-switch__off">{$field.off_label|default:$page.i18n.off|escape:'html':'UTF-8'}</span></span></label>
    </div>
    {/if}
  </div>
</div>
