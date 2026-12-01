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
require_once __DIR__ . '/M4pMegaMenuIcons.php';
require_once __DIR__ . '/M4pMenuRender.php';

/**
 * Every change the menu editor makes, with the rules that keep the tree usable:
 * three levels at most, a panel only on the menu bar, and an item pointing at an
 * object that exists.
 */
class M4pMenuTree
{
    /**
     * Reasons a change can be refused. The editor turns them into text, so the
     * wording lives in the module's translations and not in this class.
     */
    public const ERROR_FOREIGN_SHOP = 'foreign_shop';
    public const ERROR_FOREIGN_PARENT = 'foreign_parent';
    public const ERROR_UNKNOWN_TYPE = 'unknown_type';
    public const ERROR_MISSING_OBJECT = 'missing_object';
    public const ERROR_LABEL_REQUIRED = 'label_required';
    public const ERROR_URL_REQUIRED = 'url_required';
    public const ERROR_PANEL_DEPTH = 'panel_depth';
    public const ERROR_TOO_DEEP = 'too_deep';
    public const ERROR_CYCLE = 'cycle';
    public const ERROR_PROMO_EMPTY = 'promo_empty';
    public const ERROR_NOT_SAVED = 'not_saved';

    /** Menu bar, column, link. */
    public const MAX_DEPTH = 3;

    public const LAYOUTS = ['classic', 'split', 'tabs'];

    public const BADGES = ['', 'new', 'free', 'custom'];

    /** Most product links a group of a panel may list. */
    public const MAX_GROUP_PRODUCTS = 12;

    /** Most links under the recommended product of a panel. */
    public const MAX_PANEL_LINKS = 6;

    /**
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array<string, mixed>>
     */
    public static function tree(int $idShop, int $idLang): array
    {
        return M4pMenuItem::treeForShop($idShop, $idLang);
    }

