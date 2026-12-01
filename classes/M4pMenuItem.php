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

require_once __DIR__ . '/M4pMenuZone.php';

class M4pMenuItem extends ObjectModel
{
    public const TYPE_CATEGORY = 'category';
    public const TYPE_CMS = 'cms';
    public const TYPE_CMS_CATEGORY = 'cms_category';
    public const TYPE_PRODUCT = 'product';
    public const TYPE_MANUFACTURER = 'manufacturer';
    public const TYPE_SUPPLIER = 'supplier';
    public const TYPE_ALL_MANUFACTURERS = 'all_manufacturers';
    public const TYPE_ALL_SUPPLIERS = 'all_suppliers';
    public const TYPE_LINK = 'link';

    /** A heading that is not a link, such as a column title in a panel. */
    public const TYPE_LABEL = 'label';

    /** Children come from this table. */
    public const SOURCE_MANUAL = 'manual';

    /** Children come from the catalogue below the linked object. */
    public const SOURCE_CHILDREN = 'children';

    /** Children are the products of the linked category. */
    public const SOURCE_PRODUCTS = 'products';

    public const DEVICE_DESKTOP = 1;
    public const DEVICE_MOBILE = 2;

    /** @var int */
    public $id_shop;
    /** @var int */
    public $id_parent = 0;
    /** @var int */
    public $position = 0;
    /** @var string */
    public $type = self::TYPE_LINK;
    /** @var int */
    public $id_object = 0;
    /** @var string */
    public $source = self::SOURCE_MANUAL;
    /** @var int */
    public $source_limit = 0;
    /** @var bool */
    public $has_panel = false;
    /** @var string */
    public $layout = 'classic';
    /** @var string */
    public $icon = '';
    /** @var string */
    public $badge_type = '';
    /** @var bool */
    public $target_blank = false;
    /** @var bool */
    public $nofollow = false;
    /** @var int */
    public $devices = 3;
    /** @var string|null */
    public $date_from;
    /** @var string|null */
    public $date_to;
    /** @var bool */
    public $active = true;
    /** @var int products listed under each group of the panel */
    public $group_products = 4;
    /** @var bool */
    public $show_count = true;
    /** @var bool */
    public $promo_product = true;
    /** @var int 0 takes the first product with a photo in the category */
    public $id_product_promo = 0;
    /** @var string */
    public $date_add;
    /** @var string */
    public $date_upd;
    /** @var string|array<int, string> */
    public $label;
    /** @var string|array<int, string> */
    public $description;
    /** @var string|array<int, string> */
    public $url;
    /** @var string|array<int, string> */
    public $badge_text;
    /** @var string|array<int, string> */
    public $promo_kicker;

