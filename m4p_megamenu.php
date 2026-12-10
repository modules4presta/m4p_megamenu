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

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

require_once __DIR__ . '/classes/M4pMegaMenuIcons.php';
require_once __DIR__ . '/classes/M4pMenuSchema.php';
require_once __DIR__ . '/classes/M4pSettings.php';
require_once __DIR__ . '/classes/M4pMenuRender.php';

class M4p_MegaMenu extends Module implements WidgetInterface
{
    /** Configuration key holding the full structure (JSON). */
    public const CFG = 'M4P_MEGAMENU_CONFIG';

    /**
     * Object changes that can alter what the menu shows. Each one only empties
     * the cache when the menu actually points at that kind of object.
     */
    private const WATCHED = [
        'Category' => [M4pMenuItem::TYPE_CATEGORY],
        'CMS' => [M4pMenuItem::TYPE_CMS, M4pMenuItem::TYPE_CMS_CATEGORY],
        'CMSCategory' => [M4pMenuItem::TYPE_CMS_CATEGORY],
        'Manufacturer' => [M4pMenuItem::TYPE_MANUFACTURER, M4pMenuItem::TYPE_ALL_MANUFACTURERS],
        'Supplier' => [M4pMenuItem::TYPE_SUPPLIER, M4pMenuItem::TYPE_ALL_SUPPLIERS],
        'Product' => [M4pMenuItem::TYPE_PRODUCT],
    ];

    /**
     * Hooks the module offers to other modules: one to change the menu before
     * it is stored, one to put a block inside a panel.
     */
    public const CUSTOM_HOOKS = [
        'actionM4pMenuPayload' => 'M4P Mega Menu: menu data',
        'displayM4pMenuPanelZone' => 'M4P Mega Menu: block inside a panel',
    ];

    /** Whether the menu was already drawn on this request. */
    private static $drawn = false;

    /** Back-office page holding the menu editor. */
    public const TAB_CLASS = 'AdminM4pMenu';

    /** How the module takes part in the storefront menu. */
    public const CFG_MODE = 'M4P_MEGAMENU_MODE';

    /** The module draws the menu and its panels. */
    public const MODE_MENU = 'menu';

    /** The module only publishes the menu data and the theme draws it. */
    public const MODE_DATA = 'data';

    /** Where the menu is rendered, and how it behaves once it is there. */
    public const CFG_HOOK = 'M4P_MEGAMENU_HOOK';
    public const CFG_OPEN_DELAY = 'M4P_MEGAMENU_OPEN_DELAY';
    public const CFG_CLOSE_DELAY = 'M4P_MEGAMENU_CLOSE_DELAY';
    public const CFG_TRIGGER = 'M4P_MEGAMENU_TRIGGER';
    public const CFG_ANIM = 'M4P_MEGAMENU_ANIM';
    public const CFG_ALIGN = 'M4P_MEGAMENU_ALIGN';

    /** Hooks the module can draw the menu on, whichever the theme provides. */
    public const MOUNTS = ['displayTop', 'displayNav1', 'displayNav2'];

    /** Shop cache clears that also have to empty the menu cache. */
    public const CACHE_HOOKS = ['actionClearCompileCache', 'actionClearSf2Cache'];

    public const TRIGGERS = ['hover', 'click'];

    public const ANIMATIONS = ['none', 'fade', 'slide'];

    public const ALIGNMENTS = ['entry', 'full'];

    /** Where the entries of the menu bar start: with the page content, or centred. */
    public const CFG_BAR_POSITION = 'M4P_MEGAMENU_BAR_POSITION';
    public const BAR_POSITIONS = ['content', 'center'];

    /** How the module draws the menu: a bar with dropdown panels, or a category row with one full-width panel. */
    public const CFG_STYLE = 'M4P_MEGAMENU_STYLE';
    public const STYLE_BAR = 'bar';
    public const STYLE_ROW = 'row';
    public const STYLES = [self::STYLE_BAR, self::STYLE_ROW];

    /** Parts of the category row a theme can place in its phone drawer. */
    public const DRAWER_VARIANTS = ['drawer', 'drawer-levels'];

