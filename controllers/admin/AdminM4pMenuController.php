<?php

/**
 * m4p_megamenu
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuSchema.php';
require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuState.php';
require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuObjects.php';
require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuTemplate.php';
require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pPanelPreview.php';
require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuOptions.php';
require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuTransfer.php';
require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuBackup.php';
require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuImages.php';
require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuExtensions.php';

/**
 * Design > Mega menu: the menu editor, the look and behaviour settings and the tools (export, import, copies of
 * the menu, unused banner images, moving from another menu). The editor loads the whole bar as one state,
 * changes it in the browser and posts it back with saveMenu.
 */
class AdminM4pMenuController extends ModuleAdminController
{
    private const REPOSITORY = 'https://github.com/modules4presta/m4p_megamenu';

    /** Largest banner image accepted by the upload, in bytes. */
    private const IMAGE_MAX_BYTES = 3145728;
    private const IMAGE_WIDTH = 1200;

    /** @var array<string, string> image types the upload accepts => file extension */
    private const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    private const IMAGE_DIR = 'm4p_megamenu';

    /** @var array<string, string> values of a refused settings form, shown again */
    private $postedOptions = [];

    /** Tab ids of the page, as the address (#tab=…) and the module list link name them. */
    public const TAB_SETTINGS = 'm4p-megamenu-tab-settings';
    public const TAB_TOOLS = 'm4p-megamenu-tab-tools';

    /** @var M4p_MegaMenu */
    public $module;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->display = 'view';

