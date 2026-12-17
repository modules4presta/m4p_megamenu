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
require_once __DIR__ . '/M4pMenuState.php';
require_once __DIR__ . '/M4pMenuTemplate.php';
require_once __DIR__ . '/M4pPanelLayout.php';
require_once __DIR__ . '/M4pMenuImages.php';

/**
 * One import of a menu file: the editor state built from it, what had to be left out and why.
 */
class M4pMenuTransferRun
{
    /** @var int */
    private $idShop;

    /** @var array<string, mixed> */
    private $doc;

    /** @var array<string, array<int, array{id: int, by: string, name: string}|null>> */
    private $resolved;

    /** @var callable */
    private $langIn;

    /** @var array<string, string> */
    private $starters;

    /** @var array<int, array<string, mixed>> */
    private $leftOut = [];

    /** @var array<int, array<string, mixed>> */
    private $errors = [];

    /** @var int */
    private $reused = 0;

    /** @var array<string, array{source: string, limit: int}> new entry key => source of the file */
    private $sources = [];

    /** @var int[] */
    private $langIds;

    /** @var string */
    private $iso;

    /**
     * @param int $idShop
     * @param array<string, mixed> $doc
     * @param array<string, array<int, array{id: int, by: string, name: string}|null>> $resolved
     * @param callable $langIn
     * @param array<string, string> $starters
     */
    public function __construct(int $idShop, array $doc, array $resolved, callable $langIn, array $starters)
    {
        $this->idShop = $idShop;
        $this->doc = $doc;
        $this->resolved = $resolved;
        $this->langIn = $langIn;
        $this->starters = $starters;
        $this->langIds = M4pMenuTemplate::langIds();
        $this->iso = (string) Language::getIsoById((int) Context::getContext()->language->id);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function leftOut(): array
    {
        return $this->leftOut;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function reusedTemplates(): int
    {
        return $this->reused;
    }

    /**
     * @param array<string, mixed> $state
     *
     * @return int
     */
    public function newEntries(array $state): int
    {
        return count(array_filter($state['entries'], function (array $entry): bool {
            return (int) $entry['id'] === 0;
        }));
    }

    /**
     * The editor state of the import: the current menu first when the file is added to it.
     *
     * @param bool $append
     *
     * @return array{entries: array<int, array<string, mixed>>, templates: array<int, array<string, mixed>>}
     */
    public function state(bool $append): array
    {
        $current = M4pMenuState::read($this->idShop, (int) Configuration::get('PS_LANG_DEFAULT'), $this->starters);
        $stored = M4pMenuTemplate::all($this->idShop);

        $templates = $append ? array_map(function (array $template): array {
            return ['id' => $template['id'], 'key' => $template['key'], 'name' => $template['name'], 'layout' => $template['layout']];
        }, $current['templates']) : [];
        $refs = $this->templates($stored, $templates, $append);

        $entries = $append ? $current['entries'] : [];
        $room = M4pMenuState::MAX_ENTRIES - count($entries);
        foreach ($this->doc['entries'] as $i => $raw) {
            $entry = $this->entry($raw, 'x' . $i, $refs);
            if ($entry === null) {
                continue;
            }
            if ($room <= 0) {
                $this->leave('entry', $this->entryName($raw), 'limit');
                continue;
            }
            --$room;
            $entries[] = $entry;
        }

        return ['entries' => $entries, 'templates' => $templates];
    }

    /**
     * Templates of the file added to $templates; returns file template id => template id or key of the state.
     *
     * @param array<int, array<string, mixed>> $stored templates of the shop by id
     * @param array<int, array<string, mixed>> $templates posted templates, changed in place
     * @param bool $append
     *
     * @return array<int, int|string>
     */
    private function templates(array $stored, array &$templates, bool $append): array
    {
        $refs = [];
        $taken = [];
        $names = array_map(function (array $template): string {
            return (string) $template['name'];
        }, $templates);

        foreach ($this->doc['templates'] as $i => $raw) {
            $fileId = (int) ($raw['id'] ?? 0);
            $code = is_string($raw['code'] ?? null) ? $raw['code'] : '';
            $name = is_string($raw['name'] ?? null) ? mb_substr(trim(strip_tags($raw['name'])), 0, M4pMenuState::TEMPLATE_NAME_MAX) : '';
            $label = $name !== '' ? $name : ($this->starters[$code] ?? $code);
            $layout = $this->layout($raw['layout'] ?? null, ['template' => $label]);

            $match = 0;
            foreach ($stored as $id => $template) {
                $same = ($code !== '' && $template['code'] === $code) || ($code === '' && $name !== '' && $template['name'] === $name);
                if ($same && !isset($taken[$id])) {
                    $match = $id;
                    break;
                }
            }

            if ($match > 0 && !$append) {
                $taken[$match] = true;
                $keepsStarter = $stored[$match]['code'] !== '' && $name === '';
                $templates[] = ['id' => $match, 'key' => 't' . $match, 'name' => $keepsStarter ? '' : $label, 'layout' => $layout];
                $refs[$fileId] = $match;
                continue;
            }
            if ($match > 0 && M4pPanelLayout::encode($stored[$match]['layout']) === M4pPanelLayout::encode($layout)) {
                $taken[$match] = true;
                ++$this->reused;
                $refs[$fileId] = $match;
                continue;
            }

            $unique = $label !== '' ? $label : 'Template';
            for ($n = 2; in_array($unique, $names, true); ++$n) {
                $unique = mb_substr($label, 0, M4pMenuState::TEMPLATE_NAME_MAX - 5) . ' (' . $n . ')';
            }
            $names[] = $unique;
            $templates[] = ['id' => 0, 'key' => 'f' . $i, 'name' => $unique, 'layout' => $layout];
            $refs[$fileId] = 'f' . $i;
        }

        return $refs;
    }

    /**
     * One entry of the file as the editor posts it, or null when it cannot be imported.
     *
     * @param array<string, mixed> $raw
     * @param string $key
     * @param array<int, int|string> $templateRefs
     *
     * @return array<string, mixed>|null
     */
    private function entry(array $raw, string $key, array $templateRefs): ?array
    {
        $name = $this->entryName($raw);
        $type = is_string($raw['type'] ?? null) ? $raw['type'] : '';
        $idObject = (int) ($raw['id_object'] ?? 0);
        if (M4pMenuObjects::isObjectType($type)) {
            $found = $this->resolved[$type][$idObject] ?? null;
            if ($found === null) {
                $this->leave('entry', $name, 'missing', ['kind' => $type, 'id' => $idObject, 'name' => M4pMenuTransfer::fileName($this->doc, $type, $idObject, $this->iso)]);

                return null;
            }
            $idObject = $found['id'];
        }

        $groups = $this->groups($raw['groups'] ?? null);
        if ($groups === null) {
            $this->leave('entry', $name, 'group');

            return null;
        }

        $texts = [];
        $posted = is_array($raw['texts'] ?? null) ? $raw['texts'] : [];
        foreach (array_keys(M4pMenuState::TEXT_LIMITS) as $field) {
            $perIso = [];
            foreach ($posted as $iso => $values) {
                $perIso[$iso] = is_array($values) ? ($values[$field] ?? '') : '';
            }
            foreach (($this->langIn)($perIso) as $idLang => $value) {
                $texts[$idLang][$field] = $value;
            }
        }

        $panel = is_array($raw['panel'] ?? null) ? $raw['panel'] : [];
        $where = ['entry' => $name];
        $template = $panel['template'] ?? null;
        $out = ['id_template' => 0, 'layout' => null, 'overrides' => null];
        if ($template !== null) {
            $ref = $templateRefs[(int) $template] ?? null;
            if ($ref === null) {
                $this->leave('panel', $name, 'template');
            } else {
                $out['id_template'] = $ref;
                $overrides = [];
                foreach (is_array($panel['overrides'] ?? null) ? $panel['overrides'] : [] as $uid => $block) {
                    $clean = is_array($block) ? $this->block($block + ['uid' => (string) $uid], $where) : null;
                    if ($clean !== null) {
                        $overrides[(string) $uid] = $clean;
                    }
                }
                $out['overrides'] = $overrides === [] ? null : $overrides;
            }
        } elseif (is_array($panel['layout'] ?? null)) {
            $out['layout'] = $this->layout($panel['layout'], $where);
        }

        $source = is_string($raw['source'] ?? null) ? $raw['source'] : '';
        if (in_array($source, M4pMenuItem::sources(), true)) {
            $this->sources[$key] = ['source' => $source, 'limit' => max(0, min(1000, (int) ($raw['source_limit'] ?? 0)))];
        }

        return [
            'id' => 0,
            'key' => $key,
            'type' => $type,
            'id_object' => $idObject,
            'texts' => $texts,
            'icon' => is_string($raw['icon'] ?? null) ? $raw['icon'] : '',
            'badge_type' => is_string($raw['badge_type'] ?? null) ? $raw['badge_type'] : '',
            'has_panel' => !empty($raw['has_panel']),
            'active' => !empty($raw['active']),
            'devices' => (int) ($raw['devices'] ?? 3),
            'date_from' => is_string($raw['date_from'] ?? null) ? $raw['date_from'] : '',
            'date_to' => is_string($raw['date_to'] ?? null) ? $raw['date_to'] : '',
            'target_blank' => !empty($raw['target_blank']),
            'nofollow' => !empty($raw['nofollow']),
            'groups' => $groups,
            'panel' => $out,
            'name' => $name,
        ];
    }

    /**
     * Customer groups of this shop for the groups of the file; null when the list named groups and none of them
     * is found, as an empty list would show the element to every group.
     *
     * @param mixed $groups
     *
     * @return int[]|null
     */
    private function groups($groups): ?array
    {
        $listed = array_values(array_filter(array_map('intval', is_array($groups) ? $groups : [])));
        $out = [];
        foreach ($listed as $idGroup) {
            $found = $this->resolved['group'][$idGroup] ?? null;
            if ($found !== null) {
                $out[] = $found['id'];
            }
        }
        if ($listed !== [] && $out === []) {
            return null;
        }

        return array_values(array_unique($out));
    }

    /**
     * A layout of the file with texts in the shop's languages and shop objects of this shop.
     *
     * @param mixed $layout
     * @param array<string, string> $where
     *
     * @return array{rows: array<int, array<string, mixed>>}
     */
    private function layout($layout, array $where): array
    {
        $layout = M4pPanelLayout::mapBlocks(M4pMenuTransfer::mapLayout($layout, $this->langIn), function (array $block) use ($where): ?array {
            return $this->block($block, $where, false);
        });

        return M4pPanelLayout::normalize($layout, $this->langIds);
    }

    /**
     * A block with the objects of this shop, or null when it needs an object the shop does not have.
     *
     * @param array<string, mixed> $block
     * @param array<string, string> $where
     * @param bool $mapTexts false when the texts are already keyed by language id
     *
     * @return array<string, mixed>|null
     */
    private function block(array $block, array $where, bool $mapTexts = true): ?array
    {
        if ($mapTexts) {
            $block = M4pMenuTransfer::mapBlock($block, $this->langIn);
        }
        $type = (string) ($block['type'] ?? '');
        $s = is_array($block['settings'] ?? null) ? $block['settings'] : [];
        $leave = function (string $reason, array $object = []) use ($type, $where): void {
            $this->leave('block', $where['entry'] ?? $where['template'] ?? '', $reason, $object, $type, isset($where['template']));
        };

        if (in_array($type, ['category_tree', 'products', 'brands'], true) && is_numeric($s['category'] ?? null) && (int) $s['category'] > 0) {
            $found = $this->object('category', (int) $s['category']);
            $needed = $type === 'category_tree' || ($s['source'] ?? 'category') === 'category';
            if ($found === null && $needed) {
                $leave('missing', $this->missing('category', (int) $s['category']));

                return null;
            }
            $s['category'] = $found === null ? M4pPanelLayout::OF_ITEM : $found;
        }

        $lists = ['products' => 'product', 'brands' => 'manufacturer', 'downloads' => 'attachment'];
        if (isset($lists[$type]) && is_array($s['ids'] ?? null)) {
            $ids = [];
            foreach ($s['ids'] as $id) {
                $found = $this->object($lists[$type], (int) $id);
                if ($found === null) {
                    $this->leave('item', $where['entry'] ?? $where['template'] ?? '', 'missing', $this->missing($lists[$type], (int) $id), $type, isset($where['template']));
                } else {
                    $ids[] = $found;
                }
            }
            $needed = $type === 'downloads' || ($s['source'] ?? '') === 'chosen';
            if ($ids === [] && $s['ids'] !== [] && $needed) {
                $leave('empty');

                return null;
            }
            $s['ids'] = $ids;
        }

        if ($type === 'recommended' && (int) ($s['id_product'] ?? 0) > 0) {
            $found = $this->object('product', (int) $s['id_product']);
            if ($found === null && ($s['mode'] ?? '') === 'chosen') {
                $leave('missing', $this->missing('product', (int) $s['id_product']));

                return null;
            }
            $s['id_product'] = $found ?? 0;
        }

        if ($type === 'info_pages' && (int) ($s['id_cms_category'] ?? 0) > 0) {
            $found = $this->object('cms_category', (int) $s['id_cms_category']);
            if ($found === null) {
                $leave('missing', $this->missing('cms_category', (int) $s['id_cms_category']));

                return null;
            }
            $s['id_cms_category'] = $found;
        }

        if ($type === 'links' && is_array($s['items'] ?? null)) {
            $items = [];
            foreach ($s['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $groups = $this->groups($item['groups'] ?? null);
                if ($groups === null) {
                    $label = is_array($item['label'] ?? null) ? (string) (reset($item['label']) ?: '') : '';
                    $this->leave('link', $where['entry'] ?? $where['template'] ?? '', 'group', ['name' => $label], $type, isset($where['template']));
                    continue;
                }
                $item['groups'] = $groups;
                $items[] = $item;
            }
            if ($items === [] && $s['items'] !== []) {
                $leave('empty');

                return null;
            }
            $s['items'] = $items;
        }

        if ($type === 'banner' && is_string($s['image'] ?? null) && $s['image'] !== '') {
            $base = M4pMenuImages::baseOf($s['image']);
            $stored = $base !== '' ? (M4pMenuImages::stored()[$base] ?? null) : null;
            if ($base !== '' && $stored === null) {
                $this->leave('image', $where['entry'] ?? $where['template'] ?? '', 'image', ['name' => basename((string) parse_url($s['image'], PHP_URL_PATH))], $type, isset($where['template']));
                $s['image'] = '';
            } elseif ($stored !== null) {
                $ext = strtolower(pathinfo((string) parse_url($s['image'], PHP_URL_PATH), PATHINFO_EXTENSION));
                $s['image'] = __PS_BASE_URI__ . 'img/' . M4pMenuImages::DIR . '/' . $base . '.' . (in_array($ext, $stored['formats'], true) ? $ext : $stored['formats'][0]);
            }
        }

        $block['settings'] = $s;

        return $block;
    }

    private function object(string $kind, int $id): ?int
    {
        $found = $this->resolved[$kind][$id] ?? null;

        return $found === null ? null : $found['id'];
    }

    /**
     * @param string $kind
     * @param int $id
     *
     * @return array{kind: string, id: int, name: string}
     */
    private function missing(string $kind, int $id): array
    {
        return ['kind' => $kind, 'id' => $id, 'name' => M4pMenuTransfer::fileName($this->doc, $kind, $id, $this->iso)];
    }

    /**
     * Checks the state as the editor save does and leaves out what it refuses: a block with a refused value, an
     * entry with a refused field. Returns null when the refusal is not about something of the file.
     *
     * @param array<string, mixed> $state
     *
     * @return array<string, mixed>|null
     */
    public function checked(array $state): ?array
    {
        for ($pass = 0; $pass < 50; ++$pass) {
            $checked = M4pMenuState::validate($this->idShop, $state, $this->starters);
            if ($checked['errors'] === []) {
                return $state;
            }
            $error = $checked['errors'][0];
            if (!$this->dropRefused($state, $error)) {
                $this->errors = $checked['errors'];

                return null;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $state
     * @param array<string, mixed> $error
     *
     * @return bool false when the error is not about a new element
     */
    private function dropRefused(array &$state, array $error): bool
    {
        $code = (string) $error['code'];
        $template = (string) $error['template'];
        $entryKey = (string) $error['entry'];
        if ($error['block'] !== '' && $template !== '') {
            foreach ($state['templates'] as $t => $posted) {
                if ($posted['key'] === $template) {
                    $state['templates'][$t]['layout'] = $this->withoutBlock($posted['layout'], (string) $error['block']);
                    $this->leave('block', (string) $posted['name'], $code, [], '', true);

                    return true;
                }
            }
        }
        foreach ($state['entries'] as $e => $entry) {
            if ($entry['key'] !== $entryKey || (int) $entry['id'] !== 0) {
                continue;
            }
            if ($error['block'] !== '') {
                $panel = $entry['panel'];
                if ($panel['layout'] !== null) {
                    $state['entries'][$e]['panel']['layout'] = $this->withoutBlock($panel['layout'], (string) $error['block']);
                }
                if (is_array($panel['overrides'])) {
                    unset($state['entries'][$e]['panel']['overrides'][(string) $error['block']]);
                }
                $this->leave('block', (string) $entry['name'], $code);

                return true;
            }
            $this->leave('entry', (string) $entry['name'], $code);
            array_splice($state['entries'], $e, 1);

            return true;
        }

        return false;
    }

    /**
     * @param array{rows: array<int, array<string, mixed>>} $layout
     * @param string $uid
     *
     * @return array{rows: array<int, array<string, mixed>>}
     */
    private function withoutBlock(array $layout, string $uid): array
    {
        $out = M4pPanelLayout::mapBlocks($layout, function (array $block) use ($uid): ?array {
            return $block['uid'] !== $uid ? $block : null;
        });

        return ['rows' => $out['rows']];
    }

    /**
     * Keeps where the new entries take the entries below them from, as the file has it.
     *
     * @param array<string, int> $ids entry key => id
     *
     * @return void
     */
    public function writeSources(array $ids): void
    {
        foreach ($this->sources as $key => $source) {
            if (!isset($ids[$key])) {
                continue;
            }
            Db::getInstance()->update('m4p_menu_item', [
                'source' => pSQL($source['source']),
                'source_limit' => (int) $source['limit'],
            ], '`id_m4p_menu_item` = ' . (int) $ids[$key] . ' AND `id_shop` = ' . $this->idShop);
        }
    }

    /**
     * @param array<string, mixed> $raw
     *
     * @return string
     */
    private function entryName(array $raw): string
    {
        $texts = is_array($raw['texts'] ?? null) ? $raw['texts'] : [];
        $label = $texts[$this->iso]['label'] ?? '';
        foreach ($texts as $values) {
            if ($label === '' && is_array($values) && is_string($values['label'] ?? null)) {
                $label = $values['label'];
            }
        }
        if (is_string($label) && trim($label) !== '') {
            return trim($label);
        }
        $type = is_string($raw['type'] ?? null) ? $raw['type'] : '';
        $name = M4pMenuTransfer::fileName($this->doc, $type, (int) ($raw['id_object'] ?? 0), $this->iso);

        return $name !== '' ? $name : $type;
    }

    /**
     * @param string $what entry, panel, block, item, link, image
     * @param string $where name of the entry or template
     * @param string $reason missing, group, empty, image, template, limit or an error code of the editor save
     * @param array<string, mixed> $object
     * @param string $type block type
     * @param bool $inTemplate
     *
     * @return void
     */
    private function leave(string $what, string $where, string $reason, array $object = [], string $type = '', bool $inTemplate = false): void
    {
        $this->leftOut[] = ['what' => $what, 'where' => $where, 'in_template' => $inTemplate, 'reason' => $reason, 'type' => $type, 'object' => $object];
    }
}
