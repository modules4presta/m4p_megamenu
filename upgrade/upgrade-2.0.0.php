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
 * Rewrites the stored icon of every column to a slug from the module's own icon
 * map, and leaves the storefront panel to the theme that has been drawing it so
 * far. The mapping covers the icons the earlier picker offered; anything else
 * becomes an empty icon, which the panel renders as a heading without one.
 *
 * @param Module $module
 *
 * @return bool
 */
function upgrade_module_2_0_0($module)
{
    require_once __DIR__ . '/../classes/M4pMegaMenuIcons.php';

    $map = [
        'bicycle' => 'bike',
        'person-biking' => 'bike',
        'mountain' => 'mountain',
        'road' => 'route',
        'gears' => 'settings',
        'gear' => 'cog',
        'wrench' => 'wrench',
        'screwdriver-wrench' => 'toolbox',
        'oil-can' => 'fuel',
        'toolbox' => 'toolbox',
        'helmet-safety' => 'hard-hat',
        'shield-halved' => 'shield-check',
        'lightbulb' => 'lightbulb',
        'bolt' => 'zap',
        'battery-full' => 'battery-full',
        'plug' => 'plug',
        'gauge-high' => 'gauge',
        'compass' => 'compass',
        'map' => 'map',
        'location-dot' => 'map-pin',
        'ruler' => 'ruler',
        'shirt' => 'shirt',
        'socks' => 'footprints',
        'shoe-prints' => 'footprints',
        'hat-cowboy' => 'shirt',
        'box' => 'package',
        'boxes-stacked' => 'boxes',
        'tag' => 'tag',
        'tags' => 'tags',
        'percent' => 'percent',
        'fire' => 'flame',
        'star' => 'star',
        'medal' => 'medal',
        'trophy' => 'trophy',
        'crown' => 'crown',
        'gift' => 'gift',
        'truck' => 'truck',
        'bag-shopping' => 'shopping-bag',
        'cart-shopping' => 'shopping-cart',
        'heart' => 'heart',
        'bell' => 'bell',
        'flag' => 'flag',
        'bookmark' => 'bookmark',
        'clock' => 'clock',
        'snowflake' => 'snowflake',
        'sun' => 'sun',
        'leaf' => 'leaf',
        'recycle' => 'recycle',
        'camera' => 'camera',
        'headphones' => 'headphones',
        'lock' => 'lock',
        'key' => 'key',
        'water' => 'droplet',
    ];

    // Every stored row is rewritten where it is, so a shop that had its own
    // settings keeps them and one that inherited the global row still does.
    $rows = Db::getInstance()->executeS(
        'SELECT `id_configuration`, `value` FROM `' . _DB_PREFIX_ . 'configuration`
         WHERE `name` = "' . pSQL(M4p_MegaMenu::CFG) . '"',
    );

    foreach ($rows as $row) {
        $data = json_decode((string) $row['value'], true);
        if (!is_array($data) || empty($data['categories'])) {
            continue;
        }

        foreach ($data['categories'] as $idCategory => $entry) {
            foreach (($entry['columns'] ?? []) as $index => $column) {
                $icon = trim((string) ($column['icon'] ?? ''));
                if (M4pMegaMenuIcons::exists($icon)) {
                    // Already converted: running this twice must not empty it.
                    continue;
                }
                $old = preg_replace('/^fa[a-z]*[- ]/', '', str_replace(['fa-solid ', 'fas ', 'fa '], '', $icon));
                $data['categories'][$idCategory]['columns'][$index]['icon'] = $map[$old] ?? '';
            }
        }

        Db::getInstance()->update(
            'configuration',
            ['value' => pSQL(M4p_MegaMenu::encode($data)), 'date_upd' => date('Y-m-d H:i:s')],
            'id_configuration = ' . (int) $row['id_configuration'],
        );
    }

    require_once __DIR__ . '/../classes/M4pMenuSchema.php';
    require_once __DIR__ . '/../classes/M4pMenuMigrate.php';

    // The hooks and the back-office page are part of a fresh install, so an
    // upgrade has to add them as well.
    if (!M4pMenuSchema::install() || !$module->installTab()) {
        return false;
    }

    $module->registerHook(array_merge(
        ['actionFrontControllerSetMedia'],
        M4p_MegaMenu::MOUNTS,
        M4p_MegaMenu::objectHooks(),
    ));

    foreach (Shop::getShops(false) as $shop) {
        $idShop = (int) $shop['id_shop'];
        $raw = Configuration::get(M4p_MegaMenu::CFG, null, null, $idShop);
        $data = $raw ? json_decode((string) $raw, true) : null;
        if (!is_array($data) || empty($data['enabled'])) {
            continue;
        }

        M4pMenuMigrate::fromJson(
            $idShop,
            [
                'enabled' => array_map('intval', (array) $data['enabled']),
                'categories' => is_array($data['categories'] ?? null) ? $data['categories'] : [],
            ],
            true,
        );
    }

    // The storefront has been drawn by the theme so far, so the module leaves it
    // there; the shop switches to the module drawing the menu in its configuration.
    Configuration::updateGlobalValue(M4p_MegaMenu::CFG_MODE, M4p_MegaMenu::MODE_DATA);

    return true;
}
