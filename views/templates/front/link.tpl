{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{if $node.url}
  <a class="{$class|escape:'html':'UTF-8'}" href="{$node.url|escape:'html':'UTF-8'}"
    {if $node.target_blank} target="_blank"{/if}
    {if $node.target_blank || $node.nofollow} rel="{if $node.target_blank}noopener {/if}{if $node.nofollow}nofollow{/if}"{/if}>
    {if $node.icon_svg}{$node.icon_svg nofilter}{/if}
    <span class="m4p-menu__label">{$node.label|escape:'html':'UTF-8'}</span>
    {if $node.description && $desc|default:true}<span class="m4p-menu__desc">{$node.description|escape:'html':'UTF-8'}</span>{/if}
    {if $node.badge}<span class="m4p-menu__badge m4p-menu__badge--{$node.badge.type|escape:'html':'UTF-8'}">{if $node.badge.text}{$node.badge.text|escape:'html':'UTF-8'}{else}{$node.badge.type|escape:'html':'UTF-8'}{/if}</span>{/if}
  </a>
{else}
  <span class="{$class|escape:'html':'UTF-8'} m4p-menu__plain">
    {if $node.icon_svg}{$node.icon_svg nofilter}{/if}
    <span class="m4p-menu__label">{$node.label|escape:'html':'UTF-8'}</span>
  </span>
{/if}
