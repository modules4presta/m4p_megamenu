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

require_once __DIR__ . '/M4pMenuBlockType.php';
require_once __DIR__ . '/M4pMenuBlockExtender.php';
require_once __DIR__ . '/M4pMenuTools.php';
require_once __DIR__ . '/M4pPanelLayout.php';

/**
 * What other modules add to the menu: panel block types they draw
 * (`actionM4pMegaMenuBlockTypes`), data and texts of the menu editor
 * (`actionM4pMegaMenuEditor`) and cards of the Tools tab (`actionM4pMegaMenuTools`).
 */
class M4pMenuExtensions
{
    public const HOOK_BLOCK_TYPES = 'actionM4pMegaMenuBlockTypes';
    public const HOOK_EDITOR = 'actionM4pMegaMenuEditor';
    public const HOOK_TOOLS = 'actionM4pMegaMenuTools';

    /** Block types of the paid add-on: the editor shows them locked while no module draws them. */
    public const PRO_TYPES = ['products', 'recommended', 'sales_rep', 'downloads'];

    /** Page of the paid add-on, linked from the locked parts of the editor; empty: the editor marks them "Soon". */
    public const PRO_URL = '';

    /** @var array<string, M4pMenuBlockType>|null */
    private static $types;

    /** @var array<string, M4pMenuBlockExtender[]> */
    private static $extenders = [];

    /** @var M4pMenuTools[]|null */
    private static $tools;

    /**
     * @return array<string, M4pMenuBlockType> block types drawn by other modules, by type
     */
    public static function blockTypes(): array
    {
        if (self::$types !== null) {
            return self::$types;
        }
        $types = [];
        $extenders = [];
        Hook::exec(self::HOOK_BLOCK_TYPES, ['types' => &$types, 'extenders' => &$extenders]);
        $known = M4pPanelLayout::types();
        self::$types = array_filter($types, function ($handler, $type) use ($known): bool {
            return in_array($type, $known, true) && $handler instanceof M4pMenuBlockType;
        }, ARRAY_FILTER_USE_BOTH);
        foreach (is_array($extenders) ? $extenders : [] as $type => $list) {
            if (in_array($type, $known, true) && is_array($list)) {
                self::$extenders[$type] = array_values(array_filter($list, function ($extender): bool {
                    return $extender instanceof M4pMenuBlockExtender;
                }));
            }
        }

        return self::$types;
    }

    /**
     * @param string $type
     *
     * @return M4pMenuBlockExtender[] what other modules add to a block type of this module
     */
    public static function extenders(string $type): array
    {
        self::blockTypes();

        return self::$extenders[$type] ?? [];
    }

    public static function blockType(string $type): ?M4pMenuBlockType
    {
        return self::blockTypes()[$type] ?? null;
    }

    /**
     * Lets other modules add their data and texts to the editor page.
     *
     * @param array<string, mixed> $data the page data, `text` holding the texts
     */
    public static function editor(array &$data): void
    {
        Hook::exec(self::HOOK_EDITOR, ['data' => &$data]);
    }

    /**
     * @return M4pMenuTools[] cards and actions other modules add to the Tools tab
     */
    public static function tools(): array
    {
        if (self::$tools !== null) {
            return self::$tools;
        }
        $tools = [];
        Hook::exec(self::HOOK_TOOLS, ['tools' => &$tools]);
        self::$tools = array_values(array_filter(is_array($tools) ? $tools : [], function ($handler): bool {
            return $handler instanceof M4pMenuTools;
        }));

        return self::$tools;
    }
}
