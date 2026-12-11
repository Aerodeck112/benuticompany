<?php
declare(strict_types=1);

namespace Benuti\Controllers\Admin;

use Benuti\App;
use Benuti\Audit;
use Benuti\Backup;
use Benuti\Db;
use Benuti\HttpError;
use Benuti\Migrator;
use Benuti\Updater;

/** Jurnal, backup, mentenanță și actualizare. Numai Administrator. */
final class System extends Base
{
    public static function audit(): void
    {
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $total = (int) Db::val('SELECT COUNT(*) FROM bn_audit');
        self::view('audit', [
            'rows' => Db::all('SELECT * FROM bn_audit ORDER BY id DESC LIMIT 50 OFFSET ' . (($page - 1) * 50)),
            'page' => $page, 'pages' => max(1, (int) ceil($total / 50)),
        ], 'Jurnal', 'audit');
    }

    public static function index(): void
    {
        $package = is_file(Updater::packageFile()) ? Updater::inspect(Updater::packageFile()) : null;
        self::view('system', [
            'backups' => Backup::all(),
            'maintenance' => is_file(App::maintenanceFile()),
            'package' => $package,
            'pending' => Updater::pending(),
            'pendingMigrations' => Migrator::pending(Db::pdo()),
            'dbVersion' => (string) Db::val('SELECT VERSION()'),
            'uploadMax' => (string) ini_get('upload_max_filesize'),
        ], 'Sistem', 'system');
    }

    public static function maintenance(): void
    {
        $on = self::post('on', 1) === '1';
        if ($on) {
            file_put_contents(App::maintenanceFile(), 'manual ' . date('c'));
        } else {
            @unlink(App::maintenanceFile());
        }
        Audit::log($on ? 'mentenanta_pornita' : 'mentenanta_oprita', 'sistem');
        self::go('admin/system', $on ? 'Modul de mentenanță este activ: vizitatorii văd pagina de mentenanță.' : 'Modul de mentenanță a fost oprit.');
    }

    public static function backup(): void
    {
        try {
            $name = Backup::create('manual');
        } catch (\Throwable $e) {
            App::log($e);
            self::go('admin/system', null, 'Backupul nu a putut fi creat: ' . $e->getMessage());
        }
        Audit::log('backup_creat', 'sistem', null, $name);
        self::go('admin/system', 'Backup creat: ' . $name . '. Descărcați-l și păstrați-l în afara serverului.');
    }

    private static function backupPath(string $name): string
    {
        $path = Backup::dir() . '/' . $name;
        if (!Backup::valid($name) || !is_file($path)) {
            throw new HttpError(404);
        }
        return $path;
    }

    public static function backupDownload(string $name): void
    {
        $path = self::backupPath($name);
        Audit::log('backup_descarcat', 'sistem', null, $name);
        header('Content-Type: application/zip');
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        readfile($path);
    }

    public static function backupDelete(string $name): void
    {
        unlink(self::backupPath($name));
        Audit::log('backup_sters', 'sistem', null, $name);
        self::go('admin/system', 'Backupul a fost șters.');
    }

    public static function updateUpload(): void
    {
        $up = $_FILES['package'] ?? null;
        if (!$up || $up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name'])) {
            self::go('admin/system', null, 'Pachetul nu a putut fi încărcat. Limita serverului pentru fișiere este ' . ini_get('upload_max_filesize') . '.');
        }
        if (!move_uploaded_file($up['tmp_name'], Updater::packageFile())) {
            self::go('admin/system', null, 'Pachetul nu a putut fi salvat în storage/updates.');
        }
        $check = Updater::inspect(Updater::packageFile());
        Audit::log('actualizare_incarcata', 'sistem', null, $check['ok'] ? 'Versiunea ' . $check['manifest']['version'] . ', semnătură validă' : 'Respins: ' . ($check['errors'][0] ?? ''));
        if (!$check['manifest']) {
            @unlink(Updater::packageFile());
            self::go('admin/system', null, $check['errors'][0] ?? 'Pachet invalid.');
        }
        self::go('admin/system#actualizare', $check['ok'] ? 'Pachetul a fost verificat. Confirmați aplicarea.' : null, $check['ok'] ? null : 'Pachetul nu poate fi aplicat. Vedeți motivele mai jos.');
    }

    public static function updateCancel(): void
    {
        @unlink(Updater::packageFile());
        self::go('admin/system', 'Pachetul încărcat a fost eliminat.');
    }

    public static function updateApply(): void
    {
        if (!is_file(Updater::packageFile())) {
            self::go('admin/system', null, 'Nu există niciun pachet încărcat.');
        }
        if (Updater::pending()) {
            self::go('admin/system/update/finish');
        }
        $from = App::version();
        try {
            $p = Updater::apply(Updater::packageFile());
        } catch (\Throwable $e) {
            App::log($e);
            Audit::log('actualizare_esuata', 'sistem', null, mb_substr($e->getMessage(), 0, 200));
            self::go('admin/system', null, 'Actualizarea nu a fost aplicată, iar site-ul a rămas la versiunea ' . $from . '. Motiv: ' . $e->getMessage());
        }
        Audit::log('actualizare_fisiere', 'sistem', null, $from . ' → ' . $p['to']);
        // Pasul următor rulează deja în codul nou.
        App::redirect(url('admin/system/update/finish'));
    }

    public static function updateFinish(): void
    {
        $result = Updater::finish();
        if (isset($result['from']) || !$result['ok']) {
            Audit::log($result['ok'] ? 'actualizare_incheiata' : 'actualizare_anulata', 'sistem', null, mb_substr($result['message'], 0, 300));
        }
        self::go('admin/system', $result['ok'] ? $result['message'] : null, $result['ok'] ? null : $result['message']);
    }
}
