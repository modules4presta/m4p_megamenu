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

/**
 * Rebuilds the menu of one shop from the entries ps_mainmenu holds, so a shop
 * switching to this module keeps the menu it had.
 */
class M4pMenuImport
{
    public const SOURCE_MODULE = 'ps_mainmenu';

    /** Hooks ps_mainmenu was taken off, per shop, so they can be given back. */
    public const CFG_UNHOOKED = 'M4P_MEGAMENU_UNHOOKED';

    /**
     * Prefixes of ps_mainmenu entries, longest first: CMS_CAT and ALLMAN have
     * to be recognised before CMS and MAN.
     */
    private const PREFIXES = [
        'CMS_CAT' => M4pMenuItem::TYPE_CMS_CATEGORY,
        'ALLMAN' => M4pMenuItem::TYPE_ALL_MANUFACTURERS,
        'ALLSUP' => M4pMenuItem::TYPE_ALL_SUPPLIERS,
        'CAT' => M4pMenuItem::TYPE_CATEGORY,
        'CMS' => M4pMenuItem::TYPE_CMS,
        'PRD' => M4pMenuItem::TYPE_PRODUCT,
        'MAN' => M4pMenuItem::TYPE_MANUFACTURER,
        'SUP' => M4pMenuItem::TYPE_SUPPLIER,
        'LNK' => M4pMenuItem::TYPE_LINK,
        'SHOP' => M4pMenuItem::TYPE_LINK,
    ];

