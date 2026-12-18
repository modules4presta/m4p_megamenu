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
require_once __DIR__ . '/M4pMenuZone.php';
require_once __DIR__ . '/M4pMenuTemplate.php';
require_once __DIR__ . '/M4pMenuRender.php';

/**
 * Moves the panels of the 2.x fields (layout, products under groups, recommended
 * product, promo block, links under the product) to panel layouts. In the
 * category row style a category panel is bound to the "category with a
 * recommended product" template and keeps what differs as overrides; other
 * panels get a layout of their own. An entry that already has a layout or a
 * template is left alone, so the migration can run again.
 *
 * The entries below a top-level entry (levels 2 and 3 of the 2.x editor) become
 * links blocks of its panel; see children().
 */
class M4pPanelMigrate
{
    /**
     * @param int $idShop
     * @param bool $rowStyle the shop draws panels as the category row
     *
     * @return int panels moved
     */
    public static function run(int $idShop, bool $rowStyle): int
    {
        $langIds = M4pMenuTemplate::langIds();
        $idFeatured = M4pMenuTemplate::idByCode($idShop, M4pMenuTemplate::CATEGORY_FEATURED);
        $moved = 0;

        foreach (self::panels($idShop) as $item) {
            $id = (int) $item['id_m4p_menu_item'];
            $lang = self::itemLang($id);
            $zones = self::zones($id);

            if ($rowStyle && $item['type'] === M4pMenuItem::TYPE_CATEGORY && $idFeatured > 0) {
                $data = self::bound($item, $lang, $zones, $idFeatured, $langIds);
            } else {
                $data = self::own($item, $zones, $langIds);
            }

            if (Db::getInstance()->update('m4p_menu_item', $data, '`id_m4p_menu_item` = ' . $id, 0, true)) {
                ++$moved;
            }
        }

        return $moved;
    }

    /**
     * Moves the entries below each top-level entry into its panel: a level-2 entry with
     * entries below it becomes the title of a links block holding them, level-2 entries
     * without any are gathered as links in one block without a title. A list longer than a
     * block holds goes on in more blocks without a title under the first one. Each link
     * keeps whether it is active, its devices, customer groups and dates. The blocks go into
     * the entry's own layout (a template binding is turned into a copy first) as new rows of
     * up to four equal columns, and the moved entries are deleted. Entries whose blocks do not
     * fit into the panel stay where they are and are named in the shop's log. An entry
     * without entries below it is left alone, so the migration can run again.
     *
     * @param int $idShop
     *
     * @return int top-level entries whose entries were moved
     */
    public static function children(int $idShop): int
    {
        $langIds = M4pMenuTemplate::langIds();
        $rowsByLang = [];
        $links = [];
        foreach ($langIds as $idLang) {
            $rowsByLang[$idLang] = M4pMenuItem::rowsForShop($idShop, $idLang);
            $links[$idLang] = M4pMenuRender::linksOf($rowsByLang[$idLang], $idShop, $idLang);
        }
        $rows = $rowsByLang[$langIds[0] ?? 0] ?? [];
        $groups = self::groupsOf(array_map('intval', array_column($rows, 'id_m4p_menu_item')));

        $byParent = [];
        foreach ($rows as $row) {
            $byParent[(int) $row['id_parent']][] = $row;
        }

        $templates = null;
        $moved = 0;
        foreach ($byParent[0] ?? [] as $top) {
            $id = (int) $top['id_m4p_menu_item'];
            if (empty($byParent[$id])) {
                continue;
            }

            if ((int) $top['id_template'] > 0) {
                $templates = $templates ?? M4pMenuTemplate::all($idShop);
                $template = $templates[(int) $top['id_template']]['layout'] ?? ['rows' => []];
                if (!M4pMenuTemplate::detach($idShop, $id, $template)) {
                    throw new RuntimeException('Menu entry ' . $id . ' could not be detached from its panel template.');
                }
            }
            $stored = M4pPanelLayout::decode((string) Db::getInstance()->getValue(
                'SELECT `panel_layout` FROM `' . _DB_PREFIX_ . 'm4p_menu_item` WHERE `id_m4p_menu_item` = ' . $id,
            ));
            $layout = M4pPanelLayout::normalize($stored ?? ['rows' => []], $langIds);
            $columns = self::childColumns($byParent, $id, $links, $groups, $langIds, self::uids($layout));
            $placed = self::withColumns($layout, $columns, $id);

            $saved = Db::getInstance()->update('m4p_menu_item', [
                'has_panel' => 1,
                'id_template' => 0,
                'panel_layout' => pSQL(M4pPanelLayout::encode(M4pPanelLayout::normalize($placed['layout'], $langIds)), true),
                'panel_overrides' => null,
            ], '`id_m4p_menu_item` = ' . $id, 0, true);
            if (!$saved) {
                throw new RuntimeException('The panel of menu entry ' . $id . ' could not be saved.');
            }

            foreach ($placed['entries'] as $idEntry) {
                $item = new M4pMenuItem($idEntry);
                if (!$item->delete()) {
                    throw new RuntimeException('Menu entry ' . $idEntry . ' could not be deleted.');
                }
            }
            ++$moved;
        }

        return $moved;
    }

