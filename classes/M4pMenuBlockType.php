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

/**
 * A panel block type drawn by another module. Its settings are checked by
 * M4pPanelLayout::specs(), so a layout keeps the block while that module is
 * off; the storefront shows it only while the module registers the type on
 * the `actionM4pMegaMenuBlockTypes` hook.
 *
 * The first three methods run when the menu cache is built (per shop, language
 * and set of customer groups), the last two on every page view.
 */
interface M4pMenuBlockType
{
    /**
     * Adds what one block needs from the catalogue to the requests of its type.
     *
     * @param array<string, mixed> $settings normalized settings of the block
     * @param array<string, mixed> $node the menu entry of the panel
     * @param array<string, mixed> $refs requests of every block of this type so far
     */
    public function collect(array $settings, array $node, array &$refs): void;

    /**
     * Reads the catalogue once for every block of this type in the menu.
     *
     * @param array<string, mixed> $refs
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups customer groups the menu is built for
     *
     * @return array<string, mixed>
     */
    public function fetch(array $refs, int $idShop, int $idLang, array $groups): array;

    /**
     * What one block stores in the menu cache.
     *
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $node
     * @param array<string, mixed> $data result of fetch()
     * @param int $idLang
     *
     * @return array<string, mixed>|null null when the block has nothing to show
     */
    public function build(array $settings, array $node, array $data, int $idLang): ?array;

    /**
     * The cached block on a page view, before the visitor-dependent part.
     *
     * @param array<string, mixed> $block
     * @param string $now Y-m-d H:i:s
     *
     * @return array<string, mixed>|null null hides the block
     */
    public function live(array $block, string $now): ?array;

    /**
     * Every block of this type on the page at once, with what depends on the visitor.
     *
     * @param array<string, array<string, mixed>> $blocks by a key unique on the page
     * @param Context $context
     *
     * @return array<string, array<string, mixed>|null> by the same keys, null hides the block
     */
    public function view(array $blocks, Context $context): array;

    /**
     * @return string Smarty resource of the storefront template, e.g. module:<name>/views/templates/front/blocks/x.tpl
     */
    public function template(): string;
}
