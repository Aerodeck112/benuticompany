<?php
declare(strict_types=1);

namespace Benuti;

/** Autentificare și roluri. Fiecare operațiune din panou verifică rolul pe server. */
final class Auth
{
    public const ROLES = ['admin' => 'Administrator', 'dispatcher' => 'Dispecer'];
    private static ?array $user = null;
    private static bool $resolved = false;

    public static function user(): ?array
    {
        if (!self::$resolved) {
            self::$resolved = true;
            $id = (int) ($_SESSION['uid'] ?? 0);
            if ($id > 0) {
                $u = Db::one('SELECT id, name, email, role, active, password_changed_at FROM bn_users WHERE id = ?', [$id]);
                // Sesiunile deschise înaintea unei schimbări de parolă sau a dezactivării nu mai sunt valabile.
                if ($u && (int) $u['active'] === 1 && (string) ($u['password_changed_at'] ?? '') === (string) ($_SESSION['pwd_at'] ?? '')) {
                    self::$user = $u;
                } else {
                    unset($_SESSION['uid']);
                }
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::user()['id'] : null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function requireLogin(): array
    {
        $u = self::user();
        if (!$u) {
            App::redirect(url('admin/login'));
        }
        return $u;
    }

    public static function requireAdmin(): array
    {
        $u = self::requireLogin();
        if ($u['role'] !== 'admin') {
            Audit::log('acces_refuzat', 'ruta', null, App::path());
            throw new HttpError(403);
        }
        return $u;
    }

    /** @return true|string true la succes, altfel mesajul de eroare */
    public static function attempt(string $email, string $password): bool|string
    {
        $email = mb_strtolower(trim($email));
        $ipKey = 'login-ip|' . App::ip();
        $mailKey = 'login-mail|' . $email;
        $anon = ['id' => null, 'name' => mb_substr($email, 0, 100)];
        if (RateLimiter::tooMany($ipKey, 20, 900) || RateLimiter::tooMany($mailKey, 5, 900)) {
            Audit::log('login_blocat', 'user', null, '', $anon);
            return 'Prea multe încercări. Așteptați 15 minute și încercați din nou.';
        }
        $u = Db::one('SELECT * FROM bn_users WHERE email = ?', [$email]);
        // Se verifică o parolă și pentru conturile inexistente, ca timpul de răspuns să nu le deosebească.
        $ok = password_verify($password, $u['password_hash'] ?? self::dummyHash()) && $u && (int) $u['active'] === 1;
        if (!$ok) {
            RateLimiter::hit($ipKey, 20, 900);
            RateLimiter::hit($mailKey, 5, 900);
            Audit::log('login_esuat', 'user', $u['id'] ?? null, '', $anon);
            return 'E-mail sau parolă incorectă.';
        }
        RateLimiter::clear($mailKey);
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            Db::update('bn_users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
        }
        session_regenerate_id(true);
        $_SESSION = ['_seen' => time()];
        $_SESSION['uid'] = (int) $u['id'];
        $_SESSION['pwd_at'] = (string) ($u['password_changed_at'] ?? '');
        Db::update('bn_users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$u['id']]);
        self::$resolved = false;
        self::$user = null;
        Audit::log('login', 'user', $u['id'], '', $u);
        return true;
    }

    private static function dummyHash(): string
    {
        $file = BENUTI_ROOT . '/storage/cache/dummy-hash.txt';
        $h = is_file($file) ? (string) file_get_contents($file) : '';
        if (!str_starts_with($h, '$')) {
            $h = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
            @file_put_contents($file, $h, LOCK_EX);
        }
        return $h;
    }

    public static function logout(): void
    {
        if (self::user()) {
            Audit::log('logout', 'user', self::id());
        }
        Session::destroy();
        self::$user = null;
    }

    /** @return string|null mesaj de eroare sau null dacă parola este acceptabilă */
    public static function passwordProblem(string $password): ?string
    {
        if (mb_strlen($password) < 12) {
            return 'Parola trebuie să aibă cel puțin 12 caractere.';
        }
        if (strlen($password) > 200) {
            return 'Parola este prea lungă.';
        }
        if (!preg_match('/\p{L}/u', $password) || !preg_match('/[\d\W_]/u', $password)) {
            return 'Parola trebuie să conțină litere și cel puțin o cifră sau un simbol.';
        }
        return null;
    }

    public static function setPassword(int $userId, string $password): string
    {
        $at = date('Y-m-d H:i:s');
        Db::update('bn_users', [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'password_changed_at' => $at,
            'reset_token_hash' => null,
            'reset_expires_at' => null,
        ], 'id = ?', [$userId]);
        return $at;
    }
}