    /**
     * The links blocks made of the entries below one top-level entry, in their order, as
     * columns: a level-2 entry with entries below it fills a column, the level-2 entries
     * without any share one.
     *
     * @param array<int, array<int, array<string, mixed>>> $byParent
     * @param int $idTop
     * @param array<int, array<int, array{label: string, url: string}>> $links by language, then row id
     * @param array<int, int[]> $groups customer groups by row id
     * @param int[] $langIds
     * @param array<string, bool> $uids uids already in the layout, extended with the new ones
     *
     * @return array<int, array{blocks: array<int, array<string, mixed>>, entries: int[], name: string}>
     */
    private static function childColumns(array $byParent, int $idTop, array $links, array $groups, array $langIds, array $uids): array
    {
        $columns = [];
        $loose = null;
        $everyone = ['active' => true, 'devices' => M4pPanelLayout::DEVICES_ALL, 'groups' => [], 'date_from' => '', 'date_to' => ''];
        foreach ($byParent[$idTop] as $second) {
            $idSecond = (int) $second['id_m4p_menu_item'];
            if (empty($byParent[$idSecond])) {
                $loose = $loose ?? count($columns);
                $columns[$loose] = $columns[$loose] ?? ['items' => [], 'entries' => [], 'heading' => [], 'devices' => M4pPanelLayout::DEVICES_ALL, 'uid' => 'lv2-' . $idSecond, 'name' => (string) $idSecond];
                $columns[$loose]['items'][] = self::linkItem($second, $links, $langIds, self::limits($second, $groups, $everyone));
                $columns[$loose]['entries'][] = $idSecond;
                continue;
            }

            // A level-2 heading passes its state, groups and dates on to every link below it;
            // a link shows only where both allow it (later start, earlier end, common groups).
            $own = self::limits($second, $groups, $everyone);
            $inherited = ['devices' => M4pPanelLayout::DEVICES_ALL] + $own;
            $items = [];
            foreach (self::descendants($byParent, $idSecond, $groups, $inherited) as [$row, $limits]) {
                $items[] = self::linkItem($row, $links, $langIds, $limits);
            }
            $heading = [];
            foreach ($langIds as $idLang) {
                $heading[$idLang] = $links[$idLang][$idSecond]['label'] ?? '';
            }
            $columns[] = ['items' => $items, 'entries' => [$idSecond], 'heading' => $heading, 'devices' => $own['devices'], 'uid' => 'lv2-' . $idSecond, 'name' => (string) $idSecond];
        }

        $out = [];
        foreach ($columns as $column) {
            $blocks = [];
            foreach (array_chunk($column['items'], M4pPanelLayout::MAX_LIST) as $n => $chunk) {
                $uid = self::freeUid($n === 0 ? $column['uid'] : $column['uid'] . '-' . ($n + 1), $uids);
                $blocks[] = ['uid' => $uid, 'type' => 'links', 'devices' => $column['devices'],
                    'settings' => ['heading' => $n === 0 ? $column['heading'] : [], 'items' => $chunk]];
            }
            $out[] = ['blocks' => $blocks, 'entries' => $column['entries'], 'name' => $column['name']];
        }

        return $out;
    }

