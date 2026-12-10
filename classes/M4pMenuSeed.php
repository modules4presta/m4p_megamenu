<?php

/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/M4pMenuItem.php';
require_once __DIR__ . '/M4pMenuRender.php';

/**
 * The starting menu of a fresh install: one entry with a panel per top-level
 * category of the shop, so the storefront shows a menu before anyone opens the
 * editor. A shop that already has entries is left alone.
 */
class M4pMenuSeed
{
    /** Entries the starting menu takes at most, so a large catalogue does not overflow the bar. */
    public const MAX_ENTRIES = 7;

    /**
     * @param int $idShop
     *
     * @return int entries created
     */
    public static function run(int $idShop): int
    {
        $hasItems = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'm4p_menu_item` WHERE `id_shop` = ' . $idShop,
        );
        if ($hasItems > 0) {
            return 0;
        }

        $created = 0;
        foreach (self::topCategories($idShop) as $position => $idCategory) {
            if (self::addCategory($idShop, $idCategory, $position)) {
                ++$created;
            }
        }

        M4pMenuRender::flush($idShop);

        return $created;
    }

    /**
     * Active categories right under the home category of the shop, in their back-office order.
     *
     * @param int $idShop
     *
     * @return int[]
     */
    private static function topCategories(int $idShop): array
    {
        $shop = new Shop($idShop);
        $idHome = Validate::isLoadedObject($shop) ? (int) $shop->id_category : (int) Configuration::get('PS_HOME_CATEGORY');

        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_category`
             FROM `' . _DB_PREFIX_ . 'category` c
             JOIN `' . _DB_PREFIX_ . 'category_shop` cs ON cs.`id_category` = c.`id_category` AND cs.`id_shop` = ' . $idShop . '
             WHERE c.`id_parent` = ' . $idHome . ' AND c.`active` = 1
             ORDER BY cs.`position`, c.`id_category`
             LIMIT ' . self::MAX_ENTRIES,
        );

        return array_map('intval', array_column(is_array($rows) ? $rows : [], 'id_category'));
    }

    /**
     * A category entry: its label and address come from the category, its panel lists the subcategories.
     *
     * @param int $idShop
     * @param int $idCategory
     * @param int $position
     *
     * @return bool
     */
    private static function addCategory(int $idShop, int $idCategory, int $position): bool
    {
        $empty = [];
        foreach (Language::getLanguages(false) as $language) {
            $empty[(int) $language['id_lang']] = '';
        }

        $item = new M4pMenuItem();
        $item->id_shop = $idShop;
        $item->id_parent = 0;
        $item->position = $position;
        $item->type = M4pMenuItem::TYPE_CATEGORY;
        $item->id_object = $idCategory;
        $item->source = M4pMenuItem::SOURCE_CHILDREN;
        $item->has_panel = true;
        $item->date_add = date('Y-m-d H:i:s');
        $item->date_upd = $item->date_add;
        $item->label = $empty;
        $item->description = $empty;
        $item->url = $empty;
        $item->badge_text = $empty;
        $item->promo_kicker = $empty;

        return (bool) $item->add();
    }
}
