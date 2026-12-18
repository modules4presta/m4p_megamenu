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
require_once __DIR__ . '/M4pMenuTemplate.php';
require_once __DIR__ . '/M4pMenuExtensions.php';
require_once __DIR__ . '/M4pRichText.php';
require_once __DIR__ . '/M4pSettings.php';

/**
 * Turns the effective layout of every panel (its template with the entry's own
 * blocks, or its own layout) into what the storefront draws: each block with
 * the catalogue data it shows. The result goes into the menu cache, so anything
 * that depends on the moment or on the visitor beyond the customer group stays
 * as settings and is resolved per request in live().
 *
 * Catalogue data comes in one query per kind of object for the whole menu.
 */
class M4pPanelRender
{
    public const DEVICE_DESKTOP = 1;
    public const DEVICE_PHONE = 2;

    /** Image type of a brand logo, and of its sharper copy for dense screens. */
    private const BRAND_IMAGE = 'small';
    private const BRAND_IMAGE_2X = 'medium';

    /**
     * @param array<int, array<string, mixed>> $nodes top-level entries built by M4pMenuRender::nodes()
     * @param array<int, array<string, mixed>> $rows stored rows of these entries by id
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups
     *
     * @return array<int, array<string, mixed>> the entries, each with `panel` (null without blocks)
     */
    public static function resolve(array $nodes, array $rows, int $idShop, int $idLang, array $groups): array
    {
        $langIds = M4pMenuTemplate::langIds();
        $templates = M4pMenuTemplate::all($idShop);

        $layouts = [];
        foreach ($nodes as $i => $node) {
            $nodes[$i]['panel'] = null;
            $row = $rows[$node['id']] ?? null;
            if (!$node['has_panel'] || $row === null) {
                continue;
            }
            $layouts[$i] = self::effectiveLayout($row, $templates, $langIds);
        }

        $refs = self::collect($nodes, $layouts);
        $data = self::fetch($refs, $idShop, $idLang, $groups);

        foreach ($layouts as $i => $layout) {
            $nodes[$i]['panel'] = self::panel($nodes[$i], $layout, $data, $idLang);
        }

        return $nodes;
    }