    public function __construct()
    {
        $this->name = 'm4p_megamenu';
        $this->tab = 'front_office_features';
        $this->version = '2.5.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '1.7.6.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('M4P Menu and mega menu', [], 'Modules.M4pmegamenu.Admin');
        $this->description = $this->trans(
            'Builds the whole shop menu: entries from categories, CMS pages, brands, suppliers and links, with mega panels, a promo block and a mobile drawer.',
            [],
            'Modules.M4pmegamenu.Admin',
        );
    }

    public function install(): bool
    {
        if (!parent::install() || !$this->registerHook($this->hooks())) {
            return false;
        }

        if (!M4pMenuSchema::install() || !$this->installTab() || !$this->installCustomHooks()) {
            return false;
        }

        // Written globally and after the install succeeded: every shop inherits
        // the defaults, and a failed install leaves nothing behind.
        Configuration::updateGlobalValue(self::CFG, self::encode(['enabled' => [], 'categories' => []]));
        Configuration::updateGlobalValue(self::CFG_MODE, self::MODE_MENU);
        Configuration::updateGlobalValue(self::CFG_HOOK, 'displayTop');
        Configuration::updateGlobalValue(self::CFG_OPEN_DELAY, 120);
        Configuration::updateGlobalValue(self::CFG_CLOSE_DELAY, 220);
        Configuration::updateGlobalValue(self::CFG_TRIGGER, 'hover');
        Configuration::updateGlobalValue(self::CFG_ANIM, 'fade');
        Configuration::updateGlobalValue(self::CFG_ALIGN, 'entry');
        Configuration::updateGlobalValue(self::CFG_BAR_POSITION, 'content');
        Configuration::updateGlobalValue(M4pMenuRender::CFG_CATEGORY_LEAD, '');
        Configuration::updateGlobalValue(M4pMenuRender::CFG_PRODUCT_LEAD, '');
        // A theme installing the module sets its look before the module is
        // installed (theme.yml configuration), so that choice stays.
        if (!in_array(Configuration::get(self::CFG_STYLE), self::STYLES, true)) {
            Configuration::updateGlobalValue(self::CFG_STYLE, self::STYLE_BAR);
        }
        Configuration::updateGlobalValue(M4pMenuRender::CFG_FEATURE_PACK, 0);
        Configuration::updateGlobalValue(M4pMenuRender::CFG_FEATURE_UNIT, 0);

        require_once __DIR__ . '/classes/M4pMenuSeed.php';
        foreach (Shop::getShops(false, null, true) as $idShop) {
            M4pMenuSeed::run((int) $idShop);
        }

        return true;
    }

    public function uninstall(): bool
    {
        if (!parent::uninstall()) {
            return false;
        }

        Configuration::deleteByName(self::CFG);
        Configuration::deleteByName(self::CFG_MODE);

        foreach (
            [self::CFG_HOOK, self::CFG_OPEN_DELAY, self::CFG_CLOSE_DELAY,
            self::CFG_TRIGGER, self::CFG_ANIM, self::CFG_ALIGN, self::CFG_BAR_POSITION,
            M4pMenuRender::CFG_CATEGORY_LEAD, M4pMenuRender::CFG_PRODUCT_LEAD, self::CFG_STYLE,
            M4pMenuRender::CFG_FEATURE_PACK, M4pMenuRender::CFG_FEATURE_UNIT] as $key
        ) {
            Configuration::deleteByName($key);
        }

        $this->uninstallTab();

        return M4pMenuSchema::uninstall();
    }

    /**
     * The configuration as it is stored. Angle brackets are escaped because
     * PrestaShop runs every configuration value through strip_tags on the way
     * in, which would cut the rest of the document off after the first one.
     *
     * @param array<string, mixed> $data
     */
    public static function encode(array $data): string
    {
        return (string) json_encode($data, JSON_HEX_TAG);
    }

    /**
     * Decodes the stored configuration into an array.
     *
     * @return array{enabled: int[], categories: array<int, mixed>}
     */
    public function getConfig(): array
    {
        $raw = Configuration::get(self::CFG);
        $data = $raw ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            $data = [];
        }

