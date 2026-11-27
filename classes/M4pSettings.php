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

/**
 * Reads a setting the Modules4Presta modules share. With m4p_core installed and
 * enabled its value wins; without it, or for a key it does not carry, the value
 * stored by this module is used. Nothing here loads a class from m4p_core, so a
 * shop without that module behaves as if it never existed.
 *
 * The settings of this module keep their own values while m4p_core overrides
 * them, so removing m4p_core restores the module's configuration as it was.
 */
class M4pSettings
{
    public const CORE_MODULE = 'm4p_core';

    private const CORE_PREFIX = 'M4P_CORE_';
    private const OWN_PREFIX = 'M4P_MEGAMENU_';
    private const SCHEMA_KEY = 'M4P_CORE_SCHEMA';
    private const SCHEMA_MIN = 1;

    /** @var bool|null */
    private static $coreReady;

    /**
     * @return bool
     */
    public static function hasCore(): bool
    {
        if (self::$coreReady === null) {
            self::$coreReady = (bool) Module::getModuleIdByName(self::CORE_MODULE)
                && Module::isEnabled(self::CORE_MODULE)
                && (int) Configuration::getGlobalValue(self::SCHEMA_KEY) >= self::SCHEMA_MIN;
        }

        return self::$coreReady;
    }

    /**
     * @param string $key short name of a shared setting, such as COMPANY_PHONE
     * @param mixed $default
     * @param int|null $idShop
     *
     * @return mixed
     */
    public static function get(string $key, $default = null, ?int $idShop = null)
    {
        if (self::hasCore()) {
            $value = Configuration::get(self::CORE_PREFIX . $key, null, null, $idShop);
            if ($value !== false && $value !== null && $value !== '') {
                return $value;
            }
        }

        $own = Configuration::get(self::OWN_PREFIX . $key, null, null, $idShop);

        return $own === false || $own === null || $own === '' ? $default : $own;
    }

    /**
     * Where the value a shop uses comes from, for the note shown next to a field.
     *
     * @param string $key
     * @param int|null $idShop
     *
     * @return string core or module
     */
    public static function source(string $key, ?int $idShop = null): string
    {
        if (self::hasCore()) {
            $value = Configuration::get(self::CORE_PREFIX . $key, null, null, $idShop);
            if ($value !== false && $value !== null && $value !== '') {
                return 'core';
            }
        }

        return 'module';
    }

    /**
     * Stores a value in this module's own configuration; m4p_core is never written to.
     *
     * @param string $key
     * @param mixed $value
     *
     * @return bool
     */
    public static function setOwn(string $key, $value): bool
    {
        return Configuration::updateValue(self::OWN_PREFIX . $key, $value);
    }

    /**
     * Forgets whether m4p_core is available, for a request that installs or removes it.
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$coreReady = null;
    }
}
