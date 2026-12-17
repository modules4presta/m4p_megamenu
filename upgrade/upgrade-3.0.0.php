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
 * Adds panel layouts and templates, moves every panel to a layout and removes the settings nothing reads.
 *
 * @param M4p_Megamenu $module
 *
 * @return bool
 */
function upgrade_module_3_0_0($module)
{
    foreach (['M4P_MEGAMENU_RENDER', 'M4P_MEGAMENU_FEATURE_PACK', 'M4P_MEGAMENU_FEATURE_UNIT'] as $key) {
        Configuration::deleteByName($key);
    }

    // Product cards are drawn and stored by m4p_megamenupro.
    Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'm4p_menu_card`');
    foreach (
        ['actionUpdateQuantity', 'actionObjectCombinationAddAfter', 'actionObjectCombinationUpdateAfter',
        'actionObjectCombinationDeleteAfter', 'actionObjectTaxRuleAddAfter', 'actionObjectTaxRuleUpdateAfter',
        'actionObjectTaxRuleDeleteAfter', 'actionObjectTaxUpdateAfter', 'actionObjectGroupUpdateAfter',
        'actionObjectAttachmentAddAfter', 'actionObjectAttachmentUpdateAfter', 'actionObjectAttachmentDeleteAfter',
        'actionObjectSpecificPriceAddAfter', 'actionObjectSpecificPriceUpdateAfter', 'actionObjectSpecificPriceDeleteAfter'] as $hook
    ) {
        $module->unregisterHook($hook);
    }

    return M4pMenuSchema::install() && $module->installCustomHooks() && $module->installPanelLayouts();
}
