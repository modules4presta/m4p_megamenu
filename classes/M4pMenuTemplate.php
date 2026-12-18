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

require_once __DIR__ . '/M4pPanelLayout.php';

/**
 * Panel templates of a shop. An entry bound to a template takes its layout
 * from it and keeps only its own versions of single blocks.
 */
class M4pMenuTemplate
{
    public const CATEGORY_FEATURED = 'category_featured';
    public const CATEGORY_BRANDS = 'category_brands';
    public const LINK_LIST = 'link_list';
    public const BANNER_LINKS = 'banner_links';
    public const HELP_CONTACT = 'help_contact';

    /** Block uids of the category template that the migration fills per entry. */
    public const UID_TREE = 'tree';
    public const UID_RECOMMENDED = 'recommended';
    public const UID_LINKS = 'links';

    /**
     * @param int $idShop
     *
     * @return array<int, array{id: int, code: string, name: string, layout: array{rows: array<int, array<string, mixed>>}}>
     */
    public static function all(int $idShop): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_m4p_menu_template`, `code`, `name`, `layout`
             FROM `' . _DB_PREFIX_ . 'm4p_menu_template`
             WHERE `id_shop` = ' . $idShop . '
             ORDER BY `position`, `id_m4p_menu_template`',
        );

        $langIds = self::langIds();
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $id = (int) $row['id_m4p_menu_template'];
            $out[$id] = [
                'id' => $id,
                'code' => (string) $row['code'],
                'name' => (string) $row['name'],
                'layout' => M4pPanelLayout::normalize(M4pPanelLayout::decode((string) $row['layout']), $langIds),
            ];
        }

        return $out;
    }

    /**
     * @param int $idShop
     * @param string $code
     *
     * @return int template id, 0 when the shop has none with that code
     */
    public static function idByCode(int $idShop, string $code): int
    {
        return (int) Db::getInstance()->getValue(
            'SELECT `id_m4p_menu_template` FROM `' . _DB_PREFIX_ . 'm4p_menu_template`
             WHERE `id_shop` = ' . $idShop . ' AND `code` = "' . pSQL($code) . '"',
        );
    }

    /**
     * @param int $idShop
     * @param string $name
     * @param array<mixed> $layout
     * @param string $code
     *
     * @return int new template id, 0 on failure
     */
    public static function add(int $idShop, string $name, array $layout, string $code = ''): int
    {
        $now = date('Y-m-d H:i:s');
        $position = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'm4p_menu_template` WHERE `id_shop` = ' . $idShop,
        );
        $ok = Db::getInstance()->insert('m4p_menu_template', [
            'id_shop' => $idShop,
            'code' => pSQL($code),
            'name' => pSQL(mb_substr(trim($name), 0, 128)),
            'layout' => pSQL(M4pPanelLayout::encode(M4pPanelLayout::normalize($layout, self::langIds())), true),
            'position' => $position,
            'date_add' => $now,
            'date_upd' => $now,
        ]);

        return $ok ? (int) Db::getInstance()->Insert_ID() : 0;
    }

    /**
     * @param int $idShop
     * @param int $idTemplate
     * @param string $name
     * @param array<mixed> $layout
     *
     * @return bool
     */
    public static function update(int $idShop, int $idTemplate, string $name, array $layout): bool
    {
        return Db::getInstance()->update('m4p_menu_template', [
            'name' => pSQL(mb_substr(trim($name), 0, 128)),
            'layout' => pSQL(M4pPanelLayout::encode(M4pPanelLayout::normalize($layout, self::langIds())), true),
            'date_upd' => date('Y-m-d H:i:s'),
        ], '`id_m4p_menu_template` = ' . $idTemplate . ' AND `id_shop` = ' . $idShop);
    }

    /**
     * Deletes a template; entries bound to it keep the layout as their own copy.
     *
     * @param int $idShop
     * @param int $idTemplate
     *
     * @return bool
     */
    public static function delete(int $idShop, int $idTemplate): bool
    {
        $templates = self::all($idShop);
        if (!isset($templates[$idTemplate])) {
            return false;
        }
        foreach (self::boundItems($idShop, $idTemplate) as $idItem) {
            if (!self::detach($idShop, $idItem, $templates[$idTemplate]['layout'])) {
                return false;
            }
        }

        return Db::getInstance()->delete('m4p_menu_template', '`id_m4p_menu_template` = ' . $idTemplate . ' AND `id_shop` = ' . $idShop);
    }

    /**
     * Turns a bound entry into one with its own layout: the template with the entry's overrides.
     *
     * @param int $idShop
     * @param int $idItem
     * @param array{rows: array<int, array<string, mixed>>} $template
     *
     * @return bool
     */
    public static function detach(int $idShop, int $idItem, array $template): bool
    {
        $overrides = M4pPanelLayout::normalizeOverrides(
            M4pPanelLayout::decode((string) Db::getInstance()->getValue(
                'SELECT `panel_overrides` FROM `' . _DB_PREFIX_ . 'm4p_menu_item` WHERE `id_m4p_menu_item` = ' . $idItem,
            )),
            self::langIds(),
        );

        return Db::getInstance()->update('m4p_menu_item', [
            'id_template' => 0,
            'panel_layout' => pSQL(M4pPanelLayout::encode(M4pPanelLayout::applyOverrides($template, $overrides)), true),
            'panel_overrides' => null,
        ], '`id_m4p_menu_item` = ' . $idItem . ' AND `id_shop` = ' . $idShop, 0, true);
    }

    /**
     * @param int $idShop
     *
     * @return array<int, int> template id => entries bound to it
     */
    public static function usage(int $idShop): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_template`, COUNT(*) AS n FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `id_shop` = ' . $idShop . ' AND `id_template` > 0 GROUP BY `id_template`',
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[(int) $row['id_template']] = (int) $row['n'];
        }

        return $out;
    }

    /**
     * @param int $idShop
     * @param int $idTemplate
     *
     * @return int[]
     */
    private static function boundItems(int $idShop, int $idTemplate): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_m4p_menu_item` FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `id_shop` = ' . $idShop . ' AND `id_template` = ' . $idTemplate,
        );

        return array_map('intval', array_column(is_array($rows) ? $rows : [], 'id_m4p_menu_item'));
    }

    /**
     * Adds the starting templates a shop does not have yet. Their name stays empty,
     * so the editor shows it translated until someone renames the template.
     *
     * @param int $idShop
     *
     * @return bool
     */
    public static function seedStarters(int $idShop): bool
    {
        foreach (self::starters() as $code => $layout) {
            if (self::idByCode($idShop, $code) > 0) {
                continue;
            }
            if (self::add($idShop, '', $layout, $code) === 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, array{rows: array<int, array<string, mixed>>}>
     */
    public static function starters(): array
    {
        $col = function (string $uid, int $width, array $blocks): array {
            return ['uid' => $uid, 'width' => $width, 'blocks' => $blocks];
        };
        $block = function (string $uid, string $type, array $settings = [], int $devices = M4pPanelLayout::DEVICES_ALL): array {
            return ['uid' => $uid, 'type' => $type, 'devices' => $devices, 'settings' => $settings];
        };
        $tree = $block(self::UID_TREE, 'category_tree', ['category' => M4pPanelLayout::OF_ITEM, 'depth' => 2, 'per_group' => 4, 'columns' => 4, 'show_count' => true]);

        return [
            self::CATEGORY_FEATURED => ['rows' => [['uid' => 'r1', 'cols' => [
                $col('c1', 9, [$tree]),
                $col('c2', 3, [$block(self::UID_RECOMMENDED, 'recommended', ['mode' => 'auto'], M4pPanelLayout::DEVICES_DESKTOP), $block(self::UID_LINKS, 'links')]),
            ]]]],
            self::CATEGORY_BRANDS => ['rows' => [['uid' => 'r1', 'cols' => [
                $col('c1', 9, [$tree]),
                $col('c2', 3, [$block('brands', 'brands', ['source' => 'category', 'category' => M4pPanelLayout::OF_ITEM, 'limit' => 8])]),
            ]]]],
            self::LINK_LIST => ['rows' => [['uid' => 'r1', 'cols' => [
                $col('c1', 4, [$block('links1', 'links')]),
                $col('c2', 4, [$block('links2', 'links')]),
                $col('c3', 4, [$block('links3', 'links')]),
            ]]]],
            self::BANNER_LINKS => ['rows' => [['uid' => 'r1', 'cols' => [
                $col('c1', 8, [$block('banner', 'banner')]),
                $col('c2', 4, [$block('links', 'links')]),
            ]]]],
            self::HELP_CONTACT => ['rows' => [['uid' => 'r1', 'cols' => [
                $col('c1', 4, [$block('pages', 'info_pages')]),
                $col('c2', 4, [$block('files', 'downloads')]),
                $col('c3', 4, [$block('rep', 'sales_rep')]),
            ]]]],
        ];
    }

    /**
     * @return int[]
     */
    public static function langIds(): array
    {
        return array_map('intval', array_column(Language::getLanguages(false), 'id_lang'));
    }
}
