<?php
declare(strict_types=1);

namespace Benuti\Controllers\Admin;

use Benuti\Audit;
use Benuti\Auth;
use Benuti\Crypto;
use Benuti\Db;
use Benuti\HttpError;
use Benuti\I18n;
use Benuti\Mailer;
use Benuti\Settings;

/** Conținutul paginilor, datele firmei, identitatea vizuală și e-mailul. Numai Administrator. */
final class Site extends Base
{
    private static function schema(): array
    {
        return (array) require BENUTI_ROOT . '/app/content/schema.php';
    }

    public static function contentIndex(): void
    {
        $counts = [];
        foreach (Db::all('SELECT k, COUNT(*) AS n FROM bn_content WHERE v <> \'\' GROUP BY k') as $row) {
            $counts[$row['k']] = (int) $row['n'];
        }
        self::view('content-index', ['schema' => self::schema(), 'counts' => $counts], 'Conținut', 'content');
    }

    public static function contentForm(string $group): void
    {
        $schema = self::schema()[$group] ?? throw new HttpError(404);
        $saved = [];
        foreach (Db::all('SELECT lang, k, v FROM bn_content') as $row) {
            $saved[$row['lang']][$row['k']] = (string) $row['v'];
        }
        $lang = isset(I18n::LANGS[$_GET['lang'] ?? '']) ? $_GET['lang'] : 'ro';
        self::view('content-edit', ['group' => $group, 'schema' => $schema, 'saved' => $saved, 'lang' => $lang], 'Conținut: ' . $schema['label'], 'content');
    }

