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

require_once __DIR__ . '/M4pMenuRender.php';

/**
 * Settings of the "Look and behaviour" tab: how the module takes part in the storefront and how the menu
 * opens. Every value is checked against its list or range before it is stored.
 */
class M4pMenuOptions
{
    public const DELAY_MAX = 2000;

    /**
     * Setting name => [configuration key, kind, allowed values or [min, max], default].
     *
     * @return array<string, array{0: string, 1: string, 2: array<int, mixed>, 3: string|int}>
     */
    public static function specs(): array
    {
        return [
            'mode' => [M4p_MegaMenu::CFG_MODE, 'enum', [M4p_MegaMenu::MODE_MENU, M4p_MegaMenu::MODE_DATA], M4p_MegaMenu::MODE_MENU],
            'hook' => [M4p_MegaMenu::CFG_HOOK, 'enum', M4p_MegaMenu::MOUNTS, 'displayTop'],
            'style' => [M4p_MegaMenu::CFG_STYLE, 'enum', M4p_MegaMenu::STYLES, M4p_MegaMenu::STYLE_BAR],
            'bar_position' => [M4p_MegaMenu::CFG_BAR_POSITION, 'enum', M4p_MegaMenu::BAR_POSITIONS, 'content'],
            'align' => [M4p_MegaMenu::CFG_ALIGN, 'enum', M4p_MegaMenu::ALIGNMENTS, 'entry'],
            'anim' => [M4p_MegaMenu::CFG_ANIM, 'enum', M4p_MegaMenu::ANIMATIONS, 'fade'],
            'trigger' => [M4p_MegaMenu::CFG_TRIGGER, 'enum', M4p_MegaMenu::TRIGGERS, 'hover'],
            'open_delay' => [M4p_MegaMenu::CFG_OPEN_DELAY, 'int', [0, self::DELAY_MAX], 120],
            'close_delay' => [M4p_MegaMenu::CFG_CLOSE_DELAY, 'int', [0, self::DELAY_MAX], 220],
            'category_lead' => [M4pMenuRender::CFG_CATEGORY_LEAD, 'enum', M4pMenuRender::CATEGORY_LEADS, ''],
            'product_lead' => [M4pMenuRender::CFG_PRODUCT_LEAD, 'enum', M4pMenuRender::PRODUCT_LEADS, ''],
        ];
    }

    /**
     * Stored values of the current shop; a value out of its list reads as the default.
     *
     * @return array<string, string|int>
     */
    public static function read(): array
    {
        $out = [];
        foreach (self::specs() as $name => [$key, $kind, $allowed, $default]) {
            $value = self::check($kind, $allowed, Configuration::get($key));
            $out[$name] = $value ?? $default;
        }

        return $out;
    }

    /**
     * Checks posted values; a missing value keeps the stored one.
     *
     * @param array<string, mixed> $posted setting name => value
     *
     * @return array{values: array<string, string|int>, invalid: string[]}
     */
    public static function clean(array $posted): array
    {
        $values = self::read();
        $invalid = [];
        foreach (self::specs() as $name => [, $kind, $allowed]) {
            if (!array_key_exists($name, $posted)) {
                continue;
            }
            $value = self::check($kind, $allowed, $posted[$name]);
            if ($value === null) {
                $invalid[] = $name;
                continue;
            }
            $values[$name] = $value;
        }

        return ['values' => $values, 'invalid' => $invalid];
    }

    /**
     * @param array<string, string|int> $values checked by clean()
     * @param int $idShop
     *
     * @return void
     */
    public static function save(array $values, int $idShop): void
    {
        foreach (self::specs() as $name => [$key]) {
            if (array_key_exists($name, $values)) {
                Configuration::updateValue($key, $values[$name]);
            }
        }
        M4pMenuRender::flush($idShop);
    }

    /**
     * @param string $kind
     * @param array<int, mixed> $allowed
     * @param mixed $value
     *
     * @return string|int|null null when the value is not allowed
     */
    private static function check(string $kind, array $allowed, $value)
    {
        if (!is_scalar($value) && $value !== null) {
            return null;
        }
        $value = (string) $value;
        if ($kind === 'enum') {
            return in_array($value, $allowed, true) ? $value : null;
        }
        if (!preg_match('~^\d{1,10}$~', $value)) {
            return null;
        }
        $int = (int) $value;

        return $int >= $allowed[0] && $int <= $allowed[1] ? $int : null;
    }
}