    /**
     * Creates or updates one item.
     *
     * @param int $idShop
     * @param array<string, mixed> $input
     * @param int $idItem 0 creates
     *
     * @return array{ok: bool, id?: int, errors?: string[]}
     */
    public static function save(int $idShop, array $input, int $idItem = 0): array
    {
        $item = $idItem > 0 ? new M4pMenuItem($idItem) : new M4pMenuItem();
        if ($idItem > 0 && ((int) $item->id === 0 || (int) $item->id_shop !== $idShop)) {
            return ['ok' => false, 'errors' => [self::ERROR_FOREIGN_SHOP]];
        }

        $type = (string) ($input['type'] ?? '');
        if (!M4pMenuItem::isValidType($type)) {
            return ['ok' => false, 'errors' => [self::ERROR_UNKNOWN_TYPE]];
        }

        $idParent = (int) ($input['id_parent'] ?? 0);
        $errors = self::checkParent($idShop, $idParent, $idItem);

        $depth = $idParent === 0 ? 1 : self::depthOf($idParent) + 1;
        $hasPanel = !empty($input['has_panel']);
        if ($hasPanel && $depth > 1) {
            $errors[] = self::ERROR_PANEL_DEPTH;
        }

        $idObject = (int) ($input['id_object'] ?? 0);
        if (in_array($type, M4pMenuItem::objectTypes(), true) && !self::objectExists($type, $idObject)) {
            $errors[] = self::ERROR_MISSING_OBJECT;
        }

        $languages = array_map('intval', array_column(Language::getLanguages(false), 'id_lang'));
        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

        $labels = self::texts($input, 'label', $languages, 128);
        $urls = self::urls($input, $languages);

        if ($type === M4pMenuItem::TYPE_LABEL && trim($labels[$idLangDefault] ?? '') === '') {
            $errors[] = self::ERROR_LABEL_REQUIRED;
        }

        if ($type === M4pMenuItem::TYPE_LINK) {
            if (trim($labels[$idLangDefault] ?? '') === '') {
                $errors[] = self::ERROR_LABEL_REQUIRED;
            }
            if (trim($urls[$idLangDefault] ?? '') === '') {
                $errors[] = self::ERROR_URL_REQUIRED;
            }
        }

        $source = (string) ($input['source'] ?? M4pMenuItem::SOURCE_MANUAL);
        if (!in_array($source, M4pMenuItem::sources(), true)) {
            $source = M4pMenuItem::SOURCE_MANUAL;
        }

        if (
            $source === M4pMenuItem::SOURCE_CHILDREN
            && !in_array($type, [M4pMenuItem::TYPE_CATEGORY, M4pMenuItem::TYPE_CMS_CATEGORY], true)
        ) {
            $source = M4pMenuItem::SOURCE_MANUAL;
        }

        if ($source === M4pMenuItem::SOURCE_PRODUCTS && $type !== M4pMenuItem::TYPE_CATEGORY) {
            $source = M4pMenuItem::SOURCE_MANUAL;
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $item->id_shop = $idShop;
        $item->id_parent = $idParent;
        $item->type = $type;
        $item->id_object = $idObject;
        $item->source = $source;
        $item->source_limit = max(0, (int) ($input['source_limit'] ?? 0));
        $item->has_panel = $hasPanel;
        $layout = (string) ($input['layout'] ?? '');
        $icon = (string) ($input['icon'] ?? '');
        $badge = (string) ($input['badge_type'] ?? '');

        $item->layout = in_array($layout, self::LAYOUTS, true) ? $layout : 'classic';
        $item->icon = M4pMegaMenuIcons::exists($icon) ? $icon : '';
        $item->badge_type = in_array($badge, self::BADGES, true) ? $badge : '';
        $item->target_blank = !empty($input['target_blank']);
        $item->nofollow = !empty($input['nofollow']);
        $item->devices = self::devices($input);
        $item->active = !isset($input['active']) || (bool) $input['active'];
        $item->date_from = self::date($input['date_from'] ?? null);
        $item->date_to = self::date($input['date_to'] ?? null);
        $item->label = $labels;
        $item->description = self::texts($input, 'description', $languages, 255);
        $item->url = $urls;
        $item->badge_text = self::texts($input, 'badge_text', $languages, 60);
        $item->promo_kicker = self::texts($input, 'promo_kicker', $languages, 128);
        $item->group_products = min(self::MAX_GROUP_PRODUCTS, max(0, (int) ($input['group_products'] ?? 4)));
        $item->show_count = !isset($input['show_count']) || (bool) $input['show_count'];
        $item->promo_product = !isset($input['promo_product']) || (bool) $input['promo_product'];
        $idProductPromo = (int) ($input['id_product_promo'] ?? 0);
        $item->id_product_promo = $idProductPromo > 0 && self::objectExists(M4pMenuItem::TYPE_PRODUCT, $idProductPromo)
            ? $idProductPromo
            : 0;
        $item->date_upd = date('Y-m-d H:i:s');

        if ($idItem === 0) {
            $item->position = M4pMenuItem::nextPosition($idShop, $idParent);
            $item->date_add = $item->date_upd;
            $saved = (bool) $item->add();
        } else {
            $saved = (bool) $item->update();
        }

        if (!$saved) {
            return ['ok' => false, 'errors' => [self::ERROR_NOT_SAVED]];
        }

        $item->setGroups(array_map('intval', (array) ($input['groups'] ?? [])));
        M4pMenuRender::flush($idShop);

        return ['ok' => true, 'id' => (int) $item->id];
    }

    /**
     * @param int $idShop
     * @param int $idItem
     *
     * @return array{ok: bool, errors?: string[]}
     */
    public static function remove(int $idShop, int $idItem): array
    {
        $item = new M4pMenuItem($idItem);
        if ((int) $item->id === 0 || (int) $item->id_shop !== $idShop) {
            return ['ok' => false, 'errors' => [self::ERROR_FOREIGN_SHOP]];
        }

        $deleted = $item->delete();
        M4pMenuRender::flush($idShop);

        return ['ok' => $deleted];
    }

    /**
     * Writes a whole level order in one go, the way the editor sends it after a drag.
     *
     * @param int $idShop
     * @param array<int, array<string, mixed>> $order each row with id, id_parent and position
     *
     * @return array{ok: bool, errors?: string[]}
     */
    public static function reorder(int $idShop, array $order): array
    {
        $rows = [];
        foreach ($order as $row) {
            $id = (int) ($row['id'] ?? 0);
            $idParent = (int) ($row['id_parent'] ?? 0);
            if ($id === 0) {
                continue;
            }

            $item = new M4pMenuItem($id);
            if ((int) $item->id === 0 || (int) $item->id_shop !== $idShop) {
                return ['ok' => false, 'errors' => [self::ERROR_FOREIGN_SHOP]];
            }

            $errors = self::checkParent($idShop, $idParent, $id);
            if ($errors !== []) {
                return ['ok' => false, 'errors' => $errors];
            }

            if ($idParent !== 0 && self::depthOf($idParent) + self::subtreeDepth($id) > self::MAX_DEPTH) {
                return ['ok' => false, 'errors' => [self::ERROR_TOO_DEEP]];
            }

            if ($idParent !== 0 && $item->has_panel) {
                return ['ok' => false, 'errors' => [self::ERROR_PANEL_DEPTH]];
            }

            $rows[] = ['id' => $id, 'id_parent' => $idParent, 'position' => max(0, (int) ($row['position'] ?? 0))];
        }

        foreach ($rows as $row) {
            $written = Db::getInstance()->update(
                'm4p_menu_item',
                [
                    'id_parent' => $row['id_parent'],
                    'position' => $row['position'],
                    'date_upd' => date('Y-m-d H:i:s'),
                ],
                'id_m4p_menu_item = ' . $row['id'] . ' AND id_shop = ' . $idShop,
            );

            if (!$written) {
                return ['ok' => false, 'errors' => [self::ERROR_NOT_SAVED]];
            }
        }

        M4pMenuRender::flush($idShop);

        return ['ok' => true];
    }

    /**
     * The promo block of a panel: one per panel, the way the configuration this
     * module replaces held one banner per category.
     *
     * @param int $idItem
     *
     * @return M4pMenuZone|null
     */
    public static function promoOf(int $idItem): ?M4pMenuZone
    {
        foreach (M4pMenuZone::forItem($idItem) as $zone) {
            if ($zone->kind === M4pMenuZone::KIND_PROMO) {
                return $zone;
            }
        }

        return null;
    }

    /**
     * Writes the promo block of a panel, or removes it when switched off.
     *
     * @param int $idShop
     * @param int $idItem
     * @param array<string, mixed> $input
     *
     * @return array{ok: bool, errors?: string[]}
     */
    public static function savePromo(int $idShop, int $idItem, array $input): array
    {
        $item = new M4pMenuItem($idItem);
        if ((int) $item->id === 0 || (int) $item->id_shop !== $idShop) {
            return ['ok' => false, 'errors' => [self::ERROR_FOREIGN_SHOP]];
        }

        $zone = self::promoOf($idItem);

        // An entry that stopped opening a panel loses its promo block with it,
        // which is also what happens when the panel is switched off in the form.
        if (empty($input['enabled']) || !$item->has_panel) {
            if ($zone !== null) {
                $zone->delete();
                M4pMenuRender::flush($idShop);
            }

            return ['ok' => true];
        }

        $languages = array_map('intval', array_column(Language::getLanguages(false), 'id_lang'));
        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

        $titles = self::texts($input, 'title', $languages, 128);
        $descriptions = self::texts($input, 'description', $languages, 400);

        if (trim($titles[$idLangDefault] ?? '') === '' && trim($descriptions[$idLangDefault] ?? '') === '') {
            return ['ok' => false, 'errors' => [self::ERROR_PROMO_EMPTY]];
        }

        if ($zone === null) {
            $zone = new M4pMenuZone();
            $zone->id_m4p_menu_item = $idItem;
            $zone->kind = M4pMenuZone::KIND_PROMO;
            $zone->position = 0;
        }

        $zone->title = $titles;
        $zone->description = $descriptions;
        $zone->cta = self::texts($input, 'cta', $languages, 60);
        $zone->url = self::urls($input, $languages);
        $zone->image = Tools::substr(M4pMenuItem::sanitizeUrl((string) ($input['image'] ?? '')), 0, 255);
        $zone->date_from = self::date($input['date_from'] ?? null);
        $zone->date_to = self::date($input['date_to'] ?? null);
        $zone->active = !isset($input['active']) || (bool) $input['active'];

        $saved = (int) $zone->id === 0 ? $zone->add() : $zone->update();
        M4pMenuRender::flush($idShop);

        return $saved ? ['ok' => true] : ['ok' => false, 'errors' => [self::ERROR_NOT_SAVED]];
    }

    /**
     * The links under the recommended product of a panel, in their order.
     *
     * @param int $idItem
     *
     * @return M4pMenuZone[]
     */
    public static function linksOf(int $idItem): array
    {
        return array_values(array_filter(M4pMenuZone::forItem($idItem), function (M4pMenuZone $zone) {
            return $zone->kind === M4pMenuZone::KIND_LINKS;
        }));
    }

    /**
     * Replaces the links under the recommended product of a panel. A row with
     * no label and no address in the default language is dropped.
     *
     * @param int $idShop
     * @param int $idItem
     * @param array<int, array<string, mixed>> $links each with label[id_lang], url[id_lang] and icon
     *
     * @return array{ok: bool, errors?: string[]}
     */
    public static function saveLinks(int $idShop, int $idItem, array $links): array
    {
        $item = new M4pMenuItem($idItem);
        if ((int) $item->id === 0 || (int) $item->id_shop !== $idShop) {
            return ['ok' => false, 'errors' => [self::ERROR_FOREIGN_SHOP]];
        }

        $languages = array_map('intval', array_column(Language::getLanguages(false), 'id_lang'));
        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

        $rows = [];
        foreach ($item->has_panel ? array_slice($links, 0, self::MAX_PANEL_LINKS) : [] as $link) {
            $labels = self::texts(['label' => $link['label'] ?? []], 'label', $languages, 128);
            $urls = self::urls(['url' => $link['url'] ?? []], $languages);
            if (trim($labels[$idLangDefault] ?? '') === '' && trim($urls[$idLangDefault] ?? '') === '') {
                continue;
            }
            if (trim($labels[$idLangDefault] ?? '') === '') {
                return ['ok' => false, 'errors' => [self::ERROR_LABEL_REQUIRED]];
            }
            if (trim($urls[$idLangDefault] ?? '') === '') {
                return ['ok' => false, 'errors' => [self::ERROR_URL_REQUIRED]];
            }
            $icon = (string) ($link['icon'] ?? '');
            $rows[] = ['title' => $labels, 'url' => $urls, 'icon' => M4pMegaMenuIcons::exists($icon) ? $icon : ''];
        }

        foreach (self::linksOf($idItem) as $zone) {
            $zone->delete();
        }

        foreach ($rows as $position => $row) {
            $zone = new M4pMenuZone();
            $zone->id_m4p_menu_item = $idItem;
            $zone->kind = M4pMenuZone::KIND_LINKS;
            $zone->position = $position;
            $zone->title = $row['title'];
            $zone->url = $row['url'];
            $zone->icon = $row['icon'];
            $zone->description = array_fill_keys($languages, '');
            $zone->cta = array_fill_keys($languages, '');
            $zone->active = true;
            if (!$zone->add()) {
                return ['ok' => false, 'errors' => [self::ERROR_NOT_SAVED]];
            }
        }

        M4pMenuRender::flush($idShop);

        return ['ok' => true];
    }

    /**
     * Products whose name or reference holds the phrase, for the product picker of the editor.
     *
     * @param string $phrase
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array{id: int, name: string, reference: string}>
     */
    public static function searchProducts(string $phrase, int $idShop, int $idLang): array
    {
        $phrase = trim($phrase);
        if (Tools::strlen($phrase) < 2) {
            return [];
        }

        $like = '%' . pSQL(addcslashes($phrase, '%_')) . '%';
        $rows = Db::getInstance()->executeS(
            'SELECT p.`id_product` AS id, pl.`name`, p.`reference`
             FROM `' . _DB_PREFIX_ . 'product` p
             JOIN `' . _DB_PREFIX_ . 'product_shop` ps ON ps.`id_product` = p.`id_product` AND ps.`id_shop` = ' . (int) $idShop . '
             JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . (int) $idLang . '
                AND pl.`id_shop` = ' . (int) $idShop . '
             WHERE pl.`name` LIKE "' . $like . '" OR p.`reference` LIKE "' . $like . '"'
             . (ctype_digit($phrase) ? ' OR p.`id_product` = ' . (int) $phrase : '') . '
             ORDER BY pl.`name` LIMIT 20',
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[] = ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'reference' => (string) $row['reference']];
        }

        return $out;
    }

