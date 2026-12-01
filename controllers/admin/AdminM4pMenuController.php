<?php

/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuTree.php';
require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuSchema.php';

class AdminM4pMenuController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->display = 'view';

        parent::__construct();
    }

    public function initContent(): void
    {
        parent::initContent();

        if (Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP) {
            $this->errors[] = $this->trans(
                'Pick a single shop in the multistore selector – the menu is configured per shop.',
                [],
                'Modules.M4pmegamenu.Admin',
            );

            return;
        }

        if (!M4pMenuSchema::isInstalled()) {
            $this->errors[] = $this->trans(
                'The menu tables are missing. Open the module configuration and add them there.',
                [],
                'Modules.M4pmegamenu.Admin',
            );

            return;
        }

        $idShop = (int) $this->context->shop->id;
        $idLang = (int) $this->context->language->id;

        $icons = [];
        foreach (M4pMegaMenuIcons::slugs() as $slug) {
            $icons[] = ['slug' => $slug, 'svg' => M4pMegaMenuIcons::svg($slug)];
        }

        Media::addJsDef([
            'm4pMenu' => [
                'tree' => $this->treePayload($idShop, $idLang),
                'types' => M4pMenuItem::types(),
                'objectTypes' => M4pMenuItem::objectTypes(),
                'layouts' => M4pMenuTree::LAYOUTS,
                'badges' => M4pMenuTree::BADGES,
                'choices' => M4pMenuTree::choices($idShop, $idLang),
                'languages' => $this->languagePayload(),
                'defaultLang' => (int) Configuration::get('PS_LANG_DEFAULT'),
                'groups' => $this->groupPayload($idLang),
                'icons' => $icons,
                'maxDepth' => M4pMenuTree::MAX_DEPTH,
                'token' => $this->token,
                'url' => $this->context->link->getAdminLink('AdminM4pMenu'),
            ],
        ]);

        $this->context->smarty->assign([
            'm4p_menu_url' => $this->context->link->getAdminLink('AdminM4pMenu'),
            'm4p_menu_items' => count(M4pMenuItem::rowsForShop($idShop, $idLang)),
        ]);

        $this->content .= $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . 'm4p_megamenu/views/templates/admin/menu.tpl',
        );

        $this->context->smarty->assign('content', $this->content);
    }

    public function setMedia($isNewTheme = false): void
    {
        parent::setMedia($isNewTheme);

        $this->addJqueryUI('ui.sortable');
        $this->addCSS(_MODULE_DIR_ . 'm4p_megamenu/views/css/admin.css');
        $this->addJS(_MODULE_DIR_ . 'm4p_megamenu/views/js/menu-editor.js');
    }

    public function ajaxProcessSaveItem(): void
    {
        if (!$this->access('edit')) {
            $this->respond(['ok' => false, 'errors' => [$this->errorText('no_edit_rights')]]);
        }

        $idShop = (int) $this->context->shop->id;
        $result = M4pMenuTree::save($idShop, $this->itemInput(), (int) Tools::getValue('id_item'));

        if (!empty($result['ok'])) {
            $promo = M4pMenuTree::savePromo($idShop, (int) $result['id'], $this->promoInput());
            if (empty($promo['ok'])) {
                $result = ['ok' => false, 'errors' => $promo['errors'] ?? []];
            }
        }

        if (!empty($result['ok']) && Tools::getValue('links_sent')) {
            $links = M4pMenuTree::saveLinks($idShop, (int) $result['id'], $this->linksInput());
            if (empty($links['ok'])) {
                $result = ['ok' => false, 'errors' => $links['errors'] ?? []];
            }
        }

        $this->respond($this->withTree($result));
    }

    public function ajaxProcessSearchProducts(): void
    {
        if (!$this->access('view')) {
            $this->respond(['ok' => false, 'products' => []]);
        }

        $this->respond([
            'ok' => true,
            'products' => M4pMenuTree::searchProducts(
                (string) Tools::getValue('q'),
                (int) $this->context->shop->id,
                (int) $this->context->language->id,
            ),
        ]);
    }

    public function ajaxProcessDeleteItem(): void
    {
        if (!$this->access('delete')) {
            $this->respond(['ok' => false, 'errors' => [$this->errorText('no_delete_rights')]]);
        }

        $result = M4pMenuTree::remove((int) $this->context->shop->id, (int) Tools::getValue('id_item'));
        $this->respond($this->withTree($result));
    }

    public function ajaxProcessReorder(): void
    {
        if (!$this->access('edit')) {
            $this->respond(['ok' => false, 'errors' => [$this->errorText('no_edit_rights')]]);
        }

        $order = json_decode((string) Tools::getValue('order'), true);
        $result = M4pMenuTree::reorder((int) $this->context->shop->id, is_array($order) ? $order : []);
        $this->respond($this->withTree($result));
    }

    /**
     * Turns the reason a change was refused into text for the editor.
     *
     * @param string $code
     *
     * @return string
     */
    private function errorText(string $code): string
    {
        $texts = [
            M4pMenuTree::ERROR_FOREIGN_SHOP => $this->trans(
                'That entry belongs to another shop.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            M4pMenuTree::ERROR_FOREIGN_PARENT => $this->trans(
                'The entry was put under something that is not in this menu.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            M4pMenuTree::ERROR_UNKNOWN_TYPE => $this->trans(
                'Unknown entry type.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            M4pMenuTree::ERROR_MISSING_OBJECT => $this->trans(
                'The entry points at something the catalogue no longer has.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            M4pMenuTree::ERROR_LABEL_REQUIRED => $this->trans(
                'This entry needs a label.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            M4pMenuTree::ERROR_URL_REQUIRED => $this->trans(
                'A link needs an address the shop can follow.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            M4pMenuTree::ERROR_PANEL_DEPTH => $this->trans(
                'A panel belongs to an entry on the menu bar.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            M4pMenuTree::ERROR_TOO_DEEP => $this->trans(
                'The menu holds three levels: bar, column, link.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            M4pMenuTree::ERROR_CYCLE => $this->trans(
                'An entry cannot be put inside itself.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            M4pMenuTree::ERROR_PROMO_EMPTY => $this->trans(
                'The promo block needs a heading or a line of text.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            M4pMenuTree::ERROR_NOT_SAVED => $this->trans(
                'The change could not be saved.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            'no_edit_rights' => $this->trans(
                'This account may not edit the menu.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            'no_delete_rights' => $this->trans(
                'This account may not delete menu entries.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
        ];

        return $texts[$code] ?? $code;
    }

    /**
     * @param array{ok: bool, id?: int, errors?: string[]} $result
     *
     * @return array{ok: bool, id?: int, errors?: string[]}
     */
    private function translateErrors(array $result): array
    {
        if (!empty($result['errors'])) {
            $result['errors'] = array_map([$this, 'errorText'], $result['errors']);
        }

        return $result;
    }

    /**
     * The fields of the item form, taken apart the way M4pMenuTree expects them.
     *
     * @return array<string, mixed>
     */
    private function itemInput(): array
    {
        $input = [
            'id_parent' => (int) Tools::getValue('id_parent'),
            'type' => (string) Tools::getValue('type'),
            'id_object' => (int) Tools::getValue('id_object'),
            'source' => (string) Tools::getValue('source'),
            'source_limit' => (int) Tools::getValue('source_limit'),
            'has_panel' => (int) Tools::getValue('has_panel'),
            'layout' => (string) Tools::getValue('layout'),
            'icon' => (string) Tools::getValue('icon'),
            'badge_type' => (string) Tools::getValue('badge_type'),
            'target_blank' => (int) Tools::getValue('target_blank'),
            'nofollow' => (int) Tools::getValue('nofollow'),
            'devices' => (int) Tools::getValue('devices'),
            'active' => (int) Tools::getValue('active'),
            'date_from' => (string) Tools::getValue('date_from'),
            'date_to' => (string) Tools::getValue('date_to'),
            'groups' => array_map('intval', (array) Tools::getValue('groups', [])),
            'group_products' => (int) Tools::getValue('group_products', 4),
            'show_count' => (int) Tools::getValue('show_count', 1),
            'promo_product' => (int) Tools::getValue('promo_product', 1),
            'id_product_promo' => (int) Tools::getValue('id_product_promo'),
        ];

        foreach (['label', 'description', 'url', 'badge_text', 'promo_kicker'] as $field) {
            $values = (array) Tools::getValue($field, []);
            $input[$field] = [];
            foreach (Language::getLanguages(false) as $language) {
                $idLang = (int) $language['id_lang'];
                $input[$field][$idLang] = (string) ($values[$idLang] ?? '');
            }
        }

        return $input;
    }

    /**
     * The links under the recommended product, as rows of label, address and icon.
     *
     * @return array<int, array<string, mixed>>
     */
    private function linksInput(): array
    {
        $links = json_decode((string) Tools::getValue('links'), true);
        if (!is_array($links)) {
            return [];
        }

        $out = [];
        foreach ($links as $link) {
            if (!is_array($link)) {
                continue;
            }
            $out[] = [
                'label' => array_map('strval', (array) ($link['label'] ?? [])),
                'url' => array_map('strval', (array) ($link['url'] ?? [])),
                'icon' => (string) ($link['icon'] ?? ''),
            ];
        }

        return $out;
    }

    /**
     * The promo fields of the item form.
     *
     * @return array<string, mixed>
     */
    private function promoInput(): array
    {
        $promo = (array) Tools::getValue('promo', []);

        $input = [
            'enabled' => !empty($promo['enabled']),
            'active' => !isset($promo['active']) || (bool) $promo['active'],
            'image' => (string) ($promo['image'] ?? ''),
            'date_from' => (string) ($promo['date_from'] ?? ''),
            'date_to' => (string) ($promo['date_to'] ?? ''),
        ];

        foreach (['title', 'description', 'cta', 'url'] as $field) {
            $values = (array) ($promo[$field] ?? []);
            $input[$field] = [];
            foreach (Language::getLanguages(false) as $language) {
                $idLang = (int) $language['id_lang'];
                $input[$field][$idLang] = (string) ($values[$idLang] ?? '');
            }
        }

        return $input;
    }

    /**
     * @param array{ok: bool, id?: int, errors?: string[]} $result
     *
     * @return array<string, mixed>
     */
    private function withTree(array $result): array
    {
        $result = $this->translateErrors($result);

        if (!empty($result['ok'])) {
            $result['tree'] = $this->treePayload(
                (int) $this->context->shop->id,
                (int) $this->context->language->id,
            );
        }

        return $result;
    }

    /**
     * The tree with the fields the editor shows, one entry per item.
     *
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<int, array<string, mixed>>
     */
    private function treePayload(int $idShop, int $idLang): array
    {
        $languages = array_map('intval', array_column(Language::getLanguages(false), 'id_lang'));
        $texts = $this->textsByItem($idShop, $languages);
        $groups = $this->groupsByItem($idShop);

        $rows = M4pMenuItem::rowsForShop($idShop, $idLang);
        $byParent = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_m4p_menu_item'];
            $byParent[(int) $row['id_parent']][] = [
                'id' => $id,
                'id_parent' => (int) $row['id_parent'],
                'position' => (int) $row['position'],
                'type' => (string) $row['type'],
                'id_object' => (int) $row['id_object'],
                'object_name' => M4pMenuTree::objectName((string) $row['type'], (int) $row['id_object'], $idLang),
                'source' => (string) $row['source'],
                'source_limit' => (int) $row['source_limit'],
                'has_panel' => (bool) $row['has_panel'],
                'layout' => (string) $row['layout'],
                'icon' => (string) $row['icon'],
                'icon_svg' => M4pMegaMenuIcons::svg((string) $row['icon']),
                'badge_type' => (string) $row['badge_type'],
                'target_blank' => (bool) $row['target_blank'],
                'nofollow' => (bool) $row['nofollow'],
                'devices' => (int) $row['devices'],
                'date_from' => $row['date_from'] === null ? '' : (string) $row['date_from'],
                'date_to' => $row['date_to'] === null ? '' : (string) $row['date_to'],
                'active' => (bool) $row['active'],
                'groups' => $groups[$id] ?? [],
                'texts' => $texts[$id] ?? [],
                'promo' => $this->promoPayload($id, $languages),
                'group_products' => (int) $row['group_products'],
                'show_count' => (bool) $row['show_count'],
                'promo_product' => (bool) $row['promo_product'],
                'id_product_promo' => (int) $row['id_product_promo'],
                'product_promo_name' => M4pMenuTree::objectName(
                    M4pMenuItem::TYPE_PRODUCT,
                    (int) $row['id_product_promo'],
                    $idLang,
                ),
                'links' => $this->linksPayload($id, $languages),
            ];
        }

        return $this->nest($byParent, 0);
    }

    /**
     * @param array<int, array<int, array<string, mixed>>> $byParent
     * @param int $idParent
     *
     * @return array<int, array<string, mixed>>
     */
    private function nest(array $byParent, int $idParent): array
    {
        $out = [];
        foreach ($byParent[$idParent] ?? [] as $row) {
            $row['children'] = $this->nest($byParent, (int) $row['id']);
            $out[] = $row;
        }

        return $out;
    }

    /**
     * The promo block of a panel, with every language, or null when it has none.
     *
     * @param int $idItem
     * @param int[] $languages
     *
     * @return array<string, mixed>|null
     */
    private function promoPayload(int $idItem, array $languages): ?array
    {
        $zone = M4pMenuTree::promoOf($idItem);
        if ($zone === null) {
            return null;
        }

        $texts = [];
        foreach ($languages as $idLang) {
            $texts[$idLang] = [
                'title' => (string) ($zone->title[$idLang] ?? ''),
                'description' => (string) ($zone->description[$idLang] ?? ''),
                'cta' => (string) ($zone->cta[$idLang] ?? ''),
                'url' => (string) ($zone->url[$idLang] ?? ''),
            ];
        }

        return [
            'id' => (int) $zone->id,
            'image' => (string) $zone->image,
            'date_from' => $zone->date_from === null ? '' : (string) $zone->date_from,
            'date_to' => $zone->date_to === null ? '' : (string) $zone->date_to,
            'active' => (bool) $zone->active,
            'texts' => $texts,
        ];
    }

    /**
     * @param int $idItem
     * @param int[] $languages
     *
     * @return array<int, array<string, mixed>>
     */
    private function linksPayload(int $idItem, array $languages): array
    {
        $out = [];
        foreach (M4pMenuTree::linksOf($idItem) as $zone) {
            $labels = [];
            $urls = [];
            foreach ($languages as $idLang) {
                $labels[$idLang] = (string) ($zone->title[$idLang] ?? '');
                $urls[$idLang] = (string) ($zone->url[$idLang] ?? '');
            }
            $out[] = [
                'icon' => (string) $zone->icon,
                'icon_svg' => M4pMegaMenuIcons::svg((string) $zone->icon),
                'label' => $labels,
                'url' => $urls,
            ];
        }

        return $out;
    }

    /**
     * Every language of every item in one query, so the form opens without a round trip.
     *
     * @param int $idShop
     * @param int[] $languages
     *
     * @return array<int, array<int, array<string, string>>>
     */
    private function textsByItem(int $idShop, array $languages): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT l.* FROM `' . _DB_PREFIX_ . 'm4p_menu_item_lang` l
             JOIN `' . _DB_PREFIX_ . 'm4p_menu_item` i ON i.`id_m4p_menu_item` = l.`id_m4p_menu_item`
             WHERE i.`id_shop` = ' . (int) $idShop,
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[(int) $row['id_m4p_menu_item']][(int) $row['id_lang']] = [
                'label' => (string) $row['label'],
                'description' => (string) $row['description'],
                'url' => (string) $row['url'],
                'badge_text' => (string) $row['badge_text'],
                'promo_kicker' => (string) $row['promo_kicker'],
            ];
        }

        foreach ($out as $id => $byLang) {
            foreach ($languages as $idLang) {
                if (!isset($byLang[$idLang])) {
                    $out[$id][$idLang] = [
                        'label' => '',
                        'description' => '',
                        'url' => '',
                        'badge_text' => '',
                        'promo_kicker' => '',
                    ];
                }
            }
        }

        return $out;
    }

    /**
     * @param int $idShop
     *
     * @return array<int, int[]>
     */
    private function groupsByItem(int $idShop): array
    {
        $rows = Db::getInstance()->executeS(
            'SELECT g.* FROM `' . _DB_PREFIX_ . 'm4p_menu_item_group` g
             JOIN `' . _DB_PREFIX_ . 'm4p_menu_item` i ON i.`id_m4p_menu_item` = g.`id_m4p_menu_item`
             WHERE i.`id_shop` = ' . (int) $idShop,
        );

        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out[(int) $row['id_m4p_menu_item']][] = (int) $row['id_group'];
        }

        return $out;
    }

    /**
     * @return array<int, array{id: int, iso: string, name: string}>
     */
    private function languagePayload(): array
    {
        $out = [];
        foreach (Language::getLanguages(false) as $language) {
            $out[] = [
                'id' => (int) $language['id_lang'],
                'iso' => (string) $language['iso_code'],
                'name' => (string) $language['name'],
            ];
        }

        return $out;
    }

    /**
     * @param int $idLang
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function groupPayload(int $idLang): array
    {
        $out = [];
        foreach (Group::getGroups($idLang) as $group) {
            $out[] = ['id' => (int) $group['id_group'], 'name' => (string) $group['name']];
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return void
     */
    private function respond(array $payload): void
    {
        header('Content-Type: application/json');
        echo json_encode($payload);
        exit;
    }
}