    /**
     * Entries below an entry, depth first so a level 4 follows its level-3 entry, each with
     * what it may show under the limits of the entries above it.
     *
     * @param array<int, array<int, array<string, mixed>>> $byParent
     * @param int $idParent
     * @param array<int, int[]> $groups
     * @param array<string, mixed> $limits of the parent
     *
     * @return array<int, array{0: array<string, mixed>, 1: array<string, mixed>}>
     */
    private static function descendants(array $byParent, int $idParent, array $groups, array $limits): array
    {
        $out = [];
        foreach ($byParent[$idParent] ?? [] as $row) {
            $own = self::limits($row, $groups, $limits);
            $out[] = [$row, $own];
            $out = array_merge($out, self::descendants($byParent, (int) $row['id_m4p_menu_item'], $groups, $own));
        }

        return $out;
    }

    /**
     * The visibility of a stored entry narrowed by the visibility of the entries above it.
     *
     * @param array<string, mixed> $row
     * @param array<int, int[]> $groups
     * @param array{active: bool, devices: int, groups: int[], date_from: string, date_to: string} $parent
     *
     * @return array{active: bool, devices: int, groups: int[], date_from: string, date_to: string}
     */
    private static function limits(array $row, array $groups, array $parent): array
    {
        $stored = $groups[(int) $row['id_m4p_menu_item']] ?? [];
        $own = array_values(array_intersect($stored, M4pPanelLayout::groupIds()));
        // Groups that are gone from the shop let nobody see the entry, as on the 2.x storefront.
        $active = (bool) $row['active'] && $parent['active'] && !($stored !== [] && $own === []);

        if ($own !== [] && $parent['groups'] !== []) {
            $common = array_values(array_intersect($own, $parent['groups']));
            $active = $active && $common !== [];
            $own = $common !== [] ? $common : $own;
        } elseif ($own === []) {
            $own = $parent['groups'];
        }

        $from = self::storedDate($row['date_from'] ?? null);
        $to = self::storedDate($row['date_to'] ?? null);
        $narrowFrom = max($from, $parent['date_from']);
        $narrowTo = $to === '' ? $parent['date_to'] : ($parent['date_to'] === '' ? $to : min($to, $parent['date_to']));
        if ($narrowFrom !== '' && $narrowTo !== '' && $narrowTo < $narrowFrom) {
            $active = false;
        } else {
            $from = $narrowFrom;
            $to = $narrowTo;
        }

        return [
            'active' => $active,
            'devices' => (int) $row['devices'] & $parent['devices'],
            'groups' => $own,
            'date_from' => $from,
            'date_to' => $to,
        ];
    }

    /**
     * @param mixed $value DATETIME of the database
     *
     * @return string '' when there is no date
     */
    private static function storedDate($value): string
    {
        $value = (string) $value;

        return $value === '' || strpos($value, '0000-00-00') === 0 ? '' : $value;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, array<int, array{label: string, url: string}>> $links
     * @param int[] $langIds
     * @param array{active: bool, devices: int, groups: int[], date_from: string, date_to: string} $limits
     *
     * @return array<string, mixed>
     */
    private static function linkItem(array $row, array $links, array $langIds, array $limits): array
    {
        $id = (int) $row['id_m4p_menu_item'];
        $label = [];
        $url = [];
        foreach ($langIds as $idLang) {
            $label[$idLang] = $links[$idLang][$id]['label'] ?? '';
            $url[$idLang] = $links[$idLang][$id]['url'] ?? '';
        }

        return [
            'label' => $label,
            'url' => $url,
            'icon' => (string) $row['icon'],
            'target_blank' => (bool) $row['target_blank'],
            'nofollow' => (bool) $row['nofollow'],
        ] + $limits;
    }

    /**
     * @param int[] $ids
     *
     * @return array<int, int[]> customer groups by entry
     */
    private static function groupsOf(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = Db::getInstance()->executeS(
            'SELECT `id_m4p_menu_item`, `id_group` FROM `' . _DB_PREFIX_ . 'm4p_menu_item_group`
             WHERE `id_m4p_menu_item` IN (' . implode(',', $ids) . ')',
        );
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[(int) $row['id_m4p_menu_item']][] = (int) $row['id_group'];
        }

        return $out;
    }

