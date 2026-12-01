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

class M4pMenuZone extends ObjectModel
{
    /** Heading, text, button and link beside the columns. */
    public const KIND_PROMO = 'promo';

    /** One link under the recommended product of a panel: title is its label. */
    public const KIND_LINKS = 'links';

    /** @var int */
    public $id_m4p_menu_item;
    /** @var string */
    public $kind = self::KIND_PROMO;
    /** @var int */
    public $position = 0;
    /** @var string */
    public $source = 'manual';
    /** @var int */
    public $source_limit = 0;
    /** @var string */
    public $image = '';
    /** @var string */
    public $icon = '';
    /** @var string|null */
    public $date_from;
    /** @var string|null */
    public $date_to;
    /** @var bool */
    public $active = true;
    /** @var string|array<int, string> */
    public $title;
    /** @var string|array<int, string> */
    public $description;
    /** @var string|array<int, string> */
    public $cta;
    /** @var string|array<int, string> */
    public $url;

    /** @var array<string, mixed> */
    public static $definition = [
        'table' => 'm4p_menu_zone',
        'primary' => 'id_m4p_menu_zone',
        'multilang' => true,
        'fields' => [
            'id_m4p_menu_item' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'kind' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'source' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'source_limit' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'image' => ['type' => self::TYPE_STRING, 'validate' => 'isCleanHtml', 'size' => 255],
            'icon' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 64],
            'date_from' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'allow_null' => true],
            'date_to' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'allow_null' => true],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'title' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 128],
            'description' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 400],
            'cta' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 60],
            'url' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 500],
        ],
    ];

    /**
     * @return string[]
     */
    public static function kinds(): array
    {
        return [self::KIND_PROMO, self::KIND_LINKS];
    }

    /**
     * @param int $idItem
     *
     * @return M4pMenuZone[]
     */
    public static function forItem(int $idItem): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_m4p_menu_zone` FROM `' . _DB_PREFIX_ . 'm4p_menu_zone`
             WHERE `id_m4p_menu_item` = ' . (int) $idItem . ' ORDER BY `position`',
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[] = new self((int) $row['id_m4p_menu_zone']);
        }

        return $out;
    }
}
