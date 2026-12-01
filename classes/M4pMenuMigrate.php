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
require_once __DIR__ . '/M4pMenuRender.php';
require_once __DIR__ . '/M4pMegaMenuIcons.php';

/**
 * Turns the single configuration value the module used for its panels into menu
 * items: a panel becomes a top-level item, a column becomes its child and the
 * subcategory links become the children of that column.
 */
class M4pMenuMigrate
{
    /**
     * @param int $idShop
     * @param array{enabled: int[], categories: array<int|string, mixed>} $config
     * @param bool $replace true empties the menu of that shop first
     *
     * @return array{items: int, columns: int, links: int, zones: int, skipped: array<int, string>}
     */
    public static function fromJson(int $idShop, array $config, bool $replace = false): array
    {
        $report = ['items' => 0, 'columns' => 0, 'links' => 0, 'zones' => 0, 'skipped' => []];

        if ($replace) {
            M4pMenuItem::deleteShop($idShop);
        }

        $languages = array_map('intval', array_column(Language::getLanguages(false), 'id_lang'));
        $position = M4pMenuItem::nextPosition($idShop, 0);

        foreach (array_map('intval', $config['enabled'] ?? []) as $idCategory) {
            $entry = $config['categories'][$idCategory] ?? null;
            if (!is_array($entry)) {
                $report['skipped'][] = 'category ' . $idCategory . ': nothing configured';
                continue;
            }

            $panel = self::item($idShop, 0, $position, M4pMenuItem::TYPE_CATEGORY, $idCategory, $languages);
            $panel->has_panel = true;
            if (!$panel->add()) {
                $report['skipped'][] = 'category ' . $idCategory . ': could not be saved';
                continue;
            }

            ++$report['items'];
            ++$position;

            $columnPosition = 0;
            foreach ((array) ($entry['columns'] ?? []) as $column) {
                $children = array_values(array_unique(array_map('intval', (array) ($column['children'] ?? []))));
                $parent = self::sharedParent($children);
                $title = trim((string) ($column['title'] ?? ''));

                $heading = self::item(
                    $idShop,
                    (int) $panel->id,
                    $columnPosition,
                    $parent === null ? M4pMenuItem::TYPE_LABEL : M4pMenuItem::TYPE_CATEGORY,
                    $parent ?? 0,
                    $languages,
                    $title,
                );
                $heading->icon = M4pMegaMenuIcons::exists((string) ($column['icon'] ?? ''))
                    ? (string) $column['icon']
                    : '';

                if (!$heading->add()) {
                    $report['skipped'][] = 'column "' . $title . '": could not be saved';
                    continue;
                }

                ++$report['columns'];
                ++$columnPosition;

                $linkPosition = 0;
                foreach ($children as $idChild) {
                    $link = self::item(
                        $idShop,
                        (int) $heading->id,
                        $linkPosition,
                        M4pMenuItem::TYPE_CATEGORY,
                        $idChild,
                        $languages,
                    );

                    if ($link->add()) {
                        ++$report['links'];
                        ++$linkPosition;
                    }
                }
            }

            if (self::addBanner($panel, (array) ($entry['banner'] ?? []), $languages)) {
                ++$report['zones'];
            }
        }

        M4pMenuRender::flush($idShop);

        return $report;
    }

    /**
     * @param int $idShop
     * @param int $idParent
     * @param int $position
     * @param string $type
     * @param int $idObject
     * @param int[] $languages
     * @param string $label
     *
     * @return M4pMenuItem
     */
    private static function item(
        int $idShop,
        int $idParent,
        int $position,
        string $type,
        int $idObject,
        array $languages,
        string $label = ''
    ): M4pMenuItem {
        $item = new M4pMenuItem();
        $item->id_shop = $idShop;
        $item->id_parent = $idParent;
        $item->position = $position;
        $item->type = $type;
        $item->id_object = $idObject;
        $item->date_add = date('Y-m-d H:i:s');
        $item->date_upd = $item->date_add;

        // The configuration being migrated held one text per field, so every
        // language starts with the same wording.
        $item->label = self::sameText($languages, $label);
        $item->description = self::sameText($languages, '');
        $item->url = self::sameText($languages, '');
        $item->badge_text = self::sameText($languages, '');

        return $item;
    }

    /**
     * @param M4pMenuItem $panel
     * @param array<string, mixed> $banner
     * @param int[] $languages
     *
     * @return bool
     */
    private static function addBanner(M4pMenuItem $panel, array $banner, array $languages): bool
    {
        $title = trim((string) ($banner['title'] ?? ''));
        $description = trim((string) ($banner['desc'] ?? ''));

        if (empty($banner['enabled']) || ($title === '' && $description === '')) {
            return false;
        }

        $zone = new M4pMenuZone();
        $zone->id_m4p_menu_item = (int) $panel->id;
        $zone->kind = M4pMenuZone::KIND_PROMO;
        $zone->position = 0;
        $zone->title = self::sameText($languages, $title);
        $zone->description = self::sameText($languages, $description);
        $zone->cta = self::sameText($languages, trim((string) ($banner['cta'] ?? '')));
        $zone->url = self::sameText($languages, M4pMenuItem::sanitizeUrl((string) ($banner['link'] ?? '')));

        return (bool) $zone->add();
    }

    /**
     * @param int[] $languages
     * @param string $text
     *
     * @return array<int, string>
     */
    private static function sameText(array $languages, string $text): array
    {
        $out = [];
        foreach ($languages as $idLang) {
            $out[$idLang] = $text;
        }

        return $out;
    }

    /**
     * The category every link in a column belongs to, when they share one: that
     * is the heading the panel used to link to.
     *
     * @param int[] $children
     *
     * @return int|null
     */
    private static function sharedParent(array $children): ?int
    {
        if ($children === []) {
            return null;
        }

        $rows = Db::getInstance()->executeS(
            'SELECT DISTINCT `id_parent` FROM `' . _DB_PREFIX_ . 'category`
             WHERE `id_category` IN (' . implode(',', array_map('intval', $children)) . ')',
        );

        if (!is_array($rows) || count($rows) !== 1) {
            return null;
        }

        return (int) $rows[0]['id_parent'];
    }
}