    /**
     * What an item of each object type can point at, for the pickers in the editor.
     *
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<string, array<int, array{id: int, name: string}>>
     */
    public static function choices(int $idShop, int $idLang): array
    {
        return [
            M4pMenuItem::TYPE_CATEGORY => self::categoryChoices($idShop, $idLang),
            M4pMenuItem::TYPE_CMS => self::rowsToChoices(
                'SELECT c.`id_cms` AS id, cl.`meta_title` AS name
                 FROM `' . _DB_PREFIX_ . 'cms` c
                 JOIN `' . _DB_PREFIX_ . 'cms_lang` cl
                   ON cl.`id_cms` = c.`id_cms` AND cl.`id_lang` = ' . (int) $idLang . '
                      AND cl.`id_shop` = ' . (int) $idShop . '
                 ORDER BY cl.`meta_title`',
            ),
            M4pMenuItem::TYPE_CMS_CATEGORY => self::rowsToChoices(
                'SELECT c.`id_cms_category` AS id, cl.`name` AS name
                 FROM `' . _DB_PREFIX_ . 'cms_category` c
                 JOIN `' . _DB_PREFIX_ . 'cms_category_lang` cl
                   ON cl.`id_cms_category` = c.`id_cms_category` AND cl.`id_lang` = ' . (int) $idLang . '
                      AND cl.`id_shop` = ' . (int) $idShop . '
                 WHERE c.`id_cms_category` > 1 ORDER BY cl.`name`',
            ),
            M4pMenuItem::TYPE_MANUFACTURER => self::rowsToChoices(
                'SELECT `id_manufacturer` AS id, `name` FROM `' . _DB_PREFIX_ . 'manufacturer` ORDER BY `name`',
            ),
            M4pMenuItem::TYPE_SUPPLIER => self::rowsToChoices(
                'SELECT `id_supplier` AS id, `name` FROM `' . _DB_PREFIX_ . 'supplier` ORDER BY `name`',
            ),
        ];
    }

