{**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

<div class="alert alert-danger">
  <p>{$m4p_mm_repair.text|escape:'html':'UTF-8'}</p>
  <form method="post" action="{$m4p_mm_repair.action|escape:'html':'UTF-8'}">
    <button type="submit" name="submitM4pMenuRepair" value="1" class="btn btn-primary">{$m4p_mm_repair.button|escape:'html':'UTF-8'}</button>
  </form>
</div>
