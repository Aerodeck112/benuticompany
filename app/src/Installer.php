<?php
declare(strict_types=1);

namespace Benuti;

use PDO;

/**
 * Instalator web: verifică mediul, cere datele bazei de date, aplică migrările, creează primul administrator
 * și se blochează (storage/installed.lock). O instalare întreruptă se reia; una existentă nu este suprascrisă.
 */
final class Installer
{
    private const DIRS = ['storage', 'storage/logs', 'storage/backups', 'storage/private', 'storage/sessions', 'storage/cache', 'storage/updates'];

    public static function lockFile(): string
    {
        return BENUTI_ROOT . '/storage/installed.lock';
    }

    public static function run(): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'");
        if (Config::installed()) {
            http_response_code(403);
            self::page('Instalarea este încheiată', '<p>Instalatorul este blocat. Site-ul este deja instalat, iar acest fișier nu mai poate modifica nimic.</p>'
                . '<p><a class="btn" href="' . e(url('admin/login')) . '">Mergi la autentificare</a></p>'
                . '<p class="muted">Pentru o reinstalare de la zero este nevoie de acces la fișiere: se șterg <code>storage/config.php</code> și <code>storage/installed.lock</code>. Datele din baza de date nu sunt atinse de instalator.</p>');
            return;
        }
        foreach (self::DIRS as $d) {
            if (!is_dir(BENUTI_ROOT . '/' . $d)) {
                @mkdir(BENUTI_ROOT . '/' . $d, 0750, true);
            }
        }
        Session::start();
        $checks = self::checks();
        $blocking = array_filter($checks, static fn ($c) => !$c['ok'] && $c['required']);
        $resume = is_file(Config::file());
        $errors = [];
        $in = ['db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '', 'admin_name' => '', 'admin_email' => '', 'base_url' => '', 'adopt' => ''];

        if (App::method() === 'POST' && !$blocking) {
            try {
                Csrf::check();
            } catch (HttpError) {
                $errors[] = 'Sesiunea a expirat. Reîncărcați pagina și completați din nou.';
            }
            foreach ($in as $k => $_) {
                $in[$k] = trim((string) ($_POST[$k] ?? $in[$k]));
            }
            if (!$errors) {
                $errors = self::install($in, (string) ($_POST['db_pass'] ?? ''), (string) ($_POST['admin_pass'] ?? ''), (string) ($_POST['admin_pass2'] ?? ''), $resume);
                if (!$errors) {
                    Session::flash('ok', 'Instalarea s-a încheiat. Autentificați-vă cu contul de administrator creat.');
                    App::redirect(url('admin/login'));
                }
            }
        }
        self::form($checks, (bool) $blocking, $resume, $in, $errors);
    }

    /** @return list<array{label:string,ok:bool,required:bool,note:string}> */
    public static function checks(): array
    {
        $c = [];
        $c[] = ['label' => 'PHP 8.2 sau mai nou', 'ok' => PHP_VERSION_ID >= 80200, 'required' => true, 'note' => 'Versiune găsită: ' . PHP_VERSION];
        foreach (['pdo_mysql' => 'Bază de date MySQL/MariaDB', 'openssl' => 'Criptare și verificarea actualizărilor', 'mbstring' => 'Texte cu diacritice', 'zip' => 'Actualizări și backup', 'fileinfo' => 'Verificarea fișierelor încărcate', 'json' => 'JSON', 'session' => 'Sesiuni', 'ctype' => 'Validări'] as $ext => $why) {
            $c[] = ['label' => 'Extensia PHP ' . $ext, 'ok' => extension_loaded($ext), 'required' => true, 'note' => $why];
        }
        $c[] = ['label' => 'Extensia PHP gd', 'ok' => extension_loaded('gd'), 'required' => false, 'note' => 'Opțională: verificarea imaginilor de identitate.'];
        foreach (self::DIRS as $d) {
            $path = BENUTI_ROOT . '/' . $d;
            $c[] = ['label' => 'Director cu drept de scriere: ' . $d, 'ok' => is_dir($path) && is_writable($path), 'required' => true, 'note' => 'Permisiuni recomandate: 750 sau 755.'];
        }
        $up = BENUTI_PUBLIC . '/uploads';
        if (!is_dir($up)) {
            @mkdir($up, 0755, true);
        }
        $c[] = ['label' => 'Director public cu drept de scriere: uploads', 'ok' => is_dir($up) && is_writable($up), 'required' => false, 'note' => 'Necesar doar pentru încărcarea unui logo propriu.'];
        $c[] = ['label' => 'Conexiune HTTPS', 'ok' => App::isHttps(), 'required' => false, 'note' => 'Activați certificatul SSL din cPanel înainte de lansare. Autentificarea în panou trebuie făcută prin HTTPS.'];
        return $c;
    }

