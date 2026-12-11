<?php
declare(strict_types=1);

namespace Benuti;

use ZipArchive;

/**
 * Actualizare prin pachet ZIP semnat.
 * Pachetul conține manifest.json (versiune, cerințe, SHA-256 pentru fiecare fișier) și manifest.sig
 * (semnătură RSA-SHA256 a manifestului). Cheia publică este în app/update-public-key.pem;
 * cheia privată nu se află niciodată în pachet sau pe server.
 * Nu se ating: storage/ (configurare, documente, backupuri), public/uploads și app-path.php.
 */
final class Updater
{
    public const PRODUCT = 'benuti-company-site';
    private const PATH_RE = '#^(benuti-app/(app|vendor)/|public_html/)[A-Za-z0-9._\-/@+ ]+$#';

    public static function dir(): string
    {
        return BENUTI_ROOT . '/storage/updates';
    }

    public static function packageFile(): string
    {
        return self::dir() . '/package.zip';
    }

    public static function pendingFile(): string
    {
        return self::dir() . '/pending.json';
    }

    public static function pending(): ?array
    {
        $p = is_file(self::pendingFile()) ? json_decode((string) file_get_contents(self::pendingFile()), true) : null;
        return is_array($p) ? $p : null;
    }

    public static function pathAllowed(string $path): bool
    {
        if (!preg_match(self::PATH_RE, $path) || str_contains($path, '..') || str_contains($path, '//') || str_ends_with($path, '/')) {
            return false;
        }
        foreach (['public_html/uploads/', 'public_html/app-path.php', 'benuti-app/storage/'] as $forbidden) {
            if (str_starts_with($path, $forbidden)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Verifică autenticitatea și compatibilitatea unui pachet, fără să modifice nimic.
     * @return array{ok:bool,errors:list<string>,manifest:?array}
     */
    public static function inspect(string $zipPath): array
    {
        $errors = [];
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            return ['ok' => false, 'errors' => ['Fișierul nu este o arhivă ZIP validă.'], 'manifest' => null];
        }
        $raw = $zip->getFromName('manifest.json');
        $sig = $zip->getFromName('manifest.sig');
        $key = @file_get_contents(BENUTI_ROOT . '/app/update-public-key.pem');
        if ($raw === false || $sig === false) {
            $zip->close();
            return ['ok' => false, 'errors' => ['Pachetul nu conține manifestul semnat. Folosiți numai pachetele oficiale de actualizare.'], 'manifest' => null];
        }
        $public = $key ? openssl_pkey_get_public($key) : false;
        if (!$public || openssl_verify($raw, (string) base64_decode(trim($sig), true), $public, OPENSSL_ALGO_SHA256) !== 1) {
            $zip->close();
            return ['ok' => false, 'errors' => ['Semnătura pachetului nu este validă. Pachetul nu provine de la emitentul acestei instalări sau a fost modificat.'], 'manifest' => null];
        }
        $m = json_decode($raw, true);
        if (!is_array($m) || ($m['product'] ?? '') !== self::PRODUCT || !is_array($m['files'] ?? null) || !preg_match('/^\d+\.\d+\.\d+$/', (string) ($m['version'] ?? ''))) {
            $zip->close();
            return ['ok' => false, 'errors' => ['Manifestul pachetului nu este pentru această aplicație.'], 'manifest' => null];
        }
        if (!version_compare($m['version'], App::version(), '>')) {
            $errors[] = 'Pachetul conține versiunea ' . $m['version'] . ', iar site-ul rulează deja ' . App::version() . '. Se pot instala numai versiuni mai noi.';
        }
        if (version_compare(App::version(), (string) ($m['min_from'] ?? '0.0.0'), '<')) {
            $errors[] = 'Pachetul cere cel puțin versiunea ' . $m['min_from'] . ' instalată. Aplicați mai întâi actualizările intermediare.';
        }
        if (version_compare(PHP_VERSION, (string) ($m['php_min'] ?? '8.2.0'), '<')) {
            $errors[] = 'Pachetul cere PHP ' . $m['php_min'] . ' sau mai nou (aici: ' . PHP_VERSION . ').';
        }
        foreach ((array) ($m['extensions'] ?? []) as $ext) {
            if (!extension_loaded((string) $ext)) {
                $errors[] = 'Lipsește extensia PHP ' . $ext . '.';
            }
        }
        $inZip = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if ($name === 'manifest.json' || $name === 'manifest.sig' || str_ends_with($name, '/')) {
                continue;
            }
            $inZip[$name] = true;
            if (!isset($m['files'][$name])) {
                $errors[] = 'Arhiva conține un fișier care nu apare în manifest: ' . $name;
            }
        }
        foreach ($m['files'] as $path => $hash) {
            if (!is_string($path) || !self::pathAllowed($path) || !preg_match('/^[a-f0-9]{64}$/', (string) $hash)) {
                $errors[] = 'Cale nepermisă în pachet: ' . (is_string($path) ? $path : '?');
            } elseif (!isset($inZip[$path])) {
                $errors[] = 'Fișier lipsă din arhivă: ' . $path;
            } else {
                // Conținutul fiecărui fișier trebuie să corespundă manifestului semnat.
                $in = $zip->getStream($path);
                $ctx = hash_init('sha256');
                if ($in) {
                    hash_update_stream($ctx, $in);
                    fclose($in);
                }
                if (!$in || !hash_equals((string) $hash, hash_final($ctx))) {
                    $errors[] = 'Fișier modificat față de manifestul semnat: ' . $path;
                }
            }
            if (count($errors) > 12) {
                break;
            }
        }
        $zip->close();
        if (!is_writable(BENUTI_ROOT) || !is_writable(BENUTI_ROOT . '/app') || !is_writable(BENUTI_PUBLIC)) {
            $errors[] = 'Directoarele aplicației nu pot fi scrise de PHP. Verificați permisiunile pentru benuti-app și directorul public.';
        }
        return ['ok' => !$errors, 'errors' => array_slice($errors, 0, 12), 'manifest' => $m];
    }

    private static function rmTree(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }

    private static function publicFiles(string $root): array
    {
        $file = $root . '/release-files.json';
        $list = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];
        return is_array($list) ? array_values(array_filter($list, 'is_string')) : [];
    }

