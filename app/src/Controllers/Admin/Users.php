<?php
declare(strict_types=1);

namespace Benuti\Controllers\Admin;

use Benuti\Audit;
use Benuti\Auth;
use Benuti\Db;
use Benuti\HttpError;

/** Utilizatori și roluri. Numai Administrator. */
final class Users extends Base
{
    public static function index(): void
    {
        self::view('users', ['rows' => Db::all('SELECT id, name, email, role, active, last_login_at FROM bn_users ORDER BY active DESC, name')], 'Utilizatori', 'users');
    }

    public static function form(?int $id = null, ?array $old = null, ?string $error = null): void
    {
        $u = $id ? (Db::one('SELECT id, name, email, role, active FROM bn_users WHERE id = ?', [$id]) ?? throw new HttpError(404)) : null;
        self::view('user-form', ['u' => $u, 'old' => $old ?? $u ?? ['role' => 'dispatcher', 'active' => 1], 'error' => $error], $u ? 'Utilizator: ' . $u['name'] : 'Utilizator nou', 'users');
    }

    public static function save(?int $id = null): void
    {
        $u = $id ? (Db::one('SELECT * FROM bn_users WHERE id = ?', [$id]) ?? throw new HttpError(404)) : null;
        $data = [
            'name' => self::post('name', 120),
            'email' => mb_strtolower(self::post('email', 190)),
            'role' => isset(Auth::ROLES[self::post('role', 12)]) ? self::post('role', 12) : 'dispatcher',
            'active' => isset($_POST['active']) ? 1 : 0,
        ];
        $pass = (string) ($_POST['password'] ?? '');
        $error = match (true) {
            mb_strlen($data['name']) < 2 => 'Completați numele.',
            !filter_var($data['email'], FILTER_VALIDATE_EMAIL) => 'Adresa de e-mail nu este validă.',
            (bool) Db::val('SELECT 1 FROM bn_users WHERE email = ? AND id <> ?', [$data['email'], (int) $id]) => 'Există deja un cont cu această adresă de e-mail.',
            !$u && $pass === '' => 'Alegeți o parolă pentru contul nou.',
            $pass !== '' && Auth::passwordProblem($pass) !== null => Auth::passwordProblem($pass),
            default => null,
        };
        // Ultimul administrator activ nu poate fi retrogradat sau dezactivat, iar propriul cont nu poate fi blocat din greșeală.
        if (!$error && $u && $u['role'] === 'admin' && (int) $u['active'] === 1 && ($data['role'] !== 'admin' || !$data['active'])) {
            if ((int) Db::val("SELECT COUNT(*) FROM bn_users WHERE role = 'admin' AND active = 1 AND id <> ?", [$id]) === 0) {
                $error = 'Trebuie să rămână cel puțin un administrator activ.';
            } elseif ($id === Auth::id()) {
                $error = 'Nu vă puteți retrage singur drepturile de administrator. Cereți unui alt administrator.';
            }
        }
        if ($error) {
            http_response_code(422);
            self::form($id, $data, $error);
            return;
        }
        if ($u) {
            Db::update('bn_users', $data, 'id = ?', [$id]);
            if ($pass !== '') {
                $at = Auth::setPassword($id, $pass);
                if ($id === Auth::id()) {
                    $_SESSION['pwd_at'] = $at;
                }
            }
            Audit::log('utilizator_modificat', 'user', $id, $data['email'] . ' / ' . Auth::ROLES[$data['role']] . ($data['active'] ? '' : ' / dezactivat') . ($pass !== '' ? ' / parolă schimbată' : ''));
        } else {
            $now = date('Y-m-d H:i:s');
            $id = Db::insert('bn_users', $data + ['password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'password_changed_at' => $now, 'created_at' => $now]);
            Audit::log('utilizator_adaugat', 'user', $id, $data['email'] . ' / ' . Auth::ROLES[$data['role']]);
        }
        self::go('admin/users', 'Utilizatorul ' . $data['name'] . ' a fost salvat.');
    }
}