    /**
     * The layout with the columns added as rows of up to four equal columns; when the rows run
     * out, a column goes under the blocks of a column of the last row that still has room for it.
     * A column that fits nowhere is left out and named in the shop's log.
     *
     * @param array{rows: array<int, array<string, mixed>>} $layout
     * @param array<int, array{blocks: array<int, array<string, mixed>>, entries: int[], name: string}> $columns
     * @param int $idItem
     *
     * @return array{layout: array{rows: array<int, array<string, mixed>>}, entries: int[]} the entries whose links were placed
     */
    private static function withColumns(array $layout, array $columns, int $idItem): array
    {
        $perRow = 4;
        $uids = self::uids($layout);
        $entries = [];
        foreach (array_chunk($columns, $perRow) as $chunk) {
            if (count($layout['rows']) < M4pPanelLayout::MAX_ROWS) {
                $chunk = array_values(array_filter($chunk, function (array $column) use ($idItem): bool {
                    return self::fits($column, M4pPanelLayout::MAX_BLOCKS, $idItem);
                }));
                if ($chunk === []) {
                    continue;
                }
                $width = intdiv(M4pPanelLayout::GRID, count($chunk));
                $cols = [];
                foreach ($chunk as $column) {
                    $cols[] = ['uid' => self::freeUid('lv2c', $uids), 'width' => $width, 'blocks' => $column['blocks']];
                    $entries = array_merge($entries, $column['entries']);
                }
                $layout['rows'][] = ['uid' => self::freeUid('lv2r', $uids), 'cols' => $cols];
                continue;
            }

            $last = count($layout['rows']) - 1;
            foreach ($chunk as $column) {
                $target = null;
                foreach ($layout['rows'][$last]['cols'] as $c => $col) {
                    if (count($col['blocks']) + count($column['blocks']) <= M4pPanelLayout::MAX_BLOCKS) {
                        $target = $c;
                        break;
                    }
                }
                if ($target === null) {
                    self::fits($column, 0, $idItem);
                    continue;
                }
                $layout['rows'][$last]['cols'][$target]['blocks'] = array_merge($layout['rows'][$last]['cols'][$target]['blocks'], $column['blocks']);
                $entries = array_merge($entries, $column['entries']);
            }
        }

        return ['layout' => $layout, 'entries' => $entries];
    }

    /**
     * @param array{blocks: array<int, array<string, mixed>>, entries: int[], name: string} $column
     * @param int $room blocks a column can take
     * @param int $idItem
     *
     * @return bool
     */
    private static function fits(array $column, int $room, int $idItem): bool
    {
        if (count($column['blocks']) <= $room) {
            return true;
        }
        PrestaShopLogger::addLog(
            'm4p_megamenu: the links of menu entry ' . $column['name'] . ' (below entry ' . $idItem . ') do not fit into its panel; the entries stay in the menu',
            2,
        );

        return false;
    }

    /**
     * @param array{rows: array<int, array<string, mixed>>} $layout
     *
     * @return array<string, bool> every row, column and block uid of the layout, rows inside columns included
     */
    private static function uids(array $layout): array
    {
        $out = [];
        foreach ($layout['rows'] as $row) {
            $out[$row['uid']] = true;
            foreach ($row['cols'] as $col) {
                $out[$col['uid']] = true;
                foreach ($col['blocks'] as $item) {
                    $out[$item['uid']] = true;
                    foreach (M4pPanelLayout::isRow($item) ? $item['cols'] : [] as $inner) {
                        $out[$inner['uid']] = true;
                    }
                }
            }
        }
        foreach (M4pPanelLayout::blocks($layout) as $block) {
            $out[$block['uid']] = true;
        }

        return $out;
    }

