<?php
declare(strict_types=1);

namespace Benuti;

/**
 * CSRF pentru panou (token de sesiune) și jetoane semnate pentru formularele publice
 * (fără cookie: marcaj de timp + cheie de idempotență + HMAC).
 */
final class Csrf
{
    public static function token(): string
    {
        return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function check(): void
    {
        $sent = (string) ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if ($sent === '' || !hash_equals((string) ($_SESSION['_csrf'] ?? ''), $sent)) {
            throw new HttpError(419, 'Sesiune expirată');
        }
    }

    public static function sign(string $data): string
    {
        return rtrim(strtr(base64_encode(hash_hmac('sha256', $data, (string) Config::get('app_key', ''), true)), '+/', '-_'), '=');
    }

    /** Jeton pentru un formular public: "<timp>.<cheie>.<semnătură>". */
    public static function formToken(string $form): string
    {
        $ts = time();
        $key = bin2hex(random_bytes(12));
        return $ts . '.' . $key . '.' . self::sign($form . '|' . $ts . '|' . $key);
    }

    /** @return array{ts:int,key:string}|null */
    public static function readFormToken(string $form, string $token, int $maxAge = 86400): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3 || !ctype_digit($parts[0]) || !ctype_xdigit($parts[1])) {
            return null;
        }
        if (!hash_equals(self::sign($form . '|' . $parts[0] . '|' . $parts[1]), $parts[2])) {
            return null;
        }
        $ts = (int) $parts[0];
        if ($ts > time() + 60 || time() - $ts > $maxAge) {
            return null;
        }
        return ['ts' => $ts, 'key' => $parts[1]];
    }
}
