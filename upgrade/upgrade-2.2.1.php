<?php

/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Empties the menu cache together with the shop's cache.
 *
 * @param M4p_Megamenu $module
 *
 * @return bool
 */
function upgrade_module_2_2_1($module)
{
    require_once __DIR__ . '/../classes/M4pMenuRender.php';

    M4pMenuRender::flush();

    return $module->registerHook(M4p_Megamenu::CACHE_HOOKS);
}