    /**
     * The uid itself, or with a number added when the layout already has it; the result is taken.
     *
     * @param string $uid
     * @param array<string, bool> $uids
     *
     * @return string
     */
    private static function freeUid(string $uid, array &$uids): string
    {
        $free = $uid;
        for ($n = 2; isset($uids[$free]); ++$n) {
            $free = $uid . '-' . $n;
        }
        $uids[$free] = true;

        return $free;
    }

    /**
     * Template binding with overrides; a promo block turns the panel into a copy, as the template has no banner.
     *
     * @param array<string, mixed> $item
     * @param array<int, array<string, string>> $lang
     * @param array{promo: array<string, mixed>|null, links: array<int, array<string, mixed>>} $zones
     * @param int $idTemplate
     * @param int[] $langIds
     *
     * @return array<string, mixed>
     */
    private static function bound(array $item, array $lang, array $zones, int $idTemplate, array $langIds): array
    {
        $template = M4pMenuTemplate::starters()[M4pMenuTemplate::CATEGORY_FEATURED];
        $overrides = [];

        if ((int) $item['group_products'] !== 4 || !(bool) $item['show_count']) {
            $overrides[M4pMenuTemplate::UID_TREE] = M4pPanelLayout::makeBlock('category_tree', M4pMenuTemplate::UID_TREE, [
                'category' => M4pPanelLayout::OF_ITEM,
                'depth' => 2,
                'per_group' => (int) $item['group_products'],
                'columns' => 4,
                'show_count' => (bool) $item['show_count'],
            ], $langIds);
        }

        $kicker = array_column($lang, 'promo_kicker', 'id_lang');
        if (!(bool) $item['promo_product'] || (int) $item['id_product_promo'] > 0 || array_filter($kicker, 'strlen') !== []) {
            $block = M4pPanelLayout::makeBlock('recommended', M4pMenuTemplate::UID_RECOMMENDED, [
                'mode' => (int) $item['id_product_promo'] > 0 ? 'chosen' : 'auto',
                'id_product' => (int) $item['id_product_promo'],
                'kicker' => $kicker,
            ], $langIds);
            $block['devices'] = (bool) $item['promo_product'] ? M4pPanelLayout::DEVICES_DESKTOP : M4pPanelLayout::DEVICES_NONE;
            $overrides[M4pMenuTemplate::UID_RECOMMENDED] = $block;
        }

        if ($zones['links'] !== []) {
            $overrides[M4pMenuTemplate::UID_LINKS] = M4pPanelLayout::makeBlock('links', M4pMenuTemplate::UID_LINKS, ['items' => $zones['links']], $langIds);
        }

        if ($zones['promo'] === null) {
            return [
                'id_template' => $idTemplate,
                'panel_layout' => null,
                'panel_overrides' => $overrides === [] ? null : pSQL(M4pPanelLayout::encode($overrides), true),
            ];
        }

        $layout = M4pPanelLayout::applyOverrides(M4pPanelLayout::normalize($template, $langIds), $overrides);
        $layout['rows'][0]['cols'][1]['blocks'][] = M4pPanelLayout::makeBlock('banner', 'banner', $zones['promo'], $langIds);

        return ['id_template' => 0, 'panel_layout' => pSQL(M4pPanelLayout::encode($layout), true), 'panel_overrides' => null];
    }

