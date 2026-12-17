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
require_once __DIR__ . '/M4pMenuState.php';
require_once __DIR__ . '/M4pMenuTemplate.php';
require_once __DIR__ . '/M4pPanelLayout.php';
require_once __DIR__ . '/M4pMenuMatch.php';
require_once __DIR__ . '/M4pMenuOptions.php';
require_once __DIR__ . '/M4pMenuBackup.php';
require_once __DIR__ . '/M4pMenuImages.php';
require_once __DIR__ . '/M4pMenuTransferRun.php';

/**
 * The menu of a shop as a file and back: entries with their panels, panel templates, the shop objects they
 * point at with the keys that find them in another shop, and optionally the look and behaviour settings.
 * Texts are keyed by language code. An import is written through M4pMenuState, the same check and transaction
 * as a save of the editor; what needs an object the shop does not have is left out and reported.
 */
class M4pMenuTransfer
{
    public const FORMAT = 'm4p_megamenu';
    public const FORMAT_VERSION = 1;
    public const MAX_BYTES = 5242880;
    public const MAX_DEPTH = 64;

    public const MODE_REPLACE = 'replace';
    public const MODE_APPEND = 'append';

    public const ERROR_TOO_BIG = 'too_big';
    public const ERROR_NOT_JSON = 'not_json';
    public const ERROR_TOO_DEEP = 'too_deep';
    public const ERROR_FORMAT = 'format';
    public const ERROR_VERSION = 'version';
    public const ERROR_SHAPE = 'shape';
    public const ERROR_STALE = 'stale';
    public const ERROR_BUSY = 'busy';
    public const ERROR_EMPTY = 'nothing_left';
    public const ERROR_BACKUP = 'backup_failed';

    /** Kinds of object an entry of each type points at. */
    private const ENTRY_KINDS = ['category', 'cms', 'cms_category', 'product', 'manufacturer', 'supplier'];

    private const TEXT_KINDS = ['text', 'rich', 'url'];

    /**
     * @param int $idShop
     * @param bool $withSettings
     * @param string $moduleVersion
     *
     * @return array<string, mixed>
     */
    public static function export(int $idShop, bool $withSettings, string $moduleVersion): array
    {
        $langs = self::shopLanguages();
        $isoById = array_column($langs, 'iso', 'id');
        $toIso = function ($perLang) use ($isoById): object {
            $out = [];
            foreach ($isoById as $id => $iso) {
                $value = is_array($perLang) ? ($perLang[$id] ?? $perLang[(string) $id] ?? '') : '';
                $out[$iso] = is_scalar($value) ? (string) $value : '';
            }

            return (object) $out;
        };

        $state = M4pMenuState::read($idShop, (int) Configuration::get('PS_LANG_DEFAULT'));
        $entries = [];
        foreach ($state['entries'] as $entry) {
            $texts = [];
            foreach ($isoById as $id => $iso) {
                $texts[$iso] = $entry['texts'][$id] ?? array_fill_keys(array_keys(M4pMenuState::TEXT_LIMITS), '');
            }
            $panel = $entry['panel'];
            $overrides = null;
            if ($panel['overrides'] !== null) {
                $overrides = [];
                foreach ((array) $panel['overrides'] as $uid => $block) {
                    $overrides[$uid] = self::mapBlock($block, $toIso);
                }
                $overrides = (object) $overrides;
            }
            $entries[] = [
                'id' => $entry['id'],
                'type' => $entry['type'],
                'id_object' => $entry['id_object'],
                'texts' => (object) $texts,
                'icon' => $entry['icon'],
                'badge_type' => $entry['badge_type'],
                'has_panel' => $entry['has_panel'],
                'active' => $entry['active'],
                'devices' => $entry['devices'],
                'date_from' => $entry['date_from'],
                'date_to' => $entry['date_to'],
                'target_blank' => $entry['target_blank'],
                'nofollow' => $entry['nofollow'],
                'groups' => $entry['groups'],
                'source' => $entry['source'],
                'source_limit' => $entry['source_limit'],
                'panel' => [
                    'template' => $panel['id_template'] > 0 ? $panel['id_template'] : null,
                    'layout' => $panel['layout'] === null ? null : self::mapLayout($panel['layout'], $toIso),
                    'overrides' => $overrides,
                ],
            ];
        }

        $templates = [];
        foreach (M4pMenuTemplate::all($idShop) as $template) {
            $templates[] = [
                'id' => $template['id'],
                'code' => $template['code'],
                'name' => $template['name'],
                'layout' => self::mapLayout($template['layout'], $toIso),
            ];
        }

        $settings = $withSettings ? M4pMenuOptions::read() : null;
        $doc = [
            'format' => self::FORMAT,
            'format_version' => self::FORMAT_VERSION,
            'module_version' => $moduleVersion,
            'exported_at' => date('c'),
            'shop' => ['id' => $idShop, 'name' => (string) Configuration::get('PS_SHOP_NAME', null, null, $idShop)],
            'languages' => array_map(function (array $lang): array {
                return ['iso' => $lang['iso'], 'name' => $lang['name'], 'default' => $lang['default']];
            }, $langs),
            'entries' => $entries,
            'templates' => $templates,
        ];
        $doc['objects'] = self::describeObjects(self::references($doc), $idShop, $isoById);
        $doc['images'] = self::imagesOf($doc);
        if ($settings !== null) {
            $doc['settings'] = $settings;
        }

        return $doc;
    }

