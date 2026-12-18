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

require_once __DIR__ . '/M4pMenuRender.php';

/**
 * Catalogue data the panel editor shows on its block cards: subcategories of a
 * category with their product counts and first products, pages of a CMS category.
 */
class M4pPanelPreview
{
    public const MAX_CHILDREN = 50;
    public const MAX_PRODUCTS = 20;
    public const MAX_PAGES = 20;

    /**
     * @param int[] $ids categories
     * @param int $perGroup first products listed under each subcategory
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array{count: int, children: array<int, array{id: int, name: string, count: int, products: string[]}>}>
     */
    public static function categories(array $ids, int $perGroup, int $idShop, int $idLang): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }
        $perGroup = max(0, min(self::MAX_PRODUCTS, $perGroup));

        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_category` AS id, c.`id_parent` AS parent, cl.`name`
             FROM `' . _DB_PREFIX_ . 'category` c
             JOIN `' . _DB_PREFIX_ . 'category_shop` cs ON cs.`id_category` = c.`id_category` AND cs.`id_shop` = ' . $idShop . '
             JOIN `' . _DB_PREFIX_ . 'category_lang` cl ON cl.`id_category` = c.`id_category`
                AND cl.`id_lang` = ' . $idLang . ' AND cl.`id_shop` = ' . $idShop . '
             WHERE c.`id_parent` IN (' . implode(',', $ids) . ') AND c.`active` = 1
             ORDER BY c.`id_parent`, cs.`position`, c.`id_category`',
        );

        $children = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $parent = (int) $row['parent'];
            if (count($children[$parent] ?? []) < self::MAX_CHILDREN) {
                $children[$parent][] = ['id' => (int) $row['id'], 'name' => (string) $row['name']];
            }
        }

        $childIds = [];
        foreach ($children as $list) {
            $childIds = array_merge($childIds, array_column($list, 'id'));
        }
        $counts = M4pMenuRender::productCounts(array_merge($ids, $childIds), $idShop);
        $products = $perGroup > 0 && $childIds !== []
            ? M4pMenuRender::firstProducts(array_fill_keys($childIds, $perGroup), $idShop, $idLang)
            : [];

        $out = [];
        foreach ($ids as $id) {
            $out[$id] = ['count' => $counts[$id] ?? 0, 'children' => []];
            foreach ($children[$id] ?? [] as $child) {
                $out[$id]['children'][] = [
                    'id' => $child['id'],
                    'name' => $child['name'],
                    'count' => $counts[$child['id']] ?? 0,
                    'products' => array_map('strval', array_column($products[$child['id']] ?? [], 'label')),
                ];
            }
        }

        return $out;
    }

    /**
     * @param int[] $ids CMS categories
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array{pages: string[]}>
     */
    public static function cmsCategories(array $ids, int $idShop, int $idLang): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }

        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_cms_category` AS parent, cl.`meta_title` AS name
             FROM `' . _DB_PREFIX_ . 'cms` c
             JOIN `' . _DB_PREFIX_ . 'cms_shop` cs ON cs.`id_cms` = c.`id_cms` AND cs.`id_shop` = ' . $idShop . '
             JOIN `' . _DB_PREFIX_ . 'cms_lang` cl ON cl.`id_cms` = c.`id_cms`
                AND cl.`id_lang` = ' . $idLang . ' AND cl.`id_shop` = ' . $idShop . '
             WHERE c.`id_cms_category` IN (' . implode(',', $ids) . ') AND c.`active` = 1
             ORDER BY c.`id_cms_category`, c.`position`, c.`id_cms`',
        );

        $out = array_fill_keys($ids, ['pages' => []]);
        foreach (is_array($rows) ? $rows : [] as $row) {
            $parent = (int) $row['parent'];
            if (count($out[$parent]['pages']) < self::MAX_PAGES) {
                $out[$parent]['pages'][] = (string) $row['name'];
            }
        }

        return $out;
    }
}