    /**
     * The 2.x panel of the bar style: entries below in columns, tabs or split, the promo block beside them.
     *
     * @param array<string, mixed> $item
     * @param array{promo: array<string, mixed>|null, links: array<int, array<string, mixed>>} $zones
     * @param int[] $langIds
     *
     * @return array<string, mixed>
     */
    private static function own(array $item, array $zones, array $langIds): array
    {
        $display = in_array($item['layout'], ['split', 'tabs'], true) ? $item['layout'] : 'columns';
        $tree = M4pPanelLayout::makeBlock('category_tree', M4pMenuTemplate::UID_TREE, [
            'category' => M4pPanelLayout::OF_ITEM,
            'depth' => 2,
            'per_group' => $item['type'] === M4pMenuItem::TYPE_CATEGORY ? (int) $item['group_products'] : 0,
            'columns' => 4,
            'display' => $display,
            'show_count' => (bool) $item['show_count'],
        ], $langIds);

        $side = [];
        if ($zones['promo'] !== null) {
            $side[] = M4pPanelLayout::makeBlock('banner', 'banner', $zones['promo'], $langIds);
        }
        if ($zones['links'] !== []) {
            $side[] = M4pPanelLayout::makeBlock('links', M4pMenuTemplate::UID_LINKS, ['items' => $zones['links']], $langIds);
        }

        $cols = [['uid' => 'c1', 'width' => $side === [] ? 12 : 9, 'blocks' => [$tree]]];
        if ($side !== []) {
            $cols[] = ['uid' => 'c2', 'width' => 3, 'blocks' => $side];
        }

        return [
            'id_template' => 0,
            'panel_layout' => pSQL(M4pPanelLayout::encode(M4pPanelLayout::normalize(['rows' => [['uid' => 'r1', 'cols' => $cols]]], $langIds)), true),
            'panel_overrides' => null,
        ];
    }

    /**
     * Top-level entries with a panel and no layout yet.
     *
     * @param int $idShop
     *
     * @return array<int, array<string, mixed>>
     */
    private static function panels(int $idShop): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `id_shop` = ' . $idShop . ' AND `id_parent` = 0 AND `has_panel` = 1
               AND `id_template` = 0 AND `panel_layout` IS NULL
             ORDER BY `position`',
        );

        return is_array($rows) ? $rows : [];
    }

    /**
     * @param int $idItem
     *
     * @return array<int, array<string, string>>
     */
    private static function itemLang(int $idItem): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_lang`, `promo_kicker` FROM `' . _DB_PREFIX_ . 'm4p_menu_item_lang` WHERE `id_m4p_menu_item` = ' . $idItem,
        );

        return is_array($rows) ? $rows : [];
    }

    /**
     * The promo block and the links under the product, as block settings.
     *
     * @param int $idItem
     *
     * @return array{promo: array<string, mixed>|null, links: array<int, array<string, mixed>>}
     */
    private static function zones(int $idItem): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT z.*, zl.`id_lang`, zl.`title`, zl.`description`, zl.`cta`, zl.`url`
             FROM `' . _DB_PREFIX_ . 'm4p_menu_zone` z
             LEFT JOIN `' . _DB_PREFIX_ . 'm4p_menu_zone_lang` zl ON zl.`id_m4p_menu_zone` = z.`id_m4p_menu_zone`
             WHERE z.`id_m4p_menu_item` = ' . $idItem . ' AND z.`active` = 1
             ORDER BY z.`position`, z.`id_m4p_menu_zone`',
        );

        $zones = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $id = (int) $row['id_m4p_menu_zone'];
            $zones[$id] = $zones[$id] ?? ['kind' => $row['kind'], 'image' => $row['image'], 'icon' => $row['icon'],
                'date_from' => (string) $row['date_from'], 'date_to' => (string) $row['date_to'], 'lang' => []];
            if ($row['id_lang'] !== null) {
                $zones[$id]['lang'][(int) $row['id_lang']] = $row;
            }
        }

        $promo = null;
        $links = [];
        foreach ($zones as $zone) {
            $text = function (string $field) use ($zone): array {
                return array_map(function (array $row) use ($field) {
                    return (string) $row[$field];
                }, $zone['lang']);
            };
            if ($zone['kind'] === M4pMenuZone::KIND_PROMO && $promo === null) {
                $promo = [
                    'image' => $zone['image'], 'title' => $text('title'), 'text' => $text('description'),
                    'cta' => $text('cta'), 'url' => $text('url'),
                    'date_from' => $zone['date_from'], 'date_to' => $zone['date_to'],
                ];
            } elseif ($zone['kind'] === M4pMenuZone::KIND_LINKS) {
                $links[] = ['label' => $text('title'), 'url' => $text('url'), 'icon' => $zone['icon']];
            }
        }

        return ['promo' => $promo, 'links' => $links];
    }
}
