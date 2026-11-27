{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *
 * The few fixed icons of the category row (chevrons, plus, minus). A theme with
 * an icon set of its own overrides this file and draws the same slugs from it.
 *}
{strip}
<svg class="m4p-ui-icon{if isset($icon_class)} {$icon_class|escape:'html':'UTF-8'}{/if}" width="{$icon_size|default:18|intval}" height="{$icon_size|default:18|intval}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
{if $icon == 'chevron-down'}<path d="m6 9 6 6 6-6"/>
{elseif $icon == 'chevron-right'}<path d="m9 18 6-6-6-6"/>
{elseif $icon == 'chevron-left'}<path d="m15 18-6-6 6-6"/>
{elseif $icon == 'plus'}<path d="M5 12h14M12 5v14"/>
{elseif $icon == 'minus'}<path d="M5 12h14"/>
{/if}
</svg>
{/strip}
