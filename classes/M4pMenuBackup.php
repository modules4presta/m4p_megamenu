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
 * Copies of the menu of a shop, as export files under var/modules/m4p_megamenu/backups/<id_shop>/, outside
 * the module folder so that they survive its removal. The newest automatic copies are kept, manual ones stay
 * until they are deleted.
 */
class M4pMenuBackup
{
    public const REASON_MANUAL = 'manual';
    public const REASON_IMPORT = 'import';
    public const REASON_RESTORE = 'restore';
    public const REASON_MAINMENU = 'mainmenu';
    public const REASON_MIGRATE = 'migrate';
    public const REASONS = [self::REASON_MANUAL, self::REASON_IMPORT, self::REASON_RESTORE, self::REASON_MAINMENU, self::REASON_MIGRATE];

    /** Automatic copies kept per shop. */
    public const KEEP_AUTOMATIC = 20;

    private const NAME = '~^(\d{8}-\d{6})-(manual|import|restore|mainmenu|migrate)-([a-f0-9]{6})\.json$~';

    public static function root(): string
    {
        return _PS_ROOT_DIR_ . '/var/modules/m4p_megamenu/';
    }

    public static function dir(int $idShop): string
    {
        return self::root() . 'backups/' . $idShop . '/';
    }

    /**
     * Writes a copy and drops the oldest automatic copies over the limit.
     *
     * @param int $idShop
     * @param string $reason one of REASONS
     * @param string $json export document
     *
     * @return string file name
     *
     * @throws RuntimeException when the folder or the file cannot be written
     */
    public static function create(int $idShop, string $reason, string $json): string
    {
        if (!in_array($reason, self::REASONS, true)) {
            throw new RuntimeException('Unknown backup reason ' . $reason);
        }
        $dir = self::prepare($idShop);
        $name = date('Ymd-His') . '-' . $reason . '-' . bin2hex(random_bytes(3)) . '.json';
        if (file_put_contents($dir . $name, $json, LOCK_EX) === false) {
            throw new RuntimeException('Backup ' . $dir . $name . ' could not be written.');
        }
        @chmod($dir . $name, 0640);
        self::prune($idShop);

        return $name;
    }

    /**
     * Copies of the shop, newest first.
     *
     * @param int $idShop
     *
     * @return array<int, array{name: string, date: string, stamp: string, reason: string, entries: int, templates: int, size: int, hash: string}>
     */
    public static function all(int $idShop): array
    {
        $out = [];
        foreach (glob(self::dir($idShop) . '*.json') ?: [] as $path) {
            $name = basename($path);
            if (!preg_match(self::NAME, $name, $m)) {
                continue;
            }
            $doc = json_decode((string) file_get_contents($path), true, 64);
            $doc = is_array($doc) ? $doc : [];
            $out[] = [
                'name' => $name,
                'date' => is_string($doc['exported_at'] ?? null) ? $doc['exported_at'] : '',
                'stamp' => $m[1],
                'reason' => $m[2],
                'entries' => is_array($doc['entries'] ?? null) ? count($doc['entries']) : 0,
                'templates' => is_array($doc['templates'] ?? null) ? count($doc['templates']) : 0,
                'size' => (int) filesize($path),
                'hash' => is_string($doc['backup']['state'] ?? null) ? $doc['backup']['state'] : '',
            ];
        }
        usort($out, function (array $a, array $b): int {
            return strcmp($b['name'], $a['name']);
        });

        return $out;
    }

    /**
     * Path of a listed copy; the name has to be one of the listing, never a path.
     *
     * @param int $idShop
     * @param string $name
     *
     * @return string|null
     */
    public static function path(int $idShop, string $name): ?string
    {
        if (!preg_match(self::NAME, $name) || !in_array($name, array_column(self::all($idShop), 'name'), true)) {
            return null;
        }

        return self::dir($idShop) . $name;
    }

    /**
     * @param int $idShop
     * @param string $name
     *
     * @return bool false when the copy is not there (any more)
     */
    public static function delete(int $idShop, string $name): bool
    {
        $path = self::path($idShop, $name);

        return $path !== null && unlink($path);
    }

    /**
     * Every copy file of every shop, for the check of images still in use.
     *
     * @return string[]
     */
    public static function allFiles(): array
    {
        return array_values(array_filter(glob(self::root() . 'backups/*/*.json') ?: [], function (string $path): bool {
            return (bool) preg_match(self::NAME, basename($path));
        }));
    }

    private static function prune(int $idShop): void
    {
        $automatic = array_values(array_filter(self::all($idShop), function (array $backup): bool {
            return $backup['reason'] !== self::REASON_MANUAL;
        }));
        foreach (array_slice($automatic, self::KEEP_AUTOMATIC) as $old) {
            @unlink(self::dir($idShop) . $old['name']);
        }
    }

    /**
     * @param int $idShop
     *
     * @return string
     *
     * @throws RuntimeException
     */
    private static function prepare(int $idShop): string
    {
        $root = self::root();
        foreach ([$root, $root . 'backups/', self::dir($idShop)] as $dir) {
            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new RuntimeException('Folder ' . $dir . ' could not be created.');
            }
            if (!is_file($dir . '.htaccess')) {
                file_put_contents($dir . '.htaccess', "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
            }
            if (!is_file($dir . 'index.php')) {
                file_put_contents($dir . 'index.php', "<?php\nheader('Location: ../');\nexit;\n");
            }
        }

        return self::dir($idShop);
    }
}
