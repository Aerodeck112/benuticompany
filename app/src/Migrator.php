<?php
declare(strict_types=1);

namespace Benuti;

use PDO;

/**
 * Migrări numerotate din app/migrations. Fiecare fișier întoarce o listă de instrucțiuni SQL
 * sau funcții care primesc conexiunea PDO. Contractul rămâne stabil între versiuni,
 * astfel încât actualizatorul vechi poate aplica migrările aduse de un pachet nou.
 */
final class Migrator
{
    public static function dir(): string
    {
        return BENUTI_ROOT . '/app/migrations';
    }

    /** @return array<string,string> versiune => fișier */
    public static function available(): array
    {
        $out = [];
        foreach (glob(self::dir() . '/*.php') ?: [] as $f) {
            $out[basename($f, '.php')] = $f;
        }
        ksort($out, SORT_STRING);
        return $out;
    }

    public static function applied(PDO $pdo): array
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS bn_migrations (version VARCHAR(80) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        return $pdo->query('SELECT version FROM bn_migrations')->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /** @return list<string> */
    public static function pending(PDO $pdo): array
    {
        return array_values(array_diff(array_keys(self::available()), self::applied($pdo)));
    }

    /** @return list<string> versiunile aplicate acum */
    public static function migrate(PDO $pdo): array
    {
        $done = [];
        $files = self::available();
        foreach (self::pending($pdo) as $version) {
            $steps = require $files[$version];
            foreach ((array) $steps as $step) {
                if (is_callable($step)) {
                    $step($pdo);
                } else {
                    $pdo->exec((string) $step);
                }
            }
            $st = $pdo->prepare('INSERT INTO bn_migrations (version, applied_at) VALUES (?, ?)');
            $st->execute([$version, date('Y-m-d H:i:s')]);
            $done[] = $version;
        }
        return $done;
    }
}