    /** @return list<string> erori; listă goală la succes */
    private static function install(array $in, string $dbPass, string $adminPass, string $adminPass2, bool $resume): array
    {
        $errors = [];
        $db = $resume ? (array) Config::get('db', []) : null;
        if ($resume && $in['db_name'] !== '') {
            $db = null; // datele vechi nu au funcționat și au fost reintroduse
        }
        if ($db === null) {
            if ($in['db_name'] === '' || $in['db_user'] === '' || $in['db_host'] === '') {
                return ['Completați gazda, numele bazei de date și utilizatorul.'];
            }
            if (!preg_match('/^[A-Za-z0-9_\-.]+$/', $in['db_name'])) {
                return ['Numele bazei de date conține caractere nepermise.'];
            }
            $db = ['host' => $in['db_host'], 'port' => (int) ($in['db_port'] ?: 3306), 'name' => $in['db_name'], 'user' => $in['db_user'], 'pass' => $dbPass];
        }
        try {
            $pdo = Db::connect($db);
        } catch (\PDOException $e) {
            // Mesajul driverului nu conține parola; codul ajută la diagnostic.
            $code = (int) ($e->errorInfo[1] ?? 0);
            $hint = match ($code) {
                1045 => 'Utilizator sau parolă greșită pentru baza de date.',
                1044, 1049 => 'Baza de date nu există sau utilizatorul nu are drepturi asupra ei. Creați-o din cPanel (MySQL Databases) și adăugați utilizatorul cu toate drepturile.',
                2002, 2005 => 'Serverul bazei de date nu răspunde la gazda indicată. Pe cPanel gazda este de obicei „localhost”.',
                default => 'Conexiunea la baza de date a eșuat.',
            };
            return [$hint . ' (cod ' . $code . ')'];
        }
        $existingUsers = 0;
        try {
            $existingUsers = (int) $pdo->query('SELECT COUNT(*) FROM bn_users')->fetchColumn();
        } catch (\PDOException) {
            // tabela nu există: bază nouă
        }
        if ($existingUsers > 0 && $in['adopt'] !== '1') {
            return ['Această bază de date conține deja o instalare Benuti Company, cu ' . $existingUsers . ' utilizator(i). Instalatorul nu suprascrie date existente. Bifați opțiunea „Păstrez instalarea existentă” pentru a reconecta site-ul la ea sau alegeți o bază de date goală.'];
        }
        if ($existingUsers === 0) {
            if (mb_strlen($in['admin_name']) < 2) {
                $errors[] = 'Completați numele administratorului.';
            }
            if (!filter_var($in['admin_email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Adresa de e-mail a administratorului nu este validă.';
            }
            if ($problem = Auth::passwordProblem($adminPass)) {
                $errors[] = $problem;
            } elseif ($adminPass !== $adminPass2) {
                $errors[] = 'Cele două parole nu coincid.';
            }
        }
        if ($in['base_url'] !== '' && !preg_match('#^https?://[A-Za-z0-9.\-]+(:\d+)?/?$#', $in['base_url'])) {
            $errors[] = 'Adresa site-ului trebuie să fie de forma https://www.exemplu.ro';
        }
        if ($errors) {
            return $errors;
        }
        try {
            // 1. Configurarea (cheia aplicației se păstrează la reluare, ca secretele deja criptate să rămână valabile).
            $key = (string) Config::get('app_key', '');
            Config::write([
                'db' => $db,
                'app_key' => $key !== '' ? $key : base64_encode(random_bytes(32)),
                'base_url' => rtrim($in['base_url'], '/'),
                'created_at' => date('c'),
            ]);
            // 2. Schema (migrări idempotente).
            Db::use($pdo);
            Migrator::migrate($pdo);
            // 3. Primul administrator.
            if ($existingUsers === 0) {
                $now = date('Y-m-d H:i:s');
                $id = Db::insert('bn_users', [
                    'name' => $in['admin_name'], 'email' => mb_strtolower($in['admin_email']),
                    'password_hash' => password_hash($adminPass, PASSWORD_DEFAULT), 'role' => 'admin', 'active' => 1,
                    'password_changed_at' => $now, 'created_at' => $now,
                ]);
                Audit::log('instalare', 'user', $id, 'Versiunea ' . App::version(), ['id' => $id, 'name' => $in['admin_name']]);
            } else {
                Audit::log('reconectare_instalare', 'sistem', null, 'Versiunea ' . App::version(), ['id' => null, 'name' => 'instalator']);
            }
            // 4. Blocarea instalatorului.
            if (file_put_contents(self::lockFile(), json_encode(['installed_at' => date('c'), 'version' => App::version()]), LOCK_EX) === false) {
                return ['Nu pot scrie storage/installed.lock. Verificați permisiunile directorului storage.'];
            }
            return [];
        } catch (\Throwable $e) {
            App::log($e);
            return ['Instalarea s-a oprit înainte de final (' . e(get_class($e)) . '). Nimic nu a fost șters: corectați problema și apăsați din nou pe „Instalează” pentru a relua. Detalii în storage/logs/app.log.'];
        }
    }

    private static function form(array $checks, bool $blocking, bool $resume, array $in, array $errors): void
    {
        $h = '';
        if ($resume) {
            $h .= '<div class="note note--warn"><strong>Instalare întreruptă.</strong> Configurarea bazei de date a fost deja salvată, dar instalarea nu s-a încheiat. Completați datele administratorului și apăsați „Instalează” pentru a relua de unde a rămas. Lăsați câmpurile bazei de date goale pentru a folosi configurarea salvată.</div>';
        }
        if ($errors) {
            $h .= '<div class="note note--err" role="alert"><ul><li>' . implode('</li><li>', array_map('e', $errors)) . '</li></ul></div>';
        }
        $h .= '<h2>1. Verificarea mediului</h2><ul class="checks">';
        foreach ($checks as $c) {
            $state = $c['ok'] ? 'ok' : ($c['required'] ? 'bad' : 'warn');
            $h .= '<li class="is-' . $state . '"><span>' . ['ok' => 'OK', 'bad' => 'Lipsește', 'warn' => 'Atenție'][$state] . '</span><div><strong>' . e($c['label']) . '</strong>' . ($c['ok'] ? '' : '<br><small>' . e($c['note']) . '</small>') . '</div></li>';
        }
        $h .= '</ul>';
        if ($blocking) {
            $h .= '<div class="note note--err">Rezolvați cerințele marcate „Lipsește” (din cPanel: Select PHP Version și File Manager), apoi reîncărcați pagina.</div>';
            self::page('Instalare Benuti Company', $h);
            return;
        }
        $f = static fn (string $n, string $label, string $type = 'text', string $extra = '', string $hint = '') =>
            '<div class="field"><label for="i-' . $n . '">' . e($label) . '</label><input id="i-' . $n . '" name="' . $n . '" type="' . $type . '" value="' . ($type === 'password' ? '' : e($in[$n] ?? '')) . '" ' . $extra . '>' . ($hint ? '<small>' . e($hint) . '</small>' : '') . '</div>';
        $req = $resume ? '' : 'required';
        $h .= '<form method="post" autocomplete="off">' . csrf_field()
            . '<h2>2. Baza de date</h2><p class="muted">Creați baza de date și utilizatorul din cPanel → MySQL Databases, apoi completați datele aici.</p><div class="grid">'
            . $f('db_host', 'Gazdă', 'text', $req, 'De obicei „localhost”.')
            . $f('db_port', 'Port', 'text', 'inputmode="numeric"')
            . $f('db_name', 'Numele bazei de date', 'text', $req)
            . $f('db_user', 'Utilizator', 'text', $req)
            . $f('db_pass', 'Parolă', 'password', 'autocomplete="new-password"')
            . '</div><label class="check"><input type="checkbox" name="adopt" value="1"' . ($in['adopt'] === '1' ? ' checked' : '') . '> Păstrez instalarea existentă din această bază de date (dacă există). Nu se creează un administrator nou.</label>'
            . '<h2>3. Primul administrator</h2><div class="grid">'
            . $f('admin_name', 'Nume', 'text', 'autocomplete="name"')
            . $f('admin_email', 'E-mail (folosit la autentificare)', 'email', 'autocomplete="username"')
            . $f('admin_pass', 'Parolă', 'password', 'autocomplete="new-password" minlength="12"', 'Minimum 12 caractere, cu litere și cel puțin o cifră sau un simbol.')
            . $f('admin_pass2', 'Repetați parola', 'password', 'autocomplete="new-password"')
            . '</div><h2>4. Adresa site-ului</h2>'
            . $f('base_url', 'Adresa publică (opțional)', 'url', 'placeholder="' . e(App::origin()) . '"', 'Lăsați gol pentru detectare automată. Completați dacă linkurile din e-mailuri trebuie să folosească un anumit domeniu.')
            . '<p><button class="btn" type="submit">Instalează</button></p></form>';
        self::page('Instalare Benuti Company', $h);
    }

    private static function page(string $title, string $body): void
    {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>' . e($title) . '</title>'
            . '<style>body{margin:0;background:#F3EEE4;color:#0A2530;font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}main{max-width:46rem;margin:0 auto;padding:2rem 1.25rem 4rem}header{background:#0A2530;padding:1.25rem}header img{display:block;margin:0 auto;height:44px}h1{font-size:1.8rem;margin:1.5rem 0 1rem}h2{font-size:1.2rem;margin:2rem 0 .6rem;padding-top:1.2rem;border-top:1px solid rgba(10,37,48,.2)}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(15rem,1fr));gap:1rem}.field{display:grid;gap:.3rem;margin-bottom:.4rem}label{font-weight:600}input[type=text],input[type=email],input[type=password],input[type=url]{font:inherit;padding:.65rem .75rem;border:1.5px solid #3F5F6A;border-radius:4px;background:#fff;min-height:46px;width:100%;box-sizing:border-box}input:focus-visible,.btn:focus-visible{outline:3px solid #FF6A13;outline-offset:2px}small,.muted{color:#3F5F6A}.btn{display:inline-block;background:#FF6A13;color:#071D26;font:600 1.05rem/1 inherit;padding:.95rem 1.6rem;border:0;border-radius:4px;cursor:pointer;text-decoration:none;margin-top:1rem}.checks{list-style:none;padding:0;margin:0;display:grid;gap:.35rem}.checks li{display:grid;grid-template-columns:5.5rem 1fr;gap:.75rem;padding:.45rem .6rem;background:#FBF8F2;border-left:4px solid #2E7D4F}.checks li.is-bad{border-color:#B3261E}.checks li.is-warn{border-color:#B54708}.checks span{font-weight:700;font-size:.85rem}.is-ok span{color:#2E7D4F}.is-bad span{color:#B3261E}.is-warn span{color:#B54708}.checks strong{font-weight:500}.note{padding:.9rem 1.1rem;border-radius:4px;margin:1rem 0;background:#FBF8F2;border:2px solid #3F5F6A}.note--err{border-color:#B3261E;background:#FCEDEB}.note--warn{border-color:#B54708}.note ul{margin:0;padding-left:1.2rem}.check{display:flex;gap:.6rem;align-items:flex-start;font-weight:400;margin-top:.8rem}.check input{width:20px;height:20px;flex:none;margin-top:.15rem}code{background:#fff;padding:.1rem .3rem;border-radius:3px}</style></head>'
            . '<body><header><img src="' . e(url('assets/brand/benuti-logo-on-dark.svg')) . '" alt="Benuti Company"></header><main><h1>' . e($title) . '</h1>' . $body . '</main></body></html>';
    }
}
