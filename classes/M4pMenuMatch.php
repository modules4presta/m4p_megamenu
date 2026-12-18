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

/**
 * Shop objects a menu file points at: what an export writes about each of them (names per language code,
 * link_rewrite, product reference, file name) and how an import finds them again in this shop.
 */
class M4pMenuMatch
{
    public const FOUND_ID = 'id';
    public const FOUND_REFERENCE = 'reference';
    public const FOUND_REWRITE = 'link_rewrite';
    public const FOUND_FILE = 'file_name';
    public const FOUND_NAME = 'name';

    /**
     * Table, key and columns of every kind of object.
     *
     * @return array<string, array{table: string, key: string, name: string, lang: bool, lang_shop: bool, shop: string, rewrite: bool, extra: string}>
     */
    public static function kinds(): array
    {
        return [
            'category' => ['table' => 'category', 'key' => 'id_category', 'name' => 'name', 'lang' => true, 'lang_shop' => true, 'shop' => 'category_shop', 'rewrite' => true, 'extra' => ''],
            'cms' => ['table' => 'cms', 'key' => 'id_cms', 'name' => 'meta_title', 'lang' => true, 'lang_shop' => true, 'shop' => 'cms_shop', 'rewrite' => true, 'extra' => ''],
            'cms_category' => ['table' => 'cms_category', 'key' => 'id_cms_category', 'name' => 'name', 'lang' => true, 'lang_shop' => true, 'shop' => 'cms_category_shop', 'rewrite' => true, 'extra' => ''],
            'product' => ['table' => 'product', 'key' => 'id_product', 'name' => 'name', 'lang' => true, 'lang_shop' => true, 'shop' => 'product_shop', 'rewrite' => true, 'extra' => 'reference'],
            'manufacturer' => ['table' => 'manufacturer', 'key' => 'id_manufacturer', 'name' => 'name', 'lang' => false, 'lang_shop' => false, 'shop' => 'manufacturer_shop', 'rewrite' => false, 'extra' => ''],
            'supplier' => ['table' => 'supplier', 'key' => 'id_supplier', 'name' => 'name', 'lang' => false, 'lang_shop' => false, 'shop' => 'supplier_shop', 'rewrite' => false, 'extra' => ''],
            'attachment' => ['table' => 'attachment', 'key' => 'id_attachment', 'name' => 'name', 'lang' => true, 'lang_shop' => false, 'shop' => '', 'rewrite' => false, 'extra' => 'file_name'],
            'group' => ['table' => 'group', 'key' => 'id_group', 'name' => 'name', 'lang' => true, 'lang_shop' => false, 'shop' => 'group_shop', 'rewrite' => false, 'extra' => ''],
        ];
    }

    /**
     * What an export writes about objects of one kind.
     *
     * @param string $kind
     * @param int[] $ids
     * @param int $idShop
     * @param array<int, string> $isoById shop languages, id_lang => ISO code
     *
     * @return array<string, array<string, mixed>> id => {id, names, link_rewrite?, reference?, file_name?}
     */
    public static function describe(string $kind, array $ids, int $idShop, array $isoById): array
    {
        $spec = self::kinds()[$kind] ?? null;
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($spec === null || $ids === []) {
            return [];
        }

        $out = [];
        foreach ($ids as $id) {
            $out[(string) $id] = ['id' => $id, 'names' => new stdClass()];
        }
        foreach (self::texts($spec, $ids, $idShop) as $row) {
            $id = (string) $row['id'];
            $iso = $isoById[(int) ($row['id_lang'] ?? 0)] ?? null;
            if ($spec['lang'] && $iso === null) {
                continue;
            }
            $names = (array) $out[$id]['names'];
            if ($spec['lang']) {
                $names[$iso] = (string) $row['name'];
                if ($spec['rewrite']) {
                    $out[$id]['link_rewrite'][$iso] = (string) $row['rewrite'];
                }
            } else {
                foreach ($isoById as $code) {
                    $names[$code] = (string) $row['name'];
                }
            }
            $out[$id]['names'] = (object) $names;
            if ($spec['extra'] !== '') {
                $out[$id][$spec['extra']] = (string) $row['extra'];
            }
        }

        return $out;
    }

    /**
     * Finds a described object in this shop: by the same id when one of its names matches, then by the
     * product reference, the file name, the link_rewrite or a name in any language. Only a single match counts.
     *
     * @param string $kind
     * @param array<string, mixed> $info what the file holds about the object
     * @param int $idShop
     * @param array<string, int> $idByIso shop languages, ISO code => id_lang
     *
     * @return array{id: int, by: string, name: string}|null null when nothing matches
     */
    public static function find(string $kind, array $info, int $idShop, array $idByIso): ?array
    {
        $spec = self::kinds()[$kind] ?? null;
        if ($spec === null) {
            return null;
        }
        $names = self::stringsOf($info['names'] ?? []);
        $id = (int) ($info['id'] ?? 0);

        if ($id > 0) {
            $own = self::namesOf($spec, $id, $idShop);
            if ($own !== null && ($names === [] || self::anyEqual($names, $own))) {
                return ['id' => $id, 'by' => self::FOUND_ID, 'name' => reset($own) ?: ''];
            }
        }

        $extra = is_string($info[$spec['extra']] ?? null) ? trim($info[$spec['extra']]) : '';
        if ($spec['extra'] !== '' && $extra !== '') {
            $found = self::unique(self::byColumn($spec, 'o.`' . $spec['extra'] . '`', $extra, $idShop, 0));
            if ($found > 0) {
                return self::result($spec, $found, $idShop, $spec['extra'] === 'reference' ? self::FOUND_REFERENCE : self::FOUND_FILE);
            }
        }

        if ($spec['rewrite']) {
            foreach (self::stringsOf($info['link_rewrite'] ?? []) as $iso => $rewrite) {
                if (!isset($idByIso[$iso]) || $rewrite === '') {
                    continue;
                }
                $found = self::unique(self::byColumn($spec, 'l.`link_rewrite`', $rewrite, $idShop, $idByIso[$iso]));
                if ($found > 0) {
                    return self::result($spec, $found, $idShop, self::FOUND_REWRITE);
                }
            }
        }

        $ids = [];
        foreach (array_unique(array_filter($names)) as $name) {
            $ids = array_merge($ids, self::byColumn($spec, $spec['lang'] ? 'l.`' . $spec['name'] . '`' : 'o.`name`', $name, $idShop, 0));
        }
        $found = self::unique($ids);

        return $found > 0 ? self::result($spec, $found, $idShop, self::FOUND_NAME) : null;
    }

