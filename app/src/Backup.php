<?php
declare(strict_types=1);

namespace Benuti;

use PDO;
use ZipArchive;

/** Backup: baza de date, documentele private, imaginile încărcate și, opțional, codul aplicației. */
final class Backup
{
    public static function dir(): string
    {
        return BENUTI_ROOT . '/storage/backups';
    }

    public static function valid(string $name): bool
    {
        return (bool) preg_match('/^backup-[A-Za-z0-9._\-]+\.zip$/', $name) && !str_contains($name, '..');
    }

    /** @return list<array{name:string,size:int,time:int}> */
    public static function all(): array
    {
        $out = [];
        foreach (glob(self::dir() . '/backup-*.zip') ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => (int) filesize($f), 'time' => (int) filemtime($f)];
        }
        usort($out, static fn ($a, $b) => $b['time'] <=> $a['time']);
        return $out;
    }

    /** Export SQL al tabelelor aplicației: o instrucțiune pe linie, ca să poată fi reimportat și de actualizator. */
    public static function dumpSql(PDO $pdo, string $file): void
    {
        $fh = fopen($file, 'w');
        if (!$fh) {
            throw new \RuntimeException('Nu pot scrie fișierul de export.');
        }
        fwrite($fh, "-- Benuti Company, export " . date('c') . ", versiunea " . App::version() . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
        $tables = $pdo->query("SHOW TABLES LIKE 'bn\\_%'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            if (!preg_match('/^bn_[a-z_]+$/', $table)) {
                continue;
            }
            $create = $pdo->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_NUM)[1];
            fwrite($fh, 'DROP TABLE IF EXISTS `' . $table . "`;\n" . preg_replace('/\s*\n\s*/', ' ', $create) . ";\n");
            if ($table === 'bn_rate') {
                continue;
            }
            $st = $pdo->query('SELECT * FROM `' . $table . '`');
            $batch = [];
            $flush = static function () use (&$batch, $fh, $table): void {
                if ($batch) {
                    fwrite($fh, 'INSERT INTO `' . $table . '` VALUES ' . implode(',', $batch) . ";\n");
                    $batch = [];
                }
            };
            while ($row = $st->fetch(PDO::FETCH_NUM)) {
                $batch[] = '(' . implode(',', array_map(static fn ($v) => $v === null ? 'NULL' : str_replace(["\n", "\r"], ['\n', '\r'], $pdo->quote((string) $v)), $row)) . ')';
                if (count($batch) >= 50) {
                    $flush();
                }
            }
            $flush();
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);
    }

    public static function restoreSql(PDO $pdo, string $file): void
    {
        $fh = fopen($file, 'r');
        if (!$fh) {
            throw new \RuntimeException('Exportul SQL nu poate fi citit.');
        }
        while (($line = fgets($fh)) !== false) {
            $line = rtrim($line, "\r\n");
            if ($line === '' || str_starts_with($line, '--')) {
                continue;
            }
            $pdo->exec(rtrim($line, ';'));
        }
        fclose($fh);
    }

    private static function addDir(ZipArchive $zip, string $dir, string $prefix, array $skip = []): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
            foreach ($skip as $s) {
                if (str_starts_with($rel, $s)) {
                    continue 2;
                }
            }
            $zip->addFile($file->getPathname(), $prefix . '/' . $rel);
        }
    }

    /** @return string numele arhivei create */
    public static function create(string $label = 'manual', bool $withCode = false): string
    {
        $label = preg_replace('/[^A-Za-z0-9.\-]/', '', $label) ?: 'manual';
        $name = 'backup-' . date('Ymd-His') . '-' . $label . '-' . bin2hex(random_bytes(4)) . '.zip';
        $sql = self::dir() . '/.dump-' . bin2hex(random_bytes(6)) . '.sql';
        self::dumpSql(Db::pdo(), $sql);
        $zip = new ZipArchive();
        if ($zip->open(self::dir() . '/' . $name, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            @unlink($sql);
            throw new \RuntimeException('Nu pot crea arhiva de backup în storage/backups.');
        }
        $zip->addFile($sql, 'database.sql');
        $zip->addFromString('CITESTE.txt', "Backup Benuti Company\nCreat: " . date('c') . "\nVersiune: " . App::version()
            . "\n\ndatabase.sql  - baza de date (import din phpMyAdmin)\nprivate/      - documentele din storage/private\nuploads/      - imaginile din directorul public uploads\nconfig.php    - configurarea instalării (conține date de acces: păstrați arhiva în siguranță)\n"
            . ($withCode ? "code/         - codul aplicației dinaintea actualizării (app, vendor, public)\n" : ''));
        self::addDir($zip, BENUTI_ROOT . '/storage/private', 'private');
        self::addDir($zip, BENUTI_PUBLIC . '/uploads', 'uploads');
        if (is_file(Config::file())) {
            $zip->addFile(Config::file(), 'config.php');
        }
        if ($withCode) {
            self::addDir($zip, BENUTI_ROOT . '/app', 'code/app');
            self::addDir($zip, BENUTI_ROOT . '/vendor', 'code/vendor');
            self::addDir($zip, BENUTI_PUBLIC, 'code/public', ['uploads/']);
        }
        $ok = $zip->close();
        @unlink($sql);
        if (!$ok) {
            throw new \RuntimeException('Arhiva de backup nu a putut fi finalizată (spațiu pe disc?).');
        }
        @chmod(self::dir() . '/' . $name, 0600);
        return $name;
    }
}
