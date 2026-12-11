<?php
declare(strict_types=1);

namespace Benuti\Controllers\Admin;

use Benuti\App;
use Benuti\Audit;
use Benuti\Auth;
use Benuti\Db;
use Benuti\Mailer;
use Benuti\RateLimiter;
use Benuti\Session;
use Benuti\View;

/** Autentificare, resetarea parolei și contul propriu. */
final class AuthPages extends Base
{
    private static function guest(string $view, array $data, string $title): void
    {
        echo View::render('admin/' . $view, $data + ['flashes' => Session::takeFlashes()], 'admin/layout-guest', ['title' => $title]);
    }

    public static function loginForm(): void
    {
        if (Auth::user()) {
            App::redirect(url('admin'));
        }
        self::guest('login', ['email' => ''], 'Autentificare');
    }

    public static function login(): void
    {
        $email = self::post('email', 190);
        $result = Auth::attempt($email, (string) ($_POST['password'] ?? ''));
        if ($result === true) {
            App::redirect(url('admin'));
        }
        http_response_code(422);
        self::guest('login', ['email' => $email, 'error' => $result], 'Autentificare');
    }

    public static function logout(): void
    {
        Auth::logout();
        App::redirect(url('admin/login'));
    }

    public static function forgotForm(): void
    {
        self::guest('forgot', [], 'Resetarea parolei');
    }

    public static function forgot(): void
    {
        $email = mb_strtolower(self::post('email', 190));
        // Același răspuns indiferent dacă adresa există, ca formularul să nu dezvăluie conturile.
        if (RateLimiter::hit('forgot|' . App::ip(), 5, 3600) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $u = Db::one('SELECT id, name, email FROM bn_users WHERE email = ? AND active = 1', [$email]);
            if ($u && Mailer::configured()) {
                $token = bin2hex(random_bytes(32));
                Db::update('bn_users', ['reset_token_hash' => hash('sha256', $token), 'reset_expires_at' => date('Y-m-d H:i:s', time() + 3600)], 'id = ?', [$u['id']]);
                $link = abs_url('admin/reset') . '?token=' . $token;
                $html = View::render('emails/reset', ['name' => $u['name'], 'link' => $link], 'emails/layout', ['subject' => 'Resetarea parolei']);
                Mailer::send($u['email'], 'Resetarea parolei pentru panoul Benuti Company', $html, "Bună ziua,\n\nPentru a alege o parolă nouă deschideți linkul (valabil o oră):\n$link\n\nDacă nu ați cerut resetarea, ignorați acest mesaj.");
                Audit::log('resetare_ceruta', 'user', $u['id'], '', $u);
            }
        }
        Session::flash('ok', 'Dacă adresa aparține unui cont activ și e-mailul este configurat, veți primi un link de resetare valabil o oră.');
        App::redirect(url('admin/login'));
    }

    private static function resetUser(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Db::one('SELECT * FROM bn_users WHERE reset_token_hash = ? AND reset_expires_at > NOW() AND active = 1', [hash('sha256', $token)]);
    }

    public static function resetForm(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        if (!self::resetUser($token)) {
            self::go('admin/login', null, 'Linkul de resetare nu mai este valabil. Cereți unul nou.');
        }
        self::guest('reset', ['token' => $token], 'Parolă nouă');
    }

    public static function reset(): void
    {
        $token = self::post('token', 64);
        $u = self::resetUser($token);
        if (!$u) {
            self::go('admin/login', null, 'Linkul de resetare nu mai este valabil. Cereți unul nou.');
        }
        $pass = (string) ($_POST['password'] ?? '');
        $problem = Auth::passwordProblem($pass) ?? ($pass !== (string) ($_POST['password2'] ?? '') ? 'Cele două parole nu coincid.' : null);
        if ($problem) {
            http_response_code(422);
            self::guest('reset', ['token' => $token, 'error' => $problem], 'Parolă nouă');
            return;
        }
        Auth::setPassword((int) $u['id'], $pass);
        Audit::log('parola_resetata', 'user', $u['id'], '', $u);
        self::go('admin/login', 'Parola a fost schimbată. Vă puteți autentifica.');
    }

    public static function account(): void
    {
        self::view('account', [], 'Contul meu', 'account');
    }

    public static function accountSave(): void
    {
        $u = Db::one('SELECT * FROM bn_users WHERE id = ?', [Auth::id()]);
        $new = (string) ($_POST['password'] ?? '');
        if (!password_verify((string) ($_POST['current'] ?? ''), $u['password_hash'])) {
            self::go('admin/account', null, 'Parola actuală nu este corectă.');
        }
        $problem = Auth::passwordProblem($new) ?? ($new !== (string) ($_POST['password2'] ?? '') ? 'Cele două parole nu coincid.' : null);
        if ($problem) {
            self::go('admin/account', null, $problem);
        }
        $_SESSION['pwd_at'] = Auth::setPassword((int) $u['id'], $new);
        session_regenerate_id(true);
        Audit::log('parola_schimbata', 'user', $u['id']);
        self::go('admin/account', 'Parola a fost schimbată. Celelalte sesiuni deschise au fost închise.');
    }
}