    /**
     * @param array<string, mixed> $spec
     * @param int[] $ids
     * @param int $idShop
     *
     * @return array<int, array<string, mixed>>
     */
    private static function texts(array $spec, array $ids, int $idShop): array
    {
        $select = 'SELECT o.`' . $spec['key'] . '` AS id'
            . ($spec['extra'] !== '' ? ', o.`' . $spec['extra'] . '` AS extra' : '')
            . ($spec['lang'] ? ', l.`id_lang`, l.`' . $spec['name'] . '` AS name' : ', o.`name` AS name')
            . ($spec['rewrite'] ? ', l.`link_rewrite` AS rewrite' : '');
        $rows = Db::getInstance()->executeS(
            $select . self::from($spec, $idShop, 0)
            . ' WHERE o.`' . $spec['key'] . '` IN (' . implode(',', array_map('intval', $ids)) . ')',
        );

        return is_array($rows) ? $rows : [];
    }

    /**
     * Names of one object of this shop, or null when the shop does not have it.
     *
     * @param array<string, mixed> $spec
     * @param int $id
     * @param int $idShop
     *
     * @return string[]|null
     */
    private static function namesOf(array $spec, int $id, int $idShop): ?array
    {
        $rows = self::texts($spec, [$id], $idShop);
        if ($rows === []) {
            return null;
        }

        return array_values(array_map('strval', array_column($rows, 'name')));
    }

    /**
     * @param array<string, mixed> $spec
     * @param int $id
     * @param int $idShop
     * @param string $by
     *
     * @return array{id: int, by: string, name: string}
     */
    private static function result(array $spec, int $id, int $idShop, string $by): array
    {
        $names = self::namesOf($spec, $id, $idShop) ?? [''];

        return ['id' => $id, 'by' => $by, 'name' => (string) reset($names)];
    }

    /**
     * Ids of the objects of this shop whose column holds the value; id_lang 0 means any language.
     *
     * @param array<string, mixed> $spec
     * @param string $column
     * @param string $value
     * @param int $idShop
     * @param int $idLang
     *
     * @return int[]
     */
    private static function byColumn(array $spec, string $column, string $value, int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT DISTINCT o.`' . $spec['key'] . '` AS id' . self::from($spec, $idShop, $idLang)
            . ' WHERE ' . $column . ' = "' . pSQL($value) . '"',
        );

        return array_map('intval', array_column(is_array($rows) ? $rows : [], 'id'));
    }

    /**
     * @param array<string, mixed> $spec
     * @param int $idShop
     * @param int $idLang 0 for every language
     *
     * @return string
     */
    private static function from(array $spec, int $idShop, int $idLang): string
    {
        $p = _DB_PREFIX_;
        $sql = ' FROM `' . $p . $spec['table'] . '` o';
        if ($spec['shop'] !== '') {
            $sql .= ' JOIN `' . $p . $spec['shop'] . '` s ON s.`' . $spec['key'] . '` = o.`' . $spec['key'] . '` AND s.`id_shop` = ' . $idShop;
        }
        if ($spec['lang']) {
            $sql .= ' JOIN `' . $p . $spec['table'] . '_lang` l ON l.`' . $spec['key'] . '` = o.`' . $spec['key'] . '`'
                . ($spec['lang_shop'] ? ' AND l.`id_shop` = ' . $idShop : '')
                . ($idLang > 0 ? ' AND l.`id_lang` = ' . $idLang : '');
        }

        return $sql;
    }

    /**
     * @param int[] $ids
     *
     * @return int the only id, 0 when there is none or more than one
     */
    private static function unique(array $ids): int
    {
        $ids = array_values(array_unique($ids));

        return count($ids) === 1 ? $ids[0] : 0;
    }

    /**
     * @param string[] $a
     * @param string[] $b
     *
     * @return bool
     */
    private static function anyEqual(array $a, array $b): bool
    {
        $fold = function (string $s): string {
            return mb_strtolower(trim($s));
        };

        return array_intersect(array_map($fold, $a), array_map($fold, $b)) !== [];
    }

    /**
     * @param mixed $map
     *
     * @return array<string, string>
     */
    private static function stringsOf($map): array
    {
        $out = [];
        foreach (is_array($map) ? $map : [] as $key => $value) {
            if (is_scalar($value) && trim((string) $value) !== '') {
                $out[(string) $key] = trim((string) $value);
            }
        }

        return $out;
    }
}
