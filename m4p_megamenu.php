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
require_once __DIR__ . '/classes/M4pMenuExtensions.php';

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

    /** Panel blocks that show each kind of object, for the same object changes. */
    private const WATCHED_BLOCKS = [
        'Category' => ['category_tree', 'brands'],
        'CMS' => ['info_pages'],
        'CMSCategory' => ['info_pages'],
        'Manufacturer' => ['brands'],
        'Supplier' => [],
        'Product' => [],
    ];

    /**
     * Hooks the module offers to other modules: to change the menu before it is
     * stored, to put a block inside a panel, to draw panel block types and to add
     * to the menu editor.
     */
    public const CUSTOM_HOOKS = [
        'actionM4pMenuPayload' => 'M4P Mega Menu: menu data',
        'displayM4pMenuPanelZone' => 'M4P Mega Menu: block inside a panel',
        M4pMenuExtensions::HOOK_BLOCK_TYPES => 'M4P Mega Menu: panel block types',
        M4pMenuExtensions::HOOK_EDITOR => 'M4P Mega Menu: menu editor',
        M4pMenuExtensions::HOOK_TOOLS => 'M4P Mega Menu: tools',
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
        $this->version = '3.0.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '1.7.6.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('M4P Menu and mega menu', [], 'Modules.M4pmegamenu.Admin');
        $this->description = $this->trans(
            'Builds the whole shop menu: entries from categories, CMS pages, brands, suppliers and links, with mega panels made of rows, columns and blocks, and a mobile drawer.',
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

        require_once __DIR__ . '/classes/M4pMenuSeed.php';
        foreach (Shop::getShops(false, null, true) as $idShop) {
            M4pMenuSeed::run((int) $idShop);
        }

        return $this->installPanelLayouts();
    }

    /**
     * Starting panel templates of every shop, and layouts for panels that have none yet.
     *
     * @return bool
     */
    public function installPanelLayouts(): bool
    {
        require_once __DIR__ . '/classes/M4pMenuTemplate.php';
        require_once __DIR__ . '/classes/M4pPanelMigrate.php';

        if (!$this->registerHook(array_merge(self::objectHooks(), ['actionProductUpdate']), array_map('intval', Shop::getShops(false, null, true)))) {
            return false;
        }

        $rowStyle = Configuration::get(self::CFG_STYLE) === self::STYLE_ROW;
        foreach (Shop::getShops(false, null, true) as $idShop) {
            if (!M4pMenuTemplate::seedStarters((int) $idShop)) {
                return false;
            }
            M4pPanelMigrate::run((int) $idShop, $rowStyle);
            M4pPanelMigrate::children((int) $idShop);
            M4pMenuRender::flush((int) $idShop);
        }

        return true;
    }

    /**
     * Names of the starting templates in the employee's language, shown while a template keeps its empty stored name.
     *
     * @return array<string, string> template code => name
     */
    public function starterTemplateNames(): array
    {
        require_once __DIR__ . '/classes/M4pMenuTemplate.php';

        return [
            M4pMenuTemplate::CATEGORY_FEATURED => $this->trans('Category with a recommended product', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTemplate::CATEGORY_BRANDS => $this->trans('Category with brands', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTemplate::LINK_LIST => $this->trans('List of links', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTemplate::BANNER_LINKS => $this->trans('Banner and links', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTemplate::HELP_CONTACT => $this->trans('Help and contact', [], 'Modules.M4pmegamenu.Admin'),
        ];
    }

    public function uninstall(): bool
    {
        if (!parent::uninstall()) {
            return false;
        }

        require_once __DIR__ . '/classes/M4pMenuImport.php';
        if (!M4pMenuImport::rehook()) {
            PrestaShopLogger::addLog('m4p_megamenu: ps_mainmenu could not be put back on its hooks', 2);
        }
        Configuration::deleteByName(M4pMenuImport::CFG_UNHOOKED);
        Configuration::deleteByName(self::CFG);
        Configuration::deleteByName(self::CFG_MODE);

        foreach (
            [self::CFG_HOOK, self::CFG_OPEN_DELAY, self::CFG_CLOSE_DELAY,
            self::CFG_TRIGGER, self::CFG_ANIM, self::CFG_ALIGN, self::CFG_BAR_POSITION,
            M4pMenuRender::CFG_CATEGORY_LEAD, M4pMenuRender::CFG_PRODUCT_LEAD, self::CFG_STYLE] as $key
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

    /** The module list's "Configure" opens the "Look and behaviour" tab of the menu page. */
    public function getContent(): string
    {
        if (Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP) {
            return $this->displayWarning($this->trans(
                'Pick a single shop in the multistore selector – the menu is configured per shop.',
                [],
                'Modules.M4pmegamenu.Admin',
            ));
        }

        $this->installTab();
        Tools::redirectAdmin($this->context->link->getAdminLink(self::TAB_CLASS) . '#tab=m4p-megamenu-tab-settings');

        return '';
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
        return array_merge(['actionFrontControllerSetMedia'], self::CACHE_HOOKS, self::MOUNTS, self::objectHooks(), ['actionProductUpdate']);
    }

    public function hookActionClearCompileCache(): void
    {
        $this->flushAfterCacheClear();
    }

    public function hookActionClearSf2Cache(): void
    {
        $this->flushAfterCacheClear();
    }

    private function flushAfterCacheClear(): void
    {
        // Uninstalling clears the Symfony cache after the tables are dropped, and this hook still runs then.
        if (M4pMenuSchema::isInstalled()) {
            M4pMenuRender::flush();
        }
    }

    public function hookActionObjectCategoryAddAfter(): void
    {
        $this->flushFor('Category');
    }

    public function hookActionObjectCategoryUpdateAfter(): void
    {
        $this->flushFor('Category');
    }

    public function hookActionObjectCategoryDeleteAfter(): void
    {
        $this->flushFor('Category');
    }

    public function hookActionObjectCMSAddAfter(): void
    {
        $this->flushFor('CMS');
    }

    public function hookActionObjectCMSUpdateAfter(): void
    {
        $this->flushFor('CMS');
    }

    public function hookActionObjectCMSDeleteAfter(): void
    {
        $this->flushFor('CMS');
    }

    public function hookActionObjectCMSCategoryAddAfter(): void
    {
        $this->flushFor('CMSCategory');
    }

    public function hookActionObjectCMSCategoryUpdateAfter(): void
    {
        $this->flushFor('CMSCategory');
    }

    public function hookActionObjectCMSCategoryDeleteAfter(): void
    {
        $this->flushFor('CMSCategory');
    }

    public function hookActionObjectManufacturerAddAfter(): void
    {
        $this->flushFor('Manufacturer');
    }

    public function hookActionObjectManufacturerUpdateAfter(): void
    {
        $this->flushFor('Manufacturer');
    }

    public function hookActionObjectManufacturerDeleteAfter(): void
    {
        $this->flushFor('Manufacturer');
    }

    public function hookActionObjectSupplierAddAfter(): void
    {
        $this->flushFor('Supplier');
    }

    public function hookActionObjectSupplierUpdateAfter(): void
    {
        $this->flushFor('Supplier');
    }

    public function hookActionObjectSupplierDeleteAfter(): void
    {
        $this->flushFor('Supplier');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function hookActionObjectProductAddAfter(array $params): void
    {
        $this->flushFor('Product');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function hookActionObjectProductUpdateAfter(array $params): void
    {
        $this->flushFor('Product');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function hookActionObjectProductDeleteAfter(array $params): void
    {
        $this->flushFor('Product');
    }

    /**
     * A product's categories, position or fields changed outside the product object hooks.
     *
     * @param array<string, mixed> $params
     */
    public function hookActionProductUpdate(array $params): void
    {
        M4pMenuRender::flushForProducts();
    }

    /**
     * Empties the menu cache after a change of an object of this class, when the menu shows such objects.
     *
     * @param string $class key of WATCHED
     *
     * @return void
     */
    private function flushFor(string $class): void
    {
        if ($class === 'Product') {
            M4pMenuRender::flushForProducts();

            return;
        }
        M4pMenuRender::flushForTypes(self::WATCHED[$class]);
        if (self::WATCHED_BLOCKS[$class] !== []) {
            M4pMenuRender::flushForBlocks(self::WATCHED_BLOCKS[$class]);
        }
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
     * Adds whatever an installed copy may be missing: the tables, the hooks and the back-office page. Needed on a
     * shop whose files were replaced without the version changing, which is how a module under development arrives.
     *
     * @return bool
     */
    public function repair(): bool
    {
        $schema = M4pMenuSchema::install();
        $hooks = $this->registerHook($this->hooks()) && $this->installCustomHooks();
        $tab = $this->installTab();

        return $schema && $hooks && $tab;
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
            'm4p_menu' => $this->forView($menu),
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
        $this->context->smarty->assign([
            'm4p_menu' => $this->forView($menu),
            'm4p_scrim' => (bool) M4pSettings::get('HEADER_SCRIM', 1),
            'm4p_open_delay' => (int) Configuration::get(self::CFG_OPEN_DELAY),
            'm4p_close_delay' => (int) Configuration::get(self::CFG_CLOSE_DELAY),
        ]);

        return $this->fetch('module:m4p_megamenu/views/templates/front/row.tpl');
    }

    /**
     * The cached menu with what depends on the visitor, filled by the module
     * drawing each add-on block type. A panel also gets `blocks`, all its
     * blocks in reading order, for the phone drawer.
     *
     * @param array<int, array<string, mixed>> $menu
     *
     * @return array<int, array<string, mixed>>
     */
    private function forView(array $menu): array
    {
        static $done = null;
        if ($done !== null) {
            return $done;
        }

        $byType = [];
        foreach ($menu as $i => $entry) {
            foreach (M4pPanelLayout::blocks($entry['panel'] ?? null) as $block) {
                if (M4pMenuExtensions::blockType($block['type']) !== null) {
                    $byType[$block['type']][$i . ':' . $block['uid']] = $block;
                }
            }
        }
        $shown = [];
        foreach ($byType as $type => $blocks) {
            $handler = M4pMenuExtensions::blockType($type);
            $shown[$type] = $handler->view($blocks, $this->context);
            $template = $handler->template();
            foreach ($shown[$type] as $key => $block) {
                if ($block !== null) {
                    $shown[$type][$key]['tpl'] = $template;
                }
            }
        }

        foreach ($menu as $i => $entry) {
            if (empty($entry['panel'])) {
                continue;
            }
            $panel = M4pPanelLayout::mapBlocks($entry['panel'], function (array $block) use ($i, $shown): ?array {
                if (isset($shown[$block['type']])) {
                    return $shown[$block['type']][$i . ':' . $block['uid']] ?? null;
                }
                if ($block['type'] === 'text') {
                    $block['html'] = M4pRichText::clean($block['html']);
                }
                foreach (M4pMenuExtensions::extenders($block['type']) as $extender) {
                    $block['tpl'] = $extender->template($block) ?? ($block['tpl'] ?? null);
                }

                return $block;
            });
            $panel['blocks'] = M4pPanelLayout::blocks($panel);
            $menu[$i]['panel'] = $panel;
        }

        return $done = $menu;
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

        $this->context->smarty->assign(['m4p_menu' => $this->forView($menu)]);

        return $this->fetch('module:m4p_megamenu/views/templates/front/' . ($variant === 'drawer' ? 'row-drawer.tpl' : 'row-drawer-levels.tpl'));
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
            foreach (['panel', 'drawer'] as $sheet) {
                $this->context->controller->registerStylesheet(
                    'm4p-menu-' . $sheet,
                    'modules/' . $this->name . '/views/css/' . $sheet . '.css',
                    ['media' => 'all', 'priority' => 100, 'version' => (string) @filemtime(__DIR__ . '/views/css/' . $sheet . '.css')],
                );
            }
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
                ['media' => 'all', 'priority' => 100, 'version' => (string) @filemtime(__DIR__ . '/views/css/menu.css')],
            );
            // Head with defer, not bottom: a theme that renders only
            // $javascript.head drops a script registered at the bottom without
            // a word, and the menu then has no behaviour at all.
            $this->context->controller->registerJavascript(
                'm4p-menu',
                'modules/' . $this->name . '/views/js/menu.js',
                ['position' => 'head', 'priority' => 100, 'attribute' => 'defer', 'version' => (string) @filemtime(__DIR__ . '/views/js/menu.js')],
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