    /**
     * The name an item shows in the editor when it points at an object.
     *
     * @param string $type
     * @param int $idObject
     * @param int $idLang
     *
     * @return string
     */
    public static function objectName(string $type, int $idObject, int $idLang): string
    {
        if ($idObject <= 0) {
            return '';
        }

        switch ($type) {
            case M4pMenuItem::TYPE_CATEGORY:
                $object = new Category($idObject, $idLang);

                return Validate::isLoadedObject($object) ? (string) $object->name : '';
            case M4pMenuItem::TYPE_CMS:
                $object = new CMS($idObject, $idLang);

                return Validate::isLoadedObject($object) ? (string) $object->meta_title : '';
            case M4pMenuItem::TYPE_CMS_CATEGORY:
                $object = new CMSCategory($idObject, $idLang);

                return Validate::isLoadedObject($object) ? (string) $object->name : '';
            case M4pMenuItem::TYPE_PRODUCT:
                $object = new Product($idObject, false, $idLang);

                return Validate::isLoadedObject($object) ? (string) $object->name : '';
            case M4pMenuItem::TYPE_MANUFACTURER:
                $object = new Manufacturer($idObject);

                return Validate::isLoadedObject($object) ? (string) $object->name : '';
            case M4pMenuItem::TYPE_SUPPLIER:
                $object = new Supplier($idObject);

                return Validate::isLoadedObject($object) ? (string) $object->name : '';
            default:
                return '';
        }
    }