    /**
     * @param array<string, mixed> $doc
     *
     * @return string
     */
    public static function encode(array $doc): string
    {
        return (string) json_encode($doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * A key of the current menu and settings of the shop: a write checks it was prepared on the same state.
     *
     * @param int $idShop
     *
     * @return string
     */
    public static function stateKey(int $idShop): string
    {
        $state = M4pMenuState::read($idShop, (int) Configuration::get('PS_LANG_DEFAULT'));

        return substr(hash_hmac('sha256', (string) json_encode([$state, M4pMenuOptions::read()]), _COOKIE_KEY_ . $idShop), 0, 32);
    }

    /**
     * A key of the current menu of the shop without the settings: a save of the editor checks it was prepared on it.
     *
     * @param int $idShop
     *
     * @return string
     */
    public static function menuKey(int $idShop): string
    {
        $state = M4pMenuState::read($idShop, (int) Configuration::get('PS_LANG_DEFAULT'));

        return substr(hash_hmac('sha256', (string) json_encode($state), _COOKIE_KEY_ . 'menu' . $idShop), 0, 32);
    }

    /**
     * Runs $write under the write lock of the shop.
     *
     * @param int $idShop
     * @param callable $write returns the result array; gets no argument
     *
     * @return array<string, mixed> the result of $write, or ['ok' => false, 'error' => ERROR_BUSY]
     */
    public static function locked(int $idShop, callable $write): array
    {
        $lock = 'm4p_megamenu_' . $idShop;
        if (!(int) Db::getInstance()->getValue('SELECT GET_LOCK("' . pSQL($lock) . '", 10)')) {
            return ['ok' => false, 'error' => self::ERROR_BUSY];
        }

        try {
            return $write();
        } finally {
            Db::getInstance()->getValue('SELECT RELEASE_LOCK("' . pSQL($lock) . '")');
        }
    }

    /**
     * Runs a write that replaces the menu: under a lock of the shop, only when the menu is still in the state
     * the request was prepared on, after a copy of the current menu.
     *
     * @param int $idShop
     * @param string $key stateKey() the request was prepared on
     * @param string $reason backup reason
     * @param string $moduleVersion
     * @param callable $write returns the result array; gets no argument
     *
     * @return array<string, mixed> the result of $write, or ['ok' => false, 'error' => code]
     */
    public static function guarded(int $idShop, string $key, string $reason, string $moduleVersion, callable $write): array
    {
        return self::locked($idShop, function () use ($idShop, $key, $reason, $moduleVersion, $write): array {
            if (!hash_equals(self::stateKey($idShop), $key)) {
                return ['ok' => false, 'error' => self::ERROR_STALE];
            }
            try {
                self::backup($idShop, $reason, $moduleVersion);
            } catch (Throwable $e) {
                PrestaShopLogger::addLog('m4p_megamenu: backup not written – ' . $e->getMessage(), 3);

                return ['ok' => false, 'error' => self::ERROR_BACKUP];
            }
            $result = $write();
            M4pMenuRender::flush($idShop);

            return $result + ['key' => self::stateKey($idShop)];
        });
    }

    /**
     * Writes a copy of the current menu with its settings.
     *
     * @param int $idShop
     * @param string $reason
     * @param string $moduleVersion
     *
     * @return string file name
     */
    public static function backup(int $idShop, string $reason, string $moduleVersion): string
    {
        $doc = self::export($idShop, true, $moduleVersion);
        $doc['backup'] = ['reason' => $reason, 'state' => self::stateKey($idShop)];

        return M4pMenuBackup::create($idShop, $reason, self::encode($doc));
    }

    /**
     * Reads a menu file.
     *
     * @param string $raw
     *
     * @return array{doc: array<string, mixed>|null, error: string}
     */
    public static function parse(string $raw): array
    {
        if (strlen($raw) > self::MAX_BYTES) {
            return ['doc' => null, 'error' => self::ERROR_TOO_BIG];
        }
        $doc = json_decode($raw, true, self::MAX_DEPTH);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['doc' => null, 'error' => json_last_error() === JSON_ERROR_DEPTH ? self::ERROR_TOO_DEEP : self::ERROR_NOT_JSON];
        }
        if (!is_array($doc) || ($doc['format'] ?? null) !== self::FORMAT) {
            return ['doc' => null, 'error' => self::ERROR_FORMAT];
        }
        if ((int) ($doc['format_version'] ?? 0) !== self::FORMAT_VERSION) {
            return ['doc' => null, 'error' => self::ERROR_VERSION];
        }
        if (
            !is_array($doc['entries'] ?? null) || !is_array($doc['templates'] ?? [])
            || !is_array($doc['languages'] ?? null) || !is_array($doc['objects'] ?? [])
        ) {
            return ['doc' => null, 'error' => self::ERROR_SHAPE];
        }
        $doc['entries'] = array_values(array_filter($doc['entries'], 'is_array'));
        $doc['templates'] = array_values(array_filter($doc['templates'] ?? [], 'is_array'));

        return ['doc' => $doc, 'error' => ''];
    }

    /**
     * What an import of the file would find in this shop, without writing anything.
     *
     * @param int $idShop
     * @param array<string, mixed> $doc parsed by parse()
     * @param int $idLang language of the names in the report
     * @param array<string, string> $starters names of the starting templates
     *
     * @return array<string, mixed>
     */
    public static function analyse(int $idShop, array $doc, int $idLang, array $starters): array
    {
        $settings = is_array($doc['settings'] ?? null) ? $doc['settings'] : null;
        $resolved = self::resolve($idShop, $doc);
        $iso = (string) Language::getIsoById($idLang);

        $matchedById = 0;
        $byKey = [];
        $missing = [];
        $groups = [];
        foreach ($resolved as $kind => $ids) {
            foreach ($ids as $id => $found) {
                $name = self::fileName($doc, $kind, (int) $id, $iso);
                if ($found === null) {
                    if ($kind === 'group') {
                        $groups[] = ['id' => (int) $id, 'name' => $name];
                    } else {
                        $missing[] = ['kind' => $kind, 'id' => (int) $id, 'name' => $name];
                    }
                } elseif ($found['by'] === M4pMenuMatch::FOUND_ID) {
                    ++$matchedById;
                } else {
                    $byKey[] = ['kind' => $kind, 'id' => (int) $id, 'name' => $name, 'new_id' => $found['id'], 'new_name' => $found['name'], 'by' => $found['by']];
                }
            }
        }

        $fileIsos = self::fileIsos($doc);
        $shopIsos = array_column(self::shopLanguages(), 'iso');
        $stored = M4pMenuImages::stored();
        $imagesMissing = [];
        foreach (self::imagesOf($doc) as $image) {
            if (!isset($stored[$image['base']])) {
                $imagesMissing[] = $image['file'];
            }
        }

        $existingNames = [];
        foreach (M4pMenuTemplate::all($idShop) as $template) {
            $existingNames[] = $template['name'] !== '' ? $template['name'] : ($starters[$template['code']] ?? $template['code']);
        }
        $sameNames = [];
        foreach ($doc['templates'] as $template) {
            $code = is_string($template['code'] ?? null) ? $template['code'] : '';
            $name = is_string($template['name'] ?? null) && $template['name'] !== '' ? $template['name'] : ($starters[$code] ?? $code);
            if ($name !== '' && in_array($name, $existingNames, true)) {
                $sameNames[] = $name;
            }
        }

        return [
            'counts' => ['entries' => count($doc['entries']), 'templates' => count($doc['templates']), 'blocks' => self::blockCount($doc)],
            'shop' => is_string($doc['shop']['name'] ?? null) ? $doc['shop']['name'] : '',
            'exported_at' => is_string($doc['exported_at'] ?? null) ? $doc['exported_at'] : '',
            'matched_id' => $matchedById,
            'matched_key' => $byKey,
            'missing' => $missing,
            'groups_missing' => $groups,
            'langs_file_only' => array_values(array_diff($fileIsos, $shopIsos)),
            'langs_shop_only' => array_values(array_diff($shopIsos, $fileIsos)),
            'lang_fallback' => self::fileDefaultIso($doc),
            'images_missing' => $imagesMissing,
            'has_settings' => $settings !== null,
            'templates_same_name' => array_values(array_unique($sameNames)),
        ];
    }

    /**
     * Writes the menu of the file. Call it inside guarded().
     *
     * @param int $idShop
     * @param array<string, mixed> $doc parsed by parse()
     * @param string $mode MODE_REPLACE or MODE_APPEND
     * @param bool $withSettings also the look and behaviour settings of the file
     * @param array<string, string> $starters names of the starting templates
     *
     * @return array<string, mixed>
     */
    public static function apply(int $idShop, array $doc, string $mode, bool $withSettings, array $starters): array
    {
        $settings = is_array($doc['settings'] ?? null) ? $doc['settings'] : null;
        $resolved = self::resolve($idShop, $doc);
        $run = new M4pMenuTransferRun($idShop, $doc, $resolved, self::langIn($doc), $starters);
        $state = $run->state($mode === self::MODE_APPEND);

        if ($doc['entries'] !== [] && $run->newEntries($state) === 0) {
            return ['ok' => false, 'error' => self::ERROR_EMPTY, 'left_out' => $run->leftOut()];
        }

        $state = $run->checked($state);
        if ($state === null) {
            return ['ok' => false, 'error' => M4pMenuState::ERROR_NOT_SAVED, 'errors' => $run->errors(), 'left_out' => $run->leftOut()];
        }

        $result = M4pMenuState::apply($idShop, $state, $starters);
        if (!$result['ok']) {
            return ['ok' => false, 'error' => M4pMenuState::ERROR_NOT_SAVED, 'errors' => $result['errors'], 'left_out' => $run->leftOut()];
        }
        $run->writeSources($result['ids']);

        $settingsLeftOut = [];
        if ($withSettings && $settings !== null) {
            $settingsLeftOut = self::applySettings($idShop, $settings);
        }

        return [
            'ok' => true,
            'entries' => $run->newEntries($state),
            'templates_new' => count(array_filter($result['templateIds'], function (string $key): bool {
                return strpos($key, 'f') === 0;
            }, ARRAY_FILTER_USE_KEY)),
            'templates_reused' => $run->reusedTemplates(),
            'settings' => $withSettings && $settings !== null,
            'settings_left_out' => $settingsLeftOut,
            'left_out' => $run->leftOut(),
        ];
    }

    /**
     * @param int $idShop
     * @param array<string, mixed> $settings
     *
     * @return string[] names of settings not applied
     */
    private static function applySettings(int $idShop, array $settings): array
    {
        $clean = M4pMenuOptions::clean(array_intersect_key($settings, M4pMenuOptions::specs()));
        M4pMenuOptions::save(array_diff_key($clean['values'], array_flip($clean['invalid'])), $idShop);

        return $clean['invalid'];
    }

    /**
     * Shop objects of the file found in this shop, by kind and file id; null for one not found.
     *
     * @param int $idShop
     * @param array<string, mixed> $doc
     *
     * @return array<string, array<int, array{id: int, by: string, name: string}|null>>
     */
    private static function resolve(int $idShop, array $doc): array
    {
        $idByIso = array_column(self::shopLanguages(), 'id', 'iso');
        $objects = is_array($doc['objects'] ?? null) ? $doc['objects'] : [];
        $out = [];
        foreach (self::references($doc) as $kind => $ids) {
            foreach ($ids as $id) {
                $info = $objects[$kind][(string) $id] ?? $objects[$kind][$id] ?? null;
                $info = is_array($info) ? $info : [];
                $info['id'] = $id;
                $out[$kind][$id] = M4pMenuMatch::find($kind, $info, $idShop, $idByIso);
            }
        }

        return $out;
    }

    /**
     * Ids of shop objects the file points at, by kind.
     *
     * @param array<string, mixed> $doc
     *
     * @return array<string, int[]>
     */
    public static function references(array $doc): array
    {
        $refs = [];
        $add = function (string $kind, $id) use (&$refs): void {
            if (is_numeric($id) && (int) $id > 0) {
                $refs[$kind][(int) $id] = (int) $id;
            }
        };
        foreach ($doc['entries'] as $entry) {
            $type = (string) ($entry['type'] ?? '');
            if (in_array($type, self::ENTRY_KINDS, true)) {
                $add($type, $entry['id_object'] ?? 0);
            }
            foreach (is_array($entry['groups'] ?? null) ? $entry['groups'] : [] as $idGroup) {
                $add('group', $idGroup);
            }
        }
        foreach (self::blocksOfDoc($doc) as $block) {
            $s = is_array($block['settings'] ?? null) ? $block['settings'] : [];
            $type = (string) ($block['type'] ?? '');
            if (in_array($type, ['category_tree', 'products', 'brands'], true)) {
                $add('category', $s['category'] ?? 0);
            }
            $lists = ['products' => 'product', 'brands' => 'manufacturer', 'downloads' => 'attachment'];
            if (isset($lists[$type])) {
                foreach (is_array($s['ids'] ?? null) ? $s['ids'] : [] as $id) {
                    $add($lists[$type], $id);
                }
            }
            if ($type === 'recommended') {
                $add('product', $s['id_product'] ?? 0);
            }
            if ($type === 'info_pages') {
                $add('cms_category', $s['id_cms_category'] ?? 0);
            }
            if ($type === 'links') {
                foreach (is_array($s['items'] ?? null) ? $s['items'] : [] as $item) {
                    foreach (is_array($item['groups'] ?? null) ? $item['groups'] : [] as $idGroup) {
                        $add('group', $idGroup);
                    }
                }
            }
        }

        return array_map('array_values', $refs);
    }

    /**
     * Every block of the file: own layouts, block versions of entries and templates.
     *
     * @param array<string, mixed> $doc
     *
     * @return array<int, array<string, mixed>>
     */
    public static function blocksOfDoc(array $doc): array
    {
        $layouts = [];
        foreach ($doc['entries'] as $entry) {
            $panel = is_array($entry['panel'] ?? null) ? $entry['panel'] : [];
            $layouts[] = $panel['layout'] ?? null;
            if (is_array($panel['overrides'] ?? null)) {
                $layouts[] = ['rows' => [['cols' => [['blocks' => array_values($panel['overrides'])]]]]];
            }
        }
        foreach ($doc['templates'] as $template) {
            $layouts[] = $template['layout'] ?? null;
        }

        $out = [];
        foreach ($layouts as $layout) {
            $out = array_merge($out, M4pPanelLayout::blocks($layout));
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $doc
     *
     * @return int
     */
    private static function blockCount(array $doc): int
    {
        return count(self::blocksOfDoc($doc));
    }

    /**
     * Banner images of the file: base name, file name and address.
     *
     * @param array<string, mixed> $doc
     *
     * @return array<int, array{base: string, file: string, url: string}>
     */
    public static function imagesOf(array $doc): array
    {
        $out = [];
        foreach (self::blocksOfDoc($doc) as $block) {
            $url = $block['settings']['image'] ?? null;
            if (($block['type'] ?? '') !== 'banner' || !is_string($url) || $url === '') {
                continue;
            }
            $base = M4pMenuImages::baseOf($url);
            $file = basename((string) parse_url($url, PHP_URL_PATH));
            $key = $base !== '' ? $base : $url;
            $out[$key] = [
                'base' => $base,
                'file' => $file,
                'url' => preg_match('~^https?://~i', $url) ? $url : Tools::getShopDomainSsl(true) . $url,
            ];
        }

        return array_values($out);
    }

    /**
     * @param array<string, int[]> $refs
     * @param int $idShop
     * @param array<int, string> $isoById
     *
     * @return object kind => id => description
     */
    private static function describeObjects(array $refs, int $idShop, array $isoById): object
    {
        $out = [];
        foreach ($refs as $kind => $ids) {
            $out[$kind] = (object) M4pMenuMatch::describe($kind, $ids, $idShop, $isoById);
        }

        return (object) $out;
    }

    /**
     * Name of a file object in the language of the report, or in its first language.
     *
     * @param array<string, mixed> $doc
     * @param string $kind
     * @param int $id
     * @param string $iso
     *
     * @return string
     */
    public static function fileName(array $doc, string $kind, int $id, string $iso): string
    {
        $names = $doc['objects'][$kind][(string) $id]['names'] ?? $doc['objects'][$kind][$id]['names'] ?? [];
        if (!is_array($names)) {
            return '';
        }
        $name = $names[$iso] ?? reset($names);

        return is_scalar($name) ? (string) $name : '';
    }

    /**
     * @return array<int, array{id: int, iso: string, name: string, default: bool}>
     */
    public static function shopLanguages(): array
    {
        $default = (int) Configuration::get('PS_LANG_DEFAULT');
        $out = [];
        foreach (Language::getLanguages(false) as $lang) {
            $out[] = ['id' => (int) $lang['id_lang'], 'iso' => (string) $lang['iso_code'], 'name' => (string) $lang['name'], 'default' => (int) $lang['id_lang'] === $default];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $doc
     *
     * @return string[]
     */
    private static function fileIsos(array $doc): array
    {
        $out = [];
        foreach ($doc['languages'] as $lang) {
            if (is_array($lang) && is_string($lang['iso'] ?? null) && preg_match('~^[a-z]{2,3}(-[a-z]{2,4})?$~i', $lang['iso'])) {
                $out[] = $lang['iso'];
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Language of the file whose texts fill a shop language the file does not have.
     *
     * @param array<string, mixed> $doc
     *
     * @return string
     */
    private static function fileDefaultIso(array $doc): string
    {
        foreach ($doc['languages'] as $lang) {
            if (is_array($lang) && !empty($lang['default']) && is_string($lang['iso'] ?? null)) {
                return $lang['iso'];
            }
        }
        $isos = self::fileIsos($doc);

        return $isos[0] ?? '';
    }

    /**
     * Turns texts keyed by language code into texts keyed by the shop's language ids.
     *
     * @param array<string, mixed> $doc
     *
     * @return callable
     */
    private static function langIn(array $doc): callable
    {
        $fallback = self::fileDefaultIso($doc);
        $langs = self::shopLanguages();

        return function ($perIso) use ($fallback, $langs): array {
            $out = [];
            foreach ($langs as $lang) {
                $value = is_array($perIso) ? ($perIso[$lang['iso']] ?? $perIso[$fallback] ?? '') : '';
                $out[$lang['id']] = is_scalar($value) ? (string) $value : '';
            }

            return $out;
        };
    }

    /**
     * Applies $map to every per-language setting of the layout, rows inside columns included.
     *
     * @param mixed $layout
     * @param callable $map
     *
     * @return array{rows: array<int, mixed>}
     */
    public static function mapLayout($layout, callable $map): array
    {
        $mapped = M4pPanelLayout::mapBlocks($layout, function (array $block) use ($map): array {
            return self::mapBlock($block, $map);
        });

        return ['rows' => $mapped['rows']];
    }

    /**
     * @param array<string, mixed> $block
     * @param callable $map
     *
     * @return array<string, mixed>
     */
    public static function mapBlock(array $block, callable $map): array
    {
        $spec = M4pPanelLayout::specs()[(string) ($block['type'] ?? '')] ?? null;
        if ($spec !== null && is_array($block['settings'] ?? null)) {
            $block['settings'] = self::mapSettings($spec, $block['settings'], $map);
        }

        return $block;
    }

    /**
     * @param array<string, array{0: string, 1: array<int|string, mixed>}> $spec
     * @param array<string, mixed> $settings
     * @param callable $map
     *
     * @return array<string, mixed>
     */
    private static function mapSettings(array $spec, array $settings, callable $map): array
    {
        foreach ($spec as $key => [$kind, $opt]) {
            if (!array_key_exists($key, $settings)) {
                continue;
            }
            if (in_array($kind, self::TEXT_KINDS, true)) {
                $settings[$key] = $map($settings[$key]);
            } elseif ($kind === 'list' && is_array($settings[$key])) {
                foreach ($settings[$key] as $i => $item) {
                    $settings[$key][$i] = is_array($item) ? self::mapSettings($opt[0], $item, $map) : $item;
                }
            }
        }

        return $settings;
    }
}