    /** @var array<string, mixed> */
    public static $definition = [
        'table' => 'm4p_menu_item',
        'primary' => 'id_m4p_menu_item',
        'multilang' => true,
        'fields' => [
            'id_shop' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'id_parent' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'type' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 32, 'required' => true],
            'id_object' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'source' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'source_limit' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'has_panel' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'layout' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 32],
            'icon' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 64],
            'badge_type' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'target_blank' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'nofollow' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'devices' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'date_from' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'allow_null' => true],
            'date_to' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'allow_null' => true],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'group_products' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'show_count' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'promo_product' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'id_product_promo' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'label' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 128],
            'description' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255],
            'url' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 500],
            'badge_text' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 60],
            'promo_kicker' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 128],
        ],
    ];

    /**
     * @return string[]
     */
    public static function types(): array
    {
        return [
            self::TYPE_CATEGORY,
            self::TYPE_CMS,
            self::TYPE_CMS_CATEGORY,
            self::TYPE_PRODUCT,
            self::TYPE_MANUFACTURER,
            self::TYPE_SUPPLIER,
            self::TYPE_ALL_MANUFACTURERS,
            self::TYPE_ALL_SUPPLIERS,
            self::TYPE_LINK,
            self::TYPE_LABEL,
        ];
    }

    /**
     * Types whose label and address come from a catalogue object.
     *
     * @return string[]
     */
    public static function objectTypes(): array
    {
        return [
            self::TYPE_CATEGORY,
            self::TYPE_CMS,
            self::TYPE_CMS_CATEGORY,
            self::TYPE_PRODUCT,
            self::TYPE_MANUFACTURER,
            self::TYPE_SUPPLIER,
        ];
    }

    /**
     * @return string[]
     */
    public static function sources(): array
    {
        return [self::SOURCE_MANUAL, self::SOURCE_CHILDREN, self::SOURCE_PRODUCTS];
    }

    /**
     * @param string $type
     *
     * @return bool
     */
    public static function isValidType(string $type): bool
    {
        return in_array($type, self::types(), true);
    }

    /**
     * A stored address reduced to what a menu may point at: a path inside the
     * shop or an absolute address in a scheme a browser follows on click.
     *
     * @param string $url
     *
     * @return string
     */
    public static function sanitizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (preg_match('~^(?:/|\#|\?)~', $url)) {
            return $url;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
            return $url;
        }

        return '';
    }

    /**
     * @param int $idShop
     * @param int $idParent
     *
     * @return int
     */
    public static function nextPosition(int $idShop, int $idParent): int
    {
        $max = Db::getInstance()->getValue(
            'SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `id_shop` = ' . (int) $idShop . ' AND `id_parent` = ' . (int) $idParent,
        );

        return $max === null || $max === false ? 0 : (int) $max + 1;
    }

    /**
     * Every row of one shop, ordered as the menu reads, with the labels of one language.
     *
     * @param int $idShop
     * @param int $idLang
     * @param bool $activeOnly
     *
     * @return array<int, array<string, mixed>>
     */
    public static function rowsForShop(int $idShop, int $idLang, bool $activeOnly = false): array
    {
        $sql = 'SELECT i.*, l.`label`, l.`description`, l.`url`, l.`badge_text`, l.`promo_kicker`
                FROM `' . _DB_PREFIX_ . 'm4p_menu_item` i
                LEFT JOIN `' . _DB_PREFIX_ . 'm4p_menu_item_lang` l
                    ON l.`id_m4p_menu_item` = i.`id_m4p_menu_item` AND l.`id_lang` = ' . (int) $idLang . '
                WHERE i.`id_shop` = ' . (int) $idShop
            . ($activeOnly ? ' AND i.`active` = 1' : '') . '
                ORDER BY i.`id_parent`, i.`position`, i.`id_m4p_menu_item`';

        $rows = Db::getInstance()->executeS($sql);

        return is_array($rows) ? $rows : [];
    }

    /**
     * The rows of one shop nested under a `children` key.
     *
     * @param int $idShop
     * @param int $idLang
     * @param bool $activeOnly
     *
     * @return array<int, array<string, mixed>>
     */
    public static function treeForShop(int $idShop, int $idLang, bool $activeOnly = false): array
    {
        $byParent = [];
        foreach (self::rowsForShop($idShop, $idLang, $activeOnly) as $row) {
            $byParent[(int) $row['id_parent']][] = $row;
        }

        return self::nest($byParent, 0);
    }

    /**
     * @param array<int, array<int, array<string, mixed>>> $byParent
     * @param int $idParent
     *
     * @return array<int, array<string, mixed>>
     */
    private static function nest(array $byParent, int $idParent): array
    {
        $out = [];
        foreach ($byParent[$idParent] ?? [] as $row) {
            $row['children'] = self::nest($byParent, (int) $row['id_m4p_menu_item']);
            $out[] = $row;
        }

        return $out;
    }

    /**
     * @return int[]
     */
    public function getGroups(): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_group` FROM `' . _DB_PREFIX_ . 'm4p_menu_item_group`
             WHERE `id_m4p_menu_item` = ' . (int) $this->id,
        );

        return is_array($rows) ? array_map('intval', array_column($rows, 'id_group')) : [];
    }

    /**
     * Replaces the groups the item is restricted to; an empty list means every group.
     *
     * @param int[] $groups
     *
     * @return bool
     */
    public function setGroups(array $groups): bool
    {
        Db::getInstance()->delete('m4p_menu_item_group', 'id_m4p_menu_item = ' . (int) $this->id);

        $rows = [];
        foreach (array_unique(array_map('intval', $groups)) as $idGroup) {
            $rows[] = ['id_m4p_menu_item' => (int) $this->id, 'id_group' => $idGroup];
        }

        return $rows === [] ? true : Db::getInstance()->insert('m4p_menu_item_group', $rows);
    }

    /**
     * @return M4pMenuZone[]
     */
    public function getZones(): array
    {
        return M4pMenuZone::forItem((int) $this->id);
    }

    /**
     * Deletes the item with its groups, zones and the branch below it.
     *
     * @return bool
     */
    public function delete(): bool
    {
        $id = (int) $this->id;

        // Without a loaded row the cascade below would read id_parent = 0,
        // which is the root of the menu, and take every top-level item with it.
        if ($id === 0) {
            return false;
        }

        foreach (self::childrenOf($id) as $idChild) {
            $child = new self($idChild);
            $child->delete();
        }

        foreach ($this->getZones() as $zone) {
            $zone->delete();
        }

        Db::getInstance()->delete('m4p_menu_item_group', 'id_m4p_menu_item = ' . $id);

        return parent::delete();
    }

    /**
     * @param int $idParent
     *
     * @return int[]
     */
    public static function childrenOf(int $idParent): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_m4p_menu_item` FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `id_parent` = ' . (int) $idParent,
        );

        return is_array($rows) ? array_map('intval', array_column($rows, 'id_m4p_menu_item')) : [];
    }

    /**
     * Removes every item of one shop, used before an import that replaces the menu.
     *
     * @param int $idShop
     *
     * @return void
     */
    public static function deleteShop(int $idShop): void
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_m4p_menu_item` FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `id_shop` = ' . (int) $idShop . ' AND `id_parent` = 0',
        );

        foreach (is_array($rows) ? $rows : [] as $row) {
            $item = new self((int) $row['id_m4p_menu_item']);
            $item->delete();
        }
    }
}