    /**
     * The catalogue as one indented list, read in tree order from the nested set.
     *
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array{id: int, name: string}>
     */
    private static function categoryChoices(int $idShop, int $idLang): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_category` AS id, c.`level_depth`, cl.`name`
             FROM `' . _DB_PREFIX_ . 'category` c
             JOIN `' . _DB_PREFIX_ . 'category_lang` cl
               ON cl.`id_category` = c.`id_category` AND cl.`id_lang` = ' . (int) $idLang . '
                  AND cl.`id_shop` = ' . (int) $idShop . '
             JOIN `' . _DB_PREFIX_ . 'category_shop` cs
               ON cs.`id_category` = c.`id_category` AND cs.`id_shop` = ' . (int) $idShop . '
             WHERE c.`id_category` > 1
             ORDER BY c.`nleft`',
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $indent = str_repeat('· ', max(0, (int) $row['level_depth'] - 1));
            $out[] = ['id' => (int) $row['id'], 'name' => $indent . (string) $row['name']];
        }

        return $out;
    }

    /**
     * @param string $sql
     *
     * @return array<int, array{id: int, name: string}>
     */
    private static function rowsToChoices(string $sql): array
    {
        $rows = Db::getInstance()->executeS($sql);

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[] = ['id' => (int) $row['id'], 'name' => (string) $row['name']];
        }

        return $out;
    }

    /**
     * @param int $idItem
     *
     * @return int 1 for an item on the menu bar
     */
    public static function depthOf(int $idItem): int
    {
        $depth = 0;
        $id = $idItem;
        $seen = [];

        while ($id > 0 && !isset($seen[$id])) {
            $seen[$id] = true;
            ++$depth;
            $id = (int) Db::getInstance()->getValue(
                'SELECT `id_parent` FROM `' . _DB_PREFIX_ . 'm4p_menu_item`
                 WHERE `id_m4p_menu_item` = ' . (int) $id,
            );
        }

        return $depth;
    }

    /**
     * How many levels the branch below an item has, the item included.
     *
     * @param int $idItem
     *
     * @return int
     */
    public static function subtreeDepth(int $idItem): int
    {
        $children = M4pMenuItem::childrenOf($idItem);
        if ($children === []) {
            return 1;
        }

        $deepest = 0;
        foreach ($children as $idChild) {
            $deepest = max($deepest, self::subtreeDepth($idChild));
        }

        return $deepest + 1;
    }

    /**
     * @param int $idShop
     * @param int $idParent
     * @param int $idItem
     *
     * @return string[]
     */
    private static function checkParent(int $idShop, int $idParent, int $idItem): array
    {
        if ($idParent === 0) {
            return [];
        }

        $parent = new M4pMenuItem($idParent);
        if ((int) $parent->id === 0 || (int) $parent->id_shop !== $idShop) {
            return [self::ERROR_FOREIGN_PARENT];
        }

        if ($idItem > 0 && ($idParent === $idItem || self::isDescendant($idParent, $idItem))) {
            return [self::ERROR_CYCLE];
        }

        if (self::depthOf($idParent) + 1 > self::MAX_DEPTH) {
            return [self::ERROR_TOO_DEEP];
        }

        return [];
    }

    /**
     * @param int $idCandidate
     * @param int $idItem
     *
     * @return bool
     */
    private static function isDescendant(int $idCandidate, int $idItem): bool
    {
        foreach (M4pMenuItem::childrenOf($idItem) as $idChild) {
            if ($idChild === $idCandidate || self::isDescendant($idCandidate, $idChild)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $type
     * @param int $idObject
     *
     * @return bool
     */
    private static function objectExists(string $type, int $idObject): bool
    {
        if ($idObject <= 0) {
            return false;
        }

        $classes = [
            M4pMenuItem::TYPE_CATEGORY => 'Category',
            M4pMenuItem::TYPE_CMS => 'CMS',
            M4pMenuItem::TYPE_CMS_CATEGORY => 'CMSCategory',
            M4pMenuItem::TYPE_PRODUCT => 'Product',
            M4pMenuItem::TYPE_MANUFACTURER => 'Manufacturer',
            M4pMenuItem::TYPE_SUPPLIER => 'Supplier',
        ];

        if (!isset($classes[$type])) {
            return false;
        }

        $class = $classes[$type];
        $object = new $class($idObject);

        return Validate::isLoadedObject($object);
    }

    /**
     * @param array<string, mixed> $input
     * @param string $field
     * @param int[] $languages
     * @param int $size
     *
     * @return array<int, string>
     */
    private static function texts(array $input, string $field, array $languages, int $size): array
    {
        $values = (array) ($input[$field] ?? []);
        $out = [];
        foreach ($languages as $idLang) {
            $out[$idLang] = Tools::substr(trim((string) ($values[$idLang] ?? '')), 0, $size);
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $input
     * @param int[] $languages
     *
     * @return array<int, string>
     */
    private static function urls(array $input, array $languages): array
    {
        $values = (array) ($input['url'] ?? []);
        $out = [];
        foreach ($languages as $idLang) {
            $out[$idLang] = Tools::substr(
                M4pMenuItem::sanitizeUrl((string) ($values[$idLang] ?? '')),
                0,
                500,
            );
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return int
     */
    private static function devices(array $input): int
    {
        $devices = (int) ($input['devices'] ?? 3);

        return $devices >= 1 && $devices <= 3 ? $devices : 3;
    }

    /**
     * @param mixed $value
     *
     * @return string|null
     */
    private static function date($value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' && Validate::isDate($value) ? $value : null;
    }
}
