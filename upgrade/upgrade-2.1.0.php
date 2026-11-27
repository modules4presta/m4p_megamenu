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
 * Adds the category row: the columns of its panel settings, the icon of a
 * panel link and the settings of the row, leaving the look of the menu as it was.
 *
 * @param Module $module
 *
 * @return bool
 */
function upgrade_module_2_1_0($module)
{
    require_once __DIR__ . '/../classes/M4pMenuSchema.php';
    require_once __DIR__ . '/../classes/M4pMenuRender.php';

    if (!M4pMenuSchema::addMissingColumns()) {
        return false;
    }

    $defaults = [
        'M4P_MEGAMENU_STYLE' => 'bar',
        'M4P_MEGAMENU_FEATURE_PACK' => 0,
        'M4P_MEGAMENU_FEATURE_UNIT' => 0,
    ];

    foreach ($defaults as $key => $value) {
        if (Configuration::getGlobalValue($key) === false) {
            Configuration::updateGlobalValue($key, $value);
        }
    }

    M4pMenuRender::flush();

    return true;
}
