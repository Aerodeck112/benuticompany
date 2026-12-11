<?php
declare(strict_types=1);

namespace Benuti;

/** Limitare de frecvență pe ferestre fixe, păstrată în baza de date (funcționează pe hosting shared). */
final class RateLimiter
{
    /** Înregistrează o încercare; întoarce false dacă limita a fost depășită. */
    public static function hit(string $key, int $max, int $windowSeconds): bool
    {
        $k = substr(hash('sha256', $key), 0, 40);
        $now = time();
        Db::run(
            'INSERT INTO bn_rate (k, hits, window_start) VALUES (?, 1, ?)
             ON DUPLICATE KEY UPDATE hits = IF(window_start + ? <= ?, 1, hits + 1), window_start = IF(window_start + ? <= ?, ?, window_start)',
            [$k, $now, $windowSeconds, $now, $windowSeconds, $now, $now]
        );
        if (random_int(1, 200) === 1) {
            Db::run('DELETE FROM bn_rate WHERE window_start < ?', [$now - 172800]);
        }
        return (int) Db::val('SELECT hits FROM bn_rate WHERE k = ?', [$k]) <= $max;
    }

    public static function tooMany(string $key, int $max, int $windowSeconds): bool
    {
        $k = substr(hash('sha256', $key), 0, 40);
        $row = Db::one('SELECT hits, window_start FROM bn_rate WHERE k = ?', [$k]);
        return $row !== null && (int) $row['window_start'] + $windowSeconds > time() && (int) $row['hits'] >= $max;
    }

    public static function clear(string $key): void
    {
        Db::run('DELETE FROM bn_rate WHERE k = ?', [substr(hash('sha256', $key), 0, 40)]);
    }
}
