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

require_once __DIR__ . '/M4pMenuBackup.php';

/**
 * Banner images under img/m4p_megamenu/: one upload is stored in several formats with the same base name.
 * An image is in use while the menu of any shop (layouts, templates, block versions of entries) or any copy
 * of the menu points at it.
 */
class M4pMenuImages
{
    public const DIR = 'm4p_megamenu';
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'];

    private const BASE = '~^[A-Za-z0-9_-]{1,64}$~';
    /** An image uploaded this recently may belong to a panel not saved yet. */
    private const FRESH_SECONDS = 86400;
    private const REFERENCE = '~img\\\\?/m4p_megamenu\\\\?/([A-Za-z0-9_-]{1,64})\.(?:jpe?g|png|webp|avif|gif)~i';

    public static function dir(): string
    {
        return _PS_IMG_DIR_ . self::DIR . '/';
    }

    /**
     * Base name of an image address of this folder, '' for another address.
     *
     * @param string $url
     *
     * @return string
     */
    public static function baseOf(string $url): string
    {
        return preg_match(self::REFERENCE, $url, $m) ? $m[1] : '';
    }

    /**
     * Images of the folder by base name.
     *
     * @return array<string, array{base: string, formats: string[], size: int, mtime: int}>
     */
    public static function stored(): array
    {
        $out = [];
        foreach (glob(self::dir() . '*.*') ?: [] as $path) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $base = pathinfo($path, PATHINFO_FILENAME);
            if (!in_array($ext, self::EXTENSIONS, true) || !preg_match(self::BASE, $base) || !is_file($path)) {
                continue;
            }
            $out[$base] = $out[$base] ?? ['base' => $base, 'formats' => [], 'size' => 0, 'mtime' => 0];
            $out[$base]['formats'][] = $ext;
            $out[$base]['size'] += (int) filesize($path);
            $out[$base]['mtime'] = max($out[$base]['mtime'], (int) filemtime($path));
        }
        ksort($out);

        return $out;
    }

    /**
     * Images nothing points at, and how many are kept only because a copy of the menu uses them.
     *
     * @return array{unused: array<int, array{base: string, formats: string[], size: int, mtime: int}>, kept_by_backups: int}
     */
    public static function unused(): array
    {
        $menu = self::referencedByMenus();
        $backups = self::referencedByBackups();
        $unused = [];
        $kept = 0;
        $fresh = time() - self::FRESH_SECONDS;
        foreach (self::stored() as $base => $image) {
            if (isset($menu[$base]) || $image['mtime'] > $fresh) {
                continue;
            }
            if (isset($backups[$base])) {
                ++$kept;
                continue;
            }
            $unused[] = $image;
        }

        return ['unused' => $unused, 'kept_by_backups' => $kept];
    }

    /**
     * Deletes every format of the given images that are still unused; others are left alone.
     *
     * @param string[] $bases
     *
     * @return int images deleted
     */
    public static function delete(array $bases): int
    {
        $unused = array_column(self::unused()['unused'], null, 'base');
        $deleted = 0;
        foreach (array_unique($bases) as $base) {
            if (!is_string($base) || !preg_match(self::BASE, $base) || !isset($unused[$base])) {
                continue;
            }
            foreach ($unused[$base]['formats'] as $ext) {
                $path = self::dir() . $base . '.' . $ext;
                if (is_file($path) && !unlink($path)) {
                    PrestaShopLogger::addLog('m4p_megamenu: image ' . $path . ' could not be deleted', 3);
                }
            }
            ++$deleted;
        }

        return $deleted;
    }

    /**
     * @return array<string, true> base names
     */
    private static function referencedByMenus(): array
    {
        $p = _DB_PREFIX_;
        $sources = [
            'SELECT CONCAT(IFNULL(`panel_layout`, ""), IFNULL(`panel_overrides`, "")) AS v FROM `' . $p . 'm4p_menu_item`',
            'SELECT `layout` AS v FROM `' . $p . 'm4p_menu_template`',
            'SELECT `image` AS v FROM `' . $p . 'm4p_menu_zone`',
        ];
        $found = [];
        foreach ($sources as $sql) {
            foreach (Db::getInstance()->executeS($sql) ?: [] as $row) {
                $found += self::basesIn((string) $row['v']);
            }
        }

        return $found + self::basesIn((string) Configuration::getGlobalValue('M4P_MEGAMENU_CONFIG'));
    }

    /**
     * @return array<string, true>
     */
    private static function referencedByBackups(): array
    {
        $found = [];
        foreach (M4pMenuBackup::allFiles() as $path) {
            $found += self::basesIn((string) file_get_contents($path));
        }

        return $found;
    }

    /**
     * @param string $text
     *
     * @return array<string, true>
     */
    private static function basesIn(string $text): array
    {
        preg_match_all(self::REFERENCE, $text, $m);

        return array_fill_keys($m[1], true);
    }
}
