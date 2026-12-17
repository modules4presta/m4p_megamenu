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
 * Cards and actions another module adds to the Tools tab of the menu page.
 * Registered on the `actionM4pMegaMenuTools` hook in `tools`. Its actions are
 * called as `action=tool&tool=<action>` of the menu page, after the token, the
 * permission and the shop context are checked.
 */
interface M4pMenuTools
{
    /**
     * @return array<string, string> action => the permission it needs: view, edit or delete
     */
    public function actions(): array;

    /**
     * Answers an action with `respond()`, `respondResult()` or `download()` of the controller, which end the request.
     *
     * @param string $action
     * @param AdminM4pMenuController $controller
     */
    public function run(string $action, AdminM4pMenuController $controller): void;

    /**
     * @param AdminM4pMenuController $controller
     *
     * @return array<string, mixed> lists added to what the Tools tab loads and every action answers with
     */
    public function state(AdminM4pMenuController $controller): array;

    /**
     * The cards of the module on the Tools tab.
     *
     * @param AdminM4pMenuController $controller
     *
     * @return array{template: string, script: array<string, string>} the template, given its own value as `ext`,
     *                                                                   and texts added to those of the tab's script
     */
    public function page(AdminM4pMenuController $controller): array;
}
