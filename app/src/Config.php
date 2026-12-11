<?php
declare(strict_types=1);

namespace Benuti;

/** Configurarea instalării (storage/config.php). Fișierul este PHP: nu produce ieșire nici dacă ar fi cerut prin HTTP. */
final class Config
{
    private static ?array $data = null;

    public static function file(): string
    {
        return BENUTI_ROOT . '/storage/config.php';
    }

    public static function installed(): bool
    {
        return is_file(self::file()) && is_file(BENUTI_ROOT . '/storage/installed.lock');
    }

    public static function all(): array
    {
        if (self::$data === null) {
            self::$data = is_file(self::file()) ? (array) require self::file() : [];
        }
        return self::$data;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $v = self::all();
        foreach (explode('.', $key) as $part) {
            if (!is_array($v) || !array_key_exists($part, $v)) {
                return $default;
            }
            $v = $v[$part];
        }
        return $v;
    }

    public static function write(array $data): void
    {
        $php = "<?php\n// Generat de instalator. Nu distribuiți acest fișier.\nreturn " . var_export($data, true) . ";\n";
        $tmp = self::file() . '.tmp';
        if (file_put_contents($tmp, $php, LOCK_EX) === false || !rename($tmp, self::file())) {
            throw new \RuntimeException('Nu pot scrie fișierul de configurare în storage/.');
        }
        @chmod(self::file(), 0600);
        self::$data = $data;
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate(self::file(), true);
        }
    }
}
