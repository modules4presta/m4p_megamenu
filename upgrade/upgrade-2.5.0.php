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
 * Stores the default position of the menu bar and empties the menu cache for the new bar markup.
 *
 * @param M4p_Megamenu $module
 *
 * @return bool
 */
function upgrade_module_2_5_0($module)
{
    require_once __DIR__ . '/../classes/M4pMenuRender.php';

    if (!in_array(Configuration::get(M4p_Megamenu::CFG_BAR_POSITION), M4p_Megamenu::BAR_POSITIONS, true)) {
        Configuration::updateGlobalValue(M4p_Megamenu::CFG_BAR_POSITION, 'content');
    }

    M4pMenuRender::flush();

    return true;
}
