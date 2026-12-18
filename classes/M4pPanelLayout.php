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

require_once __DIR__ . '/M4pRichText.php';

/**
 * The layout of a panel: rows of up to 12 grid units, columns of any width,
 * blocks in the columns. The list of a column may also hold rows of its own
 * ({uid, type: "row", cols}) whose columns split the column in 12 units and
 * hold blocks only. Every layout that reaches the database or the storefront
 * passes normalize(), which keeps only known blocks, settings in range and
 * cleaned texts.
 */
class M4pPanelLayout
{
    public const GRID = 12;
    public const MAX_ROWS = 6;
    public const MAX_COLUMNS = 12;
    public const MAX_BLOCKS = 8;
    public const MAX_INNER_ROWS = 4;
    public const MAX_PANEL_BLOCKS = 120;
    public const MAX_LIST = 30;

    /** Type of an item of a column that is a row inside the column. */
    public const ROW = 'row';

    /** Blocks of a column follow this value when a category or entry has to come from the menu entry itself. */
    public const OF_ITEM = 'item';

    public const DEVICES_NONE = 0;
    public const DEVICES_DESKTOP = 1;
    public const DEVICES_ALL = 3;

    /**
     * Settings of every block type. A spec is [kind, options]:
     * int [min, max, default], enum [values, default], bool [default], ref [] (OF_ITEM or an id),
     * ids [max], groups [] (customer groups of the shop, empty for all), text [max length] (per language),
     * rich [] (per language), url [] (per language), icon [], image [] (address of an image file), date [],
     * list [item spec, max].
     *
     * @return array<string, array<string, array{0: string, 1: array<int|string, mixed>}>>
     */
    public static function specs(): array
    {
        $heading = ['text', [128]];
        $link = [
            'label' => ['text', [128]],
            'url' => ['url', []],
            'icon' => ['icon', []],
            'target_blank' => ['bool', [false]],
            'nofollow' => ['bool', [false]],
            'active' => ['bool', [true]],
            'devices' => ['int', [self::DEVICES_NONE, self::DEVICES_ALL, self::DEVICES_ALL]],
            'groups' => ['groups', []],
            'date_from' => ['date', []],
            'date_to' => ['date', []],
        ];

        return [
            'links' => [
                'heading' => $heading,
                'items' => ['list', [$link, self::MAX_LIST]],
            ],
            'category_tree' => [
                'heading' => $heading,
                'category' => ['ref', []],
                'depth' => ['int', [1, 2, 2]],
                'max_groups' => ['int', [0, 50, 0]],
                'per_group' => ['int', [0, 20, 4]],
                'columns' => ['int', [1, 4, 3]],
                'display' => ['enum', [['columns', 'tabs', 'split'], 'columns']],
                'show_count' => ['bool', [true]],
            ],
            'products' => [
                'heading' => $heading,
                'source' => ['enum', [['category', 'chosen', 'new', 'sale', 'best'], 'category']],
                'category' => ['ref', []],
                'ids' => ['ids', [24]],
                'limit' => ['int', [1, 12, 4]],
            ],
            'recommended' => [
                'mode' => ['enum', [['auto', 'chosen'], 'auto']],
                'id_product' => ['int', [0, PHP_INT_MAX, 0]],
                'kicker' => ['text', [128]],
            ],
            'brands' => [
                'heading' => $heading,
                'source' => ['enum', [['category', 'chosen'], 'category']],
                'category' => ['ref', []],
                'ids' => ['ids', [24]],
                'limit' => ['int', [1, 24, 8]],
            ],
            'banner' => [
                'image' => ['image', []],
                'alt' => ['text', [160]],
                'title' => ['text', [128]],
                'text' => ['text', [400]],
                'cta' => ['text', [60]],
                'url' => ['url', []],
                'date_from' => ['date', []],
                'date_to' => ['date', []],
            ],
            'text' => [
                'heading' => $heading,
                'html' => ['rich', []],
            ],
            'sales_rep' => [
                'heading' => $heading,
                'show_phone' => ['bool', [true]],
                'show_email' => ['bool', [true]],
            ],
            'downloads' => [
                'heading' => $heading,
                'ids' => ['ids', [self::MAX_LIST]],
            ],
            'info_pages' => [
                'heading' => $heading,
                'id_cms_category' => ['int', [0, PHP_INT_MAX, 1]],
                'limit' => ['int', [1, 20, 6]],
            ],
            'heading' => [
                'text' => $heading,
                'separator' => ['bool', [true]],
            ],
        ];
    }

