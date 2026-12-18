{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{assign var=m4p_n value=$count|intval}
{if $m4p_n == 1}
  {l s='%count% product' sprintf=['%count%' => $m4p_n] d='Modules.M4pmegamenu.Shop'}
{elseif $m4p_n % 10 >= 2 && $m4p_n % 10 <= 4 && ($m4p_n % 100 < 12 || $m4p_n % 100 > 14)}
  {l s='%count% products' sprintf=['%count%' => $m4p_n] d='Modules.M4pmegamenu.Shop'}
{else}
  {l s='%count% products, many' sprintf=['%count%' => $m4p_n] d='Modules.M4pmegamenu.Shop'}
{/if}