    /**
     * The entries ps_mainmenu renders for one shop.
     *
     * @param int $idShop
     *
     * @return string[]
     */
    public static function entries(int $idShop): array
    {
        $raw = (string) Configuration::get('MOD_BLOCKTOPMENU_ITEMS', null, null, $idShop);
        if (trim($raw) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    /**
     * @return bool
     */
    public static function isAvailable(): bool
    {
        return (bool) Module::getModuleIdByName(self::SOURCE_MODULE);
    }

    /**
     * Hooks of ps_mainmenu that put a menu on the storefront.
     *
     * @return string[]
     */
    public static function hooksInUse(): array
    {
        $idModule = (int) Module::getModuleIdByName(self::SOURCE_MODULE);
        if ($idModule === 0) {
            return [];
        }

        $rows = Db::getInstance()->executeS(
            'SELECT DISTINCT h.`name` FROM `' . _DB_PREFIX_ . 'hook_module` hm
             JOIN `' . _DB_PREFIX_ . 'hook` h ON h.`id_hook` = hm.`id_hook`
             WHERE hm.`id_module` = ' . $idModule . '
               AND h.`name` IN ("displayTop", "displayNav", "displayNav1", "displayNav2")',
        );

        return is_array($rows) ? array_column($rows, 'name') : [];
    }

    /**
     * Takes ps_mainmenu off the storefront hooks without uninstalling it, so
     * putting the old menu back is one click away.
     *
     * @param int|null $idShop
     *
     * @return bool
     */
    public static function unhook(?int $idShop = null): bool
    {
        $hooks = self::hooksInUse();
        if ($hooks === []) {
            return true;
        }

        $module = Module::getInstanceByName(self::SOURCE_MODULE);
        if (!$module instanceof Module) {
            return false;
        }

        $shops = $idShop === null ? null : [(int) $idShop];
        $done = true;
        foreach ($hooks as $hook) {
            $done = $module->unregisterHook($hook, $shops) && $done;
        }

        $stored = self::unhooked();
        foreach ($shops ?? array_map('intval', Shop::getShops(false, null, true)) as $id) {
            $stored[(string) $id] = array_values(array_unique(array_merge($stored[(string) $id] ?? [], $hooks)));
        }
        Configuration::updateGlobalValue(self::CFG_UNHOOKED, (string) json_encode($stored));

        return $done;
    }

    /**
     * Hooks ps_mainmenu was taken off by unhook(), shop id => hook names.
     *
     * @return array<string, string[]>
     */
    public static function unhooked(): array
    {
        $stored = json_decode((string) Configuration::getGlobalValue(self::CFG_UNHOOKED), true);

        return is_array($stored) ? $stored : [];
    }

    /**
     * Puts ps_mainmenu back on the hooks unhook() took it off.
     *
     * @param int|null $idShop null: every shop
     *
     * @return bool
     */
    public static function rehook(?int $idShop = null): bool
    {
        $stored = self::unhooked();
        $module = Module::getInstanceByName(self::SOURCE_MODULE);
        if (!$module instanceof Module || !Module::isInstalled(self::SOURCE_MODULE)) {
            return $stored === [];
        }

        $done = true;
        foreach ($stored as $id => $hooks) {
            if ($idShop !== null && (int) $id !== $idShop) {
                continue;
            }
            foreach ($hooks as $hook) {
                $done = $module->registerHook((string) $hook, [(int) $id]) && $done;
            }
            unset($stored[$id]);
        }
        Configuration::updateGlobalValue(self::CFG_UNHOOKED, (string) json_encode($stored));

        return $done;
    }

    /**
     * Writes the menu of one shop from the ps_mainmenu entries.
     *
     * @param int $idShop
     * @param bool $replace true empties the menu of that shop first
     *
     * @return array{created: array<int, array<string, mixed>>, skipped: array<int, array<string, string>>, replaced: bool}
     */
    public static function run(int $idShop, bool $replace = false): array
    {
        $report = ['created' => [], 'skipped' => [], 'replaced' => false];

        if ($replace) {
            M4pMenuItem::deleteShop($idShop);
            $report['replaced'] = true;
        }

        $languages = Language::getLanguages(false);
        $position = M4pMenuItem::nextPosition($idShop, 0);

        foreach (self::entries($idShop) as $entry) {
            $parsed = self::parse($entry);
            if ($parsed === null) {
                $report['skipped'][] = ['entry' => $entry, 'reason' => 'unknown type'];
                continue;
            }

            [$type, $idObject] = $parsed;

            $item = new M4pMenuItem();
            $item->id_shop = $idShop;
            $item->id_parent = 0;
            $item->position = $position;
            $item->type = $type;
            $item->id_object = $idObject;
            $item->source = in_array($type, [M4pMenuItem::TYPE_CATEGORY, M4pMenuItem::TYPE_CMS_CATEGORY], true)
                ? M4pMenuItem::SOURCE_CHILDREN
                : M4pMenuItem::SOURCE_MANUAL;
            $item->date_add = date('Y-m-d H:i:s');
            $item->date_upd = $item->date_add;

            $texts = self::texts($entry, $idObject, $idShop, $languages);
            $item->label = $texts['label'];
            $item->url = $texts['url'];
            $item->description = $texts['empty'];
            $item->badge_text = $texts['empty'];
            $item->target_blank = $texts['target_blank'];

            if (!$item->add()) {
                $report['skipped'][] = ['entry' => $entry, 'reason' => 'could not be saved'];
                continue;
            }

            $report['created'][] = [
                'entry' => $entry,
                'id' => (int) $item->id,
                'type' => $type,
                'id_object' => $idObject,
                'label' => $texts['label'][(int) Configuration::get('PS_LANG_DEFAULT')] ?? '',
            ];
            ++$position;
        }

        M4pMenuRender::flush($idShop);

        return $report;
    }

    /**
     * @param string $entry
     *
     * @return array{0: string, 1: int}|null
     */
    private static function parse(string $entry): ?array
    {
        foreach (self::PREFIXES as $prefix => $type) {
            if (strpos($entry, $prefix) !== 0) {
                continue;
            }

            $rest = substr($entry, strlen($prefix));
            if ($rest !== '' && !ctype_digit($rest)) {
                continue;
            }

            return [$type, (int) $rest];
        }

        return null;
    }

    /**
     * Labels and addresses an entry carries itself: ps_mainmenu stores them for
     * its own links, while the other types take both from their object.
     *
     * @param string $entry
     * @param int $idObject
     * @param int $idShop
     * @param array<int, array<string, mixed>> $languages
     *
     * @return array{label: array<int, string>, url: array<int, string>, empty: array<int, string>, target_blank: bool}
     */
    private static function texts(string $entry, int $idObject, int $idShop, array $languages): array
    {
        $empty = [];
        foreach ($languages as $language) {
            $empty[(int) $language['id_lang']] = '';
        }

        $out = ['label' => $empty, 'url' => $empty, 'empty' => $empty, 'target_blank' => false];

        if (strpos($entry, 'LNK') === 0) {
            $rows = Db::getInstance()->executeS(
                'SELECT l.`new_window`, ll.`id_lang`, ll.`label`, ll.`link`
                 FROM `' . _DB_PREFIX_ . 'linksmenutop` l
                 JOIN `' . _DB_PREFIX_ . 'linksmenutop_lang` ll ON ll.`id_linksmenutop` = l.`id_linksmenutop`
                 WHERE l.`id_linksmenutop` = ' . $idObject . ' AND ll.`id_shop` = ' . (int) $idShop,
            );

            foreach (is_array($rows) ? $rows : [] as $row) {
                $idLang = (int) $row['id_lang'];
                if (!isset($out['label'][$idLang])) {
                    continue;
                }
                $out['label'][$idLang] = (string) $row['label'];
                $out['url'][$idLang] = M4pMenuItem::sanitizeUrl((string) $row['link']);
                $out['target_blank'] = (bool) $row['new_window'];
            }

            return $out;
        }

        if (strpos($entry, 'SHOP') === 0) {
            $shop = new Shop($idObject);
            if (Validate::isLoadedObject($shop)) {
                $url = $shop->getBaseURL(true);
                foreach ($out['label'] as $idLang => $ignored) {
                    $out['label'][$idLang] = (string) $shop->name;
                    $out['url'][$idLang] = M4pMenuItem::sanitizeUrl((string) $url);
                }
            }
        }

        return $out;
    }
}
