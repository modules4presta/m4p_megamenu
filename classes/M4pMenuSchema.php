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

class M4pMenuSchema
{
    public const TABLES = [
        'm4p_menu_item',
        'm4p_menu_item_lang',
        'm4p_menu_item_group',
        'm4p_menu_zone',
        'm4p_menu_zone_lang',
        'm4p_menu_cache',
        'm4p_menu_template',
    ];

    /**
     * Creates the menu tables.
     *
     * @return bool
     */
    public static function install(): bool
    {
        $p = _DB_PREFIX_;
        $engine = _MYSQL_ENGINE_;

        $queries = [
            "CREATE TABLE IF NOT EXISTS `{$p}m4p_menu_item` (
                `id_m4p_menu_item` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_shop` INT(10) UNSIGNED NOT NULL DEFAULT 1,
                `id_parent` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `position` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `type` VARCHAR(32) NOT NULL DEFAULT 'link',
                `id_object` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `source` VARCHAR(16) NOT NULL DEFAULT 'manual',
                `source_limit` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `has_panel` TINYINT(1) NOT NULL DEFAULT 0,
                `layout` VARCHAR(32) NOT NULL DEFAULT 'classic',
                `icon` VARCHAR(64) NOT NULL DEFAULT '',
                `badge_type` VARCHAR(16) NOT NULL DEFAULT '',
                `target_blank` TINYINT(1) NOT NULL DEFAULT 0,
                `nofollow` TINYINT(1) NOT NULL DEFAULT 0,
                `devices` TINYINT(1) UNSIGNED NOT NULL DEFAULT 3,
                `date_from` DATETIME NULL DEFAULT NULL,
                `date_to` DATETIME NULL DEFAULT NULL,
                `active` TINYINT(1) NOT NULL DEFAULT 1,
                `group_products` TINYINT(3) UNSIGNED NOT NULL DEFAULT 4,
                `show_count` TINYINT(1) NOT NULL DEFAULT 1,
                `promo_product` TINYINT(1) NOT NULL DEFAULT 1,
                `id_product_promo` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_m4p_menu_item`),
                KEY `tree` (`id_shop`, `id_parent`, `position`),
                KEY `object` (`type`, `id_object`)
            ) ENGINE = {$engine} DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `{$p}m4p_menu_item_lang` (
                `id_m4p_menu_item` INT(10) UNSIGNED NOT NULL,
                `id_lang` INT(10) UNSIGNED NOT NULL,
                `label` VARCHAR(128) NOT NULL DEFAULT '',
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `url` VARCHAR(500) NOT NULL DEFAULT '',
                `badge_text` VARCHAR(60) NOT NULL DEFAULT '',
                `promo_kicker` VARCHAR(128) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_m4p_menu_item`, `id_lang`)
            ) ENGINE = {$engine} DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `{$p}m4p_menu_item_group` (
                `id_m4p_menu_item` INT(10) UNSIGNED NOT NULL,
                `id_group` INT(10) UNSIGNED NOT NULL,
                PRIMARY KEY (`id_m4p_menu_item`, `id_group`)
            ) ENGINE = {$engine} DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `{$p}m4p_menu_zone` (
                `id_m4p_menu_zone` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_m4p_menu_item` INT(10) UNSIGNED NOT NULL,
                `kind` VARCHAR(16) NOT NULL DEFAULT 'promo',
                `position` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `source` VARCHAR(16) NOT NULL DEFAULT 'manual',
                `source_limit` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `image` VARCHAR(255) NOT NULL DEFAULT '',
                `icon` VARCHAR(64) NOT NULL DEFAULT '',
                `date_from` DATETIME NULL DEFAULT NULL,
                `date_to` DATETIME NULL DEFAULT NULL,
                `active` TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (`id_m4p_menu_zone`),
                KEY `item` (`id_m4p_menu_item`, `position`)
            ) ENGINE = {$engine} DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `{$p}m4p_menu_zone_lang` (
                `id_m4p_menu_zone` INT(10) UNSIGNED NOT NULL,
                `id_lang` INT(10) UNSIGNED NOT NULL,
                `title` VARCHAR(128) NOT NULL DEFAULT '',
                `description` VARCHAR(400) NOT NULL DEFAULT '',
                `cta` VARCHAR(60) NOT NULL DEFAULT '',
                `url` VARCHAR(500) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_m4p_menu_zone`, `id_lang`)
            ) ENGINE = {$engine} DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `{$p}m4p_menu_template` (
                `id_m4p_menu_template` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_shop` INT(10) UNSIGNED NOT NULL DEFAULT 1,
                `code` VARCHAR(32) NOT NULL DEFAULT '',
                `name` VARCHAR(128) NOT NULL DEFAULT '',
                `layout` LONGTEXT NOT NULL,
                `position` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_m4p_menu_template`),
                KEY `shop` (`id_shop`, `position`)
            ) ENGINE = {$engine} DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `{$p}m4p_menu_cache` (
                `cache_key` CHAR(32) NOT NULL,
                `id_shop` INT(10) UNSIGNED NOT NULL,
                `payload` LONGTEXT NOT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`cache_key`),
                KEY `shop` (`id_shop`)
            ) ENGINE = {$engine} DEFAULT CHARSET=utf8mb4",
        ];

        foreach ($queries as $query) {
            if (!Db::getInstance()->execute($query)) {
                return false;
            }
        }

        return self::addMissingColumns();
    }

    /**
     * Columns added after 2.0.0, for a shop whose tables were created by an earlier version.
     *
     * @return array<string, array<string, string>> table => column => definition
     */
    public static function addedColumns(): array
    {
        return [
            'm4p_menu_item' => [
                'group_products' => 'TINYINT(3) UNSIGNED NOT NULL DEFAULT 4',
                'show_count' => 'TINYINT(1) NOT NULL DEFAULT 1',
                'promo_product' => 'TINYINT(1) NOT NULL DEFAULT 1',
                'id_product_promo' => 'INT(10) UNSIGNED NOT NULL DEFAULT 0',
                'id_template' => 'INT(10) UNSIGNED NOT NULL DEFAULT 0',
                'panel_layout' => 'LONGTEXT NULL DEFAULT NULL',
                'panel_overrides' => 'LONGTEXT NULL DEFAULT NULL',
            ],
            'm4p_menu_item_lang' => [
                'promo_kicker' => "VARCHAR(128) NOT NULL DEFAULT ''",
            ],
            'm4p_menu_zone' => [
                'icon' => "VARCHAR(64) NOT NULL DEFAULT ''",
            ],
        ];
    }

    /**
     * Adds the columns of addedColumns() that a table does not have yet.
     *
     * @return bool
     */
    public static function addMissingColumns(): bool
    {
        $db = Db::getInstance();
        foreach (self::addedColumns() as $table => $columns) {
            $name = _DB_PREFIX_ . $table;
            foreach ($columns as $column => $definition) {
                $found = $db->executeS('SHOW COLUMNS FROM `' . bqSQL($name) . '` LIKE "' . pSQL($column) . '"');
                if (!empty($found)) {
                    continue;
                }
                if (!$db->execute('ALTER TABLE `' . bqSQL($name) . '` ADD `' . bqSQL($column) . '` ' . $definition)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Drops the menu tables, children before parents.
     *
     * @return bool
     */
    public static function uninstall(): bool
    {
        foreach (array_reverse(self::TABLES) as $table) {
            Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . bqSQL($table) . '`');
        }

        return true;
    }

    /**
     * @return bool
     */
    public static function isInstalled(): bool
    {
        $rows = Db::getInstance()->executeS(
            'SHOW TABLES LIKE "' . pSQL(_DB_PREFIX_ . 'm4p_menu_item') . '"',
        );

        return !empty($rows);
    }
}
