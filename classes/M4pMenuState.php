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
require_once __DIR__ . '/M4pMenuObjects.php';
require_once __DIR__ . '/M4pMegaMenuIcons.php';
require_once __DIR__ . '/M4pMenuRender.php';
require_once __DIR__ . '/M4pMenuTemplate.php';
require_once __DIR__ . '/M4pPanelLayout.php';
require_once __DIR__ . '/M4pRichText.php';

/**
 * The menu bar of one shop with its panel templates as one array, and the write
 * of such an array back: the editor reads it on load and posts it on save. An
 * entry or a template keeps its id, a new one comes with id 0 (a new template
 * also with a key the entries point at), an entry missing from the posted list
 * is deleted with everything below it, a template missing from it is deleted.
 */
class M4pMenuState
{
    public const MAX_ENTRIES = 100;

    /** Badge types the editor offers; `free` and `custom` come from 2.x and stay valid. */
    public const BADGES = ['', 'new', 'sale', 'hot', 'free', 'custom'];

    /** @var array<string, int> longest text per field */
    public const TEXT_LIMITS = ['label' => 128, 'description' => 255, 'url' => 500, 'badge_text' => 60];

    public const ERROR_STATE = 'state_invalid';
    public const ERROR_TOO_MANY = 'too_many';
    public const ERROR_UNKNOWN_ENTRY = 'entry_unknown';
    public const ERROR_TYPE = 'type_unknown';
    public const ERROR_OBJECT = 'object_missing';
    public const ERROR_LABEL_REQUIRED = 'label_required';
    public const ERROR_URL_REQUIRED = 'url_required';
    public const ERROR_URL = 'url_invalid';
    public const ERROR_TOO_LONG = 'text_too_long';
    public const ERROR_TEXT = 'text_invalid';
    public const ERROR_ICON = 'icon_unknown';
    public const ERROR_BADGE = 'badge_unknown';
    public const ERROR_DEVICES = 'devices_none';
    public const ERROR_DATE = 'date_invalid';
    public const ERROR_DATE_ORDER = 'date_order';
    public const ERROR_GROUP = 'group_unknown';
    public const ERROR_NOT_SAVED = 'not_saved';
    public const ERROR_TEMPLATE_UNKNOWN = 'template_unknown';
    public const ERROR_TEMPLATE_IN_USE = 'template_in_use';
    public const ERROR_TEMPLATE_NAME = 'template_name_required';
    public const ERROR_TEMPLATE_NAME_LONG = 'template_name_too_long';
    public const ERROR_TEMPLATE_NAME_TAKEN = 'template_name_taken';

    public const TEMPLATE_NAME_MAX = 128;

    /**
     * @param int $idShop
     * @param int $idLang language of the object names
     * @param array<string, string> $starterNames template code => name shown while the stored name is empty
     *
     * @return array{entries: array<int, array<string, mixed>>, templates: array<int, array<string, mixed>>}
     */
    public static function read(int $idShop, int $idLang, array $starterNames = []): array
    {
        $db = Db::getInstance();
        $rows = $db->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `id_shop` = ' . $idShop . ' AND `id_parent` = 0
             ORDER BY `position`, `id_m4p_menu_item`',
        );
        $rows = is_array($rows) ? $rows : [];
        $ids = array_map('intval', array_column($rows, 'id_m4p_menu_item'));

        $texts = self::textsOf($ids);
        $groups = self::groupsOf($ids);
        $names = self::objectNames($rows, $idShop, $idLang);
        $langIds = self::langIds();