    /**
     * Drops what is out of its dates and fills what depends on the request: run on
     * every page view over the cached menu.
     *
     * @param array<int, array<string, mixed>> $nodes
     * @param string $now Y-m-d H:i:s
     *
     * @return array<int, array<string, mixed>>
     */
    public static function live(array $nodes, string $now): array
    {
        $out = [];
        foreach ($nodes as $node) {
            if (!self::withinDates((string) ($node['date_from'] ?? ''), (string) ($node['date_to'] ?? ''), $now)) {
                continue;
            }
            if (!empty($node['children'])) {
                $node['children'] = self::live($node['children'], $now);
            }
            if (!empty($node['panel'])) {
                $node['panel'] = self::livePanel($node, $node['panel'], $now);
            }
            $out[] = $node;
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, mixed> $panel
     * @param string $now
     *
     * @return array<string, mixed>|null
     */
    private static function livePanel(array $node, array $panel, string $now): ?array
    {
        $desktop = false;
        $phone = false;
        $ownTreeOnDesktop = false;
        $ownTreeOnPhone = false;
        $panel = M4pPanelLayout::mapBlocks($panel, function (array $block) use ($now, &$desktop, &$phone, &$ownTreeOnDesktop, &$ownTreeOnPhone): ?array {
            if (in_array($block['type'], M4pMenuExtensions::PRO_TYPES, true)) {
                $handler = M4pMenuExtensions::blockType($block['type']);
                $block = $handler === null ? null : $handler->live($block, $now);
                if ($block === null) {
                    return null;
                }
            }
            if ($block['type'] === 'banner' && !self::withinDates($block['date_from'], $block['date_to'], $now)) {
                return null;
            }
            if ($block['type'] === 'links') {
                $block = self::liveLinks($block, $now);
                if ($block === null) {
                    return null;
                }
            }
            $desktop = $desktop || $block['desktop'];
            $phone = $phone || $block['phone'];
            $ownTreeOnDesktop = $ownTreeOnDesktop || ($block['type'] === 'category_tree' && $block['own'] && $block['desktop']);
            $ownTreeOnPhone = $ownTreeOnPhone || ($block['type'] === 'category_tree' && $block['own'] && $block['phone']);

            return $block;
        });
        foreach ($panel['rows'] as $r => $row) {
            $panel['rows'][$r]['desktop'] = false;
            foreach ($row['cols'] as $c => $col) {
                foreach ($col['blocks'] as $i => $item) {
                    if (M4pPanelLayout::isRow($item)) {
                        $item['desktop'] = in_array(true, array_column(M4pPanelLayout::blocks(['rows' => [$item]]), 'desktop'), true);
                        $panel['rows'][$r]['cols'][$c]['blocks'][$i] = $item;
                    }
                    $panel['rows'][$r]['desktop'] = $panel['rows'][$r]['desktop'] || $item['desktop'];
                }
            }
        }

        if (!$desktop && !$phone) {
            return null;
        }
        $panel['desktop'] = $desktop;
        $panel['phone'] = $phone;
        $panel['head'] = $node['url'] !== '' && !$ownTreeOnDesktop;
        $panel['title_link'] = $node['url'] !== '' && !$ownTreeOnPhone;

        return $panel;
    }

    /**
     * The links of a block within their dates, and the devices that still have one to show.
     *
     * @param array<string, mixed> $block
     * @param string $now
     *
     * @return array<string, mixed>|null null when no link is left
     */
    private static function liveLinks(array $block, string $now): ?array
    {
        $items = array_values(array_filter($block['items'], function (array $item) use ($now): bool {
            return self::withinDates((string) ($item['date_from'] ?? ''), (string) ($item['date_to'] ?? ''), $now);
        }));
        $block['items'] = $items;
        $block['desktop'] = $block['desktop'] && in_array(true, array_column($items, 'desktop'), true);
        $block['phone'] = $block['phone'] && in_array(true, array_column($items, 'phone'), true);

        return $block['desktop'] || $block['phone'] ? $block : null;
    }

    /**
     * @param string $from
     * @param string $to
     * @param string $now
     *
     * @return bool
     */
    private static function withinDates(string $from, string $to, string $now): bool
    {
        return ($from === '' || $from <= $now) && ($to === '' || $to >= $now);
    }

    /**
     * @param array<string, mixed> $row stored entry
     * @param array<int, array<string, mixed>> $templates
     * @param int[] $langIds
     *
     * @return array{rows: array<int, array<string, mixed>>}
     */
    private static function effectiveLayout(array $row, array $templates, array $langIds): array
    {
        $idTemplate = (int) ($row['id_template'] ?? 0);
        if ($idTemplate > 0 && isset($templates[$idTemplate])) {
            $overrides = M4pPanelLayout::normalizeOverrides(M4pPanelLayout::decode((string) ($row['panel_overrides'] ?? '')), $langIds);

            return M4pPanelLayout::applyOverrides($templates[$idTemplate]['layout'], $overrides);
        }

        return M4pPanelLayout::normalize(M4pPanelLayout::decode((string) ($row['panel_layout'] ?? '')), $langIds);
    }

    /**
     * The category a block points at: its own choice, or the entry's category.
     *
     * @param mixed $ref
     * @param array<string, mixed> $node
     *
     * @return int 0 when there is none, e.g. "this entry" on an entry that is no category
     */
    public static function categoryOf($ref, array $node): int
    {
        if ($ref === M4pPanelLayout::OF_ITEM) {
            return $node['type'] === M4pMenuItem::TYPE_CATEGORY ? (int) $node['id_object'] : 0;
        }

        return (int) $ref;
    }

    /**
     * What the blocks of all panels need from the catalogue.
     *
     * @param array<int, array<string, mixed>> $nodes
     * @param array<int, array{rows: array<int, array<string, mixed>>}> $layouts
     *
     * @return array<string, mixed>
     */
    private static function collect(array $nodes, array $layouts): array
    {
        $refs = [
            'tree' => [], 'category' => [],
            'brand_categories' => [], 'brands' => [], 'cms_categories' => [], 'ext' => [], 'extend' => [],
        ];

        foreach ($layouts as $i => $layout) {
            foreach (M4pPanelLayout::blocks($layout) as $block) {
                $s = $block['settings'];
                switch ($block['type']) {
                    case 'category_tree':
                        $id = self::categoryOf($s['category'], $nodes[$i]);
                        if ($id > 0) {
                            $refs['tree'][$id] = max($refs['tree'][$id] ?? 0, $s['max_groups']);
                            $refs['category'][] = $id;
                        }
                        break;
                    case 'brands':
                        if ($s['source'] === 'category') {
                            $id = self::categoryOf($s['category'], $nodes[$i]);
                            if ($id > 0) {
                                $refs['brand_categories'][$id] = max($refs['brand_categories'][$id] ?? 0, $s['limit']);
                            }
                        } else {
                            $refs['brands'] = array_merge($refs['brands'], $s['ids']);
                        }
                        break;
                    case 'info_pages':
                        if ($s['id_cms_category'] > 0) {
                            $refs['cms_categories'][$s['id_cms_category']] = max($refs['cms_categories'][$s['id_cms_category']] ?? 0, $s['limit']);
                        }
                        break;
                    default:
                        $handler = M4pMenuExtensions::blockType($block['type']);
                        if ($handler !== null) {
                            $bag = $refs['ext'][$block['type']] ?? [];
                            $handler->collect($s, $nodes[$i], $bag);
                            $refs['ext'][$block['type']] = $bag;
                        }
                }
                foreach (M4pMenuExtensions::extenders($block['type']) as $k => $extender) {
                    $bag = $refs['extend'][$block['type']][$k] ?? [];
                    $extender->collect($s, $nodes[$i], $bag);
                    $refs['extend'][$block['type']][$k] = $bag;
                }
            }
        }

        return $refs;
    }

    /**
     * @param array<string, mixed> $refs
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups
     *
     * @return array<string, mixed>
     */
    private static function fetch(array $refs, int $idShop, int $idLang, array $groups): array
    {
        $subcategories = self::subcategories(array_keys($refs['tree']), $idShop, $idLang, $groups);
        $groupIds = [];
        foreach ($subcategories as $list) {
            $groupIds = array_merge($groupIds, array_column($list, 'id'));
        }

        $data = [
            'groups' => $groups,
            'categories' => M4pMenuRender::objectsOfType(M4pMenuItem::TYPE_CATEGORY, array_values(array_unique($refs['category'])), $idShop, $idLang, $groups),
            'subcategories' => $subcategories,
            'counts' => M4pMenuRender::productCounts(array_merge($refs['category'], $groupIds), $idShop),
            'brand_categories' => self::brandIdsOfCategories($refs['brand_categories'], $idShop),
            'brands' => self::brands($refs, $idShop, $idLang),
            'cms' => self::cmsPages($refs['cms_categories'], $idShop, $idLang),
            'ext' => self::fetchExtensions($refs['ext'], $idShop, $idLang, $groups),
        ];
        foreach ($refs['extend'] as $type => $bags) {
            $extenders = M4pMenuExtensions::extenders($type);
            foreach ($bags as $k => $bag) {
                $data['extend'][$type][$k] = $extenders[$k]->fetch($bag, $data, $idShop, $idLang, $groups);
            }
        }

        return $data;
    }

    /**
     * @param array<string, array<string, mixed>> $refs what each add-on block type collected
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups
     *
     * @return array<string, array<string, mixed>>
     */
    private static function fetchExtensions(array $refs, int $idShop, int $idLang, array $groups): array
    {
        $out = [];
        foreach ($refs as $type => $bag) {
            $handler = M4pMenuExtensions::blockType($type);
            if ($handler !== null) {
                $out[$type] = $handler->fetch($bag, $idShop, $idLang, $groups);
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $node
     * @param array{rows: array<int, array<string, mixed>>} $layout
     * @param array<string, mixed> $data
     * @param int $idLang
     *
     * @return array<string, mixed>|null
     */
    private static function panel(array $node, array $layout, array $data, int $idLang): ?array
    {
        $any = false;
        $resolved = M4pPanelLayout::mapBlocks($layout, function (array $block) use ($node, $data, $idLang, &$any): ?array {
            $devices = (int) $block['devices'];
            if (($devices & (self::DEVICE_DESKTOP | self::DEVICE_PHONE)) === 0) {
                return null;
            }
            $shown = self::block($block, $node, $data, $idLang);
            foreach (M4pMenuExtensions::extenders($block['type']) as $k => $extender) {
                if ($shown === null) {
                    break;
                }
                $shown = $extender->extend($shown, $block['settings'], $node, $data['extend'][$block['type']][$k] ?? [], $idLang);
            }
            if ($shown === null) {
                return null;
            }
            $any = true;

            return [
                'uid' => $block['uid'],
                'type' => $block['type'],
                'desktop' => ($devices & self::DEVICE_DESKTOP) > 0,
                'phone' => ($devices & self::DEVICE_PHONE) > 0,
            ] + $shown;
        });

        return $any ? ['rows' => $resolved['rows']] : null;
    }

    /**
     * @param array<string, mixed> $block
     * @param array<string, mixed> $node
     * @param array<string, mixed> $data
     * @param int $idLang
     *
     * @return array<string, mixed>|null null when the block has nothing to show
     */
    private static function block(array $block, array $node, array $data, int $idLang): ?array
    {
        $s = $block['settings'];
        $text = function (string $key) use ($s, $idLang): string {
            return trim((string) ($s[$key][$idLang] ?? ''));
        };

        switch ($block['type']) {
            case 'links':
                $items = self::links($s['items'], $idLang, $data['groups']);

                return $items === [] ? null : ['heading' => $text('heading'), 'items' => $items];

            case 'category_tree':
                return self::tree($s, $node, $data, $text('heading'));

            case 'brands':
                if ($s['source'] === 'category') {
                    $id = self::categoryOf($s['category'], $node);
                    $ids = $data['brand_categories'][$id] ?? [];
                } else {
                    $ids = $s['ids'];
                }
                $items = array_values(array_filter(array_map(function (int $id) use ($data) {
                    return $data['brands'][$id] ?? null;
                }, $ids)));

                return $items === [] ? null : ['heading' => $text('heading'), 'items' => array_slice($items, 0, $s['limit'])];

            case 'banner':
                return self::banner($s, $idLang);

            case 'text':
                $html = M4pRichText::clean((string) ($s['html'][$idLang] ?? ''));

                return $html === '' ? null : ['heading' => $text('heading'), 'html' => $html];

            case 'info_pages':
                $items = array_slice($data['cms'][$s['id_cms_category']] ?? [], 0, $s['limit']);

                return $items === [] ? null : ['heading' => $text('heading'), 'items' => $items];

            case 'heading':
                return $text('text') === '' && !$s['separator'] ? null : ['text' => $text('text'), 'separator' => (bool) $s['separator']];
        }

        $handler = M4pMenuExtensions::blockType($block['type']);

        return $handler === null ? null : $handler->build($s, $node, $data['ext'][$block['type']] ?? [], $idLang);
    }

    /**
     * Active links the visitor's groups may see on at least one device; their dates are checked in live().
     *
     * @param array<int, array<string, mixed>> $items
     * @param int $idLang
     * @param int[] $groups
     *
     * @return array<int, array<string, mixed>>
     */
    private static function links(array $items, int $idLang, array $groups): array
    {
        $out = [];
        foreach ($items as $item) {
            $label = trim((string) ($item['label'][$idLang] ?? ''));
            $url = (string) ($item['url'][$idLang] ?? '');
            $devices = (int) $item['devices'];
            if ($label === '' || $url === '' || !$item['active'] || ($devices & (self::DEVICE_DESKTOP | self::DEVICE_PHONE)) === 0) {
                continue;
            }
            if ($item['groups'] !== [] && array_intersect($item['groups'], $groups) === []) {
                continue;
            }
            $out[] = [
                'label' => $label,
                'url' => $url,
                'icon' => (string) $item['icon'],
                'icon_svg' => M4pMegaMenuIcons::svg((string) $item['icon'], 'm4p-menu__icon'),
                'target_blank' => (bool) $item['target_blank'],
                'nofollow' => (bool) $item['nofollow'],
                'desktop' => ($devices & self::DEVICE_DESKTOP) > 0,
                'phone' => ($devices & self::DEVICE_PHONE) > 0,
                'date_from' => self::moment((string) $item['date_from'], false),
                'date_to' => self::moment((string) $item['date_to'], true),
            ];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $s settings of the block
     * @param array<string, mixed> $node
     * @param array<string, mixed> $data
     * @param string $heading
     *
     * @return array<string, mixed>|null
     */
    private static function tree(array $s, array $node, array $data, string $heading): ?array
    {
        $id = self::categoryOf($s['category'], $node);
        $category = $data['categories'][$id] ?? null;
        if ($category === null) {
            return null;
        }

        $groups = [];
        foreach ($data['subcategories'][$id] ?? [] as $group) {
            if ($s['max_groups'] > 0 && count($groups) >= $s['max_groups']) {
                break;
            }
            $group['count'] = $data['counts'][$group['id']] ?? 0;
            $group['products'] = [];
            $groups[] = $group;
        }
        if ($groups === []) {
            return null;
        }

        return [
            'heading' => $heading,
            'own' => $s['category'] === M4pPanelLayout::OF_ITEM,
            'category' => ['id' => $id, 'label' => $category['label'], 'url' => $category['url'], 'count' => $data['counts'][$id] ?? 0],
            'groups' => $groups,
            'columns' => (int) $s['columns'],
            'display' => 'columns',
            'show_count' => (bool) $s['show_count'],
        ];
    }

    /**
     * @param array<string, mixed> $s
     * @param int $idLang
     *
     * @return array<string, mixed>|null
     */
    private static function banner(array $s, int $idLang): ?array
    {
        $title = trim((string) ($s['title'][$idLang] ?? ''));
        $text = trim((string) ($s['text'][$idLang] ?? ''));
        $image = self::bannerImage((string) $s['image']);
        if ($image === null && $title === '' && $text === '') {
            return null;
        }

        return [
            'image' => $image,
            'alt' => $title === '' && $text === '' ? trim((string) ($s['alt'][$idLang] ?? '')) : '',
            'title' => $title,
            'text' => $text,
            'cta' => trim((string) ($s['cta'][$idLang] ?? '')),
            'url' => (string) ($s['url'][$idLang] ?? ''),
            'date_from' => self::moment((string) $s['date_from'], false),
            'date_to' => self::moment((string) $s['date_to'], true),
        ];
    }

    /**
     * A date of a banner or a link as a full moment: a day alone starts at midnight or ends at its last second.
     *
     * @param string $date
     * @param bool $end
     *
     * @return string
     */
    private static function moment(string $date, bool $end): string
    {
        if ($date === '') {
            return '';
        }
        if (strlen($date) === 10) {
            return $date . ($end ? ' 23:59:59' : ' 00:00:00');
        }

        return strlen($date) === 16 ? $date . ($end ? ':59' : ':00') : $date;
    }

    /**
     * The banner picture: the stored file with its WebP and AVIF siblings when they are on disk.
     *
     * @param string $url
     *
     * @return array{src: string, webp: string, avif: string, width: int, height: int}|null
     */
    private static function bannerImage(string $url): ?array
    {
        if ($url === '') {
            return null;
        }
        $image = ['src' => $url, 'webp' => '', 'avif' => '', 'width' => 0, 'height' => 0];
        $prefix = __PS_BASE_URI__ . 'img/m4p_megamenu/';
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (strpos($path, $prefix) !== 0 || !preg_match('/^([a-f0-9]{8,64})\.(jpe?g|png|webp|gif|avif)$/i', substr($path, strlen($prefix)), $m)) {
            return $image;
        }

        $dir = _PS_IMG_DIR_ . 'm4p_megamenu/';
        $file = $dir . $m[1] . '.' . $m[2];
        if (!is_file($file)) {
            return null;
        }
        $size = @getimagesize($file);
        if (is_array($size)) {
            $image['width'] = (int) $size[0];
            $image['height'] = (int) $size[1];
        }
        foreach (['webp', 'avif'] as $format) {
            if (strtolower($m[2]) !== $format && is_file($dir . $m[1] . '.' . $format)) {
                $image[$format] = $prefix . $m[1] . '.' . $format;
            }
        }

        return $image;
    }

    /**
     * Active subcategories of each category the visitor's groups may see, in the catalogue order.
     *
     * @param int[] $ids
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups
     *
     * @return array<int, array<int, array{id: int, label: string, url: string}>>
     */
    private static function subcategories(array $ids, int $idShop, int $idLang, array $groups): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_parent`, c.`id_category`, cl.`name`, cl.`link_rewrite`
             FROM `' . _DB_PREFIX_ . 'category` c
             JOIN `' . _DB_PREFIX_ . 'category_lang` cl
               ON cl.`id_category` = c.`id_category` AND cl.`id_lang` = ' . $idLang . ' AND cl.`id_shop` = ' . $idShop . '
             JOIN `' . _DB_PREFIX_ . 'category_shop` cs ON cs.`id_category` = c.`id_category` AND cs.`id_shop` = ' . $idShop . '
             JOIN `' . _DB_PREFIX_ . 'category_group` cg
               ON cg.`id_category` = c.`id_category` AND cg.`id_group` IN (' . M4pMenuRender::groupList($groups) . ')
             WHERE c.`id_parent` IN (' . implode(',', array_map('intval', $ids)) . ') AND c.`active` = 1
             GROUP BY c.`id_category`
             ORDER BY c.`id_parent`, cs.`position`, c.`id_category`',
        );

        $link = Context::getContext()->link;
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $id = (int) $row['id_category'];
            $out[(int) $row['id_parent']][] = [
                'id' => $id,
                'label' => (string) $row['name'],
                'url' => $link->getCategoryLink($id, (string) $row['link_rewrite'], $idLang, null, $idShop),
            ];
        }

        return $out;
    }

    /**
     * Brands with products in each category or its subcategories, most products first.
     *
     * @param array<int, int> $limits category => how many
     * @param int $idShop
     *
     * @return array<int, int[]>
     */
    private static function brandIdsOfCategories(array $limits, int $idShop): array
    {
        if ($limits === []) {
            return [];
        }
        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_category` AS root, p.`id_manufacturer`, COUNT(DISTINCT p.`id_product`) AS n
             FROM `' . _DB_PREFIX_ . 'category` c' . M4pMenuRender::subtreeProductsJoin($idShop) . '
             JOIN `' . _DB_PREFIX_ . 'product` p ON p.`id_product` = cp.`id_product` AND p.`id_manufacturer` > 0
             JOIN `' . _DB_PREFIX_ . 'manufacturer` m ON m.`id_manufacturer` = p.`id_manufacturer` AND m.`active` = 1
             WHERE c.`id_category` IN (' . implode(',', array_map('intval', array_keys($limits))) . ')
             GROUP BY c.`id_category`, p.`id_manufacturer`
             ORDER BY c.`id_category`, n DESC, m.`name`',
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $root = (int) $row['root'];
            if (count($out[$root] ?? []) < $limits[$root]) {
                $out[$root][] = (int) $row['id_manufacturer'];
            }
        }

        return $out;
    }

    /**
     * Active brands of this shop with their logo: chosen ones and those of the categories.
     *
     * @param array<string, mixed> $refs
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array<string, mixed>>
     */
    private static function brands(array $refs, int $idShop, int $idLang): array
    {
        $ids = $refs['brands'];
        if ($refs['brand_categories'] !== []) {
            foreach (self::brandIdsOfCategories($refs['brand_categories'], $idShop) as $list) {
                $ids = array_merge($ids, $list);
            }
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }

        $rows = Db::getInstance()->executeS(
            'SELECT m.`id_manufacturer`, m.`name` FROM `' . _DB_PREFIX_ . 'manufacturer` m
             JOIN `' . _DB_PREFIX_ . 'manufacturer_shop` ms ON ms.`id_manufacturer` = m.`id_manufacturer` AND ms.`id_shop` = ' . $idShop . '
             WHERE m.`id_manufacturer` IN (' . implode(',', $ids) . ') AND m.`active` = 1',
        );

        $link = Context::getContext()->link;
        $type = ImageType::getFormattedName(self::BRAND_IMAGE);
        $type2x = ImageType::getFormattedName(self::BRAND_IMAGE_2X);
        $webp = M4pMenuRender::webpEnabled();
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $id = (int) $row['id_manufacturer'];
            $has = is_file(_PS_MANU_IMG_DIR_ . $id . '-' . $type . '.jpg');
            $has2x = $has && is_file(_PS_MANU_IMG_DIR_ . $id . '-' . $type2x . '.jpg');
            $out[$id] = [
                'id' => $id,
                'name' => (string) $row['name'],
                'url' => $link->getManufacturerLink($id, null, $idLang),
                'image' => $has ? $link->getManufacturerImageLink($id, $type) : '',
                'image_2x' => $has2x ? $link->getManufacturerImageLink($id, $type2x) : '',
                'image_webp' => $has && $webp && is_file(_PS_MANU_IMG_DIR_ . $id . '-' . $type . '.webp')
                    ? $link->getManufacturerImageLink($id, $type, 'webp') : '',
                'image_webp_2x' => $has2x && $webp && is_file(_PS_MANU_IMG_DIR_ . $id . '-' . $type2x . '.webp')
                    ? $link->getManufacturerImageLink($id, $type2x, 'webp') : '',
            ];
        }

        return $out;
    }

    /**
     * Active pages of each CMS category in this shop, in their order.
     *
     * @param array<int, int> $limits CMS category => how many
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array<int, array{label: string, url: string}>>
     */
    private static function cmsPages(array $limits, int $idShop, int $idLang): array
    {
        if ($limits === []) {
            return [];
        }
        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_cms_category`, c.`id_cms`, cl.`meta_title`, cl.`link_rewrite`
             FROM `' . _DB_PREFIX_ . 'cms` c
             JOIN `' . _DB_PREFIX_ . 'cms_shop` cs ON cs.`id_cms` = c.`id_cms` AND cs.`id_shop` = ' . $idShop . '
             JOIN `' . _DB_PREFIX_ . 'cms_lang` cl ON cl.`id_cms` = c.`id_cms` AND cl.`id_lang` = ' . $idLang . ' AND cl.`id_shop` = ' . $idShop . '
             WHERE c.`id_cms_category` IN (' . implode(',', array_map('intval', array_keys($limits))) . ') AND c.`active` = 1
             ORDER BY c.`id_cms_category`, c.`position`, c.`id_cms`',
        );

        $link = Context::getContext()->link;
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $parent = (int) $row['id_cms_category'];
            if (count($out[$parent] ?? []) < $limits[$parent]) {
                $out[$parent][] = [
                    'label' => (string) $row['meta_title'],
                    'url' => $link->getCMSLink((int) $row['id_cms'], (string) $row['link_rewrite'], null, $idLang, $idShop),
                ];
            }
        }

        return $out;
    }
}
