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

require_once __DIR__ . '/M4pMenuItem.php';
require_once __DIR__ . '/M4pMegaMenuIcons.php';

/**
 * Builds the menu a storefront page renders: the stored tree with the labels and
 * addresses of its objects resolved, entries a visitor may not see left out, and
 * the result kept in a table so a page view costs one read.
 *
 * The number of queries does not depend on how large the menu is: items, groups
 * and promo blocks come in one query each, and so does every object type the
 * menu points at.
 */
class M4pMenuRender
{
    /** Bumped when the shape below changes, so stored payloads are not reused. */
    public const VERSION = 4;

    /** Which catalogue field fills the subtitle of an entry in a panel. */
    public const CFG_CATEGORY_LEAD = 'M4P_MEGAMENU_CAT_LEAD';
    public const CFG_PRODUCT_LEAD = 'M4P_MEGAMENU_PRODUCT_LEAD';

    /** An empty value leaves the subtitle to what the editor holds. */
    public const CATEGORY_LEADS = ['', 'description', 'additional_description', 'meta_description'];
    public const PRODUCT_LEADS = ['', 'description_short', 'meta_description'];

    /** Product features that hold the pack and the unit shown with the recommended product. */
    public const CFG_FEATURE_PACK = 'M4P_MEGAMENU_FEATURE_PACK';
    public const CFG_FEATURE_UNIT = 'M4P_MEGAMENU_FEATURE_UNIT';

    /** How long a subtitle taken from the catalogue may be. */
    public const LEAD_LENGTH = 160;

    /**
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups customer groups of the visitor
     *
     * @return array<int, array<string, mixed>>
     */
    public static function cached(int $idShop, int $idLang, array $groups): array
    {
        $key = self::key($idShop, $idLang, $groups);

        $stored = Db::getInstance()->getValue(
            'SELECT `payload` FROM `' . _DB_PREFIX_ . 'm4p_menu_cache`
             WHERE `cache_key` = "' . pSQL($key) . '"',
        );

        if (is_string($stored) && $stored !== '') {
            $payload = json_decode($stored, true);
            if (is_array($payload)) {
                return $payload;
            }
        }

        $payload = self::build($idShop, $idLang, $groups);

        Db::getInstance()->insert(
            'm4p_menu_cache',
            [
                'cache_key' => pSQL($key),
                'id_shop' => (int) $idShop,
                'payload' => pSQL((string) json_encode($payload), true),
                'date_add' => date('Y-m-d H:i:s'),
            ],
            false,
            true,
            Db::REPLACE,
        );

        return $payload;
    }

    /**
     * @param int|null $idShop null empties the cache of every shop
     *
     * @return void
     */
    public static function flush(?int $idShop = null): void
    {
        Db::getInstance()->delete(
            'm4p_menu_cache',
            $idShop === null ? '1' : 'id_shop = ' . (int) $idShop,
        );
    }

    /**
     * Empties the cache only when the menu points at the type that changed.
     *
     * @param string $type
     *
     * @return void
     */
    public static function flushIfUsed(string $type): void
    {
        // getValue adds its own LIMIT, so the query must not carry one.
        $used = (bool) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `type` = "' . pSQL($type) . '"',
            false,
        );