        $entries = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_m4p_menu_item'];
            $type = (string) $row['type'];
            $idObject = (int) $row['id_object'];
            $object = $names[$type][$idObject] ?? null;
            $entries[] = [
                'id' => $id,
                'key' => 'e' . $id,
                'type' => $type,
                'id_object' => $idObject,
                'object_name' => $object['name'] ?? '',
                'object_active' => $object === null ? null : $object['active'],
                'texts' => $texts[$id] ?? self::emptyTexts(),
                'icon' => (string) $row['icon'],
                'badge_type' => (string) $row['badge_type'],
                'has_panel' => (bool) $row['has_panel'],
                'active' => (bool) $row['active'],
                'devices' => (int) $row['devices'],
                'date_from' => (string) ($row['date_from'] ?? ''),
                'date_to' => (string) ($row['date_to'] ?? ''),
                'target_blank' => (bool) $row['target_blank'],
                'nofollow' => (bool) $row['nofollow'],
                'groups' => $groups[$id] ?? [],
                'source' => (string) $row['source'],
                'source_limit' => (int) $row['source_limit'],
                'panel' => self::panelOf($row, $langIds),
            ];
        }

        return ['entries' => $entries, 'templates' => self::templatesOut($idShop, $starterNames)];
    }

    /**
     * The panel of a stored entry in the shape the editor posts it back.
     *
     * @param array<string, mixed> $row
     * @param int[] $langIds
     *
     * @return array{id_template: int, layout: array<string, mixed>|null, overrides: object|null}
     */
    private static function panelOf(array $row, array $langIds): array
    {
        $idTemplate = (int) ($row['id_template'] ?? 0);
        $layout = M4pPanelLayout::decode(isset($row['panel_layout']) ? (string) $row['panel_layout'] : null);
        $overrides = M4pPanelLayout::normalizeOverrides(M4pPanelLayout::decode(isset($row['panel_overrides']) ? (string) $row['panel_overrides'] : null), $langIds);

        return [
            'id_template' => $idTemplate,
            'layout' => $idTemplate > 0 || $layout === null ? null : M4pPanelLayout::normalize($layout, $langIds),
            'overrides' => $idTemplate > 0 && $overrides !== [] ? (object) $overrides : null,
        ];
    }

    /**
     * @param int $idShop
     * @param array<string, string> $starterNames
     *
     * @return array<int, array{id: int, key: string, name: string, code: string, layout: array<string, mixed>}>
     */
    private static function templatesOut(int $idShop, array $starterNames): array
    {
        $out = [];
        foreach (M4pMenuTemplate::all($idShop) as $template) {
            $out[] = [
                'id' => $template['id'],
                'key' => 't' . $template['id'],
                'name' => $template['name'] !== '' ? $template['name'] : ($starterNames[$template['code']] ?? $template['code']),
                'code' => $template['code'],
                'layout' => $template['layout'],
            ];
        }

        return $out;
    }

    /**
     * Checks a posted state and writes it in one transaction: templates first, then the entries, then
     * the removal of templates no entry uses any more.
     *
     * @param int $idShop
     * @param mixed $state
     * @param array<string, string> $starterNames template code => name shown while the stored name is empty
     *
     * @return array{ok: bool, errors: array<int, array<string, mixed>>, ids: array<string, int>, templateIds: array<string, int>}
     */
    public static function apply(int $idShop, $state, array $starterNames = []): array
    {
        $checked = self::validate($idShop, $state, $starterNames);
        if ($checked['errors'] !== []) {
            return ['ok' => false, 'errors' => $checked['errors'], 'ids' => [], 'templateIds' => []];
        }

        $db = Db::getInstance();
        $ids = [];
        $templateIds = [];
        $db->execute('START TRANSACTION');

        try {
            $templateIds = self::writeTemplates($idShop, $checked['templates'] ?? []);

            $kept = array_filter(array_column($checked['entries'], 'id'));
            $removed = array_diff(self::barIds($idShop), $kept);
            self::deleteBranches($removed);

            foreach ($checked['entries'] as $position => $entry) {
                $ids[$entry['key']] = self::writeEntry($idShop, $entry, $position, $templateIds);
            }

            foreach ($checked['removedTemplates'] as $idTemplate) {
                if (!M4pMenuTemplate::delete($idShop, $idTemplate)) {
                    throw new RuntimeException('Removal of panel template ' . $idTemplate . ' failed. ' . Db::getInstance()->getMsgError());
                }
            }

            if (!$db->execute('COMMIT')) {
                throw new RuntimeException('Commit of the menu failed. ' . Db::getInstance()->getMsgError());
            }
        } catch (Throwable $e) {
            $db->execute('ROLLBACK');
            PrestaShopLogger::addLog('m4p_megamenu: menu not saved – ' . $e->getMessage(), 3);

            return ['ok' => false, 'errors' => [self::error('', '', self::ERROR_NOT_SAVED)], 'ids' => [], 'templateIds' => []];
        }

        M4pMenuRender::flush($idShop);

        return ['ok' => true, 'errors' => [], 'ids' => $ids, 'templateIds' => $templateIds];
    }

    /**
     * @param int $idShop
     * @param mixed $state
     * @param array<string, string> $starterNames
     *
     * @return array{entries: array<int, array<string, mixed>>, templates: array<int, array<string, mixed>>|null, removedTemplates: int[], errors: array<int, array<string, mixed>>}
     */
    public static function validate(int $idShop, $state, array $starterNames = []): array
    {
        $none = ['entries' => [], 'templates' => null, 'removedTemplates' => []];
        if (!is_array($state) || !isset($state['entries']) || !is_array($state['entries'])) {
            return $none + ['errors' => [self::error('', '', self::ERROR_STATE)]];
        }
        if (count($state['entries']) > self::MAX_ENTRIES) {
            return $none + ['errors' => [self::error('', '', self::ERROR_TOO_MANY)]];
        }
        if (array_key_exists('templates', $state) && !is_array($state['templates'])) {
            return $none + ['errors' => [self::error('', '', self::ERROR_STATE)]];
        }

        $known = array_flip(self::barIds($idShop));
        $groups = array_flip(array_map('intval', array_column(Group::getGroups((int) Configuration::get('PS_LANG_DEFAULT')), 'id_group')));
        $entries = [];
        $errors = [];
        $seen = [];

        foreach (array_values($state['entries']) as $index => $raw) {
            if (!is_array($raw)) {
                return $none + ['errors' => [self::error('', '', self::ERROR_STATE)]];
            }
            $id = (int) ($raw['id'] ?? 0);
            $key = self::key($raw['key'] ?? '', $id, $index);
            if ($id > 0 && (!isset($known[$id]) || isset($seen[$id]))) {
                $errors[] = self::error($key, '', self::ERROR_UNKNOWN_ENTRY);
                continue;
            }
            $seen[$id] = true;

            $entry = self::entry($raw, $id, $key);
            $errors = array_merge($errors, self::entryErrors($entry, $idShop, $groups));
            $entries[] = $entry;
        }

        $stored = M4pMenuTemplate::all($idShop);
        $templates = null;
        $removed = [];
        if (isset($state['templates'])) {
            $checked = self::templates($state['templates'], $stored, $starterNames);
            if ($checked === null) {
                return $none + ['errors' => [self::error('', '', self::ERROR_STATE)]];
            }
            $templates = $checked;
            $removed = array_values(array_diff(array_keys($stored), array_filter(array_column($templates, 'id'))));
        }

        foreach ($entries as $i => $entry) {
            $panel = self::panel($entry['panel_raw'], $entry['key'], $stored, $templates, $removed);
            $entries[$i]['panel'] = $panel['panel'];
            unset($entries[$i]['panel_raw']);
            $errors = array_merge($errors, $panel['errors']);
        }
        $names = [];
        foreach ($templates ?? [] as $template) {
            $errors = array_merge($errors, self::templateErrors($template, $entries));
            $name = $template['starter'] ? '' : mb_strtolower(trim($template['name']));
            if ($name !== '' && isset($names[$name])) {
                $errors[] = self::error('', 'template', self::ERROR_TEMPLATE_NAME_TAKEN, 0, '', $template['key']);
            }
            $names[$name] = true;
        }

        return ['entries' => $entries, 'templates' => $templates, 'removedTemplates' => $removed, 'errors' => $errors];
    }

    /**
     * Posted templates with their layouts normalized and their names in the stored form;
     * a starter template whose name was not changed keeps the empty name.
     *
     * @param array<mixed> $posted
     * @param array<int, array<string, mixed>> $stored
     * @param array<string, string> $starterNames
     *
     * @return array<int, array<string, mixed>>|null null when the list is malformed
     */
    private static function templates(array $posted, array $stored, array $starterNames): ?array
    {
        $langIds = self::langIds();
        $out = [];
        $seenIds = [];
        $seenKeys = [];
        foreach (array_values($posted) as $index => $raw) {
            if (!is_array($raw)) {
                return null;
            }
            $id = (int) ($raw['id'] ?? 0);
            $key = is_string($raw['key'] ?? null) && preg_match('~^[a-z0-9_-]{1,32}$~i', $raw['key']) ? $raw['key'] : ($id > 0 ? 't' . $id : 'tn' . $index);
            if (($id > 0 && (!isset($stored[$id]) || isset($seenIds[$id]))) || isset($seenKeys[$key])) {
                return null;
            }
            $seenIds[$id] = true;
            $seenKeys[$key] = true;

            $code = $id > 0 ? (string) $stored[$id]['code'] : '';
            $name = is_scalar($raw['name'] ?? null) ? trim((string) $raw['name']) : '';
            $keepsStarter = $id > 0 && $stored[$id]['name'] === '' && ($name === '' || $name === ($starterNames[$code] ?? $code));
            $out[] = [
                'id' => $id,
                'key' => $key,
                'code' => $code,
                'name' => $keepsStarter ? '' : $name,
                'starter' => $keepsStarter,
                'layout' => M4pPanelLayout::normalize($raw['layout'] ?? null, $langIds),
                'problems' => M4pPanelLayout::problems($raw['layout'] ?? null, $langIds),
            ];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $template
     * @param array<int, array<string, mixed>> $entries checked entries
     *
     * @return array<int, array<string, mixed>>
     */
    private static function templateErrors(array $template, array $entries): array
    {
        $bound = '';
        foreach ($entries as $entry) {
            $ref = $entry['panel']['id_template'] ?? 0;
            if ($ref !== 0 && ($ref === $template['key'] || $ref === $template['id'])) {
                $bound = $entry['key'];
                break;
            }
        }

        $errors = [];
        if (!$template['starter']) {
            if ($template['name'] === '') {
                $errors[] = self::error($bound, 'template', self::ERROR_TEMPLATE_NAME, 0, '', $template['key']);
            } elseif (Tools::strlen($template['name']) > self::TEMPLATE_NAME_MAX) {
                $errors[] = self::error($bound, 'template', self::ERROR_TEMPLATE_NAME_LONG, 0, '', $template['key']);
            } elseif (!Validate::isCleanHtml($template['name']) || $template['name'] !== strip_tags($template['name'])) {
                $errors[] = self::error($bound, 'template', self::ERROR_TEXT, 0, '', $template['key']);
            }
        }
        foreach ($template['problems'] as $problem) {
            $errors[] = self::error($bound, 'panel', $problem['code'], $problem['lang'], $problem['uid'], $template['key']);
        }

        return $errors;
    }

    /**
     * The checked panel of an entry: bound to a template (by id, or by the key of a new one) with
     * its own versions of single blocks, or with a layout of its own.
     *
     * @param mixed $raw posted `panel`, null when the entry came without one
     * @param string $key
     * @param array<int, array<string, mixed>> $stored templates of the shop by id
     * @param array<int, array<string, mixed>>|null $templates checked posted templates, null when none were posted
     * @param int[] $removed templates the save deletes
     *
     * @return array{panel: array<string, mixed>|null, errors: array<int, array<string, mixed>>}
     */
    private static function panel($raw, string $key, array $stored, ?array $templates, array $removed): array
    {
        if (!is_array($raw)) {
            return ['panel' => null, 'errors' => []];
        }
        $langIds = self::langIds();
        $ref = $raw['id_template'] ?? 0;
        $ref = is_numeric($ref) ? (int) $ref : (is_string($ref) ? $ref : 0);

        if ($ref === 0 || $ref === '') {
            $layout = $raw['layout'] ?? null;
            $errors = [];
            foreach (M4pPanelLayout::problems($layout, $langIds) as $problem) {
                $errors[] = self::error($key, 'panel', $problem['code'], $problem['lang'], $problem['uid']);
            }

            return [
                'panel' => ['id_template' => 0, 'layout' => is_array($layout) ? M4pPanelLayout::normalize($layout, $langIds) : null, 'overrides' => null],
                'errors' => $errors,
            ];
        }

        if (is_int($ref)) {
            $known = $templates === null ? isset($stored[$ref]) : in_array($ref, array_column($templates, 'id'), true);
            if (!$known) {
                $code = isset($stored[$ref]) && in_array($ref, $removed, true) ? self::ERROR_TEMPLATE_IN_USE : self::ERROR_TEMPLATE_UNKNOWN;

                return ['panel' => null, 'errors' => [self::error($key, 'panel', $code)]];
            }
        } elseif (!in_array($ref, array_column($templates ?? [], 'key'), true)) {
            return ['panel' => null, 'errors' => [self::error($key, 'panel', self::ERROR_TEMPLATE_UNKNOWN)]];
        }

        $errors = [];
        foreach (M4pPanelLayout::overrideProblems($raw['overrides'] ?? null, $langIds) as $problem) {
            $errors[] = self::error($key, 'panel', $problem['code'], $problem['lang'], $problem['uid']);
        }
        $overrides = M4pPanelLayout::normalizeOverrides($raw['overrides'] ?? null, $langIds);

        return [
            'panel' => ['id_template' => $ref, 'layout' => null, 'overrides' => $overrides === [] ? null : $overrides],
            'errors' => $errors,
        ];
    }

    /**
     * Inserts the new templates and updates the changed ones.
     *
     * @param int $idShop
     * @param array<int, array<string, mixed>> $templates checked by validate()
     *
     * @return array<string, int> template key => id
     */
    private static function writeTemplates(int $idShop, array $templates): array
    {
        $stored = M4pMenuTemplate::all($idShop);
        $ids = [];
        foreach ($templates as $template) {
            $id = (int) $template['id'];
            if ($id === 0) {
                $id = M4pMenuTemplate::add($idShop, $template['name'], $template['layout']);
                if ($id === 0) {
                    throw new RuntimeException('Insert of a panel template failed. ' . Db::getInstance()->getMsgError());
                }
            } elseif (
                $stored[$id]['name'] !== $template['name']
                || M4pPanelLayout::encode($stored[$id]['layout']) !== M4pPanelLayout::encode($template['layout'])
            ) {
                if (!M4pMenuTemplate::update($idShop, $id, $template['name'], $template['layout'])) {
                    throw new RuntimeException('Update of panel template ' . $id . ' failed. ' . Db::getInstance()->getMsgError());
                }
            }
            $ids[$template['key']] = $id;
        }

        return $ids;
    }

    /**
     * One posted entry with its values cast to their types.
     *
     * @param array<string, mixed> $raw
     * @param int $id
     * @param string $key
     *
     * @return array<string, mixed>
     */
    private static function entry(array $raw, int $id, string $key): array
    {
        $texts = [];
        $posted = is_array($raw['texts'] ?? null) ? $raw['texts'] : [];
        foreach (self::langIds() as $idLang) {
            $lang = is_array($posted[$idLang] ?? null) ? $posted[$idLang] : [];
            foreach (array_keys(self::TEXT_LIMITS) as $field) {
                $value = $lang[$field] ?? '';
                $texts[$idLang][$field] = is_scalar($value) ? trim((string) $value) : '';
            }
        }

        return [
            'id' => $id,
            'key' => $key,
            'type' => is_string($raw['type'] ?? null) ? $raw['type'] : '',
            'id_object' => max(0, (int) ($raw['id_object'] ?? 0)),
            'texts' => $texts,
            'icon' => is_string($raw['icon'] ?? null) ? $raw['icon'] : '',
            'badge_type' => is_string($raw['badge_type'] ?? null) ? $raw['badge_type'] : '',
            'has_panel' => !empty($raw['has_panel']),
            'active' => !empty($raw['active']),
            'devices' => (int) ($raw['devices'] ?? 3),
            'date_from' => is_string($raw['date_from'] ?? null) ? trim($raw['date_from']) : '',
            'date_to' => is_string($raw['date_to'] ?? null) ? trim($raw['date_to']) : '',
            'target_blank' => !empty($raw['target_blank']),
            'nofollow' => !empty($raw['nofollow']),
            'groups' => array_values(array_unique(array_map('intval', is_array($raw['groups'] ?? null) ? $raw['groups'] : []))),
            'panel_raw' => array_key_exists('panel', $raw) ? $raw['panel'] : null,
        ];
    }

    /**
     * @param array<string, mixed> $entry
     * @param int $idShop
     * @param array<int, int> $groups existing group ids as keys
     *
     * @return array<int, array<string, mixed>>
     */
    private static function entryErrors(array $entry, int $idShop, array $groups): array
    {
        $key = $entry['key'];
        $type = $entry['type'];
        $errors = [];

        if (!M4pMenuItem::isValidType($type)) {
            return [self::error($key, 'target', self::ERROR_TYPE)];
        }
        if (
            M4pMenuObjects::isObjectType($type)
            && M4pMenuObjects::names($type, [$entry['id_object']], $idShop, (int) Configuration::get('PS_LANG_DEFAULT')) === []
        ) {
            $errors[] = self::error($key, 'target', self::ERROR_OBJECT);
        }

        foreach ($entry['texts'] as $idLang => $texts) {
            foreach (self::TEXT_LIMITS as $field => $limit) {
                $value = $texts[$field];
                if ($field === 'url' && $type !== M4pMenuItem::TYPE_LINK) {
                    continue;
                }
                if (Tools::strlen($value) > $limit) {
                    $errors[] = self::error($key, $field, self::ERROR_TOO_LONG, $idLang);
                } elseif ($field === 'url' && $value !== '' && M4pRichText::url($value) === '') {
                    $errors[] = self::error($key, $field, self::ERROR_URL, $idLang);
                } elseif ($field !== 'url' && (!Validate::isCleanHtml($value) || $value !== strip_tags($value))) {
                    $errors[] = self::error($key, $field, self::ERROR_TEXT, $idLang);
                }
            }
        }

        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');
        $defaultTexts = $entry['texts'][$idLangDefault] ?? ['label' => '', 'url' => ''];
        if (in_array($type, [M4pMenuItem::TYPE_LINK, M4pMenuItem::TYPE_LABEL], true) && $defaultTexts['label'] === '') {
            $errors[] = self::error($key, 'label', self::ERROR_LABEL_REQUIRED, $idLangDefault);
        }
        if ($type === M4pMenuItem::TYPE_LINK && $defaultTexts['url'] === '') {
            $errors[] = self::error($key, 'url', self::ERROR_URL_REQUIRED, $idLangDefault);
        }

        if ($entry['icon'] !== '' && !M4pMegaMenuIcons::exists($entry['icon'])) {
            $errors[] = self::error($key, 'icon', self::ERROR_ICON);
        }
        if (!in_array($entry['badge_type'], self::BADGES, true)) {
            $errors[] = self::error($key, 'badge_type', self::ERROR_BADGE);
        }
        if ($entry['devices'] < 1 || $entry['devices'] > 3) {
            $errors[] = self::error($key, 'devices', self::ERROR_DEVICES);
        }
        foreach ($entry['groups'] as $idGroup) {
            if (!isset($groups[$idGroup])) {
                $errors[] = self::error($key, 'groups', self::ERROR_GROUP);
                break;
            }
        }

        return array_merge($errors, self::dateErrors($entry));
    }

    /**
     * @param array<string, mixed> $entry
     *
     * @return array<int, array<string, mixed>>
     */
    private static function dateErrors(array $entry): array
    {
        $from = self::dateTime($entry['date_from'], false);
        $to = self::dateTime($entry['date_to'], true);
        $errors = [];

        if ($from === false) {
            $errors[] = self::error($entry['key'], 'date_from', self::ERROR_DATE);
        }
        if ($to === false) {
            $errors[] = self::error($entry['key'], 'date_to', self::ERROR_DATE);
        }
        if (is_string($from) && is_string($to) && $to < $from) {
            $errors[] = self::error($entry['key'], 'date_to', self::ERROR_DATE_ORDER);
        }

        return $errors;
    }

    /**
     * A posted date as the stored DATETIME: a day starts at 00:00:00 (from) or ends at 23:59:59 (to),
     * a full date and time read from the state is kept as it is.
     *
     * @param string $value
     * @param bool $endOfDay
     *
     * @return string|false|null null for no date, false for a date that does not exist
     */
    private static function dateTime(string $value, bool $endOfDay)
    {
        if ($value === '') {
            return null;
        }
        if (
            !preg_match('~^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2}):(\d{2}))?$~', $value, $m)
            || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])
        ) {
            return false;
        }
        if (isset($m[4])) {
            return (int) $m[4] < 24 && (int) $m[5] < 60 && (int) $m[6] < 60 ? $value : false;
        }

        return $value . ($endOfDay ? ' 23:59:59' : ' 00:00:00');
    }

    /**
     * @param int $idShop
     * @param array<string, mixed> $entry checked by validate()
     * @param int $position
     * @param array<string, int> $templateIds template key => id, for entries bound to a new template
     *
     * @return int id of the entry
     */
    private static function writeEntry(int $idShop, array $entry, int $position, array $templateIds): int
    {
        $db = Db::getInstance();
        $id = (int) $entry['id'];
        $type = (string) $entry['type'];
        $from = self::dateTime($entry['date_from'], false);
        $to = self::dateTime($entry['date_to'], true);

        $row = [
            'position' => $position,
            'type' => pSQL($type),
            'id_object' => M4pMenuObjects::isObjectType($type) ? (int) $entry['id_object'] : 0,
            'icon' => pSQL($entry['icon']),
            'badge_type' => pSQL($entry['badge_type']),
            'has_panel' => (int) $entry['has_panel'],
            'active' => (int) $entry['active'],
            'devices' => (int) $entry['devices'],
            'date_from' => is_string($from) ? pSQL($from) : null,
            'date_to' => is_string($to) ? pSQL($to) : null,
            'target_blank' => (int) $entry['target_blank'],
            'nofollow' => (int) $entry['nofollow'],
            'date_upd' => date('Y-m-d H:i:s'),
        ];
        if ($entry['panel'] !== null) {
            $panel = $entry['panel'];
            $idTemplate = is_string($panel['id_template']) ? ($templateIds[$panel['id_template']] ?? 0) : (int) $panel['id_template'];
            if (is_string($panel['id_template']) && $idTemplate === 0) {
                throw new RuntimeException('Template ' . $panel['id_template'] . ' of menu entry ' . $entry['key'] . ' was not written.');
            }
            $row['id_template'] = $idTemplate;
            $row['panel_layout'] = $idTemplate === 0 && $panel['layout'] !== null ? pSQL(M4pPanelLayout::encode($panel['layout']), true) : null;
            $row['panel_overrides'] = $idTemplate > 0 && $panel['overrides'] !== null ? pSQL(M4pPanelLayout::encode($panel['overrides']), true) : null;
        }

        $stored = $id > 0 ? (string) $db->getValue(
            'SELECT `type` FROM `' . _DB_PREFIX_ . 'm4p_menu_item` WHERE `id_m4p_menu_item` = ' . $id,
        ) : '';
        if ($stored !== $type) {
            $row['source'] = pSQL(self::defaultSource($type, (bool) $entry['has_panel']));
            $row['source_limit'] = 0;
        }

        if ($id === 0) {
            $row += ['id_shop' => $idShop, 'id_parent' => 0, 'layout' => 'classic', 'id_template' => 0, 'date_add' => $row['date_upd']];
        }
        // Only a missing value is NULL: the null_values flag of Db would also turn an empty icon or badge into NULL.
        foreach ($row as $column => $value) {
            if ($value === null) {
                $row[$column] = ['type' => 'sql', 'value' => 'NULL'];
            }
        }

        if ($id > 0) {
            if (!$db->update('m4p_menu_item', $row, '`id_m4p_menu_item` = ' . $id . ' AND `id_shop` = ' . $idShop)) {
                throw new RuntimeException('Update of menu entry ' . $id . ' failed. ' . Db::getInstance()->getMsgError());
            }
        } else {
            if (!$db->insert('m4p_menu_item', $row)) {
                throw new RuntimeException('Insert of a menu entry failed. ' . Db::getInstance()->getMsgError());
            }
            $id = (int) $db->Insert_ID();
        }

        self::writeTexts($id, $entry['texts']);
        self::writeGroups($id, $entry['groups']);

        return $id;
    }

    /**
     * Writes the texts of every language; the 2.x column promo_kicker keeps its value.
     *
     * @param int $id
     * @param array<int, array<string, string>> $texts
     *
     * @return void
     */
    private static function writeTexts(int $id, array $texts): void
    {
        $values = [];
        foreach ($texts as $idLang => $lang) {
            $values[] = '(' . $id . ', ' . (int) $idLang
                . ', "' . pSQL($lang['label']) . '", "' . pSQL($lang['description']) . '"'
                . ', "' . pSQL(M4pRichText::url($lang['url'])) . '", "' . pSQL($lang['badge_text']) . '", "")';
        }
        if ($values === []) {
            return;
        }

        $written = Db::getInstance()->execute(
            'INSERT INTO `' . _DB_PREFIX_ . 'm4p_menu_item_lang`
                (`id_m4p_menu_item`, `id_lang`, `label`, `description`, `url`, `badge_text`, `promo_kicker`)
             VALUES ' . implode(', ', $values) . '
             ON DUPLICATE KEY UPDATE `label` = VALUES(`label`), `description` = VALUES(`description`),
                `url` = VALUES(`url`), `badge_text` = VALUES(`badge_text`)',
        );
        if (!$written) {
            throw new RuntimeException('Texts of menu entry ' . $id . ' not written. ' . Db::getInstance()->getMsgError());
        }
    }

    /**
     * @param int $id
     * @param int[] $groups an empty list means every group
     *
     * @return void
     */
    private static function writeGroups(int $id, array $groups): void
    {
        $db = Db::getInstance();
        $db->delete('m4p_menu_item_group', '`id_m4p_menu_item` = ' . $id);

        $rows = [];
        foreach ($groups as $idGroup) {
            $rows[] = ['id_m4p_menu_item' => $id, 'id_group' => (int) $idGroup];
        }
        if ($rows !== [] && !$db->insert('m4p_menu_item_group', $rows)) {
            throw new RuntimeException('Groups of menu entry ' . $id . ' not written. ' . Db::getInstance()->getMsgError());
        }
    }

    /**
     * Deletes entries with the entries below them, their texts, groups and zones.
     *
     * @param int[] $ids
     *
     * @return void
     */
    private static function deleteBranches(array $ids): void
    {
        $all = [];
        $level = array_values(array_map('intval', $ids));
        while ($level !== []) {
            $all = array_merge($all, $level);
            $rows = Db::getInstance()->executeS(
                'SELECT `id_m4p_menu_item` FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
                 WHERE `id_parent` IN (' . implode(',', $level) . ')',
            );
            $level = array_values(array_diff(array_map('intval', array_column(is_array($rows) ? $rows : [], 'id_m4p_menu_item')), $all));
        }
        if ($all === []) {
            return;
        }

        $in = implode(',', $all);
        $p = _DB_PREFIX_;
        $queries = [
            'DELETE zl FROM `' . $p . 'm4p_menu_zone_lang` zl JOIN `' . $p . 'm4p_menu_zone` z ON z.`id_m4p_menu_zone` = zl.`id_m4p_menu_zone` WHERE z.`id_m4p_menu_item` IN (' . $in . ')',
            'DELETE FROM `' . $p . 'm4p_menu_zone` WHERE `id_m4p_menu_item` IN (' . $in . ')',
            'DELETE FROM `' . $p . 'm4p_menu_item_group` WHERE `id_m4p_menu_item` IN (' . $in . ')',
            'DELETE FROM `' . $p . 'm4p_menu_item_lang` WHERE `id_m4p_menu_item` IN (' . $in . ')',
            'DELETE FROM `' . $p . 'm4p_menu_item` WHERE `id_m4p_menu_item` IN (' . $in . ')',
        ];
        foreach ($queries as $query) {
            if (!Db::getInstance()->execute($query)) {
                throw new RuntimeException('Removal of menu entries ' . $in . ' failed. ' . Db::getInstance()->getMsgError());
            }
        }
    }

    /**
     * Where the entries below a new or retyped entry come from: the catalogue for a category or a CMS category with a panel.
     *
     * @param string $type
     * @param bool $hasPanel
     *
     * @return string
     */
    private static function defaultSource(string $type, bool $hasPanel): string
    {
        $fromCatalogue = in_array($type, [M4pMenuItem::TYPE_CATEGORY, M4pMenuItem::TYPE_CMS_CATEGORY], true);

        return $hasPanel && $fromCatalogue ? M4pMenuItem::SOURCE_CHILDREN : M4pMenuItem::SOURCE_MANUAL;
    }

    /**
     * @param int $idShop
     *
     * @return int[]
     */
    private static function barIds(int $idShop): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_m4p_menu_item` FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
             WHERE `id_shop` = ' . $idShop . ' AND `id_parent` = 0',
        );

        return array_map('intval', array_column(is_array($rows) ? $rows : [], 'id_m4p_menu_item'));
    }

    /**
     * @param int[] $ids
     *
     * @return array<int, array<int, array<string, string>>>
     */
    private static function textsOf(array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $out[$id] = self::emptyTexts();
        }
        if ($ids === []) {
            return $out;
        }

        $rows = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'm4p_menu_item_lang`
             WHERE `id_m4p_menu_item` IN (' . implode(',', $ids) . ')',
        );
        foreach (is_array($rows) ? $rows : [] as $row) {
            $id = (int) $row['id_m4p_menu_item'];
            $idLang = (int) $row['id_lang'];
            if (!isset($out[$id][$idLang])) {
                continue;
            }
            foreach (array_keys(self::TEXT_LIMITS) as $field) {
                $out[$id][$idLang][$field] = (string) $row[$field];
            }
        }

        return $out;
    }

    /**
     * @param int[] $ids
     *
     * @return array<int, int[]>
     */
    private static function groupsOf(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = Db::getInstance()->executeS(
            'SELECT `id_m4p_menu_item`, `id_group` FROM `' . _DB_PREFIX_ . 'm4p_menu_item_group`
             WHERE `id_m4p_menu_item` IN (' . implode(',', $ids) . ') ORDER BY `id_group`',
        );
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[(int) $row['id_m4p_menu_item']][] = (int) $row['id_group'];
        }

        return $out;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<string, array<int, array{name: string, active: bool}>>
     */
    private static function objectNames(array $rows, int $idShop, int $idLang): array
    {
        $byType = [];
        foreach ($rows as $row) {
            $byType[(string) $row['type']][] = (int) $row['id_object'];
        }

        $out = [];
        foreach ($byType as $type => $ids) {
            $out[$type] = M4pMenuObjects::names($type, $ids, $idShop, $idLang);
        }

        return $out;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private static function emptyTexts(): array
    {
        $out = [];
        foreach (self::langIds() as $idLang) {
            $out[$idLang] = array_fill_keys(array_keys(self::TEXT_LIMITS), '');
        }

        return $out;
    }

    /**
     * @return int[]
     */
    private static function langIds(): array
    {
        return array_map('intval', array_column(Language::getLanguages(false), 'id_lang'));
    }

    /**
     * @param mixed $key
     * @param int $id
     * @param int $index
     *
     * @return string
     */
    private static function key($key, int $id, int $index): string
    {
        if (is_string($key) && preg_match('~^[a-z0-9_-]{1,32}$~i', $key)) {
            return $key;
        }

        return $id > 0 ? 'e' . $id : 'n' . $index;
    }

    /**
     * @param string $entry
     * @param string $field
     * @param string $code
     * @param int $lang 0 when the field is not per language
     * @param string $block uid of the panel block the error is in
     * @param string $template key of the template the error is in
     *
     * @return array{entry: string, field: string, lang: int, code: string, block: string, template: string}
     */
    private static function error(string $entry, string $field, string $code, int $lang = 0, string $block = '', string $template = ''): array
    {
        return ['entry' => $entry, 'field' => $field, 'lang' => $lang, 'code' => $code, 'block' => $block, 'template' => $template];
    }
}
