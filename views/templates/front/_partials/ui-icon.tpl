{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{strip}
<svg class="m4p-ui-icon{if isset($icon_class)} {$icon_class|escape:'html':'UTF-8'}{/if}" width="{$icon_size|default:18|intval}" height="{$icon_size|default:18|intval}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
{if $icon == 'chevron-down'}<path d="m6 9 6 6 6-6"/>
{elseif $icon == 'chevron-right'}<path d="m9 18 6-6-6-6"/>
{elseif $icon == 'chevron-left'}<path d="m15 18-6-6 6-6"/>
{elseif $icon == 'plus'}<path d="M5 12h14M12 5v14"/>
{elseif $icon == 'minus'}<path d="M5 12h14"/>
{elseif $icon == 'phone'}<path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/>
{elseif $icon == 'mail'}<path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/>
{elseif $icon == 'file-text'}<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>
{/if}
</svg>
{/strip}