    /**
     * @return string[]
     */
    public static function types(): array
    {
        return array_keys(self::specs());
    }

    /**
     * @param mixed $layout decoded layout from the editor, a template or an import
     * @param int[] $langIds languages of the shop
     *
     * @return array{rows: array<int, array<string, mixed>>}
     */
    public static function normalize($layout, array $langIds): array
    {
        $rows = [];
        $uids = [];
        $count = 0;
        foreach (self::listOf($layout, 'rows', self::MAX_ROWS) as $row) {
            $cols = self::columns($row, $langIds, 'c' . (count($rows) + 1) . '-', true, $uids, $count);
            if ($cols !== []) {
                $rows[] = ['uid' => self::uid($row['uid'] ?? '') ?: 'r' . (count($rows) + 1), 'cols' => $cols];
            }
        }

        return ['rows' => $rows];
    }

    /**
     * The columns of a row that fit in its 12 units; with $nest a column may hold rows of its own.
     *
     * @param array<string, mixed> $row
     * @param int[] $langIds
     * @param string $prefix start of the uid of a column without one
     * @param bool $nest
     * @param array<string, bool> $uids block uids taken so far
     * @param int $count blocks kept so far in the panel
     *
     * @return array<int, array<string, mixed>>
     */
    private static function columns(array $row, array $langIds, string $prefix, bool $nest, array &$uids, int &$count): array
    {
        $cols = [];
        $used = 0;
        foreach (self::listOf($row, 'cols', self::MAX_COLUMNS) as $col) {
            $width = self::intIn($col['width'] ?? 0, 1, self::GRID, 0);
            if ($width === 0 || $used + $width > self::GRID) {
                continue;
            }
            $used += $width;
            $colUid = self::uid($col['uid'] ?? '') ?: $prefix . (count($cols) + 1);
            $items = [];
            $blocks = 0;
            $inner = 0;
            foreach (self::listOf($col, 'blocks', self::MAX_BLOCKS + ($nest ? self::MAX_INNER_ROWS : 0)) as $item) {
                if ($nest && ($item['type'] ?? null) === self::ROW) {
                    $innerCols = $inner < self::MAX_INNER_ROWS ? self::columns($item, $langIds, $colUid . '-' . ($inner + 1) . '-', false, $uids, $count) : [];
                    if ($innerCols !== []) {
                        ++$inner;
                        $items[] = ['uid' => self::uid($item['uid'] ?? '') ?: $colUid . '-r' . $inner, 'type' => self::ROW, 'cols' => $innerCols];
                    }
                    continue;
                }
                $clean = $blocks < self::MAX_BLOCKS && $count < self::MAX_PANEL_BLOCKS ? self::block($item, $langIds) : null;
                if ($clean !== null && !isset($uids[$clean['uid']])) {
                    $uids[$clean['uid']] = true;
                    $items[] = $clean;
                    ++$blocks;
                    ++$count;
                }
            }
            $cols[] = ['uid' => $colUid, 'width' => $width, 'blocks' => $items];
        }

        return $cols;
    }

    /**
     * Whether an item of the list of a column is a row inside the column.
     *
     * @param mixed $item
     *
     * @return bool
     */
    public static function isRow($item): bool
    {
        return is_array($item) && ($item['type'] ?? null) === self::ROW;
    }

    /**
     * Every block of a layout in reading order: the items of a column one after another,
     * the blocks of a row inside it column by column at its place.
     *
     * @param mixed $layout a normalized layout, a storefront panel or a layout from a file
     *
     * @return array<int, array<string, mixed>>
     */
    public static function blocks($layout): array
    {
        $out = [];
        self::mapBlocks($layout, function (array $block) use (&$out): array {
            $out[] = $block;

            return $block;
        });

        return $out;
    }

