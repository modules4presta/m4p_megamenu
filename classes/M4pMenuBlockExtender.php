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
 * Adds to a block type of this module what another module draws for it, e.g.
 * more data and another way of showing a category tree. Registered on the
 * `actionM4pMegaMenuBlockTypes` hook in `extenders`, by block type.
 *
 * The first three methods run when the menu cache is built (per shop, language
 * and set of customer groups), template() on every page view.
 */
interface M4pMenuBlockExtender
{
    /**
     * Adds what one block needs from the catalogue to the requests of this extender.
     *
     * @param array<string, mixed> $settings normalized settings of the block
     * @param array<string, mixed> $node the menu entry of the panel
     * @param array<string, mixed> $refs requests of every block of the type so far
     */
    public function collect(array $settings, array $node, array &$refs): void;

    /**
     * Reads the catalogue once for every block of the type in the menu.
     *
     * @param array<string, mixed> $refs
     * @param array<string, mixed> $data what this module read for its own blocks (e.g. `subcategories`)
     * @param int $idShop
     * @param int $idLang
     * @param int[] $groups customer groups the menu is built for
     *
     * @return array<string, mixed>
     */
    public function fetch(array $refs, array $data, int $idShop, int $idLang, array $groups): array;

    /**
     * Changes what one block stores in the menu cache.
     *
     * @param array<string, mixed> $block what this module built for the block
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $node
     * @param array<string, mixed> $data result of fetch()
     * @param int $idLang
     *
     * @return array<string, mixed>|null null hides the block
     */
    public function extend(array $block, array $settings, array $node, array $data, int $idLang): ?array;

    /**
     * @param array<string, mixed> $block the cached block on a page view
     *
     * @return string|null Smarty resource of the template drawing the block instead of the module's own, null keeps it
     */
    public function template(array $block): ?string;
}
