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

/**
 * The catalogue objects a menu entry can point at, read per shop and language:
 * names, which ones exist, and the search of the entry picker.
 */
class M4pMenuObjects
{
    public const SEARCH_LIMIT = 20;

    /** Files of the catalogue, offered by the download block of a panel. */
    public const KIND_ATTACHMENT = 'attachment';

    /**
     * Table, key, name and shop join of every object type.
     *
     * @return array<string, array{table: string, key: string, name: string, lang: bool, active: string, shop?: bool}>
     */
    private static function specs(): array
    {
        return self::entrySpecs() + [
            self::KIND_ATTACHMENT => ['table' => 'attachment', 'key' => 'id_attachment', 'name' => 'name', 'lang' => true, 'active' => '1', 'shop' => false],
        ];
    }

    /**
     * Object types a menu entry can point at.
     *
     * @return array<string, array{table: string, key: string, name: string, lang: bool, active: string}>
     */
    private static function entrySpecs(): array
    {
        return [
            M4pMenuItem::TYPE_CATEGORY => ['table' => 'category', 'key' => 'id_category', 'name' => 'name', 'lang' => true, 'active' => 'o.`active`'],
            M4pMenuItem::TYPE_CMS => ['table' => 'cms', 'key' => 'id_cms', 'name' => 'meta_title', 'lang' => true, 'active' => 'o.`active`'],
            M4pMenuItem::TYPE_CMS_CATEGORY => ['table' => 'cms_category', 'key' => 'id_cms_category', 'name' => 'name', 'lang' => true, 'active' => 'o.`active`'],
            M4pMenuItem::TYPE_PRODUCT => ['table' => 'product', 'key' => 'id_product', 'name' => 'name', 'lang' => true, 'active' => 's.`active`'],
            M4pMenuItem::TYPE_MANUFACTURER => ['table' => 'manufacturer', 'key' => 'id_manufacturer', 'name' => 'name', 'lang' => false, 'active' => 'o.`active`'],
            M4pMenuItem::TYPE_SUPPLIER => ['table' => 'supplier', 'key' => 'id_supplier', 'name' => 'name', 'lang' => false, 'active' => 'o.`active`'],
        ];
    }

    /**
     * @param string $type
     *
     * @return bool
     */
    public static function isObjectType(string $type): bool
    {
        return isset(self::entrySpecs()[$type]);
    }