        return [
            'enabled' => array_map('intval', is_array($data['enabled'] ?? null) ? $data['enabled'] : []),
            'categories' => is_array($data['categories'] ?? null) ? $data['categories'] : [],
        ];
    }

    /** Back-office configuration page. */
    public function getContent(): string
    {
        if (Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP) {
            return $this->displayWarning($this->trans(
                'Pick a single shop in the multistore selector – the menu is configured per shop.',
                [],
                'Modules.M4pmegamenu.Admin',
            ));
        }

        $output = $this->processMenuActions();

        $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
        $this->context->smarty->assign(['m4p_mm_status' => $this->menuStatus()]);

        return $output . $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }

    /**
     * Hooks on object changes the menu has to notice.
     *
     * @return string[]
     */
    public static function objectHooks(): array
    {
        $hooks = [];
        foreach (array_keys(self::WATCHED) as $class) {
            foreach (['Add', 'Update', 'Delete'] as $change) {
                $hooks[] = 'actionObject' . $class . $change . 'After';
            }
        }

        return $hooks;
    }

    /**
     * @return string[]
     */
    private function hooks(): array
    {
        return array_merge(['actionFrontControllerSetMedia'], self::CACHE_HOOKS, self::MOUNTS, self::objectHooks());
    }

    public function hookActionClearCompileCache(): void
    {
        M4pMenuRender::flush();
    }

    public function hookActionClearSf2Cache(): void
    {
        M4pMenuRender::flush();
    }

    public function hookActionObjectCategoryAddAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['Category']);
    }

    public function hookActionObjectCategoryUpdateAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['Category']);
    }

    public function hookActionObjectCategoryDeleteAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['Category']);
    }

    public function hookActionObjectCMSAddAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['CMS']);
    }

    public function hookActionObjectCMSUpdateAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['CMS']);
    }

    public function hookActionObjectCMSDeleteAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['CMS']);
    }

    public function hookActionObjectCMSCategoryAddAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['CMSCategory']);
    }

    public function hookActionObjectCMSCategoryUpdateAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['CMSCategory']);
    }

    public function hookActionObjectCMSCategoryDeleteAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['CMSCategory']);
    }

    public function hookActionObjectManufacturerAddAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['Manufacturer']);
    }

    public function hookActionObjectManufacturerUpdateAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['Manufacturer']);
    }

    public function hookActionObjectManufacturerDeleteAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['Manufacturer']);
    }

    public function hookActionObjectSupplierAddAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['Supplier']);
    }

    public function hookActionObjectSupplierUpdateAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['Supplier']);
    }

    public function hookActionObjectSupplierDeleteAfter(): void
    {
        M4pMenuRender::flushForTypes(self::WATCHED['Supplier']);
    }

    public function hookActionObjectProductAddAfter(): void
    {
        M4pMenuRender::flushForProducts();
    }

    public function hookActionObjectProductUpdateAfter(): void
    {
        M4pMenuRender::flushForProducts();
    }

    public function hookActionObjectProductDeleteAfter(): void
    {
        M4pMenuRender::flushForProducts();
    }

    /**
     * Creates the hook rows for the two hooks this module offers, so another
     * module can register for them.
     *
     * @return bool
     */
    public function installCustomHooks(): bool
    {
        foreach (self::CUSTOM_HOOKS as $name => $title) {
            if ((int) Hook::getIdByName($name) > 0) {
                continue;
            }

            $hook = new Hook();
            $hook->name = $name;
            $hook->title = $title;
            $hook->description = 'Added by the m4p_megamenu module.';
            $hook->position = strpos($name, 'display') === 0;

            if (!$hook->add()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Adds the menu editor under Design, where the menu belongs.
     *
     * @return bool
     */
    public function installTab(): bool
    {
        if (Tab::getIdFromClassName(self::TAB_CLASS)) {
            return true;
        }

        $tab = new Tab();
        $tab->class_name = self::TAB_CLASS;
        $tab->module = $this->name;
        $tab->id_parent = max(0, (int) Tab::getIdFromClassName('AdminParentThemes'));
        $tab->active = 1;
        $tab->icon = 'sitemap';

        foreach (Language::getLanguages(false) as $language) {
            $tab->name[(int) $language['id_lang']] = 'Mega menu';
        }

        return (bool) $tab->add();
    }

    /**
     * @return bool
     */
    public function uninstallTab(): bool
    {
        $idTab = (int) Tab::getIdFromClassName(self::TAB_CLASS);
        if ($idTab === 0) {
            return true;
        }

        $tab = new Tab($idTab);

        return (bool) $tab->delete();
    }

    /**
     * Runs the menu actions of the configuration page: filling the menu from
     * ps_mainmenu or from the configuration this module used before, and taking
     * ps_mainmenu off the storefront.
     *
     * @return string
     */
    private function processMenuActions(): string
    {
        if (Tools::isSubmit('m4p_mm_settings')) {
            return $this->saveMenuSettings();
        }

        if (Tools::isSubmit('m4p_mm_repair')) {
            return $this->repairInstall();
        }

        $actions = ['m4p_mm_import', 'm4p_mm_migrate', 'm4p_mm_unhook'];
        $action = '';
        foreach ($actions as $candidate) {
            if (Tools::isSubmit($candidate)) {
                $action = $candidate;
                break;
            }
        }

        if ($action === '') {
            return '';
        }

        if (!M4pMenuSchema::isInstalled()) {
            return $this->displayWarning($this->trans(
                'The menu tables are missing. Add them first with the button above.',
                [],
                'Modules.M4pmegamenu.Admin',
            ));
        }

        if (!Tools::getValue('m4p_mm_confirm')) {
            return $this->displayWarning($this->trans(
                'Tick the confirmation box: these actions replace the menu of this shop.',
                [],
                'Modules.M4pmegamenu.Admin',
            ));
        }

        require_once __DIR__ . '/classes/M4pMenuImport.php';
        require_once __DIR__ . '/classes/M4pMenuMigrate.php';

        $idShop = (int) $this->context->shop->id;

        if ($action === 'm4p_mm_unhook') {
            if (Configuration::get(self::CFG_MODE) !== self::MODE_MENU) {
                return $this->displayWarning($this->trans(
                    'Switch the module to drawing the menu first, or the storefront would be left without one.',
                    [],
                    'Modules.M4pmegamenu.Admin',
                ));
            }

            return M4pMenuImport::unhook($idShop)
                ? $this->displayConfirmation($this->trans(
                    'ps_mainmenu no longer draws the menu. It stays installed, so putting it back is one click away.',
                    [],
                    'Modules.M4pmegamenu.Admin',
                ))
                : $this->displayError($this->trans(
                    'ps_mainmenu could not be taken off its hooks.',
                    [],
                    'Modules.M4pmegamenu.Admin',
                ));
        }

        if ($action === 'm4p_mm_import') {
            $report = M4pMenuImport::run($idShop, true);
            $output = $this->displayConfirmation(sprintf(
                $this->trans('Menu filled from ps_mainmenu: %d entries.', [], 'Modules.M4pmegamenu.Admin'),
                count($report['created']),
            ));

            foreach ($report['skipped'] as $skipped) {
                $output .= $this->displayWarning(sprintf(
                    $this->trans('Entry %s was left out (%s).', [], 'Modules.M4pmegamenu.Admin'),
                    $skipped['entry'],
                    $skipped['reason'],
                ));
            }

            return $output;
        }

        $config = $this->getConfig();
        if ($config['enabled'] === []) {
            return $this->displayWarning($this->trans(
                'There is no panel from the earlier version to move, so the menu was left as it is.',
                [],
                'Modules.M4pmegamenu.Admin',
            ));
        }

        $report = M4pMenuMigrate::fromJson($idShop, $config, true);

        return $this->displayConfirmation(sprintf(
            $this->trans(
                'Panels moved into the menu: %1$d entries, %2$d columns, %3$d links, %4$d promo blocks.',
                [],
                'Modules.M4pmegamenu.Admin',
            ),
            $report['items'],
            $report['columns'],
            $report['links'],
            $report['zones'],
        ));
    }

    /**
     * Adds whatever an installed copy may be missing: the tables, the hooks and
     * the back-office page. Needed on a shop whose files were replaced without
     * the version changing, which is how a module under development arrives.
     *
     * @return string
     */
    private function repairInstall(): string
    {
        $schema = M4pMenuSchema::install();
        $hooks = $this->registerHook($this->hooks()) && $this->installCustomHooks();
        $tab = $this->installTab();

        if ($schema && $hooks && $tab) {
            return $this->displayConfirmation($this->trans(
                'Tables, hooks and the back-office page are in place.',
                [],
                'Modules.M4pmegamenu.Admin',
            ));
        }

        return $this->displayError($this->trans(
            'Part of the installation could not be completed. Check the shop logs.',
            [],
            'Modules.M4pmegamenu.Admin',
        ));
    }

    /**
     * Stores the role of the module and how the menu behaves on the storefront.
     *
     * @return string
     */
    private function saveMenuSettings(): string
    {
        // Only one of the two roles is stored; anything else leaves the current one.
        $mode = (string) Tools::getValue('m4p_mode');
        if (in_array($mode, [self::MODE_MENU, self::MODE_DATA], true)) {
            Configuration::updateValue(self::CFG_MODE, $mode);
        }

        $hook = (string) Tools::getValue('m4p_hook');
        Configuration::updateValue(self::CFG_HOOK, in_array($hook, self::MOUNTS, true) ? $hook : 'displayTop');

        Configuration::updateValue(self::CFG_OPEN_DELAY, min(2000, max(0, (int) Tools::getValue('m4p_open_delay'))));
        Configuration::updateValue(M4pMenuRender::CFG_FEATURE_PACK, max(0, (int) Tools::getValue('m4p_feature_pack')));
        Configuration::updateValue(M4pMenuRender::CFG_FEATURE_UNIT, max(0, (int) Tools::getValue('m4p_feature_unit')));
        Configuration::updateValue(self::CFG_CLOSE_DELAY, min(2000, max(0, (int) Tools::getValue('m4p_close_delay'))));

        foreach (
            [
            self::CFG_TRIGGER => [Tools::getValue('m4p_trigger'), self::TRIGGERS, 'hover'],
            self::CFG_ANIM => [Tools::getValue('m4p_anim'), self::ANIMATIONS, 'fade'],
            self::CFG_ALIGN => [Tools::getValue('m4p_align'), self::ALIGNMENTS, 'entry'],
            self::CFG_BAR_POSITION => [Tools::getValue('m4p_bar_position'), self::BAR_POSITIONS, 'content'],
            self::CFG_STYLE => [Tools::getValue('m4p_style'), self::STYLES, self::STYLE_BAR],
            M4pMenuRender::CFG_CATEGORY_LEAD => [
                Tools::getValue('m4p_cat_lead'),
                M4pMenuRender::CATEGORY_LEADS,
                '',
            ],
            M4pMenuRender::CFG_PRODUCT_LEAD => [
                Tools::getValue('m4p_product_lead'),
                M4pMenuRender::PRODUCT_LEADS,
                '',
            ],
            ] as $key => $rule
        ) {
            [$value, $allowed, $fallback] = $rule;
            Configuration::updateValue($key, in_array((string) $value, $allowed, true) ? (string) $value : $fallback);
        }

        M4pMenuRender::flush((int) $this->context->shop->id);

        return $this->displayConfirmation($this->trans('Settings saved.', [], 'Modules.M4pmegamenu.Admin'));
    }

    /**
     * What the configuration page shows about the state of the menu.
     *
     * @return array<string, mixed>
     */
    private function menuStatus(): array
    {
        require_once __DIR__ . '/classes/M4pMenuImport.php';

        $idShop = (int) $this->context->shop->id;

        $idTab = (int) Tab::getIdFromClassName(self::TAB_CLASS);
        $schema = M4pMenuSchema::isInstalled();

        return [
            'schema' => $schema,
            'editor' => $idTab > 0 ? $this->context->link->getAdminLink(self::TAB_CLASS) : '',
            'mode' => (string) Configuration::get(self::CFG_MODE),
            'hook' => $this->setting(self::CFG_HOOK, self::MOUNTS, 'displayTop'),
            'mounts' => self::MOUNTS,
            'open_delay' => (int) Configuration::get(self::CFG_OPEN_DELAY),
            'close_delay' => (int) Configuration::get(self::CFG_CLOSE_DELAY),
            'trigger' => $this->setting(self::CFG_TRIGGER, self::TRIGGERS, 'hover'),
            'anim' => $this->setting(self::CFG_ANIM, self::ANIMATIONS, 'fade'),
            'align' => $this->setting(self::CFG_ALIGN, self::ALIGNMENTS, 'entry'),
            'bar_position' => $this->setting(self::CFG_BAR_POSITION, self::BAR_POSITIONS, 'content'),
            'style' => $this->style(),
            'feature_pack' => (int) Configuration::get(M4pMenuRender::CFG_FEATURE_PACK),
            'feature_unit' => (int) Configuration::get(M4pMenuRender::CFG_FEATURE_UNIT),
            'features' => Feature::getFeatures((int) $this->context->language->id),
            'cat_lead' => $this->setting(M4pMenuRender::CFG_CATEGORY_LEAD, M4pMenuRender::CATEGORY_LEADS, ''),
            'product_lead' => $this->setting(M4pMenuRender::CFG_PRODUCT_LEAD, M4pMenuRender::PRODUCT_LEADS, ''),
            'items' => $schema
                ? (int) Db::getInstance()->getValue(
                    'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'm4p_menu_item` WHERE `id_shop` = ' . $idShop,
                )
                : 0,
            'mainmenu' => M4pMenuImport::isAvailable(),
            'hooks' => implode(', ', M4pMenuImport::hooksInUse()),
            'entries' => count(M4pMenuImport::entries($idShop)),
        ];
    }

    /**
     * Storefront: publishes the panel data and, unless a theme draws the panel
     * itself, the module's own renderer.
     */
    public function hookDisplayTop(): string
    {
        return $this->renderMenu('displayTop');
    }

    public function hookDisplayNav1(): string
    {
        return $this->renderMenu('displayNav1');
    }

    public function hookDisplayNav2(): string
    {
        return $this->renderMenu('displayNav2');
    }

    /**
     * Lets a theme place the menu itself with {widget name='m4p_megamenu'},
     * which is the only way in on a theme whose header calls no hook the module
     * is registered on.
     *
     * @param string|null $hookName
     * @param array<string, mixed> $configuration
     *
     * @return string
     */
    public function renderWidget($hookName = null, array $configuration = []): string
    {
        $variant = (string) ($configuration['m4p_variant'] ?? '');
        if (in_array($variant, self::DRAWER_VARIANTS, true)) {
            return $this->renderDrawerPart($variant);
        }

        return $this->renderMenu(null);
    }

    /**
     * @param string|null $hookName
     * @param array<string, mixed> $configuration
     *
     * @return array<string, mixed>
     */
    public function getWidgetVariables($hookName = null, array $configuration = []): array
    {
        return [
            'menu' => M4pMenuRender::cached(
                (int) $this->context->shop->id,
                (int) $this->context->language->id,
                $this->customerGroups(),
            ),
        ];
    }

    /**
     * Draws the menu when the module is the one drawing it. A hook name is
     * checked against the mount point chosen in the configuration; null comes
     * from the widget, which the theme placed on purpose.
     *
     * @param string|null $hook
     *
     * @return string
     */
    private function renderMenu(?string $hook): string
    {
        if (Configuration::get(self::CFG_MODE) !== self::MODE_MENU) {
            return '';
        }

        // A theme that places the widget itself and also calls one of the mount
        // hooks would get the menu twice, so only the first call draws it.
        if (self::$drawn) {
            return '';
        }

        $mount = (string) Configuration::get(self::CFG_HOOK);
        if ($hook !== null && $hook !== (in_array($mount, self::MOUNTS, true) ? $mount : 'displayTop')) {
            return '';
        }

        $menu = M4pMenuRender::cached(
            (int) $this->context->shop->id,
            (int) $this->context->language->id,
            $this->customerGroups(),
        );

        if ($menu === []) {
            return '';
        }

        if ($this->style() === self::STYLE_ROW) {
            self::$drawn = true;

            return $this->renderRow($menu);
        }

        $this->context->smarty->assign([
            'm4p_menu' => $menu,
            'm4p_open_delay' => (int) Configuration::get(self::CFG_OPEN_DELAY),
            'm4p_close_delay' => (int) Configuration::get(self::CFG_CLOSE_DELAY),
            'm4p_trigger' => $this->setting(self::CFG_TRIGGER, self::TRIGGERS, 'hover'),
            'm4p_anim' => $this->setting(self::CFG_ANIM, self::ANIMATIONS, 'fade'),
            'm4p_align' => $this->setting(self::CFG_ALIGN, self::ALIGNMENTS, 'entry'),
            'm4p_bar_position' => $this->setting(self::CFG_BAR_POSITION, self::BAR_POSITIONS, 'content'),
        ]);

        self::$drawn = true;

        return $this->fetch('module:m4p_megamenu/views/templates/front/menu.tpl');
    }

    /**
     * The category row: one row of entries, a full-width panel per category
     * entry and the dimmed page under it.
     *
     * @param array<int, array<string, mixed>> $menu
     *
     * @return string
     */
    private function renderRow(array $menu): string
    {
        $showPromo = (bool) M4pSettings::get('MEGA_PROMO', 1);
        foreach ($menu as $i => $entry) {
            $menu[$i]['product'] = $showPromo && !empty($entry['product'])
                ? $this->withPrice($entry['product'])
                : null;
        }

        $this->context->smarty->assign([
            'm4p_menu' => $menu,
            'm4p_scrim' => (bool) M4pSettings::get('HEADER_SCRIM', 1),
            'm4p_open_delay' => (int) Configuration::get(self::CFG_OPEN_DELAY),
            'm4p_close_delay' => (int) Configuration::get(self::CFG_CLOSE_DELAY),
            'm4p_login_url' => $this->context->link->getPageLink('authentication'),
            'm4p_cart_url' => $this->context->link->getPageLink('cart'),
            'm4p_static_token' => Tools::getToken(false),
        ]);

        return $this->fetch('module:m4p_megamenu/views/templates/front/row.tpl');
    }

    /**
     * The phone drawer part of a theme, in both looks of the menu: the list
     * of categories with their photos and the links without a panel
     * ('drawer'), or the level of each category with its subcategories
     * ('drawer-levels').
     *
     * @param string $variant
     *
     * @return string
     */
    private function renderDrawerPart(string $variant): string
    {
        if (Configuration::get(self::CFG_MODE) !== self::MODE_MENU) {
            return '';
        }

        $menu = M4pMenuRender::cached(
            (int) $this->context->shop->id,
            (int) $this->context->language->id,
            $this->customerGroups(),
        );

        if ($menu === []) {
            return '';
        }

        $this->context->smarty->assign(['m4p_menu' => $menu]);

        return $this->fetch('module:m4p_megamenu/views/templates/front/' . ($variant === 'drawer' ? 'row-drawer.tpl' : 'row-drawer-levels.tpl'));
    }

    /**
     * The recommended product with what depends on the visitor: its price, and
     * whether it can go to the cart from the panel.
     *
     * @param array<string, mixed> $product
     *
     * @return array<string, mixed>
     */
    private function withPrice(array $product): array
    {
        $customer = $this->context->customer;
        $group = Group::getCurrent();
        $showPrice = $this->visitorSeesPrices() && !Configuration::isCatalogMode() && (bool) $group->show_prices;

        $product['show_price'] = $showPrice;
        $product['price'] = '';
        $product['tax_excluded'] = true;
        $product['can_add'] = false;

        if (!$showPrice) {
            return $product;
        }

        $id = (int) $product['id'];
        $taxExcluded = Product::getTaxCalculationMethod((int) $customer->id) === PS_TAX_EXC;
        $amount = Product::getPriceStatic($id, !$taxExcluded, null, 6, null, false, true, (int) $product['minimal_quantity']);

        $product['price'] = Tools::getContextLocale($this->context)->formatPrice(
            (float) $amount,
            $this->context->currency->iso_code,
        );
        $product['tax_excluded'] = $taxExcluded;
        $product['can_add'] = !empty($product['available_for_order'])
            && (StockAvailable::getQuantityAvailableByProduct($id) > 0
                || Product::isAvailableWhenOutOfStock(StockAvailable::outOfStock($id)));

        return $product;
    }

    /** Prices for this visitor: by the m4p_core "Sales model" when it runs, otherwise by the customer group alone. */
    private function visitorSeesPrices(): bool
    {
        if (Module::isEnabled('m4p_core') && Module::getInstanceByName('m4p_core') && class_exists('M4pCoreShopMode')) {
            return M4pCoreShopMode::showsPrices($this->context);
        }

        return true;
    }

    private function style(): string
    {
        return $this->setting(self::CFG_STYLE, self::STYLES, self::STYLE_BAR);
    }

    /**
     * The groups of the visitor, which decide what the menu may show.
     *
     * @return int[]
     */
    private function customerGroups(): array
    {
        $customer = $this->context->customer;

        if ($customer instanceof Customer && $customer->isLogged()) {
            return array_map('intval', Customer::getGroupsStatic((int) $customer->id));
        }

        return [(int) Configuration::get('PS_UNIDENTIFIED_GROUP')];
    }

    /**
     * @param string $key
     * @param string[] $allowed
     * @param string $fallback
     *
     * @return string
     */
    private function setting(string $key, array $allowed, string $fallback): string
    {
        $value = (string) Configuration::get($key);

        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        if (Configuration::get(self::CFG_MODE) === self::MODE_MENU) {
            $this->context->controller->registerStylesheet(
                'm4p-menu-drawer',
                'modules/' . $this->name . '/views/css/drawer.css',
                ['media' => 'all', 'priority' => 100, 'version' => (string) @filemtime(__DIR__ . '/views/css/drawer.css')],
            );
        }

        if (Configuration::get(self::CFG_MODE) === self::MODE_MENU && $this->style() === self::STYLE_ROW) {
            $this->context->controller->registerStylesheet(
                'm4p-menu-row',
                'modules/' . $this->name . '/views/css/row.css',
                ['media' => 'all', 'priority' => 100, 'version' => (string) @filemtime(__DIR__ . '/views/css/row.css')],
            );
            $this->context->controller->registerJavascript(
                'm4p-menu-row',
                'modules/' . $this->name . '/views/js/row.js',
                ['position' => 'head', 'priority' => 100, 'attribute' => 'defer', 'version' => (string) @filemtime(__DIR__ . '/views/js/row.js')],
            );

            return;
        }

        if (Configuration::get(self::CFG_MODE) === self::MODE_MENU) {
            $this->context->controller->registerStylesheet(
                'm4p-menu',
                'modules/' . $this->name . '/views/css/menu.css',
                ['media' => 'all', 'priority' => 100],
            );
            // Head with defer, not bottom: a theme that renders only
            // $javascript.head drops a script registered at the bottom without
            // a word, and the menu then has no behaviour at all.
            $this->context->controller->registerJavascript(
                'm4p-menu',
                'modules/' . $this->name . '/views/js/menu.js',
                ['position' => 'head', 'priority' => 100, 'attribute' => 'defer'],
            );

            return;
        }

        // The theme draws the menu itself: it gets the same tree the templates
        // use, so both modes work from one payload.
        Media::addJsDef([
            'M4P_MENU' => M4pMenuRender::cached(
                (int) $this->context->shop->id,
                (int) $this->context->language->id,
                $this->customerGroups(),
            ),
        ]);
    }
}