    /**
     * Aplică pachetul verificat: mentenanță → backup → extragere cu verificarea sumelor → înlocuirea fișierelor.
     * Migrările rulează apoi în codul nou (finish). La orice eroare, fișierele vechi sunt puse la loc.
     */
    public static function apply(string $zipPath): array
    {
        $check = self::inspect($zipPath);
        if (!$check['ok']) {
            throw new \RuntimeException(implode(' ', $check['errors']));
        }
        $m = $check['manifest'];
        @set_time_limit(300);
        $maintenanceWasOn = is_file(App::maintenanceFile());
        file_put_contents(App::maintenanceFile(), 'update ' . date('c'));
        $id = date('Ymd-His') . '-' . bin2hex(random_bytes(3));
        $stage = self::dir() . '/stage-' . $id;
        $old = self::dir() . '/old-' . $id;
        $moved = [];
        try {
            $backup = Backup::create('inainte-de-' . $m['version'], true);
            // Extragere în zona de pregătire, cu verificarea fiecărui fișier.
            $zip = new ZipArchive();
            $zip->open($zipPath, ZipArchive::RDONLY);
            foreach ($m['files'] as $path => $hash) {
                $in = $zip->getStream($path);
                $target = $stage . '/' . $path;
                if (!$in || (!is_dir(dirname($target)) && !mkdir(dirname($target), 0755, true))) {
                    throw new \RuntimeException('Nu pot extrage ' . $path);
                }
                $out = fopen($target, 'w');
                $ctx = hash_init('sha256');
                while (!feof($in)) {
                    $chunk = (string) fread($in, 65536);
                    hash_update($ctx, $chunk);
                    fwrite($out, $chunk);
                }
                fclose($in);
                fclose($out);
                if (!hash_equals($hash, hash_final($ctx))) {
                    throw new \RuntimeException('Suma de control nu corespunde pentru ' . $path);
                }
            }
            $zip->close();
            if (!is_file($stage . '/benuti-app/app/bootstrap.php') || !is_file($stage . '/benuti-app/vendor/autoload.php') || !is_file($stage . '/public_html/index.php')) {
                throw new \RuntimeException('Pachetul este incomplet.');
            }
            $stalePublic = array_diff(self::publicFiles(BENUTI_ROOT . '/app'), self::publicFiles($stage . '/benuti-app/app'));
            mkdir($old . '/public', 0755, true);
            file_put_contents(self::pendingFile(), json_encode([
                'id' => $id, 'from' => App::version(), 'to' => $m['version'], 'backup' => $backup, 'old' => $old, 'stage' => $stage,
                'maintenance_was_on' => $maintenanceWasOn, 'started_at' => date('c'), 'phase' => 'files',
            ]));
            // Înlocuirea codului: directoarele app și vendor se schimbă prin redenumire.
            foreach (['app', 'vendor'] as $d) {
                if (!rename(BENUTI_ROOT . '/' . $d, $old . '/' . $d)) {
                    throw new \RuntimeException('Nu pot muta directorul ' . $d . '.');
                }
                $moved[] = ['dir', $d];
                if (!rename($stage . '/benuti-app/' . $d, BENUTI_ROOT . '/' . $d)) {
                    throw new \RuntimeException('Nu pot instala directorul ' . $d . '.');
                }
            }
            // Fișierele publice: copiere fișier cu fișier, cu păstrarea celor vechi pentru revenire.
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($stage . '/public_html', \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!$f->isFile()) {
                    continue;
                }
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($stage . '/public_html/')));
                $target = BENUTI_PUBLIC . '/' . $rel;
                if (is_file($target)) {
                    @mkdir(dirname($old . '/public/' . $rel), 0755, true);
                    if (!rename($target, $old . '/public/' . $rel)) {
                        throw new \RuntimeException('Nu pot înlocui ' . $rel);
                    }
                    $moved[] = ['file', $rel];
                } else {
                    @mkdir(dirname($target), 0755, true);
                    $moved[] = ['new', $rel];
                }
                if (!copy($f->getPathname(), $target)) {
                    throw new \RuntimeException('Nu pot scrie ' . $rel);
                }
            }
            foreach ($stalePublic as $rel) {
                $target = BENUTI_PUBLIC . '/' . $rel;
                if (self::pathAllowed('public_html/' . $rel) && is_file($target)) {
                    @mkdir(dirname($old . '/public/' . $rel), 0755, true);
                    if (rename($target, $old . '/public/' . $rel)) {
                        $moved[] = ['file', $rel];
                    }
                }
            }
            $p = self::pending();
            $p['phase'] = 'migrate';
            file_put_contents(self::pendingFile(), json_encode($p));
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            return $p;
        } catch (\Throwable $e) {
            self::restoreFiles($old, $moved);
            self::rmTree($stage);
            self::rmTree($old);
            @unlink(self::pendingFile());
            if (!$maintenanceWasOn) {
                @unlink(App::maintenanceFile());
            }
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            throw $e;
        }
    }

    /** Pune la loc fișierele mutate. Fără listă, reconstituie din conținutul directorului „old”. */
    public static function restoreFiles(string $old, ?array $moved = null): void
    {
        foreach (['app', 'vendor'] as $d) {
            if (is_dir($old . '/' . $d)) {
                if (is_dir(BENUTI_ROOT . '/' . $d)) {
                    $trash = self::dir() . '/failed-' . $d . '-' . bin2hex(random_bytes(3));
                    @rename(BENUTI_ROOT . '/' . $d, $trash);
                }
                @rename($old . '/' . $d, BENUTI_ROOT . '/' . $d);
                if (isset($trash)) {
                    self::rmTree($trash);
                    unset($trash);
                }
            }
        }
        foreach ($moved ?? [] as [$kind, $rel]) {
            if ($kind === 'new') {
                @unlink(BENUTI_PUBLIC . '/' . $rel);
            }
        }
        if (is_dir($old . '/public')) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($old . '/public', \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile()) {
                    $rel = substr($f->getPathname(), strlen($old . '/public/'));
                    @mkdir(dirname(BENUTI_PUBLIC . '/' . $rel), 0755, true);
                    @copy($f->getPathname(), BENUTI_PUBLIC . '/' . $rel);
                }
            }
        }
    }

    /** Pasul final, rulat de codul nou: migrările. La eșec: baza de date și fișierele revin la starea dinainte. */
    public static function finish(): array
    {
        $p = self::pending();
        if (!$p) {
            return ['ok' => true, 'message' => 'Nu există nicio actualizare în curs.'];
        }
        @set_time_limit(300);
        try {
            $applied = Migrator::migrate(Db::pdo());
        } catch (\Throwable $e) {
            App::log($e);
            $restored = self::rollback($p);
            return ['ok' => false, 'message' => 'Migrarea bazei de date a eșuat (' . get_class($e) . '). ' . ($restored
                ? 'Site-ul a fost readus la versiunea ' . $p['from'] . ', cu datele dinaintea actualizării.'
                : 'Revenirea automată nu a reușit complet: urmați procedura de recuperare din documentație, folosind backupul ' . $p['backup'] . '.')];
        }
        self::rmTree((string) $p['stage']);
        self::rmTree((string) $p['old']);
        @unlink(self::pendingFile());
        @unlink(self::packageFile());
        if (empty($p['maintenance_was_on'])) {
            @unlink(App::maintenanceFile());
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        return ['ok' => true, 'message' => 'Actualizare încheiată: ' . $p['from'] . ' → ' . App::version() . '. Migrări aplicate: ' . (count($applied) ?: 'niciuna') . '. Backup păstrat: ' . $p['backup'] . '.', 'from' => $p['from']];
    }

    public static function rollback(array $p): bool
    {
        $ok = true;
        try {
            $zip = new ZipArchive();
            $backup = Backup::dir() . '/' . basename((string) $p['backup']);
            if ($zip->open($backup, ZipArchive::RDONLY) === true) {
                $tmp = self::dir() . '/restore-' . bin2hex(random_bytes(4)) . '.sql';
                file_put_contents($tmp, $zip->getFromName('database.sql'));
                $zip->close();
                Backup::restoreSql(Db::pdo(), $tmp);
                @unlink($tmp);
            } else {
                $ok = false;
            }
        } catch (\Throwable $e) {
            App::log($e);
            $ok = false;
        }
        self::restoreFiles((string) $p['old']);
        self::rmTree((string) $p['stage']);
        self::rmTree((string) $p['old']);
        @unlink(self::pendingFile());
        if (empty($p['maintenance_was_on'])) {
            @unlink(App::maintenanceFile());
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
        return $ok && is_file(BENUTI_ROOT . '/app/bootstrap.php');
    }
}