        parent::__construct();
    }

    public function initToolbarTitle(): void
    {
        // The view mode adds "View" to the page title on PS 1.7–8; the title stays the name of the page.
        $display = $this->display;
        $this->display = '';
        parent::initToolbarTitle();
        $this->display = $display;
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
            $this->context->smarty->assign('m4p_mm_repair', [
                'action' => $this->context->link->getAdminLink('AdminM4pMenu'),
                'text' => $this->trans('This shop has the module files but not its tables, which happens when a database from before this version is restored. Nothing works until the tables are there.', [], 'Modules.M4pmegamenu.Admin'),
                'button' => $this->trans('Add missing tables, hooks and the back-office page', [], 'Modules.M4pmegamenu.Admin'),
            ]);
            $this->content .= $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'm4p_megamenu/views/templates/admin/_partials/repair.tpl');
            $this->context->smarty->assign('content', $this->content);

            return;
        }

        $this->context->smarty->assign([
            'm4p_mm' => $this->page(),
            'm4p_page' => $this->settingsPage(),
            'm4p_tools' => $this->toolsPage(),
        ]);
        $this->content .= $this->context->smarty->fetch(_PS_MODULE_DIR_ . 'm4p_megamenu/views/templates/admin/menu.tpl');
        $this->context->smarty->assign('content', $this->content);
    }

    /**
     * Form posts of the page: the look and behaviour settings, and the repair when the tables are missing.
     */
    public function postProcess()
    {
        if (Tools::isSubmit('submitM4pMenuSettings')) {
            $this->saveSettings();
        } elseif (Tools::isSubmit('submitM4pMenuRepair')) {
            if (!$this->checkToken() || !$this->access('edit')) {
                $this->errors[] = $this->message('no_rights');
            } elseif ($this->module->repair()) {
                Tools::redirectAdmin($this->context->link->getAdminLink('AdminM4pMenu') . '&conf=4#tab=' . self::TAB_TOOLS);
            } else {
                $this->errors[] = $this->trans('Part of the installation could not be completed. Check the shop logs.', [], 'Modules.M4pmegamenu.Admin');
            }
        }

        return parent::postProcess();
    }

    /**
     * Stores the look and behaviour settings: every value from its list or range, otherwise nothing is stored.
     */
    private function saveSettings(): void
    {
        $refused = $this->refusal();
        if ($refused !== null) {
            $this->errors[] = $refused;

            return;
        }

        $posted = [];
        foreach (array_keys(M4pMenuOptions::specs()) as $name) {
            if (Tools::getIsset('m4p_' . $name)) {
                $posted[$name] = Tools::getValue('m4p_' . $name);
            }
        }
        $clean = M4pMenuOptions::clean($posted);
        if ($clean['invalid'] !== []) {
            if (in_array('open_delay', $clean['invalid'], true)) {
                $this->errors[] = $this->trans('Opens after: type a time from 0 to 2000 milliseconds. Nothing was saved.', [], 'Modules.M4pmegamenu.Admin');
            }
            if (in_array('close_delay', $clean['invalid'], true)) {
                $this->errors[] = $this->trans('Closes after: type a time from 0 to 2000 milliseconds. Nothing was saved.', [], 'Modules.M4pmegamenu.Admin');
            }
            if (array_diff($clean['invalid'], ['open_delay', 'close_delay']) !== []) {
                $this->errors[] = $this->trans('One of the values is not on its list. Reload the page and choose again. Nothing was saved.', [], 'Modules.M4pmegamenu.Admin');
            }
            $this->postedOptions = array_map('strval', array_filter($posted, 'is_scalar'));

            return;
        }

        M4pMenuOptions::save($clean['values'], (int) $this->context->shop->id);
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminM4pMenu') . '&conf=6#tab=' . self::TAB_SETTINGS);
    }

    public function setMedia($isNewTheme = false): void
    {
        parent::setMedia($isNewTheme);

        $dir = _PS_MODULE_DIR_ . 'm4p_megamenu/views/';
        $url = _MODULE_DIR_ . 'm4p_megamenu/views/';
        foreach (['css/m4p-admin.css', 'css/menu-editor.css', 'css/menu-tools.css'] as $file) {
            $this->addCSS($url . $file . '?v=' . filemtime($dir . $file), 'all');
        }
        foreach (['js/m4p-admin.js', 'js/menu-panel.js', 'js/menu-editor.js', 'js/menu-tools.js'] as $file) {
            $this->addJS($url . $file . '?v=' . filemtime($dir . $file));
        }
    }

    public function ajaxProcessSaveMenu(): void
    {
        $refused = $this->refusal();
        if ($refused !== null) {
            $this->respond(['ok' => false, 'errors' => [['entry' => '', 'field' => '', 'lang' => 0, 'message' => $refused]]]);
        }

        $idShop = (int) $this->context->shop->id;
        $state = json_decode((string) Tools::getValue('state'), true);
        if (!$this->access('delete') && is_array($state) && $this->removesEntries($idShop, $state)) {
            $this->respond(['ok' => false, 'errors' => [['entry' => '', 'field' => '', 'lang' => 0, 'message' => $this->message('no_delete')]]]);
        }
        if (!$this->access('delete') && is_array($state) && $this->removesTemplates($idShop, $state)) {
            $this->respond(['ok' => false, 'errors' => [['entry' => '', 'field' => '', 'lang' => 0, 'message' => $this->message('no_delete_template')]]]);
        }

        $starters = $this->module->starterTemplateNames();
        $key = (string) Tools::getValue('key');
        $result = M4pMenuTransfer::locked($idShop, function () use ($idShop, $state, $starters, $key): array {
            if (!hash_equals(M4pMenuTransfer::menuKey($idShop), $key)) {
                return ['ok' => false, 'error' => M4pMenuTransfer::ERROR_STALE];
            }

            return M4pMenuState::apply($idShop, $state, $starters);
        });
        if (isset($result['error'])) {
            $code = $result['error'] === M4pMenuTransfer::ERROR_STALE ? 'stale_menu' : 'busy_menu';
            $this->respond(['ok' => false, 'stale' => $code === 'stale_menu', 'errors' => [['entry' => '', 'field' => '', 'lang' => 0, 'message' => $this->message($code)]]]);
        }
        if (!$result['ok']) {
            $this->respond(['ok' => false, 'errors' => array_map([$this, 'errorOut'], $result['errors'])]);
        }

        $fresh = M4pMenuState::read($idShop, (int) $this->context->language->id, $starters);
        $this->respond([
            'ok' => true,
            'ids' => $result['ids'],
            'templateIds' => $result['templateIds'],
            'state' => $fresh,
            'names' => $this->names($fresh),
            'key' => M4pMenuTransfer::menuKey($idShop),
        ]);
    }

    /**
     * Subcategories of a category or pages of a CMS category, for the block cards of the panel editor.
     */
    public function ajaxProcessPreview(): void
    {
        if (!$this->checkToken() || !$this->access('view')) {
            $this->respond(['ok' => false]);
        }

        $id = (int) Tools::getValue('id');
        $idShop = (int) $this->context->shop->id;
        $idLang = (int) $this->context->language->id;
        if (Tools::getValue('kind') === 'cms_category') {
            $this->respond(['ok' => true, 'data' => M4pPanelPreview::cmsCategories([$id], $idShop, $idLang)[$id] ?? ['pages' => []]]);
        }

        $per = (int) Tools::getValue('per');
        $this->respond(['ok' => true, 'data' => M4pPanelPreview::categories([$id], $per, $idShop, $idLang)[$id] ?? ['count' => 0, 'children' => []]]);
    }

    /**
     * Stores a banner image under img/m4p_megamenu/ and answers with its address.
     */
    public function ajaxProcessUploadImage(): void
    {
        $refused = $this->refusal();
        if ($refused !== null) {
            $this->respond(['ok' => false, 'message' => $refused]);
        }

        $file = $_FILES['image'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            $this->respond(['ok' => false, 'message' => $this->message('image_failed')]);
        }
        if ((int) $file['size'] > self::IMAGE_MAX_BYTES) {
            $this->respond(['ok' => false, 'message' => $this->message('image_too_big')]);
        }

        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        if (!isset(self::IMAGE_TYPES[$mime]) || @getimagesize((string) $file['tmp_name']) === false) {
            $this->respond(['ok' => false, 'message' => $this->message('image_type')]);
        }

        $dir = _PS_IMG_DIR_ . self::IMAGE_DIR . '/';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            PrestaShopLogger::addLog('m4p_megamenu: folder ' . $dir . ' could not be created', 3);
            $this->respond(['ok' => false, 'message' => $this->message('image_failed')]);
        }
        if (!is_file($dir . 'index.php')) {
            Tools::copy(_PS_IMG_DIR_ . 'index.php', $dir . 'index.php');
        }

        $name = bin2hex(random_bytes(12));
        $formats = $this->imageFormats();
        [$width, $height] = getimagesize((string) $file['tmp_name']);
        $targetWidth = min((int) $width, self::IMAGE_WIDTH);
        $targetHeight = (int) round($height * $targetWidth / max(1, (int) $width));
        foreach ($formats as $format) {
            try {
                $stored = ImageManager::resize((string) $file['tmp_name'], $dir . $name . '.' . $format, $targetWidth, $targetHeight, $format, true);
                [$problem, $code] = ['not stored in ' . $dir, 'image_failed'];
            } catch (Throwable $e) {
                $stored = false;
                [$problem, $code] = ['unreadable – ' . $e->getMessage(), 'image_type'];
            }
            if (!$stored) {
                array_map('unlink', glob($dir . $name . '.*') ?: []);
                PrestaShopLogger::addLog('m4p_megamenu: banner image ' . $problem, 3);
                $this->respond(['ok' => false, 'message' => $this->message($code)]);
            }
        }
        $fallback = in_array('jpg', $formats, true) ? 'jpg' : (in_array('png', $formats, true) ? 'png' : $formats[0]);

        $this->respond(['ok' => true, 'url' => __PS_BASE_URI__ . 'img/' . self::IMAGE_DIR . '/' . $name . '.' . $fallback]);
    }

    /**
     * Formats of PS_IMAGE_FORMAT a banner is stored in; the storefront serves the others next to the fallback.
     *
     * @return string[]
     */
    private function imageFormats(): array
    {
        $formats = array_values(array_intersect(
            array_map('trim', explode(',', (string) Configuration::get('PS_IMAGE_FORMAT'))),
            ['jpg', 'png', 'webp', 'avif'],
        ));

        return $formats !== [] ? $formats : ['jpg'];
    }

    public function ajaxProcessSearch(): void
    {
        if (!$this->checkToken() || !$this->access('view')) {
            $this->respond(['ok' => false, 'items' => []]);
        }

        $this->respond([
            'ok' => true,
            'items' => M4pMenuObjects::search(
                (string) Tools::getValue('kind'),
                (string) Tools::getValue('q'),
                (int) $this->context->shop->id,
                (int) $this->context->language->id,
            ),
        ]);
    }

    /**
     * Why a write is refused before reading it, or null when the request may write.
     *
     * @param string $permission edit, or delete for a deletion
     *
     * @return string|null
     */
    public function refusal(string $permission = 'edit'): ?string
    {
        if (!$this->checkToken()) {
            return $this->message('bad_token');
        }
        if (!$this->access($permission)) {
            return $this->message('no_rights');
        }

        return $this->multistoreRefusal();
    }

    /**
     * @param int $idShop
     * @param array<string, mixed> $state
     *
     * @return bool
     */
    private function removesEntries(int $idShop, array $state): bool
    {
        $posted = array_map(function ($entry): int {
            return is_array($entry) ? (int) ($entry['id'] ?? 0) : 0;
        }, is_array($state['entries'] ?? null) ? $state['entries'] : []);
        $stored = array_column(M4pMenuState::read($idShop, (int) $this->context->language->id)['entries'], 'id');

        return array_diff($stored, $posted) !== [];
    }

    /**
     * @param int $idShop
     * @param array<string, mixed> $state
     *
     * @return bool
     */
    private function removesTemplates(int $idShop, array $state): bool
    {
        if (!is_array($state['templates'] ?? null)) {
            return false;
        }
        $posted = array_map(function ($template): int {
            return is_array($template) ? (int) ($template['id'] ?? 0) : 0;
        }, $state['templates']);

        return array_diff(array_keys(M4pMenuTemplate::all($idShop)), $posted) !== [];
    }

    /**
     * @param array<string, mixed> $error
     *
     * @return array{entry: string, field: string, lang: int, block: string, template: string, message: string}
     */
    private function errorOut(array $error): array
    {
        $limits = M4pMenuState::TEXT_LIMITS + ['template' => M4pMenuState::TEMPLATE_NAME_MAX];
        $max = $error['code'] === M4pMenuState::ERROR_TOO_MANY
            ? M4pMenuState::MAX_ENTRIES
            : ($error['code'] === 'text_too_long' && $error['field'] === 'panel' ? M4pRichText::MAX_LENGTH : ($limits[$error['field']] ?? 0));

        return [
            'entry' => (string) $error['entry'],
            'field' => (string) $error['field'],
            'lang' => (int) $error['lang'],
            'block' => (string) ($error['block'] ?? ''),
            'template' => (string) ($error['template'] ?? ''),
            'message' => str_replace('%max%', (string) $max, $this->message((string) $error['code'])),
        ];
    }

    /**
     * Text of a refusal or of a field error.
     *
     * @param string $code
     *
     * @return string
     */
    public function message(string $code): string
    {
        $messages = [
            'state_invalid' => $this->trans('The editor sent incomplete data. Reload the page and try again.', [], 'Modules.M4pmegamenu.Admin'),
            'too_many' => $this->trans('The bar holds at most %max% entries.', [], 'Modules.M4pmegamenu.Admin'),
            'entry_unknown' => $this->trans('This entry is no longer in the menu. Reload the page.', [], 'Modules.M4pmegamenu.Admin'),
            'type_unknown' => $this->trans('Choose where the entry leads.', [], 'Modules.M4pmegamenu.Admin'),
            'object_missing' => $this->trans('The object is not in this shop. Choose another one.', [], 'Modules.M4pmegamenu.Admin'),
            'label_required' => $this->trans('Type the name the bar shows.', [], 'Modules.M4pmegamenu.Admin'),
            'url_required' => $this->trans('Type the address the entry leads to.', [], 'Modules.M4pmegamenu.Admin'),
            'url_invalid' => $this->trans('Type an address starting with / or https://. Addresses such as javascript: are not allowed.', [], 'Modules.M4pmegamenu.Admin'),
            'text_too_long' => $this->trans('The text is too long – at most %max% characters.', [], 'Modules.M4pmegamenu.Admin'),
            'text_invalid' => $this->trans('Remove HTML code and scripts from the text.', [], 'Modules.M4pmegamenu.Admin'),
            'icon_unknown' => $this->trans('Choose an icon from the list.', [], 'Modules.M4pmegamenu.Admin'),
            'badge_unknown' => $this->trans('Choose a badge from the list.', [], 'Modules.M4pmegamenu.Admin'),
            'devices_none' => $this->trans('Tick at least one device.', [], 'Modules.M4pmegamenu.Admin'),
            'date_invalid' => $this->trans('Type a date that exists.', [], 'Modules.M4pmegamenu.Admin'),
            'template_name_taken' => $this->trans('Another template already has this name. Choose a different one.', [], 'Modules.M4pmegamenu.Admin'),
            'layout_limits' => $this->trans('The panel holds more than the editor allows (columns over 12 units, too many blocks or rows). Reload the page and build the panel again.', [], 'Modules.M4pmegamenu.Admin'),
            'date_order' => $this->trans('The end date is before the start date. Correct one of them.', [], 'Modules.M4pmegamenu.Admin'),
            'group_unknown' => $this->trans('One of the customer groups is no longer in the shop. Reload the page.', [], 'Modules.M4pmegamenu.Admin'),
            'not_saved' => $this->trans('The menu could not be saved and nothing changed. Try again.', [], 'Modules.M4pmegamenu.Admin'),
            'no_rights' => $this->trans('This account may not change the menu.', [], 'Modules.M4pmegamenu.Admin'),
            'no_delete' => $this->trans('This account may not delete menu entries.', [], 'Modules.M4pmegamenu.Admin'),
            'stale_menu' => $this->trans('The menu was changed in another tab or by a tool. Reload the page to see the current menu – the changes made here are not saved.', [], 'Modules.M4pmegamenu.Admin'),
            'busy_menu' => $this->trans('Another change of the menu is being saved. Try again in a moment.', [], 'Modules.M4pmegamenu.Admin'),
            'bad_token' => $this->trans('The session has expired. Reload the page and save again.', [], 'Modules.M4pmegamenu.Admin'),
            'no_delete_template' => $this->trans('This account may not delete panel templates.', [], 'Modules.M4pmegamenu.Admin'),
            'template_unknown' => $this->trans('The panel template of this entry is no longer in the shop. Choose another template.', [], 'Modules.M4pmegamenu.Admin'),
            'template_in_use' => $this->trans('The template is still used by this entry. Detach the entry or choose another template before deleting it.', [], 'Modules.M4pmegamenu.Admin'),
            'template_name_required' => $this->trans('Type the name of the template.', [], 'Modules.M4pmegamenu.Admin'),
            'template_name_too_long' => $this->trans('The name is too long – at most %max% characters.', [], 'Modules.M4pmegamenu.Admin'),
            'image_failed' => $this->trans('The image could not be uploaded. Try again.', [], 'Modules.M4pmegamenu.Admin'),
            'image_too_big' => $this->trans('The image is too large – at most 3 MB.', [], 'Modules.M4pmegamenu.Admin'),
            'image_type' => $this->trans('Choose an image in JPG, PNG, WebP or GIF format.', [], 'Modules.M4pmegamenu.Admin'),
        ];

        return $messages[$code] ?? $messages[M4pMenuState::ERROR_NOT_SAVED];
    }

    /**
     * Everything the page template and the editor script need.
     *
     * @return array<string, mixed>
     */
    private function page(): array
    {
        $idShop = (int) $this->context->shop->id;
        $idLang = (int) $this->context->language->id;
        $enabled = Module::isEnabled($this->module->name);
        $state = M4pMenuState::read($idShop, $idLang, $this->module->starterTemplateNames());

        return [
            'header' => [
                'name' => $this->module->displayName,
                'purpose' => $this->trans('Menu of the shop: the bar of entries and the panels customers see on hover.', [], 'Modules.M4pmegamenu.Admin'),
                'version' => $this->module->version,
                'enabled' => $enabled,
                'status' => $enabled ? $this->trans('Enabled', [], 'Modules.M4pmegamenu.Admin') : $this->trans('Disabled', [], 'Modules.M4pmegamenu.Admin'),
                'settings' => '#tab=' . self::TAB_SETTINGS,
                'links' => [
                    ['label' => $this->trans('Documentation', [], 'Modules.M4pmegamenu.Admin'), 'url' => self::REPOSITORY . '#readme'],
                    ['label' => $this->trans('Changes', [], 'Modules.M4pmegamenu.Admin'), 'url' => self::REPOSITORY . '/blob/main/CHANGELOG.md'],
                    ['label' => $this->trans('Help', [], 'Modules.M4pmegamenu.Admin'), 'url' => self::REPOSITORY . '/issues'],
                ],
            ],
            'text' => [
                'settings' => $this->trans('Module settings', [], 'Modules.M4pmegamenu.Admin'),
                'state' => $this->trans('Menu state', [], 'Modules.M4pmegamenu.Admin'),
                'tile_bar' => $this->trans('Entries on the bar', [], 'Modules.M4pmegamenu.Admin'),
                'tile_panels' => $this->trans('Panels', [], 'Modules.M4pmegamenu.Admin'),
                'tile_devices' => $this->trans('Visibility', [], 'Modules.M4pmegamenu.Admin'),
                'tile_templates' => $this->trans('Panel templates', [], 'Modules.M4pmegamenu.Admin'),
                'tile_ok' => $this->trans('In order', [], 'Modules.M4pmegamenu.Admin'),
                'tasks' => $this->trans('Tasks', [], 'Modules.M4pmegamenu.Admin'),
                'tab_menu' => $this->trans('Menu', [], 'Modules.M4pmegamenu.Admin'),
                'tab_settings' => $this->trans('Look and behaviour', [], 'Modules.M4pmegamenu.Admin'),
                'tab_tools' => $this->trans('Tools', [], 'Modules.M4pmegamenu.Admin'),
                'bar' => $this->trans('Menu bar', [], 'Modules.M4pmegamenu.Admin'),
                'bar_hint' => $this->trans('Pick an entry. Drag it or use Alt + arrows to change the order. A dashed frame marks an entry hidden from customers.', [], 'Modules.M4pmegamenu.Admin'),
                'panel' => $this->trans('Panel of the entry', [], 'Modules.M4pmegamenu.Admin'),
                'panel_hint' => $this->trans('What opens under the selected entry. The blocks of the panel are set in its template or layout.', [], 'Modules.M4pmegamenu.Admin'),
                'card' => $this->trans('Settings of the selected entry', [], 'Modules.M4pmegamenu.Admin'),
                'saving' => $this->trans('Saving…', [], 'Modules.M4pmegamenu.Admin'),
                'saved' => $this->trans('Saved', [], 'Modules.M4pmegamenu.Admin'),
                'discard' => $this->trans('Discard changes', [], 'Modules.M4pmegamenu.Admin'),
                'save' => $this->trans('Save changes', [], 'Modules.M4pmegamenu.Admin'),
            ],
            'icons' => $this->iconSymbols(),
            'data' => json_encode($this->editorData($state, $idShop, $idLang), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * What the menu editor script starts from, with what other modules add to it.
     *
     * @param array<string, mixed> $state
     * @param int $idShop
     * @param int $idLang
     *
     * @return array<string, mixed>
     */
    private function editorData(array $state, int $idShop, int $idLang): array
    {
        $data = [
            'state' => $state,
            'names' => $this->names($state),
            'preview' => $this->preview($state, $idShop, $idLang),
            'proTypes' => M4pMenuExtensions::PRO_TYPES,
            'proUrl' => M4pMenuExtensions::PRO_URL,
            'specs' => M4pPanelLayout::specs(),
            'blockDefaults' => $this->blockDefaults(),
            'canDelete' => $this->access('delete'),
            'key' => M4pMenuTransfer::menuKey($idShop),
            'limits' => [
                'grid' => M4pPanelLayout::GRID,
                'rows' => M4pPanelLayout::MAX_ROWS,
                'cols' => M4pPanelLayout::MAX_COLUMNS,
                'blocks' => M4pPanelLayout::MAX_BLOCKS,
                'innerRows' => M4pPanelLayout::MAX_INNER_ROWS,
                'panelBlocks' => M4pPanelLayout::MAX_PANEL_BLOCKS,
                'list' => M4pPanelLayout::MAX_LIST,
                'templateName' => M4pMenuState::TEMPLATE_NAME_MAX,
                'imageBytes' => self::IMAGE_MAX_BYTES,
            ],
            'languages' => $this->languages(),
            'langDefault' => (int) Configuration::get('PS_LANG_DEFAULT'),
            'langFirst' => $idLang,
            'groups' => $this->groups($idLang),
            'icons' => $this->iconNames(),
            'leads' => [
                'category' => (string) Configuration::get(M4pMenuRender::CFG_CATEGORY_LEAD) !== '',
                'product' => (string) Configuration::get(M4pMenuRender::CFG_PRODUCT_LEAD) !== '',
            ],
            'url' => $this->context->link->getAdminLink('AdminM4pMenu'),
            'token' => $this->token,
            'text' => $this->jsTexts() + $this->panelTexts(),
        ];
        M4pMenuExtensions::editor($data);

        return $data;
    }

    /**
     * Inner markup of the built-in icons, for the sprite of the page.
     *
     * @return array<int, array{slug: string, markup: string}>
     */
    private function iconSymbols(): array
    {
        $out = [];
        foreach (M4pMegaMenuIcons::ICONS as $slug => $markup) {
            $out[] = ['slug' => $slug, 'markup' => $markup];
        }

        return $out;
    }

    /**
     * @return array<int, array{slug: string, name: string}>
     */
    private function iconNames(): array
    {
        $names = [
            'bike' => $this->trans('Bike', [], 'Modules.M4pmegamenu.Admin'),
            'mountain' => $this->trans('Mountain', [], 'Modules.M4pmegamenu.Admin'),
            'route' => $this->trans('Route', [], 'Modules.M4pmegamenu.Admin'),
            'map' => $this->trans('Map', [], 'Modules.M4pmegamenu.Admin'),
            'map-pin' => $this->trans('Map pin', [], 'Modules.M4pmegamenu.Admin'),
            'compass' => $this->trans('Compass', [], 'Modules.M4pmegamenu.Admin'),
            'ruler' => $this->trans('Ruler', [], 'Modules.M4pmegamenu.Admin'),
            'gauge' => $this->trans('Gauge', [], 'Modules.M4pmegamenu.Admin'),
            'wrench' => $this->trans('Wrench', [], 'Modules.M4pmegamenu.Admin'),
            'screw' => $this->trans('Screw', [], 'Modules.M4pmegamenu.Admin'),
            'toolbox' => $this->trans('Toolbox', [], 'Modules.M4pmegamenu.Admin'),
            'hammer' => $this->trans('Hammer', [], 'Modules.M4pmegamenu.Admin'),
            'settings' => $this->trans('Settings', [], 'Modules.M4pmegamenu.Admin'),
            'cog' => $this->trans('Cog', [], 'Modules.M4pmegamenu.Admin'),
            'bolt' => $this->trans('Nut', [], 'Modules.M4pmegamenu.Admin'),
            'fuel' => $this->trans('Fuel', [], 'Modules.M4pmegamenu.Admin'),
            'hard-hat' => $this->trans('Hard hat', [], 'Modules.M4pmegamenu.Admin'),
            'shield-check' => $this->trans('Shield', [], 'Modules.M4pmegamenu.Admin'),
            'zap' => $this->trans('Lightning', [], 'Modules.M4pmegamenu.Admin'),
            'battery-full' => $this->trans('Battery', [], 'Modules.M4pmegamenu.Admin'),
            'plug' => $this->trans('Plug', [], 'Modules.M4pmegamenu.Admin'),
            'lightbulb' => $this->trans('Light bulb', [], 'Modules.M4pmegamenu.Admin'),
            'shirt' => $this->trans('Shirt', [], 'Modules.M4pmegamenu.Admin'),
            'footprints' => $this->trans('Footprints', [], 'Modules.M4pmegamenu.Admin'),
            'backpack' => $this->trans('Backpack', [], 'Modules.M4pmegamenu.Admin'),
            'glasses' => $this->trans('Glasses', [], 'Modules.M4pmegamenu.Admin'),
            'watch' => $this->trans('Watch', [], 'Modules.M4pmegamenu.Admin'),
            'package' => $this->trans('Parcel', [], 'Modules.M4pmegamenu.Admin'),
            'boxes' => $this->trans('Boxes', [], 'Modules.M4pmegamenu.Admin'),
            'truck' => $this->trans('Delivery', [], 'Modules.M4pmegamenu.Admin'),
            'store' => $this->trans('Store', [], 'Modules.M4pmegamenu.Admin'),
            'clock' => $this->trans('Clock', [], 'Modules.M4pmegamenu.Admin'),
            'tag' => $this->trans('Tag', [], 'Modules.M4pmegamenu.Admin'),
            'tags' => $this->trans('Tags', [], 'Modules.M4pmegamenu.Admin'),
            'percent' => $this->trans('Percent', [], 'Modules.M4pmegamenu.Admin'),
            'ticket-percent' => $this->trans('Coupon', [], 'Modules.M4pmegamenu.Admin'),
            'credit-card' => $this->trans('Card', [], 'Modules.M4pmegamenu.Admin'),
            'banknote' => $this->trans('Banknote', [], 'Modules.M4pmegamenu.Admin'),
            'shopping-bag' => $this->trans('Shopping bag', [], 'Modules.M4pmegamenu.Admin'),
            'shopping-cart' => $this->trans('Cart', [], 'Modules.M4pmegamenu.Admin'),
            'star' => $this->trans('Star', [], 'Modules.M4pmegamenu.Admin'),
            'medal' => $this->trans('Medal', [], 'Modules.M4pmegamenu.Admin'),
            'trophy' => $this->trans('Trophy', [], 'Modules.M4pmegamenu.Admin'),
            'crown' => $this->trans('Crown', [], 'Modules.M4pmegamenu.Admin'),
            'award' => $this->trans('Award', [], 'Modules.M4pmegamenu.Admin'),
            'sparkles' => $this->trans('Sparkles', [], 'Modules.M4pmegamenu.Admin'),
            'gift' => $this->trans('Gift', [], 'Modules.M4pmegamenu.Admin'),
            'flame' => $this->trans('Flame', [], 'Modules.M4pmegamenu.Admin'),
            'phone' => $this->trans('Phone', [], 'Modules.M4pmegamenu.Admin'),
            'mail' => $this->trans('Mail', [], 'Modules.M4pmegamenu.Admin'),
            'headphones' => $this->trans('Headphones', [], 'Modules.M4pmegamenu.Admin'),
            'users' => $this->trans('People', [], 'Modules.M4pmegamenu.Admin'),
            'life-buoy' => $this->trans('Life buoy', [], 'Modules.M4pmegamenu.Admin'),
            'bell' => $this->trans('Bell', [], 'Modules.M4pmegamenu.Admin'),
            'heart' => $this->trans('Heart', [], 'Modules.M4pmegamenu.Admin'),
            'bookmark' => $this->trans('Bookmark', [], 'Modules.M4pmegamenu.Admin'),
            'flag' => $this->trans('Flag', [], 'Modules.M4pmegamenu.Admin'),
            'leaf' => $this->trans('Leaf', [], 'Modules.M4pmegamenu.Admin'),
            'recycle' => $this->trans('Recycling', [], 'Modules.M4pmegamenu.Admin'),
            'snowflake' => $this->trans('Snowflake', [], 'Modules.M4pmegamenu.Admin'),
            'sun' => $this->trans('Sun', [], 'Modules.M4pmegamenu.Admin'),
            'droplet' => $this->trans('Drop', [], 'Modules.M4pmegamenu.Admin'),
            'lock' => $this->trans('Padlock', [], 'Modules.M4pmegamenu.Admin'),
            'key' => $this->trans('Key', [], 'Modules.M4pmegamenu.Admin'),
            'camera' => $this->trans('Camera', [], 'Modules.M4pmegamenu.Admin'),
        ];

        $out = [];
        foreach (M4pMegaMenuIcons::slugs() as $slug) {
            $out[] = ['slug' => $slug, 'name' => $names[$slug] ?? $slug];
        }

        return $out;
    }

    /**
     * Every panel layout of the state: own layouts, versions of single blocks and templates.
     *
     * @param array<string, mixed> $state
     *
     * @return array<int, array{rows: array<int, array<string, mixed>>}>
     */
    private function layoutsOf(array $state): array
    {
        $out = [];
        foreach ($state['entries'] as $entry) {
            if ($entry['panel']['layout'] !== null) {
                $out[] = $entry['panel']['layout'];
            }
            if ($entry['panel']['overrides'] !== null) {
                $out[] = ['rows' => [['cols' => [['blocks' => array_values((array) $entry['panel']['overrides'])]]]]];
            }
        }
        foreach ($state['templates'] as $template) {
            $out[] = $template['layout'];
        }

        return $out;
    }

    /**
     * Names of the catalogue objects the panels point at, for the block cards and pickers.
     *
     * @param array<string, mixed> $state
     *
     * @return array<string, object> kind => id => name
     */
    private function names(array $state): array
    {
        $refs = [];
        foreach ($this->layoutsOf($state) as $layout) {
            foreach (M4pPanelLayout::references($layout) as $kind => $ids) {
                $refs[$kind] = array_merge($refs[$kind] ?? [], $ids);
            }
        }

        $idShop = (int) $this->context->shop->id;
        $idLang = (int) $this->context->language->id;
        $out = [];
        foreach (['category', 'product', 'manufacturer', 'attachment', 'cms_category'] as $kind) {
            $names = [];
            foreach (M4pMenuObjects::names($kind, $refs[$kind] ?? [], $idShop, $idLang) as $id => $object) {
                $names[$id] = $object['name'];
            }
            $out[$kind] = (object) $names;
        }

        return $out;
    }

    /**
     * Subcategories of the bar's categories and of the categories the panels name, pages of the CMS
     * categories they name, so the block cards show real names without waiting.
     *
     * @param array<string, mixed> $state
     * @param int $idShop
     * @param int $idLang
     *
     * @return array{category: object, cms_category: object}
     */
    private function preview(array $state, int $idShop, int $idLang): array
    {
        $categories = [];
        $pages = [];
        foreach ($state['entries'] as $entry) {
            if ($entry['type'] === M4pMenuItem::TYPE_CATEGORY && $entry['has_panel']) {
                $categories[] = $entry['id_object'];
            }
        }
        foreach ($this->layoutsOf($state) as $layout) {
            $refs = M4pPanelLayout::references($layout);
            $categories = array_merge($categories, $refs['category']);
            $pages = array_merge($pages, $refs['cms_category']);
        }

        return [
            'category' => (object) M4pPanelPreview::categories($categories, M4pPanelPreview::MAX_PRODUCTS, $idShop, $idLang),
            'cms_category' => (object) M4pPanelPreview::cmsCategories($pages, $idShop, $idLang),
        ];
    }

    /**
     * Settings of a new block of each type, as the server would store them.
     *
     * @return array<string, array<string, mixed>>
     */
    private function blockDefaults(): array
    {
        $langIds = M4pMenuTemplate::langIds();
        $out = [];
        foreach (M4pPanelLayout::types() as $type) {
            $out[$type] = M4pPanelLayout::makeBlock($type, 'new', [], $langIds)['settings'];
        }

        return $out;
    }

    /**
     * @return array<int, array{id: int, iso: string, name: string}>
     */
    private function languages(): array
    {
        $out = [];
        foreach (Language::getLanguages(false) as $language) {
            $out[] = ['id' => (int) $language['id_lang'], 'iso' => (string) $language['iso_code'], 'name' => (string) $language['name']];
        }

        return $out;
    }

    /**
     * @param int $idLang
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function groups(int $idLang): array
    {
        $out = [];
        foreach (Group::getGroups($idLang) as $group) {
            $out[] = ['id' => (int) $group['id_group'], 'name' => (string) $group['name']];
        }

        return $out;
    }

    /**
     * Texts of the editor script; placeholders such as %name% are filled in the browser.
     *
     * @return array<string, string>
     */
    private function jsTexts(): array
    {
        return [
            'kind_category' => $this->trans('Category', [], 'Modules.M4pmegamenu.Admin'),
            'kind_cms' => $this->trans('CMS page', [], 'Modules.M4pmegamenu.Admin'),
            'kind_cms_category' => $this->trans('Group of pages', [], 'Modules.M4pmegamenu.Admin'),
            'kind_product' => $this->trans('Product', [], 'Modules.M4pmegamenu.Admin'),
            'kind_manufacturer' => $this->trans('Brand', [], 'Modules.M4pmegamenu.Admin'),
            'kind_supplier' => $this->trans('Supplier', [], 'Modules.M4pmegamenu.Admin'),
            'kind_all_manufacturers' => $this->trans('All brands', [], 'Modules.M4pmegamenu.Admin'),
            'kind_all_suppliers' => $this->trans('All suppliers', [], 'Modules.M4pmegamenu.Admin'),
            'kind_link' => $this->trans('Own address', [], 'Modules.M4pmegamenu.Admin'),
            'kind_label' => $this->trans('Heading without a link', [], 'Modules.M4pmegamenu.Admin'),
            'strip_label' => $this->trans('Menu bar entries', [], 'Modules.M4pmegamenu.Admin'),
            'strip_empty' => $this->trans('The menu bar has no entries yet.', [], 'Modules.M4pmegamenu.Admin'),
            'add' => $this->trans('Add an entry', [], 'Modules.M4pmegamenu.Admin'),
            'mark_hidden' => $this->trans('Hidden', [], 'Modules.M4pmegamenu.Admin'),
            'mark_phone' => $this->trans('Phone only', [], 'Modules.M4pmegamenu.Admin'),
            'mark_desktop' => $this->trans('Computer only', [], 'Modules.M4pmegamenu.Admin'),
            'mark_groups' => $this->trans('Chosen groups', [], 'Modules.M4pmegamenu.Admin'),
            'mark_error' => $this->trans('To correct', [], 'Modules.M4pmegamenu.Admin'),
            'new_entry' => $this->trans('New entry', [], 'Modules.M4pmegamenu.Admin'),
            'entry_title' => $this->trans('Entry: %name%', [], 'Modules.M4pmegamenu.Admin'),
            'move_left' => $this->trans('Move left', [], 'Modules.M4pmegamenu.Admin'),
            'move_right' => $this->trans('Move right', [], 'Modules.M4pmegamenu.Admin'),
            'remove' => $this->trans('Delete', [], 'Modules.M4pmegamenu.Admin'),
            'remove_ask' => $this->trans('Delete the entry „%name%”?', [], 'Modules.M4pmegamenu.Admin'),
            'remove_note' => $this->trans('It disappears from the bar after saving.', [], 'Modules.M4pmegamenu.Admin'),
            'cancel' => $this->trans('Cancel', [], 'Modules.M4pmegamenu.Admin'),
            'remove_ok' => $this->trans('Delete the entry', [], 'Modules.M4pmegamenu.Admin'),
            'add_title' => $this->trans('Where should the new entry lead?', [], 'Modules.M4pmegamenu.Admin'),
            'add_desc' => $this->trans('Choose what the entry points at. It is added at the end of the bar.', [], 'Modules.M4pmegamenu.Admin'),
            'f_target' => $this->trans('Leads to', [], 'Modules.M4pmegamenu.Admin'),
            'f_url' => $this->trans('Address', [], 'Modules.M4pmegamenu.Admin'),
            'f_name' => $this->trans('Name on the bar', [], 'Modules.M4pmegamenu.Admin'),
            'f_sub' => $this->trans('Subtitle', [], 'Modules.M4pmegamenu.Admin'),
            'f_icon' => $this->trans('Icon', [], 'Modules.M4pmegamenu.Admin'),
            'f_badge' => $this->trans('Badge', [], 'Modules.M4pmegamenu.Admin'),
            'f_badge_text' => $this->trans('Badge text', [], 'Modules.M4pmegamenu.Admin'),
            'f_panel' => $this->trans('Panel under this entry', [], 'Modules.M4pmegamenu.Admin'),
            'f_active' => $this->trans('Entry active', [], 'Modules.M4pmegamenu.Admin'),
            'on_panel' => $this->trans('On', [], 'Modules.M4pmegamenu.Admin'),
            'off_panel' => $this->trans('Off', [], 'Modules.M4pmegamenu.Admin'),
            'on_active' => $this->trans('Visible', [], 'Modules.M4pmegamenu.Admin'),
            'off_active' => $this->trans('Hidden', [], 'Modules.M4pmegamenu.Admin'),
            'badge_none' => $this->trans('None', [], 'Modules.M4pmegamenu.Admin'),
            'badge_new' => $this->trans('New', [], 'Modules.M4pmegamenu.Admin'),
            'badge_sale' => $this->trans('Sale', [], 'Modules.M4pmegamenu.Admin'),
            'badge_hot' => $this->trans('Hot', [], 'Modules.M4pmegamenu.Admin'),
            'badge_free' => $this->trans('Free', [], 'Modules.M4pmegamenu.Admin'),
            'badge_custom' => $this->trans('Text of its own', [], 'Modules.M4pmegamenu.Admin'),
            'field_language' => $this->trans('Field language', [], 'Modules.M4pmegamenu.Admin'),
            'filled' => $this->trans('Filled in', [], 'Modules.M4pmegamenu.Admin'),
            'empty' => $this->trans('Empty', [], 'Modules.M4pmegamenu.Admin'),
            'empty_langs' => $this->trans('Empty languages: %count%', [], 'Modules.M4pmegamenu.Admin'),
            'all_filled' => $this->trans('All languages filled in', [], 'Modules.M4pmegamenu.Admin'),
            'vis_title' => $this->trans('Visibility and link', [], 'Modules.M4pmegamenu.Admin'),
            'vis_on' => $this->trans('Visible on', [], 'Modules.M4pmegamenu.Admin'),
            'dev_desktop' => $this->trans('Visible on a computer', [], 'Modules.M4pmegamenu.Admin'),
            'dev_phone' => $this->trans('Visible on a phone', [], 'Modules.M4pmegamenu.Admin'),
            'dev_none_error' => $this->trans('Tick at least one device, otherwise the entry shows nowhere.', [], 'Modules.M4pmegamenu.Admin'),
            'groups' => $this->trans('Customer groups', [], 'Modules.M4pmegamenu.Admin'),
            'groups_some' => $this->trans('Only the ticked groups see it.', [], 'Modules.M4pmegamenu.Admin'),
            'groups_all' => $this->trans('Nothing ticked: every group sees it.', [], 'Modules.M4pmegamenu.Admin'),
            'term' => $this->trans('Dates', [], 'Modules.M4pmegamenu.Admin'),
            'date_from' => $this->trans('From', [], 'Modules.M4pmegamenu.Admin'),
            'date_to' => $this->trans('To', [], 'Modules.M4pmegamenu.Admin'),
            'dates_clear' => $this->trans('Clear the dates', [], 'Modules.M4pmegamenu.Admin'),
            'dates_none' => $this->trans('No dates: the entry is always visible.', [], 'Modules.M4pmegamenu.Admin'),
            'dates_note' => $this->trans('The entry is visible %range%.', [], 'Modules.M4pmegamenu.Admin'),
            'range_from' => $this->trans('from %date%', [], 'Modules.M4pmegamenu.Admin'),
            'range_to' => $this->trans('until %date%', [], 'Modules.M4pmegamenu.Admin'),
            'date_order' => $this->trans('The end date is before the start date. Correct one of them.', [], 'Modules.M4pmegamenu.Admin'),
            'link' => $this->trans('Link', [], 'Modules.M4pmegamenu.Admin'),
            'blank' => $this->trans('Open in a new tab', [], 'Modules.M4pmegamenu.Admin'),
            'nofollow' => $this->trans('Do not pass authority to search engines (nofollow)', [], 'Modules.M4pmegamenu.Admin'),
            'dev_both' => $this->trans('Computer and phone', [], 'Modules.M4pmegamenu.Admin'),
            'dev_desk_only' => $this->trans('Computer only', [], 'Modules.M4pmegamenu.Admin'),
            'dev_phone_only' => $this->trans('Phone only', [], 'Modules.M4pmegamenu.Admin'),
            'groups_count' => $this->trans('customer groups: %count%', [], 'Modules.M4pmegamenu.Admin'),
            'search' => $this->trans('Search by name', [], 'Modules.M4pmegamenu.Admin'),
            'search_label' => $this->trans('Search', [], 'Modules.M4pmegamenu.Admin'),
            'kinds' => $this->trans('Kind', [], 'Modules.M4pmegamenu.Admin'),
            'more_kinds' => $this->trans('Other', [], 'Modules.M4pmegamenu.Admin'),
            'custom_label' => $this->trans('Address, e.g. /promotions or https://…', [], 'Modules.M4pmegamenu.Admin'),
            'custom_use' => $this->trans('Use this address', [], 'Modules.M4pmegamenu.Admin'),
            'use_kind' => $this->trans('Use: %kind%', [], 'Modules.M4pmegamenu.Admin'),
            'no_match' => $this->trans('Nothing matches „%query%”. Check the spelling or type fewer letters.', [], 'Modules.M4pmegamenu.Admin'),
            'loading' => $this->trans('Searching…', [], 'Modules.M4pmegamenu.Admin'),
            'search_error' => $this->trans('The list could not be loaded. Try again.', [], 'Modules.M4pmegamenu.Admin'),
            'top_category' => $this->trans('Main category', [], 'Modules.M4pmegamenu.Admin'),
            'in_path' => $this->trans('in: %path%', [], 'Modules.M4pmegamenu.Admin'),
            'inactive' => $this->trans('switched off in the catalogue', [], 'Modules.M4pmegamenu.Admin'),
            'not_chosen' => $this->trans('Not chosen', [], 'Modules.M4pmegamenu.Admin'),
            'icon_none' => $this->trans('No icon', [], 'Modules.M4pmegamenu.Admin'),
            'icon_search' => $this->trans('Search icons by name', [], 'Modules.M4pmegamenu.Admin'),
            'icon_empty' => $this->trans('No icon matches the name typed.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_category' => $this->trans('Customers land on the category page „%name%”.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_cms' => $this->trans('Customers land on the page „%name%”.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_cms_category' => $this->trans('Customers land on the list of pages „%name%”.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_product' => $this->trans('Customers land on the product page „%name%”.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_manufacturer' => $this->trans('Customers land on the brand page „%name%”.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_supplier' => $this->trans('Customers land on the supplier page „%name%”.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_all_manufacturers' => $this->trans('Customers land on the list of all brands.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_all_suppliers' => $this->trans('Customers land on the list of all suppliers.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_link' => $this->trans('Customers land on %url%.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_link_empty' => $this->trans('Type the address the entry leads to.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_label' => $this->trans('A heading without a link – a click opens nothing.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_target_missing' => $this->trans('The object is not in this shop any more. Choose another one.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_name_set' => $this->trans('The bar, the panel and the phone menu show „%name%”.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_name_object' => $this->trans('Empty name – the name „%name%” is used.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_name_required' => $this->trans('Empty name – the entry has nothing to show on the bar. Type a name.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_sub_set' => $this->trans('The subtitle stands under the name in the panel heading.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_sub_nopanel' => $this->trans('This entry has no panel, so the subtitle does not show.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_sub_catalogue' => $this->trans('Empty subtitle – the start of the description from the catalogue is used.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_sub_empty' => $this->trans('Empty subtitle – nothing shows under the name.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_icon_set' => $this->trans('The icon stands before the name on the bar and in the phone menu.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_icon_none' => $this->trans('No icon – the name stands on the bar alone.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_badge_set' => $this->trans('The badge „%name%” stands next to the name on the bar and on the phone.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_badge_none' => $this->trans('No badge – nothing shows next to the name.', [], 'Modules.M4pmegamenu.Admin'),
            'badge_text_help' => $this->trans('Empty field: %name%.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_panel_on' => $this->trans('On hover customers see the panel described below.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_panel_off' => $this->trans('The entry is a plain link – a click leads straight to „%name%”.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_active_on' => $this->trans('Customers see the entry on the bar.', [], 'Modules.M4pmegamenu.Admin'),
            'fx_active_off' => $this->trans('The entry is hidden – customers do not see it, the editor keeps it.', [], 'Modules.M4pmegamenu.Admin'),
            'lp_title' => $this->trans('Preview of the shop', [], 'Modules.M4pmegamenu.Admin'),
            'lp_aria' => $this->trans('Preview of the entry', [], 'Modules.M4pmegamenu.Admin'),
            'lp_bar' => $this->trans('Bar on a computer', [], 'Modules.M4pmegamenu.Admin'),
            'lp_panel' => $this->trans('Start of the panel', [], 'Modules.M4pmegamenu.Admin'),
            'lp_phone' => $this->trans('Menu on a phone', [], 'Modules.M4pmegamenu.Admin'),
            'lp_sub_catalogue' => $this->trans('Start of the description from the catalogue.', [], 'Modules.M4pmegamenu.Admin'),
            'lp_sub_none' => $this->trans('No subtitle.', [], 'Modules.M4pmegamenu.Admin'),
            'lp_plain' => $this->trans('No panel: a click on „%name%” leads straight to the page.', [], 'Modules.M4pmegamenu.Admin'),
            'lp_hidden' => $this->trans('The entry is hidden, so customers do not see it.', [], 'Modules.M4pmegamenu.Admin'),
            'lp_no_phone' => $this->trans('The entry does not show on a phone.', [], 'Modules.M4pmegamenu.Admin'),
            'lp_no_desktop' => $this->trans('The entry does not show on a computer.', [], 'Modules.M4pmegamenu.Admin'),
            'lp_pick' => $this->trans('Pick a field to see what it changes.', [], 'Modules.M4pmegamenu.Admin'),
            'lp_hl' => $this->trans('The highlighted place is what the current field changes.', [], 'Modules.M4pmegamenu.Admin'),
            'pb_none_catalogue' => $this->trans('The shop shows the subcategories from the catalogue.', [], 'Modules.M4pmegamenu.Admin'),
            'tile_of' => $this->trans('of %count%', [], 'Modules.M4pmegamenu.Admin'),
            'tile_hidden' => $this->trans('hidden: %count%', [], 'Modules.M4pmegamenu.Admin'),
            'tile_all_visible' => $this->trans('all visible', [], 'Modules.M4pmegamenu.Admin'),
            'panels_own' => $this->trans('own layout: %count%', [], 'Modules.M4pmegamenu.Admin'),
            'panels_tpl' => $this->trans('all from templates', [], 'Modules.M4pmegamenu.Admin'),
            'dev_all_note' => $this->trans('every entry', [], 'Modules.M4pmegamenu.Admin'),
            'dev_mix_desktop' => $this->trans('computer only: %count%', [], 'Modules.M4pmegamenu.Admin'),
            'dev_mix_phone' => $this->trans('phone only: %count%', [], 'Modules.M4pmegamenu.Admin'),
            'dev_rest' => $this->trans('the rest: both devices', [], 'Modules.M4pmegamenu.Admin'),
            'tpl_used' => $this->trans('in use: %count%', [], 'Modules.M4pmegamenu.Admin'),
            'changed' => $this->trans('Changes to save: %count%', [], 'Modules.M4pmegamenu.Admin'),
            'saving' => $this->trans('Saving…', [], 'Modules.M4pmegamenu.Admin'),
            'saved' => $this->trans('Saved', [], 'Modules.M4pmegamenu.Admin'),
            'discard' => $this->trans('Discard changes', [], 'Modules.M4pmegamenu.Admin'),
            'save' => $this->trans('Save changes', [], 'Modules.M4pmegamenu.Admin'),
            'discard_ask' => $this->trans('Discard every change?', [], 'Modules.M4pmegamenu.Admin'),
            'back' => $this->trans('Back', [], 'Modules.M4pmegamenu.Admin'),
            'discard_yes' => $this->trans('Yes, discard', [], 'Modules.M4pmegamenu.Admin'),
            'save_failed' => $this->trans('Nothing was saved. Correct the marked fields.', [], 'Modules.M4pmegamenu.Admin'),
            'save_error' => $this->trans('The menu could not be saved. Try again.', [], 'Modules.M4pmegamenu.Admin'),
            'live_selected' => $this->trans('Entry selected: %name%', [], 'Modules.M4pmegamenu.Admin'),
            'live_moved' => $this->trans('%name%: place %position% of %count%', [], 'Modules.M4pmegamenu.Admin'),
            'live_added' => $this->trans('Entry added at the end of the bar: %name%', [], 'Modules.M4pmegamenu.Admin'),
            'live_removed' => $this->trans('Entry deleted: %name%. The change waits for saving.', [], 'Modules.M4pmegamenu.Admin'),
            'live_discarded' => $this->trans('Changes discarded', [], 'Modules.M4pmegamenu.Admin'),
            'live_saved' => $this->trans('Menu saved', [], 'Modules.M4pmegamenu.Admin'),
        ];
    }

    /**
     * Texts of the panel builder script; plural texts hold their forms separated by |.
     *
     * @return array<string, string>
     */
    private function panelTexts(): array
    {
        return [
            'bt_links' => $this->trans('Links', [], 'Modules.M4pmegamenu.Admin'),
            'bt_category_tree' => $this->trans('Category tree', [], 'Modules.M4pmegamenu.Admin'),
            'bt_info_pages' => $this->trans('Information pages', [], 'Modules.M4pmegamenu.Admin'),
            'bt_heading' => $this->trans('Heading and separator', [], 'Modules.M4pmegamenu.Admin'),
            'bt_products' => $this->trans('Products', [], 'Modules.M4pmegamenu.Admin'),
            'bt_recommended' => $this->trans('Recommended product', [], 'Modules.M4pmegamenu.Admin'),
            'bt_brands' => $this->trans('Brands', [], 'Modules.M4pmegamenu.Admin'),
            'bt_banner' => $this->trans('Banner', [], 'Modules.M4pmegamenu.Admin'),
            'bt_text' => $this->trans('Text', [], 'Modules.M4pmegamenu.Admin'),
            'bt_downloads' => $this->trans('Files to download', [], 'Modules.M4pmegamenu.Admin'),
            'bt_sales_rep' => $this->trans('Sales representative', [], 'Modules.M4pmegamenu.Admin'),
            'pg_nav' => $this->trans('Navigation', [], 'Modules.M4pmegamenu.Admin'),
            'pg_products' => $this->trans('Products', [], 'Modules.M4pmegamenu.Admin'),
            'pg_content' => $this->trans('Content', [], 'Modules.M4pmegamenu.Admin'),
            'kind_attachment' => $this->trans('File', [], 'Modules.M4pmegamenu.Admin'),
            'n_blocks' => $this->trans('%count% block|%count% blocks', [], 'Modules.M4pmegamenu.Admin'),
            'n_products' => $this->trans('%count% product|%count% products', [], 'Modules.M4pmegamenu.Admin'),
            'n_uses' => $this->trans('Used by %count% entry|Used by %count% entries', [], 'Modules.M4pmegamenu.Admin'),
            'nopanel_title' => $this->trans('This entry has no panel', [], 'Modules.M4pmegamenu.Admin'),
            'nopanel_text' => $this->trans('Switch on „%field%” in the settings of the entry to build its panel.', [], 'Modules.M4pmegamenu.Admin'),
            'rail_label' => $this->trans('Blocks and templates', [], 'Modules.M4pmegamenu.Admin'),
            'sheet_label' => $this->trans('Settings of the selected element', [], 'Modules.M4pmegamenu.Admin'),
            'sheet_close' => $this->trans('Close the settings', [], 'Modules.M4pmegamenu.Admin'),
            'tb_label' => $this->trans('Panel template', [], 'Modules.M4pmegamenu.Admin'),
            'tb_template' => $this->trans('Template: %name%', [], 'Modules.M4pmegamenu.Admin'),
            'tb_follow' => $this->trans('The layout is changed in the template. Block settings changed here apply to this entry only.', [], 'Modules.M4pmegamenu.Admin'),
            'tb_editing' => $this->trans('You are editing the template: changes of the layout and blocks reach every entry that uses it (except blocks changed in an entry).', [], 'Modules.M4pmegamenu.Admin'),
            'tb_overrides' => $this->trans('Blocks changed in this entry: %count%.', [], 'Modules.M4pmegamenu.Admin'),
            'tb_edit' => $this->trans('Edit the template', [], 'Modules.M4pmegamenu.Admin'),
            'tb_edit_end' => $this->trans('Finish editing the template', [], 'Modules.M4pmegamenu.Admin'),
            'tb_detach' => $this->trans('Detach from the template', [], 'Modules.M4pmegamenu.Admin'),
            'tb_own' => $this->trans('Panel of this entry only', [], 'Modules.M4pmegamenu.Admin'),
            'tb_own_note' => $this->trans('Changes apply to this entry only.', [], 'Modules.M4pmegamenu.Admin'),
            'tb_save_as' => $this->trans('Save this panel as a template', [], 'Modules.M4pmegamenu.Admin'),
            'tb_name' => $this->trans('Template name', [], 'Modules.M4pmegamenu.Admin'),
            'tb_name_default' => $this->trans('Panel: %name%', [], 'Modules.M4pmegamenu.Admin'),
            'tb_name_required' => $this->trans('Type the name of the template.', [], 'Modules.M4pmegamenu.Admin'),
            'tb_save' => $this->trans('Save the template', [], 'Modules.M4pmegamenu.Admin'),
            'tb_rename' => $this->trans('Rename', [], 'Modules.M4pmegamenu.Admin'),
            'tb_rename_save' => $this->trans('Save the name', [], 'Modules.M4pmegamenu.Admin'),
            'tb_name_taken' => $this->trans('Another template already has this name. Choose a different one.', [], 'Modules.M4pmegamenu.Admin'),
            'bind_ask' => $this->trans('Replace the panel of this entry with the template „%name%”?', [], 'Modules.M4pmegamenu.Admin'),
            'bind_note' => $this->trans('The own layout of this entry disappears.', [], 'Modules.M4pmegamenu.Admin'),
            'bind_ok' => $this->trans('Replace the panel', [], 'Modules.M4pmegamenu.Admin'),
            'pal_title' => $this->trans('Blocks to add', [], 'Modules.M4pmegamenu.Admin'),
            'pro_badge' => $this->trans('PRO', [], 'Modules.M4pmegamenu.Admin'),
            'pro_title' => $this->trans('Available in the PRO version of the module', [], 'Modules.M4pmegamenu.Admin'),
            'pro_block' => $this->trans('This block comes from the PRO version of the module. It stays in the layout, but the shop does not show it.', [], 'Modules.M4pmegamenu.Admin'),
            'pro_more' => $this->trans('See the PRO version', [], 'Modules.M4pmegamenu.Admin'),
            'pro_soon' => $this->trans('Soon', [], 'Modules.M4pmegamenu.Admin'),
            'pro_entry_vis' => $this->trans('Customer groups and dates of the entry', [], 'Modules.M4pmegamenu.Admin'),
            'pro_link_vis' => $this->trans('Visibility of single links: on or off, devices, customer groups and dates', [], 'Modules.M4pmegamenu.Admin'),
            'pro_banner_dates' => $this->trans('Dates the banner shows between', [], 'Modules.M4pmegamenu.Admin'),
            'pro_tree' => $this->trans('Tabs, a list with a preview and products under the groups', [], 'Modules.M4pmegamenu.Admin'),
            'pal_locked' => $this->trans('The layout belongs to the template. Choose „Edit the template” to add blocks.', [], 'Modules.M4pmegamenu.Admin'),
            'pal_help' => $this->trans('Drag a block onto the canvas or click it to add it to the selected column.', [], 'Modules.M4pmegamenu.Admin'),
            'pal_templates' => $this->trans('Templates', [], 'Modules.M4pmegamenu.Admin'),
            'tpl_here' => $this->trans('Used in this entry.', [], 'Modules.M4pmegamenu.Admin'),
            'device_group' => $this->trans('Preview of the panel on a device', [], 'Modules.M4pmegamenu.Admin'),
            'dev_computer' => $this->trans('Computer view', [], 'Modules.M4pmegamenu.Admin'),
            'dev_phone_view' => $this->trans('Phone view', [], 'Modules.M4pmegamenu.Admin'),
            'row_add' => $this->trans('Add a row', [], 'Modules.M4pmegamenu.Admin'),
            'row_presets' => $this->trans('Layout of the new row. Column widths can be changed freely afterwards.', [], 'Modules.M4pmegamenu.Admin'),
            'row_name' => $this->trans('Row %n%', [], 'Modules.M4pmegamenu.Admin'),
            'row_up' => $this->trans('Move row %n% up', [], 'Modules.M4pmegamenu.Admin'),
            'row_down' => $this->trans('Move row %n% down', [], 'Modules.M4pmegamenu.Admin'),
            'row_phone' => $this->trans('On a phone the columns stack one under another.', [], 'Modules.M4pmegamenu.Admin'),
            'row_full' => $this->trans('12 of 12 units', [], 'Modules.M4pmegamenu.Admin'),
            'row_units' => $this->trans('%used% of 12 units, free: %free%', [], 'Modules.M4pmegamenu.Admin'),
            'row_width' => $this->trans('Width of the row', [], 'Modules.M4pmegamenu.Admin'),
            'row_width_free' => $this->trans('Columns take %used% of 12 units, free: %free%.', [], 'Modules.M4pmegamenu.Admin'),
            'row_full_add' => $this->trans('The row is full: columns take 12 of 12 units. Make a column narrower to make room for a new one.', [], 'Modules.M4pmegamenu.Admin'),
            'col_name' => $this->trans('Column %n%', [], 'Modules.M4pmegamenu.Admin'),
            'of_12' => $this->trans('%n% of 12', [], 'Modules.M4pmegamenu.Admin'),
            'col_in_row' => $this->trans('Column %col% in row %row%', [], 'Modules.M4pmegamenu.Admin'),
            'col_add' => $this->trans('Add a column', [], 'Modules.M4pmegamenu.Admin'),
            'col_add_short' => $this->trans('Column', [], 'Modules.M4pmegamenu.Admin'),
            'col_empty' => $this->trans('Empty column.', [], 'Modules.M4pmegamenu.Admin'),
            'col_empty_drop' => $this->trans('Empty column. Drag a block here or pick it from the palette.', [], 'Modules.M4pmegamenu.Admin'),
            'col_handle' => $this->trans('Width of column %col% in row %row%: %width% of 12. The left and right arrows change the width.', [], 'Modules.M4pmegamenu.Admin'),
            'col_handle_title' => $this->trans('Drag to change the width', [], 'Modules.M4pmegamenu.Admin'),
            'col_content' => $this->trans('Content of the column', [], 'Modules.M4pmegamenu.Admin'),
            'col_content_note' => $this->trans('in this column. On a phone the columns stack one under another.', [], 'Modules.M4pmegamenu.Admin'),
            'canvas_empty' => $this->trans('The panel is empty. Add the first row.', [], 'Modules.M4pmegamenu.Admin'),
            'canvas_empty_phone' => $this->trans('The panel is empty. Switch the view to Computer to add rows.', [], 'Modules.M4pmegamenu.Admin'),
            'col_add_to' => $this->trans('Add a column to row %n% (free: %free% of 12)', [], 'Modules.M4pmegamenu.Admin'),
            'tpl_delete' => $this->trans('Delete the template %name%', [], 'Modules.M4pmegamenu.Admin'),
            'tpl_delete_ask' => $this->trans('Delete the template „%name%”?', [], 'Modules.M4pmegamenu.Admin'),
            'tpl_delete_note' => $this->trans('No entry uses it. The change waits for saving.', [], 'Modules.M4pmegamenu.Admin'),
            'tpl_delete_ok' => $this->trans('Delete template', [], 'Modules.M4pmegamenu.Admin'),
            'live_tpl_deleted' => $this->trans('Template deleted: %name%. The change waits for saving.', [], 'Modules.M4pmegamenu.Admin'),
            'canvas_empty_tpl' => $this->trans('The panel is empty. The template has no rows.', [], 'Modules.M4pmegamenu.Admin'),
            'undo' => $this->trans('Undo', [], 'Modules.M4pmegamenu.Admin'),
            'undo_row' => $this->trans('Row %n% deleted.', [], 'Modules.M4pmegamenu.Admin'),
            'undo_col' => $this->trans('Column %n% deleted (%blocks%).', [], 'Modules.M4pmegamenu.Admin'),
            'undo_block' => $this->trans('Block „%name%” deleted.', [], 'Modules.M4pmegamenu.Admin'),
            'ghost_desk' => $this->trans('Hidden on a computer.', [], 'Modules.M4pmegamenu.Admin'),
            'ghost_phone' => $this->trans('Hidden on a phone.', [], 'Modules.M4pmegamenu.Admin'),
            'dev_hidden' => $this->trans('Hidden block', [], 'Modules.M4pmegamenu.Admin'),
            'ov_mark' => $this->trans('Changed', [], 'Modules.M4pmegamenu.Admin'),
            'ov_mark_sr' => $this->trans('in this entry', [], 'Modules.M4pmegamenu.Admin'),
            'ov_mark_long' => $this->trans('Changed in this entry', [], 'Modules.M4pmegamenu.Admin'),
            'ov_restore' => $this->trans('Restore from the template', [], 'Modules.M4pmegamenu.Admin'),
            'ov_restore_short' => $this->trans('Restore', [], 'Modules.M4pmegamenu.Admin'),
            'ov_restore_sr' => $this->trans('from the template', [], 'Modules.M4pmegamenu.Admin'),
            'ov_note_changed' => $this->trans('This block is changed in this entry. The template has another version.', [], 'Modules.M4pmegamenu.Admin'),
            'ov_note_from_tpl' => $this->trans('The block comes from the template. A change here applies to this entry only.', [], 'Modules.M4pmegamenu.Admin'),
            'lock_block' => $this->trans('The layout belongs to the template. To move or delete the block, choose „Edit the template”.', [], 'Modules.M4pmegamenu.Admin'),
            'lock_col' => $this->trans('The layout belongs to the template. To change, move or delete the column, choose „Edit the template”.', [], 'Modules.M4pmegamenu.Admin'),
            'lock_row' => $this->trans('The layout belongs to the template. To move or delete the row, choose „Edit the template”.', [], 'Modules.M4pmegamenu.Admin'),
            'b_up' => $this->trans('Move the block up', [], 'Modules.M4pmegamenu.Admin'),
            'b_down' => $this->trans('Move the block down', [], 'Modules.M4pmegamenu.Admin'),
            'b_prev' => $this->trans('Move the block to the previous column', [], 'Modules.M4pmegamenu.Admin'),
            'b_next' => $this->trans('Move the block to the next column', [], 'Modules.M4pmegamenu.Admin'),
            'b_del' => $this->trans('Delete the block', [], 'Modules.M4pmegamenu.Admin'),
            'c_left' => $this->trans('Move the column left', [], 'Modules.M4pmegamenu.Admin'),
            'c_right' => $this->trans('Move the column right', [], 'Modules.M4pmegamenu.Admin'),
            'c_del' => $this->trans('Delete the column', [], 'Modules.M4pmegamenu.Admin'),
            'r_up' => $this->trans('Move the row up', [], 'Modules.M4pmegamenu.Admin'),
            'r_down' => $this->trans('Move the row down', [], 'Modules.M4pmegamenu.Admin'),
            'r_del' => $this->trans('Delete the row', [], 'Modules.M4pmegamenu.Admin'),
            'width_label' => $this->trans('Width: %n% of 12', [], 'Modules.M4pmegamenu.Admin'),
            'width_dec' => $this->trans('Make the column narrower', [], 'Modules.M4pmegamenu.Admin'),
            'width_inc' => $this->trans('Make the column wider', [], 'Modules.M4pmegamenu.Admin'),
            'width_free' => $this->trans('Free in the row: %n% of 12.', [], 'Modules.M4pmegamenu.Admin'),
            'width_full' => $this->trans('The row is full: the other columns take %n% of 12. Make another column narrower to widen this one.', [], 'Modules.M4pmegamenu.Admin'),
            'width_min' => $this->trans('The narrowest column is 1 of 12.', [], 'Modules.M4pmegamenu.Admin'),
            'width_max' => $this->trans('A row has 12 units and the other columns take %others%. The widest this column can be is %max%. Make another column narrower to widen this one.', [], 'Modules.M4pmegamenu.Admin'),
            'width_now' => $this->trans('Column width: %n% of 12', [], 'Modules.M4pmegamenu.Admin'),
            'limit_rows' => $this->trans('A panel holds at most %max% rows.', [], 'Modules.M4pmegamenu.Admin'),
            'limit_cols' => $this->trans('A row holds at most %max% columns.', [], 'Modules.M4pmegamenu.Admin'),
            'block_add' => $this->trans('Add a block', [], 'Modules.M4pmegamenu.Admin'),
            'block_types' => $this->trans('Block to add', [], 'Modules.M4pmegamenu.Admin'),
            'inner_presets' => $this->trans('Columns of the row inside the column. Their widths split the width of the column into 12 units.', [], 'Modules.M4pmegamenu.Admin'),
            'limit_inner' => $this->trans('A column holds at most %max% rows.', [], 'Modules.M4pmegamenu.Admin'),
            'limit_panel' => $this->trans('A panel holds at most %max% blocks. Delete a block first.', [], 'Modules.M4pmegamenu.Admin'),
            'inner_note' => $this->trans('This row stands in column %col% of row %row%. Its columns split the width of that column into 12 units.', [], 'Modules.M4pmegamenu.Admin'),
            'col_add_row' => $this->trans('Add a column to row %n%', [], 'Modules.M4pmegamenu.Admin'),
            'col_add_width' => $this->trans('Width of the new column', [], 'Modules.M4pmegamenu.Admin'),
            'col_add_shrinks' => $this->trans('To make room, these columns get narrower:', [], 'Modules.M4pmegamenu.Admin'),
            'shrink_line' => $this->trans('Column %n%: %from% → %to%', [], 'Modules.M4pmegamenu.Admin'),
            'col_add_fits' => $this->trans('The new column fits in the free units. The other columns keep their width.', [], 'Modules.M4pmegamenu.Admin'),
            'undo_col_added' => $this->trans('Column added to row %n%.', [], 'Modules.M4pmegamenu.Admin'),
            'live_place_at' => $this->trans('Place %n% of %count% in the column', [], 'Modules.M4pmegamenu.Admin'),
            'limit_blocks' => $this->trans('A column holds at most %max% blocks. Move a block to another column first.', [], 'Modules.M4pmegamenu.Admin'),
            'list_full' => $this->trans('The list holds at most %max% items.', [], 'Modules.M4pmegamenu.Admin'),
            'need_row' => $this->trans('Add a row first, then a block.', [], 'Modules.M4pmegamenu.Admin'),
            'show_on' => $this->trans('Show the block', [], 'Modules.M4pmegamenu.Admin'),
            'show_desk' => $this->trans('On a computer', [], 'Modules.M4pmegamenu.Admin'),
            'show_phone' => $this->trans('On a phone', [], 'Modules.M4pmegamenu.Admin'),
            'show_help' => $this->trans('Tick the devices on which customers see the block.', [], 'Modules.M4pmegamenu.Admin'),
            'f_heading' => $this->trans('Title above the block', [], 'Modules.M4pmegamenu.Admin'),
            'no_title' => $this->trans('No title', [], 'Modules.M4pmegamenu.Admin'),
            'f_links' => $this->trans('Links', [], 'Modules.M4pmegamenu.Admin'),
            'link_label' => $this->trans('Name of the link', [], 'Modules.M4pmegamenu.Admin'),
            'link_url' => $this->trans('Address, e.g. /promotions', [], 'Modules.M4pmegamenu.Admin'),
            'link_label_n' => $this->trans('Name of link %n%', [], 'Modules.M4pmegamenu.Admin'),
            'link_url_n' => $this->trans('Address of link %n%', [], 'Modules.M4pmegamenu.Admin'),
            'link_icon_n' => $this->trans('Icon of link %n%', [], 'Modules.M4pmegamenu.Admin'),
            'link_up_n' => $this->trans('Move link %n% up', [], 'Modules.M4pmegamenu.Admin'),
            'link_del_n' => $this->trans('Delete link %n%', [], 'Modules.M4pmegamenu.Admin'),
            'link_add' => $this->trans('Add a link', [], 'Modules.M4pmegamenu.Admin'),
            'links_none' => $this->trans('No links. Add the first one.', [], 'Modules.M4pmegamenu.Admin'),
            'nofollow_short' => $this->trans('nofollow', [], 'Modules.M4pmegamenu.Admin'),
            'link_noname' => $this->trans('Link without a name', [], 'Modules.M4pmegamenu.Admin'),
            'links_empty' => $this->trans('No links. Add them in the settings of the block.', [], 'Modules.M4pmegamenu.Admin'),
            'lv_title' => $this->trans('Visibility', [], 'Modules.M4pmegamenu.Admin'),
            'lv_title_n' => $this->trans('Visibility of link %n%', [], 'Modules.M4pmegamenu.Admin'),
            'lv_active' => $this->trans('Link active', [], 'Modules.M4pmegamenu.Admin'),
            'lv_on' => $this->trans('Shown', [], 'Modules.M4pmegamenu.Admin'),
            'lv_off' => $this->trans('Not visible', [], 'Modules.M4pmegamenu.Admin'),
            'lv_devices' => $this->trans('Shown on', [], 'Modules.M4pmegamenu.Admin'),
            'lv_dev_none' => $this->trans('Tick at least one device, otherwise the link shows nowhere.', [], 'Modules.M4pmegamenu.Admin'),
            'lv_groups_some' => $this->trans('Only the ticked groups see the link.', [], 'Modules.M4pmegamenu.Admin'),
            'lv_groups_all' => $this->trans('Nothing ticked: every group sees the link.', [], 'Modules.M4pmegamenu.Admin'),
            'lv_dates_none' => $this->trans('No dates: the link is always visible.', [], 'Modules.M4pmegamenu.Admin'),
            'lv_dates_note' => $this->trans('The link is visible %range%.', [], 'Modules.M4pmegamenu.Admin'),
            'lv_always' => $this->trans('Always, on every device', [], 'Modules.M4pmegamenu.Admin'),
            'f_tree_from' => $this->trans('From which category', [], 'Modules.M4pmegamenu.Admin'),
            'cat_item' => $this->trans('Category of this entry', [], 'Modules.M4pmegamenu.Admin'),
            'cat_chosen' => $this->trans('Chosen category', [], 'Modules.M4pmegamenu.Admin'),
            'cat_item_help' => $this->trans('Each entry shows its own subcategories – here „%name%”.', [], 'Modules.M4pmegamenu.Admin'),
            'cat_pick' => $this->trans('Category', [], 'Modules.M4pmegamenu.Admin'),
            'f_category' => $this->trans('Category', [], 'Modules.M4pmegamenu.Admin'),
            'f_depth' => $this->trans('Levels', [], 'Modules.M4pmegamenu.Admin'),
            'depth_1' => $this->trans('One: subcategories only', [], 'Modules.M4pmegamenu.Admin'),
            'depth_2' => $this->trans('Two: subcategories and their content', [], 'Modules.M4pmegamenu.Admin'),
            'f_max_groups' => $this->trans('At most groups', [], 'Modules.M4pmegamenu.Admin'),
            'zero_no_limit' => $this->trans('0 means no limit.', [], 'Modules.M4pmegamenu.Admin'),
            'f_per_group' => $this->trans('Items under a group', [], 'Modules.M4pmegamenu.Admin'),
            'zero_hides' => $this->trans('0 hides the list under a group.', [], 'Modules.M4pmegamenu.Admin'),
            'f_columns' => $this->trans('Groups side by side', [], 'Modules.M4pmegamenu.Admin'),
            'cols_1' => $this->trans('One column', [], 'Modules.M4pmegamenu.Admin'),
            'cols_2' => $this->trans('Two columns', [], 'Modules.M4pmegamenu.Admin'),
            'cols_3' => $this->trans('Three columns', [], 'Modules.M4pmegamenu.Admin'),
            'cols_4' => $this->trans('Four columns', [], 'Modules.M4pmegamenu.Admin'),
            'f_display' => $this->trans('Way of showing', [], 'Modules.M4pmegamenu.Admin'),
            'disp_columns' => $this->trans('Columns', [], 'Modules.M4pmegamenu.Admin'),
            'disp_tabs' => $this->trans('Tabs', [], 'Modules.M4pmegamenu.Admin'),
            'disp_split' => $this->trans('List with a preview', [], 'Modules.M4pmegamenu.Admin'),
            'disp_help_columns' => $this->trans('All groups stand side by side.', [], 'Modules.M4pmegamenu.Admin'),
            'disp_help_tabs' => $this->trans('Groups are tabs; customers switch between them.', [], 'Modules.M4pmegamenu.Admin'),
            'disp_help_split' => $this->trans('A list of groups on the left, the content of the pointed group on the right.', [], 'Modules.M4pmegamenu.Admin'),
            'tree_display' => $this->trans('Way of showing: %name%.', [], 'Modules.M4pmegamenu.Admin'),
            'f_counts' => $this->trans('Number of products', [], 'Modules.M4pmegamenu.Admin'),
            'counts_label' => $this->trans('Show the number next to the groups and in the panel heading', [], 'Modules.M4pmegamenu.Admin'),
            'tree_no_item' => $this->trans('This entry does not lead to a category, so the block has nothing to show. Choose a category.', [], 'Modules.M4pmegamenu.Admin'),
            'tree_pick' => $this->trans('Choose the category in the settings of the block.', [], 'Modules.M4pmegamenu.Admin'),
            'tree_none' => $this->trans('The category „%name%” has no active subcategories.', [], 'Modules.M4pmegamenu.Admin'),
            'loading_preview' => $this->trans('Loading the catalogue…', [], 'Modules.M4pmegamenu.Admin'),
            'preview_failed' => $this->trans('The catalogue could not be loaded. Reload the page.', [], 'Modules.M4pmegamenu.Admin'),
            'src_category' => $this->trans('From a category', [], 'Modules.M4pmegamenu.Admin'),
            'src_chosen' => $this->trans('Chosen by hand', [], 'Modules.M4pmegamenu.Admin'),
            'range_help' => $this->trans('From %min% to %max%.', [], 'Modules.M4pmegamenu.Admin'),
            'f_brand_source' => $this->trans('Where the brands come from', [], 'Modules.M4pmegamenu.Admin'),
            'f_chosen_brands' => $this->trans('Chosen brands', [], 'Modules.M4pmegamenu.Admin'),
            'f_limit_brands' => $this->trans('At most logos', [], 'Modules.M4pmegamenu.Admin'),
            'brands_none' => $this->trans('No brands chosen. Add them in the settings of the block.', [], 'Modules.M4pmegamenu.Admin'),
            'brands_cat' => $this->trans('Brands of the products in the category „%name%” – the shop shows them after saving.', [], 'Modules.M4pmegamenu.Admin'),
            'ids_add' => $this->trans('Add', [], 'Modules.M4pmegamenu.Admin'),
            'ids_empty' => $this->trans('Nothing chosen yet.', [], 'Modules.M4pmegamenu.Admin'),
            'ids_full' => $this->trans('The list holds at most %max% items. Remove one to add another.', [], 'Modules.M4pmegamenu.Admin'),
            'move_up_item' => $this->trans('Move up: %name%', [], 'Modules.M4pmegamenu.Admin'),
            'remove_item' => $this->trans('Remove: %name%', [], 'Modules.M4pmegamenu.Admin'),
            'pick_none' => $this->trans('Type a name to search.', [], 'Modules.M4pmegamenu.Admin'),
            'f_image' => $this->trans('Image', [], 'Modules.M4pmegamenu.Admin'),
            'img_none' => $this->trans('No image', [], 'Modules.M4pmegamenu.Admin'),
            'img_info' => $this->trans('JPG, PNG, WebP or GIF, at most 3 MB.', [], 'Modules.M4pmegamenu.Admin'),
            'img_busy' => $this->trans('Uploading…', [], 'Modules.M4pmegamenu.Admin'),
            'img_choose' => $this->trans('Choose an image', [], 'Modules.M4pmegamenu.Admin'),
            'img_change' => $this->trans('Change the image', [], 'Modules.M4pmegamenu.Admin'),
            'img_remove' => $this->trans('Remove the image', [], 'Modules.M4pmegamenu.Admin'),
            'img_type' => $this->trans('Choose an image in JPG, PNG, WebP or GIF format.', [], 'Modules.M4pmegamenu.Admin'),
            'img_big' => $this->trans('The image is too large – at most 3 MB.', [], 'Modules.M4pmegamenu.Admin'),
            'img_failed' => $this->trans('The image could not be uploaded. Try again.', [], 'Modules.M4pmegamenu.Admin'),
            'f_title' => $this->trans('Title', [], 'Modules.M4pmegamenu.Admin'),
            'f_alt' => $this->trans('Description of the image', [], 'Modules.M4pmegamenu.Admin'),
            'f_alt_help' => $this->trans('Read out by screen readers when the banner has no title and no text. Say what the image shows.', [], 'Modules.M4pmegamenu.Admin'),
            'f_text' => $this->trans('Text', [], 'Modules.M4pmegamenu.Admin'),
            'f_cta' => $this->trans('Text on the button', [], 'Modules.M4pmegamenu.Admin'),
            'f_cta_url' => $this->trans('Address of the button', [], 'Modules.M4pmegamenu.Admin'),
            'f_term' => $this->trans('Dates', [], 'Modules.M4pmegamenu.Admin'),
            'banner_dates' => $this->trans('The banner is visible %range%.', [], 'Modules.M4pmegamenu.Admin'),
            'banner_always' => $this->trans('No dates: the banner is always visible.', [], 'Modules.M4pmegamenu.Admin'),
            'banner_title_ph' => $this->trans('Title of the banner', [], 'Modules.M4pmegamenu.Admin'),
            'rte_toolbar' => $this->trans('Formatting', [], 'Modules.M4pmegamenu.Admin'),
            'rte_bold' => $this->trans('Bold', [], 'Modules.M4pmegamenu.Admin'),
            'rte_italic' => $this->trans('Italics', [], 'Modules.M4pmegamenu.Admin'),
            'rte_ul' => $this->trans('Bulleted list', [], 'Modules.M4pmegamenu.Admin'),
            'rte_ol' => $this->trans('Numbered list', [], 'Modules.M4pmegamenu.Admin'),
            'rte_link' => $this->trans('Link', [], 'Modules.M4pmegamenu.Admin'),
            'rte_unlink' => $this->trans('Remove the link', [], 'Modules.M4pmegamenu.Admin'),
            'rte_url' => $this->trans('Address of the link', [], 'Modules.M4pmegamenu.Admin'),
            'rte_link_ok' => $this->trans('Insert the link', [], 'Modules.M4pmegamenu.Admin'),
            'rte_help' => $this->trans('Formatting available: bold, italics, lists and links.', [], 'Modules.M4pmegamenu.Admin'),
            'text_empty' => $this->trans('The text is empty. Type it in the settings of the block.', [], 'Modules.M4pmegamenu.Admin'),
            'f_cms_category' => $this->trans('Category of pages', [], 'Modules.M4pmegamenu.Admin'),
            'f_limit_pages' => $this->trans('At most pages', [], 'Modules.M4pmegamenu.Admin'),
            'pages_pick' => $this->trans('Choose the category of pages in the settings of the block.', [], 'Modules.M4pmegamenu.Admin'),
            'pages_none' => $this->trans('The category „%name%” has no active pages.', [], 'Modules.M4pmegamenu.Admin'),
            'f_heading_text' => $this->trans('Text of the heading', [], 'Modules.M4pmegamenu.Admin'),
            'heading_ph' => $this->trans('No text: the separator alone', [], 'Modules.M4pmegamenu.Admin'),
            'heading_empty' => $this->trans('Heading', [], 'Modules.M4pmegamenu.Admin'),
            'f_separator' => $this->trans('Separator', [], 'Modules.M4pmegamenu.Admin'),
            'separator_label' => $this->trans('Show a line under the heading', [], 'Modules.M4pmegamenu.Admin'),
            'url_invalid' => $this->trans('Type an address starting with / or https://. Addresses such as javascript: are not allowed.', [], 'Modules.M4pmegamenu.Admin'),
            'live_selected_node' => $this->trans('Selected: %name%', [], 'Modules.M4pmegamenu.Admin'),
            'live_phone' => $this->trans('Preview on a phone', [], 'Modules.M4pmegamenu.Admin'),
            'live_desk' => $this->trans('Preview on a computer', [], 'Modules.M4pmegamenu.Admin'),
            'live_block_added' => $this->trans('Block „%name%” added to column %col% in row %row%', [], 'Modules.M4pmegamenu.Admin'),
            'live_block_at' => $this->trans('%name%: column %col% in row %row%, place %pos% of %count%', [], 'Modules.M4pmegamenu.Admin'),
            'live_row_added' => $this->trans('Row %n% added: %layout%', [], 'Modules.M4pmegamenu.Admin'),
            'live_row_at' => $this->trans('Row %n% of %count%', [], 'Modules.M4pmegamenu.Admin'),
            'live_col_at' => $this->trans('Column %n% of %count%', [], 'Modules.M4pmegamenu.Admin'),
            'live_col_added' => $this->trans('Column of width %n% of 12 added', [], 'Modules.M4pmegamenu.Admin'),
            'live_row_deleted' => $this->trans('Row deleted', [], 'Modules.M4pmegamenu.Admin'),
            'live_col_deleted' => $this->trans('Column deleted', [], 'Modules.M4pmegamenu.Admin'),
            'live_block_deleted' => $this->trans('Block deleted', [], 'Modules.M4pmegamenu.Admin'),
            'live_undone' => $this->trans('Undone', [], 'Modules.M4pmegamenu.Admin'),
            'live_restored' => $this->trans('Block restored from the template', [], 'Modules.M4pmegamenu.Admin'),
            'live_tpl_edit' => $this->trans('You are editing the template', [], 'Modules.M4pmegamenu.Admin'),
            'live_tpl_edit_end' => $this->trans('Template editing finished', [], 'Modules.M4pmegamenu.Admin'),
            'live_detached' => $this->trans('Panel detached from the template: the entry now has its own copy', [], 'Modules.M4pmegamenu.Admin'),
            'live_tpl_saved' => $this->trans('Template „%name%” saved. This entry is bound to it.', [], 'Modules.M4pmegamenu.Admin'),
            'live_tpl_renamed' => $this->trans('Template renamed: %name%. The change waits for saving.', [], 'Modules.M4pmegamenu.Admin'),
            'live_bound' => $this->trans('The panel now uses the template „%name%”', [], 'Modules.M4pmegamenu.Admin'),
            'live_added_item' => $this->trans('Added: %name%', [], 'Modules.M4pmegamenu.Admin'),
            'live_img' => $this->trans('Image uploaded', [], 'Modules.M4pmegamenu.Admin'),
            'live_img_removed' => $this->trans('Image removed', [], 'Modules.M4pmegamenu.Admin'),
        ];
    }

    /**
     * The "Look and behaviour" tab in the shape of the admin kit page: cards of settings fields.
     *
     * @return array<string, mixed>
     */
    private function settingsPage(): array
    {
        $v = array_merge(M4pMenuOptions::read(), $this->postedOptions);
        $idLang = (int) $this->context->language->id;
        $barOnly = $this->trans('Applies to the menu bar look only.', [], 'Modules.M4pmegamenu.Admin');
        $mounts = [];
        foreach (M4p_MegaMenu::MOUNTS as $mount) {
            $mounts[] = ['value' => $mount, 'label' => $mount];
        }
        $select = function (string $name, string $label, array $options, string $help = '') use ($v): array {
            return ['type' => 'select', 'name' => 'm4p_' . $name, 'label' => $label, 'options' => $options, 'value' => (string) $v[$name], 'help' => $help];
        };
        $ms = $this->trans('ms', [], 'Modules.M4pmegamenu.Admin');

        return [
            'id' => 'm4p-megamenu',
            'lang_id' => $idLang,
            'languages' => [['id' => $idLang, 'iso' => (string) $this->context->language->iso_code, 'name' => (string) $this->context->language->name]],
            'action' => $this->context->link->getAdminLink('AdminM4pMenu'),
            'submit_name' => 'submitM4pMenuSettings',
            'i18n' => [
                'changed' => $this->trans('Changes to save: %count%', [], 'Modules.M4pmegamenu.Admin'),
                'saving' => $this->trans('Saving…', [], 'Modules.M4pmegamenu.Admin'),
                'discard' => $this->trans('Discard changes', [], 'Modules.M4pmegamenu.Admin'),
                'save' => $this->trans('Save changes', [], 'Modules.M4pmegamenu.Admin'),
                'on' => $this->trans('On', [], 'Modules.M4pmegamenu.Admin'),
                'off' => $this->trans('Off', [], 'Modules.M4pmegamenu.Admin'),
            ],
            'cards' => [
                [
                    'title' => $this->trans('Placement', [], 'Modules.M4pmegamenu.Admin'),
                    'fields' => [
                        $select('mode', $this->trans('Module role', [], 'Modules.M4pmegamenu.Admin'), [
                            ['value' => M4p_MegaMenu::MODE_MENU, 'label' => $this->trans('Draws the menu and its panels', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => M4p_MegaMenu::MODE_DATA, 'label' => $this->trans('Publishes the menu data for the theme', [], 'Modules.M4pmegamenu.Admin')],
                        ], $this->trans('With the menu data only, the theme draws the menu itself.', [], 'Modules.M4pmegamenu.Admin')),
                        $select('hook', $this->trans('Hook the theme draws it on', [], 'Modules.M4pmegamenu.Admin'), $mounts, $this->trans('A theme that calls no hook from this list places the menu itself with {widget name=\'m4p_megamenu\'}.', [], 'Modules.M4pmegamenu.Admin')),
                    ],
                ],
                [
                    'title' => $this->trans('Layout', [], 'Modules.M4pmegamenu.Admin'),
                    'fields' => [
                        $select('style', $this->trans('Look of the menu', [], 'Modules.M4pmegamenu.Admin'), [
                            ['value' => M4p_MegaMenu::STYLE_BAR, 'label' => $this->trans('Menu bar with a panel under each entry', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => M4p_MegaMenu::STYLE_ROW, 'label' => $this->trans('Category row with a full-width panel', [], 'Modules.M4pmegamenu.Admin')],
                        ], $this->trans('In the category row, entries with a panel open it and the others stand on the right as links. The look comes from the theme.', [], 'Modules.M4pmegamenu.Admin')),
                        $select('bar_position', $this->trans('Menu bar position', [], 'Modules.M4pmegamenu.Admin'), [
                            ['value' => 'content', 'label' => $this->trans('In line with the page content', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => 'center', 'label' => $this->trans('Centred', [], 'Modules.M4pmegamenu.Admin')],
                        ], $barOnly),
                        $select('align', $this->trans('Panel width', [], 'Modules.M4pmegamenu.Admin'), [
                            ['value' => 'entry', 'label' => $this->trans('As wide as its contents, from the entry', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => 'full', 'label' => $this->trans('Across the menu', [], 'Modules.M4pmegamenu.Admin')],
                        ], $barOnly),
                    ],
                ],
                [
                    'title' => $this->trans('Opening', [], 'Modules.M4pmegamenu.Admin'),
                    'fields' => [
                        $select('trigger', $this->trans('Panel opens', [], 'Modules.M4pmegamenu.Admin'), [
                            ['value' => 'hover', 'label' => $this->trans('On hover and on keyboard focus', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => 'click', 'label' => $this->trans('On click', [], 'Modules.M4pmegamenu.Admin')],
                        ], $barOnly),
                        ['type' => 'number', 'name' => 'm4p_open_delay', 'label' => $this->trans('Opens after', [], 'Modules.M4pmegamenu.Admin'), 'value' => (string) $v['open_delay'], 'min' => 0, 'max' => M4pMenuOptions::DELAY_MAX, 'unit' => $ms, 'help' => $this->trans('Time from pointing at an entry to the panel opening, from 0 to 2000.', [], 'Modules.M4pmegamenu.Admin')],
                        ['type' => 'number', 'name' => 'm4p_close_delay', 'label' => $this->trans('Closes after', [], 'Modules.M4pmegamenu.Admin'), 'value' => (string) $v['close_delay'], 'min' => 0, 'max' => M4pMenuOptions::DELAY_MAX, 'unit' => $ms, 'help' => $this->trans('Time from leaving the panel to its closing, from 0 to 2000.', [], 'Modules.M4pmegamenu.Admin')],
                        $select('anim', $this->trans('Animation', [], 'Modules.M4pmegamenu.Admin'), [
                            ['value' => 'none', 'label' => $this->trans('None', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => 'fade', 'label' => $this->trans('Fade in', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => 'slide', 'label' => $this->trans('Slide down', [], 'Modules.M4pmegamenu.Admin')],
                        ], $barOnly),
                    ],
                ],
                [
                    'title' => $this->trans('Texts in panels', [], 'Modules.M4pmegamenu.Admin'),
                    'fields' => [
                        $select('category_lead', $this->trans('Subtitle of a category in a panel', [], 'Modules.M4pmegamenu.Admin'), [
                            ['value' => '', 'label' => $this->trans('Only what the menu editor holds', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => 'description', 'label' => $this->trans('Category description', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => 'additional_description', 'label' => $this->trans('Additional description of the category', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => 'meta_description', 'label' => $this->trans('Meta description of the category', [], 'Modules.M4pmegamenu.Admin')],
                        ], $this->trans('Tags are removed and the text is cut to 160 characters. A subtitle entered in the menu editor is kept.', [], 'Modules.M4pmegamenu.Admin')),
                        $select('product_lead', $this->trans('Subtitle of a product in a panel', [], 'Modules.M4pmegamenu.Admin'), [
                            ['value' => '', 'label' => $this->trans('Only what the menu editor holds', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => 'description_short', 'label' => $this->trans('Short description of the product', [], 'Modules.M4pmegamenu.Admin')],
                            ['value' => 'meta_description', 'label' => $this->trans('Meta description of the product', [], 'Modules.M4pmegamenu.Admin')],
                        ]),
                    ],
                ],
            ],
        ];
    }

    /**
     * Static parts and texts of the "Tools" tab; the lists come from toolsState.
     *
     * @return array<string, mixed>
     */
    private function toolsPage(): array
    {
        $url = $this->context->link->getAdminLink('AdminM4pMenu');
        $cards = [];
        $script = [];
        foreach (M4pMenuExtensions::tools() as $tools) {
            $page = $tools->page($this);
            $cards[] = $page;
            $script += $page['script'];
        }

        return [
            'cards' => $cards,
            'data' => json_encode([
                'url' => $url,
                'token' => $this->token,
                'canEdit' => $this->access('edit'),
                'canDelete' => $this->access('delete'),
                'maxBytes' => M4pMenuTransfer::MAX_BYTES,
                'text' => [
                    'loading' => $this->trans('Loading…', [], 'Modules.M4pmegamenu.Admin'),
                    'load_error' => $this->trans('The list could not be loaded. Reload the page.', [], 'Modules.M4pmegamenu.Admin'),
                    'request_error' => $this->trans('The request failed and nothing changed. Try again.', [], 'Modules.M4pmegamenu.Admin'),
                    'back' => $this->trans('Back', [], 'Modules.M4pmegamenu.Admin'),
                    'backups_empty' => $this->trans('No backups yet. One is made automatically before every import, restore and fill from another menu.', [], 'Modules.M4pmegamenu.Admin'),
                    'yes_restore' => $this->trans('Yes, restore', [], 'Modules.M4pmegamenu.Admin'),
                    'ask_mainmenu' => $this->trans('Replace the menu of this shop with the entries of ps_mainmenu? A copy of the current menu goes to Backups first.', [], 'Modules.M4pmegamenu.Admin'),
                    'ask_migrate' => $this->trans('Replace the menu of this shop with the panels of version 2.x? A copy of the current menu goes to Backups first.', [], 'Modules.M4pmegamenu.Admin'),
                    'ask_unhook' => $this->trans('Take ps_mainmenu off the storefront hooks? It stays installed and can be hooked again.', [], 'Modules.M4pmegamenu.Admin'),
                    'yes_replace' => $this->trans('Yes, replace', [], 'Modules.M4pmegamenu.Admin'),
                    'yes_unhook' => $this->trans('Yes, take it off', [], 'Modules.M4pmegamenu.Admin'),
                    'backups_empty' => $this->trans('No backups yet. One is made automatically before every import, restore and fill from another menu.', [], 'Modules.M4pmegamenu.Admin'),
                    'latest' => $this->trans('Newest copy: %date% – %reason%, entries: %entries%', [], 'Modules.M4pmegamenu.Admin'),
                    'ask_restore_latest' => $this->trans('Replace the current menu and its look and behaviour settings with the newest copy? A copy of the current menu is made first, so restoring the newest copy again brings it back.', [], 'Modules.M4pmegamenu.Admin'),
                    'yes_restore' => $this->trans('Yes, restore', [], 'Modules.M4pmegamenu.Admin'),
                ] + $script,
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE),
            'text' => [
                'backup' => $this->trans('Backup', [], 'Modules.M4pmegamenu.Admin'),
                'backup_desc' => $this->trans('A copy of the menu with its look and behaviour settings is made automatically before every import, restore and fill from another menu. The newest 20 copies are kept.', [], 'Modules.M4pmegamenu.Admin'),
                'restore_latest' => $this->trans('Restore the newest copy', [], 'Modules.M4pmegamenu.Admin'),
                'pro_tools' => $this->trans('Export, import, history of copies and unused images', [], 'Modules.M4pmegamenu.Admin'),
                'pro_tools_desc' => $this->trans('Moving the menu between shops, every copy with its download and restore, copies made by hand, and deleting banner images nothing uses.', [], 'Modules.M4pmegamenu.Admin'),
                'pro_badge' => $this->trans('PRO', [], 'Modules.M4pmegamenu.Admin'),
                'pro_more' => $this->trans('See the PRO version', [], 'Modules.M4pmegamenu.Admin'),
                'pro_soon' => $this->trans('Soon', [], 'Modules.M4pmegamenu.Admin'),
                'pro_url' => M4pMenuExtensions::PRO_URL,
                'moving' => $this->trans('Moving from another menu and repair', [], 'Modules.M4pmegamenu.Admin'),
                'moving_desc' => $this->trans('Fill the menu from ps_mainmenu or from the panels of version 2.x, and put back what an installation may be missing.', [], 'Modules.M4pmegamenu.Admin'),
                'fill_mainmenu' => $this->trans('Fill the menu from ps_mainmenu', [], 'Modules.M4pmegamenu.Admin'),
                'migrate' => $this->trans('Move the configured panels into the menu', [], 'Modules.M4pmegamenu.Admin'),
                'unhook' => $this->trans('Take ps_mainmenu off the storefront', [], 'Modules.M4pmegamenu.Admin'),
                'rehook' => $this->trans('Put ps_mainmenu back on the storefront', [], 'Modules.M4pmegamenu.Admin'),
                'repair' => $this->trans('Add missing tables, hooks and the back-office page', [], 'Modules.M4pmegamenu.Admin'),
                'state' => $this->trans('State of the installation', [], 'Modules.M4pmegamenu.Admin'),
                'loading' => $this->trans('Loading…', [], 'Modules.M4pmegamenu.Admin'),
            ],
        ];
    }
    /**
     * What the Tools tab lists: the key of the current menu, backups, unused images and the state of the installation.
     */
    public function ajaxProcessToolsState(): void
    {
        if (!$this->checkToken() || !$this->access('view')) {
            $this->respond(['ok' => false, 'message' => $this->message('no_rights')]);
        }
        $refused = $this->multistoreRefusal();
        if ($refused !== null) {
            $this->respond(['ok' => false, 'message' => $refused]);
        }

        $this->respond(['ok' => true] + $this->toolsState());
    }
    /**
     * Imports an uploaded menu file after a copy of the current menu.
     */
    /**
     * An action of a card another module adds to the Tools tab.
     */
    public function ajaxProcessTool(): void
    {
        $action = (string) Tools::getValue('tool');
        foreach (M4pMenuExtensions::tools() as $tools) {
            $permission = $tools->actions()[$action] ?? null;
            if ($permission === null) {
                continue;
            }
            $refused = $this->refusal($permission);
            if ($refused !== null) {
                $this->respond(['ok' => false, 'message' => $refused]);
            }
            $tools->run($action, $this);
        }

        $this->respond(['ok' => false, 'message' => $this->message('state_invalid')]);
    }

    /**
     * Restores the newest backup, the one the tab showed.
     */
    public function ajaxProcessBackupRestoreLatest(): void
    {
        $refused = $this->refusal('delete');
        if ($refused !== null) {
            $this->respond(['ok' => false, 'message' => $refused]);
        }
        $idShop = (int) $this->context->shop->id;
        $backups = M4pMenuBackup::all($idShop);
        if ($backups === [] || $backups[0]['name'] !== (string) Tools::getValue('name')) {
            $this->respond(['ok' => false, 'message' => $this->trans('The newest copy changed in the meantime. The tab now shows the current one – repeat the action.', [], 'Modules.M4pmegamenu.Admin')] + $this->toolsState());
        }

        $this->restoreBackup($idShop, $backups[0]['name']);
    }

    /**
     * Replaces the menu and its settings with a backup, after a copy of the current menu, and answers.
     *
     * @param int $idShop
     * @param string $name file name of the backup
     *
     * @return void
     */
    public function restoreBackup(int $idShop, string $name): void
    {
        $path = M4pMenuBackup::path($idShop, $name);
        if ($path === null) {
            $this->respond(['ok' => false, 'message' => $this->trans('This copy is no longer there. Reload the page.', [], 'Modules.M4pmegamenu.Admin')] + $this->toolsState());
        }
        $parsed = M4pMenuTransfer::parse((string) file_get_contents($path));
        if ($parsed['doc'] === null) {
            $this->respond(['ok' => false, 'message' => $this->transferError($parsed['error'])]);
        }
        $doc = $parsed['doc'];
        $starters = $this->module->starterTemplateNames();

        $result = M4pMenuTransfer::guarded($idShop, (string) Tools::getValue('key'), M4pMenuBackup::REASON_RESTORE, $this->module->version, function () use ($idShop, $doc, $starters): array {
            return M4pMenuTransfer::apply($idShop, $doc, M4pMenuTransfer::MODE_REPLACE, true, $starters);
        });

        $this->respondResult($result, true);
    }

    /**
     * Filling the menu from ps_mainmenu or from the 2.x panels, taking ps_mainmenu off the storefront, repair.
     */
    public function ajaxProcessMenuAction(): void
    {
        $task = (string) Tools::getValue('task');
        $refused = $this->refusal(in_array($task, ['mainmenu', 'migrate'], true) ? 'delete' : 'edit');
        if ($refused !== null) {
            $this->respond(['ok' => false, 'message' => $refused]);
        }
        require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuImport.php';
        require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuMigrate.php';
        require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pPanelMigrate.php';

        $idShop = (int) $this->context->shop->id;

        if ($task === 'repair') {
            $this->respond($this->module->repair()
                ? ['ok' => true, 'message' => $this->trans('Tables, hooks and the back-office page are in place.', [], 'Modules.M4pmegamenu.Admin')] + $this->toolsState()
                : ['ok' => false, 'message' => $this->trans('Part of the installation could not be completed. Check the shop logs.', [], 'Modules.M4pmegamenu.Admin')]);
        }

        if ($task === 'unhook') {
            if (Configuration::get(M4p_MegaMenu::CFG_MODE) !== M4p_MegaMenu::MODE_MENU) {
                $this->respond(['ok' => false, 'message' => $this->trans('Switch the module to drawing the menu first, or the storefront would be left without one.', [], 'Modules.M4pmegamenu.Admin')]);
            }
            $this->respond(M4pMenuImport::unhook($idShop)
                ? ['ok' => true, 'message' => $this->trans('ps_mainmenu no longer draws the menu. It stays installed, so putting it back is one click away.', [], 'Modules.M4pmegamenu.Admin')] + $this->toolsState()
                : ['ok' => false, 'message' => $this->trans('ps_mainmenu could not be taken off its hooks.', [], 'Modules.M4pmegamenu.Admin')]);
        }

        if ($task === 'rehook') {
            $this->respond(M4pMenuImport::rehook($idShop)
                ? ['ok' => true, 'message' => $this->trans('ps_mainmenu draws its menu again. Take it off once this menu is the one you want.', [], 'Modules.M4pmegamenu.Admin')] + $this->toolsState()
                : ['ok' => false, 'message' => $this->trans('ps_mainmenu could not be put back on its hooks.', [], 'Modules.M4pmegamenu.Admin')]);
        }

        if ($task === 'mainmenu') {
            if (!M4pMenuImport::isAvailable() || M4pMenuImport::entries($idShop) === []) {
                $this->respond(['ok' => false, 'message' => $this->trans('ps_mainmenu has no entries to import in this shop.', [], 'Modules.M4pmegamenu.Admin')]);
            }
            $result = M4pMenuTransfer::guarded($idShop, (string) Tools::getValue('key'), M4pMenuBackup::REASON_MAINMENU, $this->module->version, function () use ($idShop): array {
                $report = M4pMenuImport::run($idShop, true);
                $this->toLayouts($idShop);
                $messages = [];
                foreach ($report['skipped'] as $skipped) {
                    $messages[] = $this->trans('Entry %entry% was left out (%reason%).', ['%entry%' => $skipped['entry'], '%reason%' => $skipped['reason']], 'Modules.M4pmegamenu.Admin');
                }

                return ['ok' => true, 'message' => $this->trans('Menu filled from ps_mainmenu: %count% entries.', ['%count%' => count($report['created'])], 'Modules.M4pmegamenu.Admin'), 'notes' => $messages];
            });
            $this->respondResult($result);
        }

        if ($task === 'migrate') {
            $config = $this->module->getConfig();
            if ($config['enabled'] === []) {
                $this->respond(['ok' => false, 'message' => $this->trans('There is no panel from the earlier version to move, so the menu was left as it is.', [], 'Modules.M4pmegamenu.Admin')]);
            }
            $result = M4pMenuTransfer::guarded($idShop, (string) Tools::getValue('key'), M4pMenuBackup::REASON_MIGRATE, $this->module->version, function () use ($idShop, $config): array {
                $report = M4pMenuMigrate::fromJson($idShop, $config, true);
                $this->toLayouts($idShop);

                return ['ok' => true, 'message' => $this->trans('Panels moved into the menu: %items% entries, %columns% columns, %links% links, %zones% promo blocks.', ['%items%' => $report['items'], '%columns%' => $report['columns'], '%links%' => $report['links'], '%zones%' => $report['zones']], 'Modules.M4pmegamenu.Admin'), 'notes' => []];
            });
            $this->respondResult($result);
        }

        $this->respond(['ok' => false, 'message' => $this->message('state_invalid')]);
    }

    /**
     * Gives the entries a filled menu has its panel layouts, as the installation does.
     *
     * @param int $idShop
     *
     * @return void
     */
    private function toLayouts(int $idShop): void
    {
        M4pPanelMigrate::run($idShop, Configuration::get(M4p_MegaMenu::CFG_STYLE) === M4p_MegaMenu::STYLE_ROW);
        M4pPanelMigrate::children($idShop);
    }

    /**
     * What the Tools tab shows: the key of the current menu, the newest copy, the state of the installation
     * and the lists of the cards of other modules.
     *
     * @return array<string, mixed>
     */
    public function toolsState(): array
    {
        require_once _PS_MODULE_DIR_ . 'm4p_megamenu/classes/M4pMenuImport.php';

        $idShop = (int) $this->context->shop->id;
        $backups = M4pMenuBackup::all($idShop);

        $mode = (string) Configuration::get(M4p_MegaMenu::CFG_MODE);
        $hooks = M4pMenuImport::hooksInUse();
        $available = M4pMenuImport::isAvailable();
        $entries = count(M4pMenuImport::entries($idShop));
        $yes = $this->trans('In place', [], 'Modules.M4pmegamenu.Admin');

        $state = [];
        foreach (M4pMenuExtensions::tools() as $tools) {
            $state += $tools->state($this);
        }

        return $state + [
            'key' => M4pMenuTransfer::stateKey($idShop),
            'latest' => $backups === [] ? null : $this->backupRow($backups[0]),
            'status' => [
                'rows' => [
                    ['label' => $this->trans('Menu tables', [], 'Modules.M4pmegamenu.Admin'), 'value' => $yes, 'tone' => 'success'],
                    ['label' => $this->trans('Module role', [], 'Modules.M4pmegamenu.Admin'), 'value' => $mode === M4p_MegaMenu::MODE_MENU ? $this->trans('Draws the menu and its panels', [], 'Modules.M4pmegamenu.Admin') : $this->trans('Publishes the menu data for the theme', [], 'Modules.M4pmegamenu.Admin'), 'tone' => ''],
                    ['label' => 'ps_mainmenu', 'value' => !$available ? $this->trans('Not installed', [], 'Modules.M4pmegamenu.Admin')
                        : ($hooks !== [] ? $this->trans('Installed – draws the menu on %hooks%', ['%hooks%' => implode(', ', $hooks)], 'Modules.M4pmegamenu.Admin') : $this->trans('Installed – off the storefront hooks', [], 'Modules.M4pmegamenu.Admin')), 'tone' => $available && $hooks !== [] ? 'warning' : ''],
                    ['label' => $this->trans('Entries of ps_mainmenu to import', [], 'Modules.M4pmegamenu.Admin'), 'value' => (string) $entries, 'tone' => ''],
                ],
                'warning' => $available && $hooks !== [] && $mode === M4p_MegaMenu::MODE_MENU
                    ? $this->trans('Two menus are on the storefront. Take ps_mainmenu off its hooks once this menu is the one you want.', [], 'Modules.M4pmegamenu.Admin')
                    : '',
                'can_mainmenu' => $available && $entries > 0,
                'can_migrate' => $this->module->getConfig()['enabled'] !== [],
                'can_unhook' => $hooks !== [],
                'can_rehook' => $available && (M4pMenuImport::unhooked()[(string) $idShop] ?? []) !== [],
            ],
        ];
    }

    /**
     * A backup as the Tools tab lists it.
     *
     * @param array<string, mixed> $backup a row of M4pMenuBackup::all()
     *
     * @return array{name: string, date: string, reason: string, entries: int, templates: int, size: string}
     */
    public function backupRow(array $backup): array
    {
        $reasons = [
            M4pMenuBackup::REASON_MANUAL => $this->trans('By hand', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuBackup::REASON_IMPORT => $this->trans('Before an import', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuBackup::REASON_RESTORE => $this->trans('Before a restore', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuBackup::REASON_MAINMENU => $this->trans('Before filling from ps_mainmenu', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuBackup::REASON_MIGRATE => $this->trans('Before moving the 2.x panels', [], 'Modules.M4pmegamenu.Admin'),
        ];
        $stamp = DateTime::createFromFormat('Ymd-His', $backup['stamp']);

        return [
            'name' => $backup['name'],
            'date' => $stamp ? $stamp->format('Y-m-d H:i:s') : $backup['stamp'],
            'reason' => $reasons[$backup['reason']] ?? $backup['reason'],
            'entries' => $backup['entries'],
            'templates' => $backup['templates'],
            'size' => $this->fileSize($backup['size']),
        ];
    }

    public function fileSize(int $bytes): string
    {
        $locale = Tools::getContextLocale($this->context);

        return $bytes >= 1048576
            ? $locale->formatNumber(round($bytes / 1048576, 1)) . ' MB'
            : $locale->formatNumber(max(0.1, round($bytes / 1024, 1))) . ' KB';
    }
    public function transferError(string $code): string
    {
        $messages = [
            M4pMenuTransfer::ERROR_TOO_BIG => $this->trans('The file is larger than 5 MB. Choose the file saved by the export of this module.', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTransfer::ERROR_NOT_JSON => $this->trans('The file is not valid JSON. Choose the file as the export saved it, without changes.', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTransfer::ERROR_TOO_DEEP => $this->trans('The file nests data deeper than a menu export. Choose the file saved by the export of this module.', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTransfer::ERROR_FORMAT => $this->trans('This is not a menu file of this module. Choose a file saved by its export.', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTransfer::ERROR_VERSION => $this->trans('The file has another version of the menu file format. Update the module in both shops and export the menu again.', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTransfer::ERROR_SHAPE => $this->trans('The file lacks the list of entries or languages. Export the menu again.', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTransfer::ERROR_STALE => $this->trans('The menu changed in the meantime. The tab now shows the current state – repeat the action.', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTransfer::ERROR_BUSY => $this->trans('Another change of the menu is in progress. Try again in a moment.', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTransfer::ERROR_EMPTY => $this->trans('Nothing from the file can be imported: every entry needs objects this shop does not have.', [], 'Modules.M4pmegamenu.Admin'),
            M4pMenuTransfer::ERROR_BACKUP => $this->trans('The copy of the current menu could not be saved, so nothing changed. Check that the var/modules folder of the shop is writable.', [], 'Modules.M4pmegamenu.Admin'),
        ];

        return $messages[$code] ?? $this->message(M4pMenuState::ERROR_NOT_SAVED);
    }

    /**
     * Answers a write: its message, what was left out and the current lists of the tab.
     *
     * @param array<string, mixed> $result
     * @param bool $restore the write restored a backup
     *
     * @return void
     */
    public function respondResult(array $result, bool $restore = false): void
    {
        if (empty($result['ok'])) {
            $sections = $this->leftOutSections($result['left_out'] ?? []);
            foreach ($result['errors'] ?? [] as $error) {
                $sections[] = ['tone' => 'danger', 'title' => '', 'items' => [$this->errorOut($error)['message']]];
            }
            $this->respond(['ok' => false, 'message' => $this->transferError((string) ($result['error'] ?? '')), 'sections' => $sections] + $this->toolsState());
        }

        $sections = [];
        if (isset($result['entries'])) {
            $parts = [$restore
                ? $this->trans('Menu restored from the copy: %count% entries.', ['%count%' => $result['entries']], 'Modules.M4pmegamenu.Admin')
                : $this->trans('Entries imported: %count%.', ['%count%' => $result['entries']], 'Modules.M4pmegamenu.Admin')];
            if ($result['templates_new'] > 0) {
                $parts[] = $this->trans('New templates: %count%.', ['%count%' => $result['templates_new']], 'Modules.M4pmegamenu.Admin');
            }
            if ($result['templates_reused'] > 0) {
                $parts[] = $this->trans('Templates used again: %count%.', ['%count%' => $result['templates_reused']], 'Modules.M4pmegamenu.Admin');
            }
            if ($result['settings']) {
                $parts[] = $this->trans('The look and behaviour settings of the file are applied.', [], 'Modules.M4pmegamenu.Admin');
            }
            $parts[] = $this->trans('The previous menu is in Backups.', [], 'Modules.M4pmegamenu.Admin');
            $message = implode(' ', $parts);
            $sections = $this->leftOutSections($result['left_out']);
            if ($result['settings_left_out'] !== []) {
                $sections[] = ['tone' => 'warning', 'title' => $this->trans('Settings not applied – the shop has no matching value', [], 'Modules.M4pmegamenu.Admin'), 'items' => $result['settings_left_out']];
            }
        } else {
            $message = (string) $result['message'] . ' ' . $this->trans('The previous menu is in Backups.', [], 'Modules.M4pmegamenu.Admin');
            if (!empty($result['notes'])) {
                $sections[] = ['tone' => 'warning', 'title' => '', 'items' => $result['notes']];
            }
        }

        $this->respond(['ok' => true, 'replaced' => true, 'message' => $message, 'sections' => $sections] + $this->toolsState());
    }
    /**
     * @param array<int, array<string, mixed>> $leftOut
     *
     * @return array<int, array{tone: string, title: string, items: string[]}>
     */
    private function leftOutSections(array $leftOut): array
    {
        if ($leftOut === []) {
            return [];
        }
        $items = [];
        foreach ($leftOut as $row) {
            $items[] = $this->leftOutText($row);
        }

        return [['tone' => 'warning', 'title' => $this->trans('Left out', [], 'Modules.M4pmegamenu.Admin'), 'items' => $items]];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return string
     */
    private function leftOutText(array $row): string
    {
        $where = $row['in_template']
            ? $this->trans('the template „%name%”', ['%name%' => $row['where']], 'Modules.M4pmegamenu.Admin')
            : $this->trans('the entry „%name%”', ['%name%' => $row['where']], 'Modules.M4pmegamenu.Admin');
        $object = $row['object'] === [] ? '' : $this->objectText($row['object']);
        $block = $row['type'] !== '' ? $this->blockName((string) $row['type']) : '';

        switch ($row['what'] . ':' . $row['reason']) {
            case 'entry:missing':
                return $this->trans('Entry „%name%” – %object% is not in this shop.', ['%name%' => $row['where'], '%object%' => $object], 'Modules.M4pmegamenu.Admin');
            case 'entry:group':
                return $this->trans('Entry „%name%” – none of its customer groups is in this shop.', ['%name%' => $row['where']], 'Modules.M4pmegamenu.Admin');
            case 'entry:limit':
                return $this->trans('Entry „%name%” – the bar already holds %max% entries.', ['%name%' => $row['where'], '%max%' => M4pMenuState::MAX_ENTRIES], 'Modules.M4pmegamenu.Admin');
            case 'panel:template':
                return $this->trans('Panel of the entry „%name%” – its template is not in the file.', ['%name%' => $row['where']], 'Modules.M4pmegamenu.Admin');
            case 'block:missing':
                return $this->trans('Block „%block%” in %where% – %object% is not in this shop.', ['%block%' => $block, '%where%' => $where, '%object%' => $object], 'Modules.M4pmegamenu.Admin');
            case 'block:empty':
                return $this->trans('Block „%block%” in %where% – none of its items is in this shop.', ['%block%' => $block, '%where%' => $where], 'Modules.M4pmegamenu.Admin');
            case 'item:missing':
                return $this->trans('%object% left out of the block „%block%” in %where% – not in this shop.', ['%block%' => $block, '%where%' => $where, '%object%' => $object], 'Modules.M4pmegamenu.Admin');
            case 'link:group':
                return $this->trans('Link „%name%” in %where% – none of its customer groups is in this shop.', ['%name%' => $row['object']['name'] ?? '', '%where%' => $where], 'Modules.M4pmegamenu.Admin');
            case 'image:image':
                return $this->trans('Banner in %where% – the image %name% is not on this shop. Upload it in the block settings.', ['%name%' => $row['object']['name'] ?? '', '%where%' => $where], 'Modules.M4pmegamenu.Admin');
        }
        $message = $this->message((string) $row['reason']);
        if ($row['what'] === 'entry') {
            return $this->trans('Entry „%name%” – %message%', ['%name%' => $row['where'], '%message%' => $message], 'Modules.M4pmegamenu.Admin');
        }

        return $this->trans('Block in %where% – %message%', ['%where%' => $where, '%message%' => $message], 'Modules.M4pmegamenu.Admin');
    }

    /**
     * @param array<string, mixed> $object kind, id, name
     *
     * @return string
     */
    public function objectText(array $object): string
    {
        $kind = isset($object['kind']) ? $this->kindName((string) $object['kind']) : '';
        $name = (string) ($object['name'] ?? '');
        if ($name === '') {
            return $this->trans('%kind% with id %id%', ['%kind%' => $kind, '%id%' => (int) ($object['id'] ?? 0)], 'Modules.M4pmegamenu.Admin');
        }

        return $this->trans('%kind% „%name%” (id %id%)', ['%kind%' => $kind, '%name%' => $name, '%id%' => (int) ($object['id'] ?? 0)], 'Modules.M4pmegamenu.Admin');
    }

    public function kindName(string $kind): string
    {
        $names = [
            'category' => $this->trans('Category', [], 'Modules.M4pmegamenu.Admin'),
            'cms' => $this->trans('CMS page', [], 'Modules.M4pmegamenu.Admin'),
            'cms_category' => $this->trans('Group of pages', [], 'Modules.M4pmegamenu.Admin'),
            'product' => $this->trans('Product', [], 'Modules.M4pmegamenu.Admin'),
            'manufacturer' => $this->trans('Brand', [], 'Modules.M4pmegamenu.Admin'),
            'supplier' => $this->trans('Supplier', [], 'Modules.M4pmegamenu.Admin'),
            'attachment' => $this->trans('File', [], 'Modules.M4pmegamenu.Admin'),
            'group' => $this->trans('Customer group', [], 'Modules.M4pmegamenu.Admin'),
        ];

        return $names[$kind] ?? $kind;
    }

    private function blockName(string $type): string
    {
        $texts = $this->panelTexts();

        return $texts['bt_' . $type] ?? $type;
    }

    /**
     * Sends a file to save and ends the request.
     *
     * @param string $name generated by the server
     * @param string $body
     *
     * @return void
     */
    public function download(string $name, string $body): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('~[^A-Za-z0-9._-]~', '-', $name) . '"');
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: no-store');
        header('X-LiteSpeed-Cache-Control: no-cache');
        header('X-Content-Type-Options: nosniff');
        echo $body;
        exit;
    }

    public function multistoreRefusal(): ?string
    {
        return Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP
            ? $this->trans('Pick a single shop in the multistore selector – the menu is configured per shop.', [], 'Modules.M4pmegamenu.Admin')
            : null;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return void
     */
    public function respond(array $payload): void
    {
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        echo json_encode($payload);
        exit;
    }
}