        if ($used) {
            self::flush();
        }
    }

    /**
     * Empties the cache only when an item takes its children from that source.
     *
     * @param string $source
     *
     * @return void
     */
    public static function flushIfSourceUsed(string $source): void
    {
        $used = (bool) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `source` = "' . pSQL($source) . '"',
            false,
        );

        if ($used) {
            self::flush();
        }
    }

    /**
     * Empties the cache after a product change when the menu shows products:
     * as entries, as children of a category, or in the panels of the category row.
     *
     * @return void
     */
    public static function flushForProducts(): void
    {
        $used = (bool) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `type` = "' . pSQL(M4pMenuItem::TYPE_PRODUCT) . '"
                OR `source` = "' . pSQL(M4pMenuItem::SOURCE_PRODUCTS) . '"
                OR (`id_parent` = 0 AND `has_panel` = 1 AND `type` = "' . pSQL(M4pMenuItem::TYPE_CATEGORY) . '")',
            false,
        );

        if ($used) {
            self::flush();
        }
    }

    /**
     * @param string[] $types
     *
     * @return void
     */
    public static function flushForTypes(array $types): void
    {
        foreach ($types as $type) {
            self::flushIfUsed($type);
        }
    }

    /**
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups
     *
     * @return array<int, array<string, mixed>>
     */
    public static function build(int $idShop, int $idLang, array $groups): array
    {
        $rows = M4pMenuItem::rowsForShop($idShop, $idLang, true);
        if ($rows === []) {
            return [];
        }

        $rows = self::withinDates($rows);
        $rows = self::allowedGroups($rows, $idShop, $groups);

        $objects = self::objects($rows, $idShop, $idLang, $groups);
        $children = self::catalogueChildren($rows, $idShop, $idLang, $groups);
        $promos = self::promos($idShop, $idLang);

        $byParent = [];
        foreach ($rows as $row) {
            $byParent[(int) $row['id_parent']][] = $row;
        }

        $nodes = self::nodes($byParent, 0, $objects, $children, $promos, $idLang);
        $nodes = self::panelData($nodes, $idShop, $idLang);

        // A module may add or change entries here. The result is what goes into
        // the cache, so this is the place for additions that hold for every
        // visitor of a shop, language and group, not for per-visitor changes.
        Hook::exec(
            'actionM4pMenuPayload',
            [
                'payload' => &$nodes,
                'id_shop' => $idShop,
                'id_lang' => $idLang,
                'groups' => $groups,
            ],
        );

        return $nodes;
    }

    /**
     * @param array<int, array<int, array<string, mixed>>> $byParent
     * @param int $idParent
     * @param array<string, array<int, array{label: string, description: string, url: string}>> $objects
     * @param array<int, array<int, array{label: string, url: string}>> $children
     * @param array<int, array<string, string>> $promos
     * @param int $idLang
     *
     * @return array<int, array<string, mixed>>
     */
    private static function nodes(
        array $byParent,
        int $idParent,
        array $objects,
        array $children,
        array $promos,
        int $idLang
    ): array {
        $out = [];

        foreach ($byParent[$idParent] ?? [] as $row) {
            $id = (int) $row['id_m4p_menu_item'];
            $type = (string) $row['type'];
            $object = $objects[$type][(int) $row['id_object']] ?? null;

            if (in_array($type, M4pMenuItem::objectTypes(), true) && $object === null) {
                continue;
            }

            $label = trim((string) $row['label']) !== ''
                ? (string) $row['label']
                : (string) ($object['label'] ?? '');

            if ($label === '') {
                continue;
            }

            $description = trim((string) $row['description']) !== ''
                ? (string) $row['description']
                : (string) ($object['description'] ?? '');

            $node = [
                'id' => $id,
                'type' => $type,
                'label' => $label,
                'description' => $description,
                'url' => self::url($row, $object, $idLang),
                'icon' => (string) $row['icon'],
                'icon_svg' => M4pMegaMenuIcons::svg((string) $row['icon'], 'm4p-menu__icon'),
                'badge' => self::badge($row),
                'target_blank' => (bool) $row['target_blank'],
                'nofollow' => (bool) $row['nofollow'],
                'devices' => (int) $row['devices'],
                'has_panel' => (bool) $row['has_panel'],
                'layout' => (string) $row['layout'],
                'promo' => $promos[$id] ?? null,
                'id_object' => (int) $row['id_object'],
                'show_count' => (bool) ($row['show_count'] ?? true),
                'group_products' => (int) ($row['group_products'] ?? 4),
                'promo_product' => (bool) ($row['promo_product'] ?? true),
                'id_product_promo' => (int) ($row['id_product_promo'] ?? 0),
                'promo_kicker' => (string) ($row['promo_kicker'] ?? ''),
                'children' => self::nodes($byParent, $id, $objects, $children, $promos, $idLang),
            ];

            if (in_array((string) $row['source'], [M4pMenuItem::SOURCE_CHILDREN, M4pMenuItem::SOURCE_PRODUCTS], true)) {
                $node['children'] = array_merge($node['children'], $children[$id] ?? []);
            }

            if ($type === M4pMenuItem::TYPE_LABEL && $node['children'] === []) {
                continue;
            }

            $out[] = $node;
        }

        return $out;
    }

    /**
     * Adds what the category row draws in a panel of a category entry: the
     * number of products, products under each group, the recommended product,
     * the links under it and the category photo for the phone drawer.
     *
     * @param array<int, array<string, mixed>> $nodes top-level entries
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array<string, mixed>>
     */
    private static function panelData(array $nodes, int $idShop, int $idLang): array
    {
        $countIds = [];
        $listLimits = [];
        $tops = [];

        foreach ($nodes as $node) {
            if (!$node['has_panel'] || $node['type'] !== M4pMenuItem::TYPE_CATEGORY) {
                continue;
            }
            $tops[] = $node['id_object'];
            $countIds[] = $node['id_object'];
            foreach ($node['children'] as $child) {
                if ($child['type'] !== M4pMenuItem::TYPE_CATEGORY || $child['id_object'] <= 0) {
                    continue;
                }
                $countIds[] = $child['id_object'];
                if ($child['children'] === [] && $node['group_products'] > 0) {
                    $listLimits[$child['id_object']] = max($listLimits[$child['id_object']] ?? 0, $node['group_products']);
                }
            }
        }

        $links = self::panelLinks($idShop, $idLang);
        if ($tops === []) {
            foreach ($nodes as $i => $node) {
                $nodes[$i]['links'] = $links[$node['id']] ?? [];
            }

            return $nodes;
        }

        $counts = self::productCounts($countIds, $idShop);
        $lists = self::firstProducts($listLimits, $idShop, $idLang);
        $fallbacks = self::firstWithPhoto($tops, $idShop);
        $images = self::categoryImages($tops, $idShop, $idLang);

        $picked = [];
        foreach ($nodes as $node) {
            if (!empty($node['promo_product']) && in_array($node['id_object'], $tops, true) && $node['has_panel']) {
                $picked[] = $node['id_product_promo'] ?: ($fallbacks[$node['id_object']] ?? 0);
                $picked[] = $fallbacks[$node['id_object']] ?? 0;
            }
        }
        $cards = self::productCards(array_values(array_unique(array_filter($picked))), $idShop, $idLang);

        foreach ($nodes as $i => $node) {
            $nodes[$i]['links'] = $links[$node['id']] ?? [];
            if (!$node['has_panel'] || $node['type'] !== M4pMenuItem::TYPE_CATEGORY) {
                continue;
            }

            $idCategory = $node['id_object'];
            $nodes[$i]['count'] = $counts[$idCategory] ?? 0;
            $nodes[$i]['image'] = $images[$idCategory]['jpg'] ?? '';
            $nodes[$i]['image_webp'] = $images[$idCategory]['webp'] ?? '';

            $product = null;
            if (!empty($node['promo_product'])) {
                $product = $cards[$node['id_product_promo']] ?? $cards[$fallbacks[$idCategory] ?? 0] ?? null;
            }
            $nodes[$i]['product'] = $product;

            foreach ($node['children'] as $k => $child) {
                if ($child['type'] !== M4pMenuItem::TYPE_CATEGORY || $child['id_object'] <= 0) {
                    continue;
                }
                $nodes[$i]['children'][$k]['count'] = $counts[$child['id_object']] ?? 0;
                if ($child['children'] === [] && $node['group_products'] > 0) {
                    $nodes[$i]['children'][$k]['children'] = array_slice(
                        $lists[$child['id_object']] ?? [],
                        0,
                        $node['group_products'],
                    );
                }
            }
        }

        return $nodes;
    }

    /**
     * The SQL that joins every active, listed product of a category and its subcategories.
     *
     * @param int $idShop
     *
     * @return string
     */
    private static function subtreeProductsJoin(int $idShop): string
    {
        return ' JOIN `' . _DB_PREFIX_ . 'category` c2
                   ON c2.`nleft` >= c.`nleft` AND c2.`nright` <= c.`nright` AND c2.`active` = 1
                 JOIN `' . _DB_PREFIX_ . 'category_product` cp ON cp.`id_category` = c2.`id_category`
                 JOIN `' . _DB_PREFIX_ . 'product_shop` ps
                   ON ps.`id_product` = cp.`id_product` AND ps.`id_shop` = ' . (int) $idShop . '
                      AND ps.`active` = 1 AND ps.`visibility` IN ("both", "catalog")';
    }

    /**
     * @param int[] $ids categories
     * @param int $idShop
     *
     * @return array<int, int> products per category, subcategories included
     */
    private static function productCounts(array $ids, int $idShop): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }

        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_category`, COUNT(DISTINCT cp.`id_product`) AS n
             FROM `' . _DB_PREFIX_ . 'category` c' . self::subtreeProductsJoin($idShop) . '
             WHERE c.`id_category` IN (' . implode(',', $ids) . ')
             GROUP BY c.`id_category`',
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[(int) $row['id_category']] = (int) $row['n'];
        }

        return $out;
    }

    /**
     * The first products of each category, in the order of the catalogue.
     *
     * @param array<int, int> $limits category => how many
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    private static function firstProducts(array $limits, int $idShop, int $idLang): array
    {
        if ($limits === []) {
            return [];
        }

        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_category` AS root, p.`id_product`, pl.`name`, pl.`link_rewrite`
             FROM `' . _DB_PREFIX_ . 'category` c' . self::subtreeProductsJoin($idShop) . '
             JOIN `' . _DB_PREFIX_ . 'product` p ON p.`id_product` = cp.`id_product`
             JOIN `' . _DB_PREFIX_ . 'product_lang` pl
               ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . (int) $idLang . '
                  AND pl.`id_shop` = ' . (int) $idShop . '
             WHERE c.`id_category` IN (' . implode(',', array_map('intval', array_keys($limits))) . ')
             ORDER BY c.`id_category`, c2.`nleft`, cp.`position`',
        );

        $link = Context::getContext()->link;
        $out = [];
        $seen = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $root = (int) $row['root'];
            $idProduct = (int) $row['id_product'];
            if (isset($seen[$root][$idProduct]) || count($out[$root] ?? []) >= $limits[$root]) {
                continue;
            }
            $seen[$root][$idProduct] = true;
            $out[$root][] = self::catalogueNode(
                M4pMenuItem::TYPE_PRODUCT,
                $idProduct,
                (string) $row['name'],
                $link->getProductLink($idProduct, (string) $row['link_rewrite'], null, null, $idLang, $idShop),
                '',
            );
        }

        return $out;
    }

    /**
     * The first product with a photo in each category, the fallback for a panel without a picked one.
     *
     * @param int[] $ids
     * @param int $idShop
     *
     * @return array<int, int>
     */
    private static function firstWithPhoto(array $ids, int $idShop): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_category` AS root, cp.`id_product`
             FROM `' . _DB_PREFIX_ . 'category` c' . self::subtreeProductsJoin($idShop) . '
             JOIN `' . _DB_PREFIX_ . 'image_shop` ims
               ON ims.`id_product` = cp.`id_product` AND ims.`id_shop` = ' . (int) $idShop . ' AND ims.`cover` = 1
             WHERE c.`id_category` IN (' . implode(',', array_map('intval', $ids)) . ')
             ORDER BY c.`id_category`, (c2.`id_category` = c.`id_category`) DESC, c2.`nleft`, cp.`position`',
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[(int) $row['root']] = $out[(int) $row['root']] ?? (int) $row['id_product'];
        }

        return $out;
    }

    /**
     * What the recommended product shows apart from its price, which depends on the visitor.
     *
     * @param int[] $ids
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array<string, mixed>>
     */
    private static function productCards(array $ids, int $idShop, int $idLang): array
    {
        if ($ids === []) {
            return [];
        }

        $in = implode(',', array_map('intval', $ids));
        $rows = Db::getInstance()->executeS(
            'SELECT p.`id_product`, p.`reference`, ps.`minimal_quantity`, ps.`available_for_order`,
                    pl.`name`, pl.`link_rewrite`, ims.`id_image`
             FROM `' . _DB_PREFIX_ . 'product` p
             JOIN `' . _DB_PREFIX_ . 'product_shop` ps
               ON ps.`id_product` = p.`id_product` AND ps.`id_shop` = ' . (int) $idShop . ' AND ps.`active` = 1
             JOIN `' . _DB_PREFIX_ . 'product_lang` pl
               ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . (int) $idLang . '
                  AND pl.`id_shop` = ' . (int) $idShop . '
             LEFT JOIN `' . _DB_PREFIX_ . 'image_shop` ims
               ON ims.`id_product` = p.`id_product` AND ims.`id_shop` = ' . (int) $idShop . ' AND ims.`cover` = 1
             WHERE p.`id_product` IN (' . $in . ')',
        );

        $features = self::packAndUnit($ids, $idLang);
        $link = Context::getContext()->link;
        $imageType = ImageType::getFormattedName('medium');
        $out = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $id = (int) $row['id_product'];
            $rewrite = (string) $row['link_rewrite'];
            $out[$id] = [
                'id' => $id,
                'name' => (string) $row['name'],
                'reference' => (string) $row['reference'],
                'url' => $link->getProductLink($id, $rewrite, null, null, $idLang, $idShop),
                'image' => (int) $row['id_image'] > 0 ? $link->getImageLink($rewrite, (string) $row['id_image'], $imageType) : '',
                'image_webp' => (int) $row['id_image'] > 0 && self::webpEnabled()
                    ? $link->getImageLink($rewrite, (string) $row['id_image'], $imageType, 'webp') : '',
                'pack' => $features[$id]['pack'] ?? '',
                'unit' => $features[$id]['unit'] ?? '',
                'minimal_quantity' => max(1, (int) $row['minimal_quantity']),
                'available_for_order' => (bool) $row['available_for_order'],
            ];
        }

        return $out;
    }

    /**
     * @param int[] $ids
     * @param int $idLang
     *
     * @return array<int, array{pack?: string, unit?: string}>
     */
    private static function packAndUnit(array $ids, int $idLang): array
    {
        $wanted = array_filter([
            'pack' => (int) Configuration::get(self::CFG_FEATURE_PACK),
            'unit' => (int) Configuration::get(self::CFG_FEATURE_UNIT),
        ]);
        if ($wanted === []) {
            return [];
        }

        $rows = Db::getInstance()->executeS(
            'SELECT fp.`id_product`, fp.`id_feature`, fvl.`value`
             FROM `' . _DB_PREFIX_ . 'feature_product` fp
             JOIN `' . _DB_PREFIX_ . 'feature_value_lang` fvl
               ON fvl.`id_feature_value` = fp.`id_feature_value` AND fvl.`id_lang` = ' . (int) $idLang . '
             WHERE fp.`id_product` IN (' . implode(',', array_map('intval', $ids)) . ')
               AND fp.`id_feature` IN (' . implode(',', $wanted) . ')',
        );

        $byFeature = array_flip($wanted);
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[(int) $row['id_product']][$byFeature[(int) $row['id_feature']]] = (string) $row['value'];
        }

        return $out;
    }

    /**
     * Whether the shop generates WebP thumbnails (Design › Image settings).
     */
    private static function webpEnabled(): bool
    {
        return in_array('webp', explode(',', (string) Configuration::get('PS_IMAGE_FORMAT')), true);
    }

    /**
     * The photo of each category, small enough for the phone drawer; empty when it has none.
     *
     * @param int[] $ids
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array{jpg: string, webp: string}>
     */
    private static function categoryImages(array $ids, int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_category`, `link_rewrite` FROM `' . _DB_PREFIX_ . 'category_lang`
             WHERE `id_category` IN (' . implode(',', array_map('intval', $ids)) . ')
               AND `id_lang` = ' . (int) $idLang . ' AND `id_shop` = ' . (int) $idShop,
        );

        $link = Context::getContext()->link;
        $type = ImageType::getFormattedName('small');
        $makeSizes = Module::isEnabled('m4p_core') && Module::getInstanceByName('m4p_core') && class_exists('M4pCoreCategoryImage');
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $id = (int) $row['id_category'];
            foreach ([$id . '_thumb', (string) $id] as $name) {
                if (file_exists(_PS_CAT_IMG_DIR_ . $name . '.jpg')) {
                    if ($makeSizes) {
                        M4pCoreCategoryImage::ensure($name, $type);
                    }
                    $webp = self::webpEnabled() && file_exists(_PS_CAT_IMG_DIR_ . $name . '-' . $type . '.webp');
                    $out[$id] = [
                        'jpg' => $link->getCatImageLink((string) $row['link_rewrite'], $name, $type),
                        'webp' => $webp ? $link->getCatImageLink((string) $row['link_rewrite'], $name, $type, 'webp') : '',
                    ];
                    break;
                }
            }
        }

        return $out;
    }

    /**
     * The links under the recommended product, per menu item.
     *
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array<int, array<string, string>>>
     */
    private static function panelLinks(int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT z.`id_m4p_menu_item`, z.`icon`, zl.`title`, zl.`url`
             FROM `' . _DB_PREFIX_ . 'm4p_menu_zone` z
             JOIN `' . _DB_PREFIX_ . 'm4p_menu_item` i ON i.`id_m4p_menu_item` = z.`id_m4p_menu_item`
             LEFT JOIN `' . _DB_PREFIX_ . 'm4p_menu_zone_lang` zl
               ON zl.`id_m4p_menu_zone` = z.`id_m4p_menu_zone` AND zl.`id_lang` = ' . (int) $idLang . '
             WHERE i.`id_shop` = ' . (int) $idShop . '
               AND z.`kind` = "' . pSQL(M4pMenuZone::KIND_LINKS) . '" AND z.`active` = 1
             ORDER BY z.`id_m4p_menu_item`, z.`position`',
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (trim((string) $row['title']) === '' || trim((string) $row['url']) === '') {
                continue;
            }
            $out[(int) $row['id_m4p_menu_item']][] = [
                'label' => (string) $row['title'],
                'url' => (string) $row['url'],
                'icon' => (string) $row['icon'],
                'icon_svg' => M4pMegaMenuIcons::svg((string) $row['icon'], 'm4p-menu__icon'),
            ];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $row
     * @param array{label: string, description: string, url: string}|null $object
     * @param int $idLang
     *
     * @return string
     */
    private static function url(array $row, ?array $object, int $idLang): string
    {
        $type = (string) $row['type'];

        if ($type === M4pMenuItem::TYPE_LABEL) {
            return '';
        }

        if ($type === M4pMenuItem::TYPE_LINK) {
            return (string) $row['url'];
        }

        if ($type === M4pMenuItem::TYPE_ALL_MANUFACTURERS) {
            return Context::getContext()->link->getPageLink('manufacturer', null, $idLang);
        }

        if ($type === M4pMenuItem::TYPE_ALL_SUPPLIERS) {
            return Context::getContext()->link->getPageLink('supplier', null, $idLang);
        }

        return (string) ($object['url'] ?? '');
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{type: string, text: string}|null
     */
    private static function badge(array $row): ?array
    {
        $type = (string) $row['badge_type'];
        if ($type === '') {
            return null;
        }

        return ['type' => $type, 'text' => (string) $row['badge_text']];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<int, array<string, mixed>>
     */
    private static function withinDates(array $rows): array
    {
        $now = date('Y-m-d H:i:s');

        return array_values(array_filter($rows, function (array $row) use ($now) {
            $from = $row['date_from'] ?? null;
            $to = $row['date_to'] ?? null;

            return ($from === null || $from <= $now) && ($to === null || $to >= $now);
        }));
    }

    /**
     * Drops the items restricted to groups the visitor does not belong to.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param int $idShop
     * @param int[] $groups
     *
     * @return array<int, array<string, mixed>>
     */
    private static function allowedGroups(array $rows, int $idShop, array $groups): array
    {
        $restrictions = [];
        $found = Db::getInstance()->executeS(
            'SELECT g.`id_m4p_menu_item`, g.`id_group` FROM `' . _DB_PREFIX_ . 'm4p_menu_item_group` g
             JOIN `' . _DB_PREFIX_ . 'm4p_menu_item` i ON i.`id_m4p_menu_item` = g.`id_m4p_menu_item`
             WHERE i.`id_shop` = ' . (int) $idShop,
        );

        foreach (is_array($found) ? $found : [] as $row) {
            $restrictions[(int) $row['id_m4p_menu_item']][] = (int) $row['id_group'];
        }

        return array_values(array_filter($rows, function (array $row) use ($restrictions, $groups) {
            $allowed = $restrictions[(int) $row['id_m4p_menu_item']] ?? [];

            return $allowed === [] || array_intersect($allowed, $groups) !== [];
        }));
    }

    /**
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array<string, string>>
     */
    private static function promos(int $idShop, int $idLang): array
    {
        $now = date('Y-m-d H:i:s');

        $rows = Db::getInstance()->executeS(
            'SELECT z.`id_m4p_menu_item`, z.`image`, zl.`title`, zl.`description`, zl.`cta`, zl.`url`
             FROM `' . _DB_PREFIX_ . 'm4p_menu_zone` z
             JOIN `' . _DB_PREFIX_ . 'm4p_menu_item` i ON i.`id_m4p_menu_item` = z.`id_m4p_menu_item`
             LEFT JOIN `' . _DB_PREFIX_ . 'm4p_menu_zone_lang` zl
               ON zl.`id_m4p_menu_zone` = z.`id_m4p_menu_zone` AND zl.`id_lang` = ' . (int) $idLang . '
             WHERE i.`id_shop` = ' . (int) $idShop . '
               AND z.`kind` = "' . pSQL(M4pMenuZone::KIND_PROMO) . '"
               AND z.`active` = 1
               AND (z.`date_from` IS NULL OR z.`date_from` <= "' . pSQL($now) . '")
               AND (z.`date_to` IS NULL OR z.`date_to` >= "' . pSQL($now) . '")',
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
                continue;
            }

            $out[(int) $row['id_m4p_menu_item']] = [
                'title' => (string) $row['title'],
                'description' => (string) $row['description'],
                'cta' => (string) $row['cta'],
                'url' => (string) $row['url'],
                'image' => (string) $row['image'],
            ];
        }

        return $out;
    }

    /**
     * Labels and addresses of everything the menu points at, one query per type.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups
     *
     * @return array<string, array<int, array{label: string, description: string, url: string}>>
     */
    private static function objects(array $rows, int $idShop, int $idLang, array $groups): array
    {
        $ids = [];
        foreach ($rows as $row) {
            $type = (string) $row['type'];
            if (in_array($type, M4pMenuItem::objectTypes(), true) && (int) $row['id_object'] > 0) {
                $ids[$type][] = (int) $row['id_object'];
            }
        }

        $out = [];
        foreach ($ids as $type => $list) {
            $out[$type] = self::objectsOfType($type, array_values(array_unique($list)), $idShop, $idLang, $groups);
        }

        return $out;
    }

    /**
     * @param string $type
     * @param int[] $ids
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups
     *
     * @return array<int, array<string, string>>
     */
    private static function objectsOfType(string $type, array $ids, int $idShop, int $idLang, array $groups): array
    {
        if ($ids === []) {
            return [];
        }

        $in = implode(',', array_map('intval', $ids));
        $link = Context::getContext()->link;
        $out = [];

        switch ($type) {
            case M4pMenuItem::TYPE_CATEGORY:
                $lead = self::leadField(self::CFG_CATEGORY_LEAD, self::CATEGORY_LEADS, 'category_lang');
                $rows = Db::getInstance()->executeS(
                    'SELECT c.`id_category`, cl.`name`, cl.`link_rewrite`'
                     . ($lead !== '' ? ', cl.`' . bqSQL($lead) . '` AS lead' : '') . '
                     FROM `' . _DB_PREFIX_ . 'category` c
                     JOIN `' . _DB_PREFIX_ . 'category_lang` cl
                       ON cl.`id_category` = c.`id_category` AND cl.`id_lang` = ' . (int) $idLang . '
                          AND cl.`id_shop` = ' . (int) $idShop . '
                     JOIN `' . _DB_PREFIX_ . 'category_shop` cs
                       ON cs.`id_category` = c.`id_category` AND cs.`id_shop` = ' . (int) $idShop . '
                     JOIN `' . _DB_PREFIX_ . 'category_group` cg
                       ON cg.`id_category` = c.`id_category` AND cg.`id_group` IN (' . self::groupList($groups) . ')
                     WHERE c.`id_category` IN (' . $in . ') AND c.`active` = 1
                     GROUP BY c.`id_category`',
                );

                foreach (is_array($rows) ? $rows : [] as $row) {
                    $out[(int) $row['id_category']] = [
                        'label' => (string) $row['name'],
                        'description' => self::lead((string) ($row['lead'] ?? '')),
                        'url' => $link->getCategoryLink(
                            (int) $row['id_category'],
                            (string) $row['link_rewrite'],
                            $idLang,
                            null,
                            $idShop,
                        ),
                    ];
                }
                break;

            case M4pMenuItem::TYPE_CMS:
                $rows = Db::getInstance()->executeS(
                    'SELECT c.`id_cms`, cl.`meta_title`, cl.`link_rewrite`
                     FROM `' . _DB_PREFIX_ . 'cms` c
                     JOIN `' . _DB_PREFIX_ . 'cms_lang` cl
                       ON cl.`id_cms` = c.`id_cms` AND cl.`id_lang` = ' . (int) $idLang . '
                          AND cl.`id_shop` = ' . (int) $idShop . '
                     JOIN `' . _DB_PREFIX_ . 'cms_shop` cshop
                       ON cshop.`id_cms` = c.`id_cms` AND cshop.`id_shop` = ' . (int) $idShop . '
                     WHERE c.`id_cms` IN (' . $in . ') AND c.`active` = 1',
                );

                foreach (is_array($rows) ? $rows : [] as $row) {
                    $out[(int) $row['id_cms']] = [
                        'label' => (string) $row['meta_title'],
                        'url' => $link->getCMSLink((int) $row['id_cms'], (string) $row['link_rewrite'], null, $idLang),
                    ];
                }
                break;

            case M4pMenuItem::TYPE_CMS_CATEGORY:
                $rows = Db::getInstance()->executeS(
                    'SELECT c.`id_cms_category`, cl.`name`, cl.`link_rewrite`
                     FROM `' . _DB_PREFIX_ . 'cms_category` c
                     JOIN `' . _DB_PREFIX_ . 'cms_category_lang` cl
                       ON cl.`id_cms_category` = c.`id_cms_category` AND cl.`id_lang` = ' . (int) $idLang . '
                          AND cl.`id_shop` = ' . (int) $idShop . '
                     WHERE c.`id_cms_category` IN (' . $in . ') AND c.`active` = 1',
                );

                foreach (is_array($rows) ? $rows : [] as $row) {
                    $out[(int) $row['id_cms_category']] = [
                        'label' => (string) $row['name'],
                        'url' => $link->getCMSCategoryLink(
                            (int) $row['id_cms_category'],
                            (string) $row['link_rewrite'],
                            $idLang,
                        ),
                    ];
                }
                break;

            case M4pMenuItem::TYPE_MANUFACTURER:
            case M4pMenuItem::TYPE_SUPPLIER:
                $table = $type === M4pMenuItem::TYPE_MANUFACTURER ? 'manufacturer' : 'supplier';
                $primary = 'id_' . $table;
                $rows = Db::getInstance()->executeS(
                    'SELECT `' . $primary . '`, `name` FROM `' . _DB_PREFIX_ . $table . '`
                     WHERE `' . $primary . '` IN (' . $in . ') AND `active` = 1',
                );

                foreach (is_array($rows) ? $rows : [] as $row) {
                    $id = (int) $row[$primary];
                    $out[$id] = [
                        'label' => (string) $row['name'],
                        'url' => $type === M4pMenuItem::TYPE_MANUFACTURER
                            ? $link->getManufacturerLink($id, null, $idLang)
                            : $link->getSupplierLink($id, null, $idLang),
                    ];
                }
                break;

            case M4pMenuItem::TYPE_PRODUCT:
                $lead = self::leadField(self::CFG_PRODUCT_LEAD, self::PRODUCT_LEADS, 'product_lang');
                $rows = Db::getInstance()->executeS(
                    'SELECT p.`id_product`, pl.`name`, pl.`link_rewrite`, p.`id_category_default`'
                     . ($lead !== '' ? ', pl.`' . bqSQL($lead) . '` AS lead' : '') . '
                     FROM `' . _DB_PREFIX_ . 'product` p
                     JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                       ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . (int) $idLang . '
                          AND pl.`id_shop` = ' . (int) $idShop . '
                     JOIN `' . _DB_PREFIX_ . 'product_shop` ps
                       ON ps.`id_product` = p.`id_product` AND ps.`id_shop` = ' . (int) $idShop . '
                     WHERE p.`id_product` IN (' . $in . ') AND ps.`active` = 1',
                );

                foreach (is_array($rows) ? $rows : [] as $row) {
                    $out[(int) $row['id_product']] = [
                        'label' => (string) $row['name'],
                        'description' => self::lead((string) ($row['lead'] ?? '')),
                        'url' => $link->getProductLink(
                            (int) $row['id_product'],
                            (string) $row['link_rewrite'],
                            null,
                            null,
                            $idLang,
                            $idShop,
                        ),
                    ];
                }
                break;
        }

        return $out;
    }

    /**
     * Entries taken from the catalogue for the items set to draw their children
     * from it: subcategories of a category, pages of a CMS category, products of
     * a category.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    private static function catalogueChildren(array $rows, int $idShop, int $idLang, array $groups): array
    {
        $categories = [];
        $cmsCategories = [];
        $products = [];
        $limits = [];

        foreach ($rows as $row) {
            $source = (string) $row['source'];
            if (
                (int) $row['id_object'] === 0
                || !in_array($source, [M4pMenuItem::SOURCE_CHILDREN, M4pMenuItem::SOURCE_PRODUCTS], true)
            ) {
                continue;
            }

            $id = (int) $row['id_m4p_menu_item'];
            $limits[$id] = (int) $row['source_limit'];

            if ($source === M4pMenuItem::SOURCE_PRODUCTS && (string) $row['type'] === M4pMenuItem::TYPE_CATEGORY) {
                $products[(int) $row['id_object']][] = $id;

                continue;
            }

            if ($source !== M4pMenuItem::SOURCE_CHILDREN) {
                continue;
            }

            if ((string) $row['type'] === M4pMenuItem::TYPE_CATEGORY) {
                $categories[(int) $row['id_object']][] = $id;
            }

            if ((string) $row['type'] === M4pMenuItem::TYPE_CMS_CATEGORY) {
                $cmsCategories[(int) $row['id_object']][] = $id;
            }
        }

        $out = [];
        $link = Context::getContext()->link;

        if ($categories !== []) {
            $lead = self::leadField(self::CFG_CATEGORY_LEAD, self::CATEGORY_LEADS, 'category_lang');
            $found = Db::getInstance()->executeS(
                'SELECT c.`id_parent`, c.`id_category`, cl.`name`, cl.`link_rewrite`'
                 . ($lead !== '' ? ', cl.`' . bqSQL($lead) . '` AS lead' : '') . '
                 FROM `' . _DB_PREFIX_ . 'category` c
                 JOIN `' . _DB_PREFIX_ . 'category_lang` cl
                   ON cl.`id_category` = c.`id_category` AND cl.`id_lang` = ' . (int) $idLang . '
                      AND cl.`id_shop` = ' . (int) $idShop . '
                 JOIN `' . _DB_PREFIX_ . 'category_shop` cs
                   ON cs.`id_category` = c.`id_category` AND cs.`id_shop` = ' . (int) $idShop . '
                 JOIN `' . _DB_PREFIX_ . 'category_group` cg
                   ON cg.`id_category` = c.`id_category` AND cg.`id_group` IN (' . self::groupList($groups) . ')
                 WHERE c.`id_parent` IN (' . implode(',', array_map('intval', array_keys($categories))) . ')
                   AND c.`active` = 1
                 GROUP BY c.`id_category`
                 ORDER BY cs.`position`',
            );

            foreach (is_array($found) ? $found : [] as $row) {
                foreach ($categories[(int) $row['id_parent']] ?? [] as $idItem) {
                    $out[$idItem][] = self::catalogueNode(
                        M4pMenuItem::TYPE_CATEGORY,
                        (int) $row['id_category'],
                        (string) $row['name'],
                        $link->getCategoryLink(
                            (int) $row['id_category'],
                            (string) $row['link_rewrite'],
                            $idLang,
                            null,
                            $idShop,
                        ),
                        self::lead((string) ($row['lead'] ?? '')),
                    );
                }
            }
        }

        if ($products !== []) {
            $lead = self::leadField(self::CFG_PRODUCT_LEAD, self::PRODUCT_LEADS, 'product_lang');
            $found = Db::getInstance()->executeS(
                'SELECT cp.`id_category`, p.`id_product`, pl.`name`, pl.`link_rewrite`'
                 . ($lead !== '' ? ', pl.`' . bqSQL($lead) . '` AS lead' : '') . '
                 FROM `' . _DB_PREFIX_ . 'category_product` cp
                 JOIN `' . _DB_PREFIX_ . 'product` p ON p.`id_product` = cp.`id_product`
                 JOIN `' . _DB_PREFIX_ . 'product_shop` ps
                   ON ps.`id_product` = p.`id_product` AND ps.`id_shop` = ' . (int) $idShop . '
                 JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                   ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . (int) $idLang . '
                      AND pl.`id_shop` = ' . (int) $idShop . '
                 WHERE cp.`id_category` IN (' . implode(',', array_map('intval', array_keys($products))) . ')
                   AND ps.`active` = 1
                   AND ps.`visibility` IN ("both", "catalog")
                 ORDER BY cp.`position`',
            );

            foreach (is_array($found) ? $found : [] as $row) {
                foreach ($products[(int) $row['id_category']] ?? [] as $idItem) {
                    $out[$idItem][] = self::catalogueNode(
                        M4pMenuItem::TYPE_PRODUCT,
                        (int) $row['id_product'],
                        (string) $row['name'],
                        $link->getProductLink(
                            (int) $row['id_product'],
                            (string) $row['link_rewrite'],
                            null,
                            null,
                            $idLang,
                            $idShop,
                        ),
                        self::lead((string) ($row['lead'] ?? '')),
                    );
                }
            }
        }

        if ($cmsCategories !== []) {
            $found = Db::getInstance()->executeS(
                'SELECT c.`id_cms_category`, c.`id_cms`, cl.`meta_title`, cl.`link_rewrite`
                 FROM `' . _DB_PREFIX_ . 'cms` c
                 JOIN `' . _DB_PREFIX_ . 'cms_lang` cl
                   ON cl.`id_cms` = c.`id_cms` AND cl.`id_lang` = ' . (int) $idLang . '
                      AND cl.`id_shop` = ' . (int) $idShop . '
                 JOIN `' . _DB_PREFIX_ . 'cms_shop` cshop
                   ON cshop.`id_cms` = c.`id_cms` AND cshop.`id_shop` = ' . (int) $idShop . '
                 WHERE c.`id_cms_category` IN (' . implode(',', array_map('intval', array_keys($cmsCategories))) . ')
                   AND c.`active` = 1
                 ORDER BY c.`position`',
            );

            foreach (is_array($found) ? $found : [] as $row) {
                foreach ($cmsCategories[(int) $row['id_cms_category']] ?? [] as $idItem) {
                    $out[$idItem][] = self::catalogueNode(
                        M4pMenuItem::TYPE_CMS,
                        (int) $row['id_cms'],
                        (string) $row['meta_title'],
                        $link->getCMSLink((int) $row['id_cms'], (string) $row['link_rewrite'], null, $idLang),
                        '',
                    );
                }
            }
        }

        foreach ($out as $idItem => $children) {
            $limit = $limits[$idItem] ?? 0;
            if ($limit > 0) {
                $out[$idItem] = array_slice($children, 0, $limit);
            }
        }

        return $out;
    }

    /**
     * @param string $type
     * @param int $idObject
     * @param string $label
     * @param string $url
     * @param string $description
     *
     * @return array<string, mixed>
     */
    private static function catalogueNode(string $type, int $idObject, string $label, string $url, string $description): array
    {
        return [
            'id_object' => $idObject,
            'id' => 0,
            'type' => $type,
            'label' => $label,
            'description' => $description,
            'url' => $url,
            'icon' => '',
            'icon_svg' => '',
            'badge' => null,
            'target_blank' => false,
            'nofollow' => false,
            'devices' => 3,
            'has_panel' => false,
            'layout' => '',
            'promo' => null,
            'children' => [],
        ];
    }

    /**
     * Catalogue text reduced to one line of subtitle: tags out, whitespace
     * collapsed, cut on a word.
     *
     * @param string $html
     *
     * @return string
     */
    public static function lead(string $html): string
    {
        $spaced = str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>', '</div>'], ' ', $html);
        $text = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('~\s+~u', ' ', $text));

        if ($text === '' || Tools::strlen($text) <= self::LEAD_LENGTH) {
            return $text;
        }

        $cut = Tools::substr($text, 0, self::LEAD_LENGTH);
        $space = Tools::strrpos($cut, ' ');
        if ($space !== false && $space > self::LEAD_LENGTH / 2) {
            $cut = Tools::substr($cut, 0, $space);
        }

        return rtrim((string) $cut, " \t,;:.") . '…';
    }

    /**
     * The catalogue field a subtitle comes from, empty when the shop does not
     * fill subtitles from the catalogue or the column is not in this version.
     *
     * @param string $key
     * @param string[] $allowed
     * @param string $table
     *
     * @return string
     */
    private static function leadField(string $key, array $allowed, string $table): string
    {
        $field = (string) Configuration::get($key);

        if ($field === '' || !in_array($field, $allowed, true)) {
            return '';
        }

        return self::hasColumn($table, $field) ? $field : '';
    }

    /**
     * @param string $table
     * @param string $column
     *
     * @return bool
     */
    private static function hasColumn(string $table, string $column): bool
    {
        static $known = [];

        $key = $table . '.' . $column;
        if (!isset($known[$key])) {
            $rows = Db::getInstance()->executeS(
                'SHOW COLUMNS FROM `' . _DB_PREFIX_ . bqSQL($table) . '` LIKE "' . pSQL($column) . '"',
            );
            $known[$key] = is_array($rows) && $rows !== [];
        }

        return $known[$key];
    }

    /**
     * @param int[] $groups
     *
     * @return string
     */
    private static function groupList(array $groups): string
    {
        $groups = array_filter(array_map('intval', $groups));
        if ($groups === []) {
            $groups = [(int) Configuration::get('PS_UNIDENTIFIED_GROUP')];
        }

        return implode(',', $groups);
    }

    /**
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups
     *
     * @return string
     */
    private static function key(int $idShop, int $idLang, array $groups): string
    {
        $groups = array_map('intval', $groups);
        sort($groups);

        return md5(implode('|', [self::VERSION, $idShop, $idLang, implode(',', $groups)]));
    }
}