    /**
     * The layout with every block passed through $fn, rows inside columns included; a block
     * for which $fn returns null is left out. Other keys of rows and columns stay.
     *
     * @param mixed $layout
     * @param callable $fn array block => array|null
     *
     * @return array<string, mixed>
     */
    public static function mapBlocks($layout, callable $fn): array
    {
        $layout = is_array($layout) ? $layout : [];
        $rows = [];
        foreach (is_array($layout['rows'] ?? null) ? $layout['rows'] : [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $row['cols'] = self::mapColumns($row['cols'] ?? null, $fn, true);
            $rows[] = $row;
        }
        $layout['rows'] = $rows;

        return $layout;
    }

    /**
     * @param mixed $cols
     * @param callable $fn
     * @param bool $nest whether a column may hold rows of its own
     *
     * @return array<int|string, mixed>
     */
    private static function mapColumns($cols, callable $fn, bool $nest): array
    {
        $out = [];
        foreach (is_array($cols) ? $cols : [] as $c => $col) {
            if (is_array($col)) {
                $items = [];
                foreach (is_array($col['blocks'] ?? null) ? $col['blocks'] : [] as $item) {
                    if (!is_array($item)) {
                        $items[] = $item;
                    } elseif (self::isRow($item)) {
                        if ($nest) {
                            $item['cols'] = self::mapColumns($item['cols'] ?? null, $fn, false);
                            $items[] = $item;
                        }
                    } elseif (($mapped = $fn($item)) !== null) {
                        $items[] = $mapped;
                    }
                }
                $col['blocks'] = $items;
            }
            $out[$c] = $col;
        }

        return $out;
    }

    /**
     * Blocks of a bound entry that differ from its template, by block uid.
     *
     * @param mixed $overrides
     * @param int[] $langIds
     *
     * @return array<string, array<string, mixed>>
     */
    public static function normalizeOverrides($overrides, array $langIds): array
    {
        $out = [];
        foreach (is_array($overrides) ? array_slice($overrides, 0, self::MAX_PANEL_BLOCKS, true) : [] as $uid => $block) {
            if (!is_array($block)) {
                continue;
            }
            $block['uid'] = (string) $uid;
            $clean = self::block($block, $langIds);
            if ($clean !== null && $clean['uid'] === (string) $uid) {
                $out[$clean['uid']] = $clean;
            }
        }

        return $out;
    }

    /**
     * The template layout with the entry's own versions of single blocks put in;
     * an override of another type than the template block is ignored.
     *
     * @param array{rows: array<int, array<string, mixed>>} $template
     * @param array<string, array<string, mixed>> $overrides
     *
     * @return array{rows: array<int, array<string, mixed>>}
     */
    public static function applyOverrides(array $template, array $overrides): array
    {
        return self::mapBlocks($template, function (array $block) use ($overrides): array {
            $own = $overrides[$block['uid']] ?? null;

            return $own !== null && $own['type'] === $block['type'] ? $own : $block;
        });
    }

    /**
     * Catalogue objects a normalized layout points at, by kind of object.
     *
     * @param array{rows: array<int, array<string, mixed>>} $layout
     *
     * @return array<string, int[]> category, product, manufacturer, attachment, cms_category => ids
     */
    public static function references(array $layout): array
    {
        $out = ['category' => [], 'product' => [], 'manufacturer' => [], 'attachment' => [], 'cms_category' => []];
        foreach (self::blocks($layout) as $block) {
            $s = $block['settings'];
            if (is_int($s['category'] ?? null) && $s['category'] > 0) {
                $out['category'][] = $s['category'];
            }
            if ($block['type'] === 'products') {
                $out['product'] = array_merge($out['product'], $s['ids']);
            } elseif ($block['type'] === 'recommended' && $s['id_product'] > 0) {
                $out['product'][] = $s['id_product'];
            } elseif ($block['type'] === 'brands') {
                $out['manufacturer'] = array_merge($out['manufacturer'], $s['ids']);
            } elseif ($block['type'] === 'downloads') {
                $out['attachment'] = array_merge($out['attachment'], $s['ids']);
            } elseif ($block['type'] === 'info_pages' && $s['id_cms_category'] > 0) {
                $out['cms_category'][] = $s['id_cms_category'];
            }
        }

        return array_map(function (array $ids): array {
            return array_values(array_unique($ids));
        }, $out);
    }

    /**
     * Values of a posted layout that normalize() would drop without a word: addresses
     * that are not allowed and dates that do not exist or end before they start.
     *
     * @param mixed $layout decoded layout from the editor
     * @param int[] $langIds
     *
     * @return array<int, array{uid: string, lang: int, code: string}>
     */
    public static function problems($layout, array $langIds): array
    {
        $out = [];
        if (count(self::blocks($layout)) > count(self::blocks(self::normalize($layout, $langIds)))) {
            $out[] = ['uid' => '', 'lang' => 0, 'code' => 'layout_limits'];
        }
        foreach (array_slice(self::blocks($layout), 0, self::MAX_PANEL_BLOCKS) as $block) {
            $out = array_merge($out, self::blockProblems($block, $langIds));
        }

        return $out;
    }

    /**
     * @param mixed $overrides block uid => block
     * @param int[] $langIds
     *
     * @return array<int, array{uid: string, lang: int, code: string}>
     */
    public static function overrideProblems($overrides, array $langIds): array
    {
        $out = [];
        foreach (is_array($overrides) ? $overrides : [] as $uid => $block) {
            if (is_array($block)) {
                $block['uid'] = (string) $uid;
                $out = array_merge($out, self::blockProblems($block, $langIds));
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $block
     * @param int[] $langIds
     *
     * @return array<int, array{uid: string, lang: int, code: string}>
     */
    private static function blockProblems(array $block, array $langIds): array
    {
        $uid = self::uid($block['uid'] ?? '');
        $type = (string) ($block['type'] ?? '');
        $settings = is_array($block['settings'] ?? null) ? $block['settings'] : [];
        $urls = [];
        if ($type === 'links') {
            foreach (array_slice(is_array($settings['items'] ?? null) ? array_values($settings['items']) : [], 0, self::MAX_LIST) as $item) {
                $urls[] = is_array($item) ? ($item['url'] ?? null) : null;
            }
        } elseif ($type === 'banner') {
            $urls[] = $settings['url'] ?? null;
        }

        $out = $type === 'links' ? self::itemProblems($uid, $settings) : [];
        foreach ($urls as $perLang) {
            foreach ($langIds as $idLang) {
                $raw = is_array($perLang) ? ($perLang[$idLang] ?? $perLang[(string) $idLang] ?? '') : '';
                if (is_scalar($raw) && trim((string) $raw) !== '' && M4pRichText::url((string) $raw) === '') {
                    $out[] = ['uid' => $uid, 'lang' => (int) $idLang, 'code' => 'url_invalid'];
                }
            }
        }

        if ($type === 'banner') {
            $out = array_merge($out, self::dateProblems($uid, $settings));
        }
        if ($type === 'text') {
            foreach ($langIds as $idLang) {
                $raw = is_array($settings['html'] ?? null) ? ($settings['html'][$idLang] ?? $settings['html'][(string) $idLang] ?? '') : '';
                if (is_string($raw) && trim($raw) !== '' && M4pRichText::clean($raw) === '' && mb_strlen($raw) > M4pRichText::MAX_LENGTH) {
                    $out[] = ['uid' => $uid, 'lang' => (int) $idLang, 'code' => 'text_too_long'];
                }
            }
        }

        return $out;
    }

    /**
     * Dates and customer groups of the links of a block.
     *
     * @param string $uid
     * @param array<string, mixed> $settings
     *
     * @return array<int, array{uid: string, lang: int, code: string}>
     */
    private static function itemProblems(string $uid, array $settings): array
    {
        $out = [];
        $known = array_flip(self::groupIds());
        foreach (array_slice(is_array($settings['items'] ?? null) ? array_values($settings['items']) : [], 0, self::MAX_LIST) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $out = array_merge($out, self::dateProblems($uid, $item));
            foreach (is_array($item['groups'] ?? null) ? $item['groups'] : [] as $idGroup) {
                if (!is_numeric($idGroup) || !isset($known[(int) $idGroup])) {
                    $out[] = ['uid' => $uid, 'lang' => 0, 'code' => 'group_unknown'];
                    break;
                }
            }
        }

        return $out;
    }

    /**
     * @param string $uid
     * @param array<string, mixed> $values holding date_from and date_to
     *
     * @return array<int, array{uid: string, lang: int, code: string}>
     */
    private static function dateProblems(string $uid, array $values): array
    {
        $out = [];
        $from = self::value('date', [], $values['date_from'] ?? null, []);
        $to = self::value('date', [], $values['date_to'] ?? null, []);
        foreach (['date_from' => $from, 'date_to' => $to] as $key => $clean) {
            if ($clean === '' && is_string($values[$key] ?? null) && trim($values[$key]) !== '') {
                $out[] = ['uid' => $uid, 'lang' => 0, 'code' => 'date_invalid'];
            }
        }
        if ($from !== '' && $to !== '' && substr((string) $to, 0, 10) < substr((string) $from, 0, 10)) {
            $out[] = ['uid' => $uid, 'lang' => 0, 'code' => 'date_order'];
        }

        return $out;
    }

    /**
     * Ids of the customer groups of the shop, read once per request.
     *
     * @return int[]
     */
    public static function groupIds(): array
    {
        static $ids = null;
        if ($ids === null) {
            $rows = Db::getInstance()->executeS('SELECT `id_group` FROM `' . _DB_PREFIX_ . 'group`');
            $ids = array_map('intval', array_column(is_array($rows) ? $rows : [], 'id_group'));
        }

        return $ids;
    }

    /**
     * @param array<string, mixed> $layout
     *
     * @return string
     */
    public static function encode(array $layout): string
    {
        return (string) json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param string|null $json
     *
     * @return array<mixed>|null
     */
    public static function decode(?string $json): ?array
    {
        if ($json === null || $json === '') {
            return null;
        }
        $data = json_decode($json, true);

        return is_array($data) ? $data : null;
    }

    /**
     * @param string $type
     * @param string $uid
     * @param array<string, mixed> $settings
     * @param int[] $langIds
     *
     * @return array<string, mixed>
     */
    public static function makeBlock(string $type, string $uid, array $settings, array $langIds): array
    {
        return self::block(['uid' => $uid, 'type' => $type, 'devices' => self::DEVICES_ALL, 'settings' => $settings], $langIds)
            ?? ['uid' => $uid, 'type' => $type, 'devices' => self::DEVICES_ALL, 'settings' => []];
    }

    /**
     * @param mixed $block
     * @param int[] $langIds
     *
     * @return array<string, mixed>|null
     */
    private static function block($block, array $langIds): ?array
    {
        if (!is_array($block)) {
            return null;
        }
        $specs = self::specs();
        $type = (string) ($block['type'] ?? '');
        $uid = self::uid($block['uid'] ?? '');
        if (!isset($specs[$type]) || $uid === '') {
            return null;
        }
        $settings = is_array($block['settings'] ?? null) ? $block['settings'] : [];

        return [
            'uid' => $uid,
            'type' => $type,
            'devices' => self::intIn($block['devices'] ?? self::DEVICES_ALL, self::DEVICES_NONE, self::DEVICES_ALL, self::DEVICES_ALL),
            'settings' => self::settings($specs[$type], $settings, $langIds),
        ];
    }

    /**
     * @param array<string, array{0: string, 1: array<int|string, mixed>}> $spec
     * @param array<string, mixed> $values
     * @param int[] $langIds
     *
     * @return array<string, mixed>
     */
    private static function settings(array $spec, array $values, array $langIds): array
    {
        $out = [];
        foreach ($spec as $key => [$kind, $opt]) {
            $out[$key] = self::value($kind, $opt, $values[$key] ?? null, $langIds);
        }

        return $out;
    }

    /**
     * @param string $kind
     * @param array<int|string, mixed> $opt
     * @param mixed $value
     * @param int[] $langIds
     *
     * @return mixed
     */
    private static function value(string $kind, array $opt, $value, array $langIds)
    {
        switch ($kind) {
            case 'int':
                return self::intIn($value ?? $opt[2], $opt[0], $opt[1], $opt[2]);
            case 'enum':
                return in_array($value, $opt[0], true) ? $value : $opt[1];
            case 'bool':
                return $value === null ? $opt[0] : (bool) $value;
            case 'ref':
                return $value === self::OF_ITEM || $value === null ? self::OF_ITEM : self::intIn($value, 1, PHP_INT_MAX, 0);
            case 'ids':
                return array_slice(array_values(array_unique(array_filter(array_map('intval', is_array($value) ? $value : []), function (int $id) {
                    return $id > 0;
                }))), 0, $opt[0]);
            case 'groups':
                $ids = array_values(array_intersect(array_unique(array_map('intval', is_array($value) ? $value : [])), self::groupIds()));
                sort($ids);

                return $ids;
            case 'text':
                return self::perLang($value, $langIds, function ($v) use ($opt) {
                    return mb_substr(trim(strip_tags((string) $v)), 0, $opt[0]);
                });
            case 'rich':
                return self::perLang($value, $langIds, function ($v) {
                    return M4pRichText::clean((string) $v);
                });
            case 'url':
                return self::perLang($value, $langIds, function ($v) {
                    return M4pRichText::url((string) $v);
                });
            case 'icon':
                return is_string($value) && preg_match('/^[a-z0-9-]{1,64}$/', $value) ? $value : '';
            case 'image':
                return is_string($value) && preg_match('~^/(?:[\w.-]+/)*img/m4p_megamenu/[A-Za-z0-9_-]{1,64}\.(?:jpe?g|png|webp|gif|avif)$~i', $value) ? $value : '';
            case 'date':
                return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})( \d{2}:\d{2}(:\d{2})?)?$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && strtotime($value) !== false ? $value : '';
            case 'list':
                $items = [];
                foreach (array_slice(is_array($value) ? array_values($value) : [], 0, $opt[1]) as $item) {
                    if (is_array($item)) {
                        $items[] = self::settings($opt[0], $item, $langIds);
                    }
                }

                return $items;
        }

        return null;
    }

    /**
     * @param mixed $value map id_lang => text
     * @param int[] $langIds
     * @param callable $clean
     *
     * @return array<int, string>
     */
    private static function perLang($value, array $langIds, callable $clean): array
    {
        $out = [];
        foreach ($langIds as $idLang) {
            $raw = is_array($value) ? ($value[$idLang] ?? $value[(string) $idLang] ?? '') : '';
            $out[(int) $idLang] = is_scalar($raw) ? $clean($raw) : '';
        }

        return $out;
    }

    /**
     * @param mixed $data
     * @param string $key
     * @param int $max
     *
     * @return array<int, array<string, mixed>>
     */
    private static function listOf($data, string $key, int $max): array
    {
        $list = is_array($data) && is_array($data[$key] ?? null) ? array_values($data[$key]) : [];

        return array_values(array_filter(array_slice($list, 0, $max), 'is_array'));
    }

    /**
     * @param mixed $value
     *
     * @return string
     */
    private static function uid($value): string
    {
        $uid = is_scalar($value) ? (string) $value : '';

        return preg_match('/^[a-z0-9_-]{1,24}$/', $uid) ? $uid : '';
    }

    /**
     * @param mixed $value
     * @param int $min
     * @param int $max
     * @param int $default
     *
     * @return int
     */
    private static function intIn($value, int $min, int $max, int $default): int
    {
        if (!is_numeric($value)) {
            return $default;
        }
        $int = (int) $value;

        return $int < $min || $int > $max ? $default : $int;
    }
}