    /**
     * Names of the objects of one type that belong to the shop.
     *
     * @param string $type
     * @param int[] $ids
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array{name: string, active: bool}>
     */
    public static function names(string $type, array $ids, int $idShop, int $idLang): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === [] || !isset(self::specs()[$type])) {
            return [];
        }

        $spec = self::specs()[$type];
        $rows = Db::getInstance()->executeS(
            self::select($spec, $idShop, $idLang)
            . ' WHERE o.`' . $spec['key'] . '` IN (' . implode(',', $ids) . ')',
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[(int) $row['id']] = ['name' => (string) $row['name'], 'active' => (bool) $row['active']];
        }

        return $out;
    }

    /**
     * Objects of one type whose name (and for products the reference or id) holds the phrase,
     * active ones first; an empty phrase lists the first objects.
     *
     * @param string $type
     * @param string $phrase
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array{id: int, label: string, path: string, active: bool}>
     */
    public static function search(string $type, string $phrase, int $idShop, int $idLang): array
    {
        if (!isset(self::specs()[$type])) {
            return [];
        }

        $spec = self::specs()[$type];
        $phrase = Tools::substr(trim($phrase), 0, 64);
        $name = $spec['lang'] ? 'l.`' . $spec['name'] . '`' : 'o.`name`';
        $where = [];

        if ($type === M4pMenuItem::TYPE_CATEGORY) {
            $where[] = 'o.`level_depth` > 1';
        }

        $order = $spec['active'] . ' DESC, ' . $name;
        if ($phrase !== '') {
            $like = pSQL(addcslashes($phrase, '%_\\'));
            $match = [$name . ' LIKE "%' . $like . '%"'];
            if ($type === M4pMenuItem::TYPE_PRODUCT) {
                $match[] = 'o.`reference` LIKE "%' . $like . '%"';
            }
            if (ctype_digit($phrase)) {
                $match[] = 'o.`' . $spec['key'] . '` = ' . (int) $phrase;
            }
            $where[] = '(' . implode(' OR ', $match) . ')';
            $order = $spec['active'] . ' DESC, (' . $name . ' LIKE "' . $like . '%") DESC, ' . $name;
        }

        $rows = Db::getInstance()->executeS(
            self::select($spec, $idShop, $idLang, $type === M4pMenuItem::TYPE_PRODUCT ? ', o.`reference`' : '')
            . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where))
            . ' ORDER BY ' . $order . ' LIMIT ' . self::SEARCH_LIMIT,
        );
        $rows = is_array($rows) ? $rows : [];

        $paths = $type === M4pMenuItem::TYPE_CATEGORY
            ? self::categoryPaths(array_map('intval', array_column($rows, 'id')), $idShop, $idLang)
            : [];

        $out = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $out[] = [
                'id' => $id,
                'label' => (string) $row['name'],
                'path' => $type === M4pMenuItem::TYPE_PRODUCT ? (string) $row['reference'] : ($paths[$id] ?? ''),
                'active' => (bool) $row['active'],
            ];
        }

        return $out;
    }

    /**
     * The categories above each category, below the home category, as "A / B".
     *
     * @param int[] $ids
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, string>
     */
    public static function categoryPaths(array $ids, int $idShop, int $idLang): array
    {
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return [];
        }

        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_category` AS id, pl.`name`
             FROM `' . _DB_PREFIX_ . 'category` c
             JOIN `' . _DB_PREFIX_ . 'category` p ON p.`nleft` < c.`nleft` AND p.`nright` > c.`nright` AND p.`level_depth` > 1
             JOIN `' . _DB_PREFIX_ . 'category_lang` pl ON pl.`id_category` = p.`id_category`
                AND pl.`id_lang` = ' . $idLang . ' AND pl.`id_shop` = ' . $idShop . '
             WHERE c.`id_category` IN (' . implode(',', array_map('intval', $ids)) . ')
             ORDER BY c.`id_category`, p.`nleft`',
        );

        $parts = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $parts[(int) $row['id']][] = (string) $row['name'];
        }

        return array_map(function (array $names): string {
            return implode(' / ', $names);
        }, $parts);
    }

    /**
     * @param array{table: string, key: string, name: string, lang: bool, active: string, shop?: bool} $spec
     * @param int $idShop
     * @param int $idLang
     * @param string $extra more columns, each starting with a comma
     *
     * @return string
     */
    private static function select(array $spec, int $idShop, int $idLang, string $extra = ''): string
    {
        $p = _DB_PREFIX_;
        $sql = 'SELECT o.`' . $spec['key'] . '` AS id, '
            . ($spec['lang'] ? 'l.`' . $spec['name'] . '`' : 'o.`name`') . ' AS name, '
            . $spec['active'] . ' AS active' . $extra
            . ' FROM `' . $p . $spec['table'] . '` o';
        $shared = ($spec['shop'] ?? true) === false;

        if (!$shared) {
            $sql .= ' JOIN `' . $p . $spec['table'] . '_shop` s ON s.`' . $spec['key'] . '` = o.`' . $spec['key'] . '` AND s.`id_shop` = ' . $idShop;
        }
        if ($spec['lang']) {
            $sql .= ' JOIN `' . $p . $spec['table'] . '_lang` l ON l.`' . $spec['key'] . '` = o.`' . $spec['key'] . '`'
                . ' AND l.`id_lang` = ' . $idLang . ($shared ? '' : ' AND l.`id_shop` = ' . $idShop);
        }

        return $sql;
    }
}