    public static function contentSave(string $group): void
    {
        $schema = self::schema()[$group] ?? throw new HttpError(404);
        $lang = self::post('lang', 2);
        if (!isset(I18n::LANGS[$lang])) {
            throw new HttpError(400);
        }
        $defaults = I18n::defaults($lang);
        $changed = 0;
        foreach ($schema['fields'] as $key => $_) {
            $v = $_POST['c'][$key] ?? null;
            if (!is_string($v)) {
                continue;
            }
            $v = mb_substr(trim(str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $v)), 0, 20000);
            // Un câmp identic cu textul implicit (sau gol) nu se păstrează ca suprascriere.
            if ($v === '' || $v === ($defaults[$key] ?? null)) {
                $changed += Db::run('DELETE FROM bn_content WHERE lang = ? AND k = ?', [$lang, $key])->rowCount();
            } else {
                $changed += Db::run('INSERT INTO bn_content (lang, k, v, updated_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE v = VALUES(v), updated_at = IF(v = VALUES(v), updated_at, NOW())', [$lang, $key, $v])->rowCount() ? 1 : 0;
            }
        }
        Audit::log('continut_modificat', 'content', $group, 'Limba ' . $lang);
        self::go("admin/content/$group?lang=$lang", 'Textele în ' . I18n::LANGS[$lang] . ' au fost salvate.');
    }

    public static function company(): void
    {
        self::view('settings-company', ['phones' => Settings::phones()], 'Datele firmei', 'settings');
    }

    public static function companySave(): void
    {
        $email = self::post('email', 190);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            self::go('admin/settings', null, 'Adresa de e-mail publică nu este validă.');
        }
        $phones = [];
        foreach ((array) ($_POST['phone_number'] ?? []) as $i => $num) {
            $num = is_string($num) ? mb_substr(trim($num), 0, 40) : '';
            if ($num === '') {
                continue;
            }
            if (!preg_match('/^\+?[\d\s().\/\-]{7,25}$/', $num)) {
                self::go('admin/settings', null, 'Numărul „' . $num . '” nu pare un număr de telefon valid.');
            }
            $label = $_POST['phone_label'][$i] ?? '';
            $phones[] = ['number' => $num, 'label' => is_string($label) ? mb_substr(trim($label), 0, 60) : ''];
        }
        if (!$phones) {
            self::go('admin/settings', null, 'Păstrați cel puțin un număr de telefon.');
        }
        foreach (['geo_lat', 'geo_lng'] as $g) {
            $v = str_replace(',', '.', self::post($g, 20));
            if ($v !== '' && !is_numeric($v)) {
                self::go('admin/settings', null, 'Coordonatele trebuie să fie numere (de exemplu 46.1866 și 21.3123).');
            }
            Settings::set('company.' . $g, $v);
        }
        Settings::set('company.phones', json_encode($phones, JSON_UNESCAPED_UNICODE));
        Settings::set('company.email', $email);
        foreach (['legal_name' => 160, 'brand' => 80, 'cui' => 30, 'reg_com' => 40, 'address_street' => 160, 'address_city' => 80, 'address_county' => 80, 'address_postal' => 12, 'schedule' => 300] as $k => $max) {
            Settings::set('company.' . $k, self::post($k, $max));
        }
        $country = strtoupper(self::post('address_country', 2));
        Settings::set('company.address_country', preg_match('/^[A-Z]{2}$/', $country) ? $country : 'RO');
        Settings::set('crm.dispatcher_export', isset($_POST['dispatcher_export']) ? '1' : '0');
        Audit::log('date_firma_modificate', 'settings');
        self::go('admin/settings', 'Datele firmei au fost salvate.');
    }

    public static function brand(): void
    {
        self::view('settings-brand', [], 'Identitate vizuală', 'settings');
    }

    public static function brandSave(): void
    {
        $accent = self::post('accent', 7);
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            self::go('admin/settings/brand', null, 'Culoarea de accent trebuie să fie de forma #RRGGBB.');
        }
        Settings::set('brand.accent', strtoupper($accent));
        $dir = BENUTI_PUBLIC . '/uploads/brand';
        foreach (['logo_light', 'logo_dark', 'og_image'] as $slot) {
            if (isset($_POST['remove_' . $slot]) && Settings::get('brand.' . $slot)) {
                @unlink($dir . '/' . basename((string) Settings::get('brand.' . $slot)));
                Settings::set('brand.' . $slot, '');
            }
            $up = $_FILES[$slot] ?? null;
            if (!$up || ($up['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name']) || $up['size'] > 2097152) {
                self::go('admin/settings/brand', null, 'Imaginea nu a putut fi încărcată (maximum 2 MB).');
            }
            // Tipul se stabilește din conținut. SVG nu este acceptat la încărcare, fiindcă poate conține cod.
            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($up['tmp_name']);
            $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'][$mime] ?? null;
            if ($ext === null || @getimagesize($up['tmp_name']) === false) {
                self::go('admin/settings/brand', null, 'Sunt acceptate numai imagini PNG, JPG sau WebP.');
            }
            if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
                self::go('admin/settings/brand', null, 'Directorul public „uploads” nu poate fi scris.');
            }
            $name = $slot . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (!move_uploaded_file($up['tmp_name'], $dir . '/' . $name)) {
                self::go('admin/settings/brand', null, 'Imaginea nu a putut fi salvată.');
            }
            @chmod($dir . '/' . $name, 0644);
            if (Settings::get('brand.' . $slot)) {
                @unlink($dir . '/' . basename((string) Settings::get('brand.' . $slot)));
            }
            Settings::set('brand.' . $slot, $name);
        }
        Audit::log('identitate_modificata', 'settings');
        self::go('admin/settings/brand', 'Identitatea vizuală a fost salvată.');
    }

    public static function mail(): void
    {
        self::view('settings-mail', [
            'hasPassword' => Settings::get('mail.password') !== '',
            'failed' => (int) Db::val("SELECT COUNT(*) FROM bn_emails WHERE status = 'failed'"),
        ], 'E-mail (SMTP)', 'settings');
    }

    public static function mailSave(): void
    {
        $transport = self::post('transport', 5) === 'mail' ? 'mail' : 'smtp';
        $port = (int) self::post('port', 5);
        $enc = self::post('encryption', 4);
        foreach (['from_email', 'notify_to'] as $k) {
            if (!filter_var(self::post($k, 190), FILTER_VALIDATE_EMAIL)) {
                self::go('admin/settings/mail', null, 'Adresele de expeditor și de notificare trebuie să fie adrese de e-mail valide.');
            }
        }
        $host = self::post('host', 190);
        if ($host !== '' && !preg_match('/^[A-Za-z0-9.\-]+$/', $host)) {
            self::go('admin/settings/mail', null, 'Serverul SMTP trebuie să fie un nume de gazdă, de exemplu mail.benuticompany.ro.');
        }
        Settings::set('mail.transport', $transport);
        Settings::set('mail.host', $host);
        Settings::set('mail.port', (string) ($port >= 1 && $port <= 65535 ? $port : 465));
        Settings::set('mail.encryption', in_array($enc, ['ssl', 'tls', 'none'], true) ? $enc : 'ssl');
        Settings::set('mail.username', self::post('username', 190));
        Settings::set('mail.from_email', self::post('from_email', 190));
        Settings::set('mail.from_name', self::post('from_name', 80) ?: 'Benuti Company');
        Settings::set('mail.notify_to', self::post('notify_to', 190));
        // Parola nu este afișată niciodată; câmpul gol păstrează parola existentă.
        $password = (string) ($_POST['password'] ?? '');
        if ($password !== '') {
            Settings::set('mail.password', Crypto::encrypt($password));
        } elseif (isset($_POST['clear_password'])) {
            Settings::set('mail.password', '');
        }
        Audit::log('smtp_modificat', 'settings', null, 'Server: ' . $host . ':' . $port);
        self::go('admin/settings/mail', 'Setările de e-mail au fost salvate. Trimiteți un mesaj de test.');
    }

    public static function mailTest(): void
    {
        $to = self::post('to', 190) ?: (string) Auth::user()['email'];
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            self::go('admin/settings/mail', null, 'Adresa pentru test nu este validă.');
        }
        $html = \Benuti\View::render('emails/test', [], 'emails/layout', ['subject' => 'Mesaj de test']);
        [$ok, $error] = Mailer::send($to, 'Mesaj de test — Benuti Company', $html, "Acesta este un mesaj de test trimis din panoul Benuti Company.\nDacă îl citiți, setările de e-mail funcționează.");
        Audit::log('smtp_test', 'settings', null, $ok ? 'reușit' : 'eșuat');
        self::go('admin/settings/mail', $ok ? 'Mesajul de test a fost trimis către ' . $to . '.' : null, $ok ? null : 'Mesajul de test nu a putut fi trimis: ' . $error);
    }
}
