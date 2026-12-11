<?php
declare(strict_types=1);

namespace Benuti;

/** Certificări și documente. Fișierele stau în storage/private și sunt servite numai prin PHP, după verificări. */
final class Certs
{
    public const MIMES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public const MAX_BYTES = 10485760;

    public static function dir(): string
    {
        return BENUTI_ROOT . '/storage/private/certs';
    }

    /** Documentele vizibile public: publicate explicit și neexpirate. */
    public static function published(): array
    {
        static $rows = null;
        return $rows ??= Db::all('SELECT * FROM bn_certifications WHERE published = 1 AND (expires_at IS NULL OR expires_at >= CURDATE()) ORDER BY issued_at DESC, id DESC');
    }

    public static function isPublic(array $c): bool
    {
        return (int) $c['published'] === 1 && (!$c['expires_at'] || $c['expires_at'] >= date('Y-m-d'));
    }

    public static function expired(array $c): bool
    {
        return $c['expires_at'] && $c['expires_at'] < date('Y-m-d');
    }

    public static function name(array $c, ?string $lang = null): string
    {
        $lang ??= I18n::lang();
        return (string) (($lang !== 'ro' && !empty($c['name_' . $lang])) ? $c['name_' . $lang] : $c['name']);
    }

    /** Fișierul afișat public: copia pentru public, altfel originalul. */
    public static function publicFile(array $c): ?array
    {
        foreach (['public', 'private'] as $slot) {
            if (!empty($c[$slot . '_file'])) {
                return ['file' => $c[$slot . '_file'], 'name' => $c[$slot . '_name'], 'mime' => $c[$slot . '_mime'], 'slot' => $slot];
            }
        }
        return null;
    }

    /**
     * Validează un fișier încărcat după conținut (nu după extensie) și îl mută în zona privată.
     * @return array{file:string,name:string,mime:string}|string datele fișierului sau mesajul de eroare
     */
    public static function store(array $upload): array|string
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) {
            return 'Fișierul nu a putut fi încărcat. Verificați dimensiunea (maximum 10 MB).';
        }
        if ($upload['size'] > self::MAX_BYTES) {
            return 'Fișierul depășește 10 MB.';
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        if (!isset(self::MIMES[$mime])) {
            return 'Tip de fișier neacceptat. Sunt permise PDF, JPG, PNG și WebP.';
        }
        if ($mime === 'application/pdf') {
            $head = (string) file_get_contents($upload['tmp_name'], false, null, 0, 1024);
            if (!str_contains($head, '%PDF-')) {
                return 'Fișierul nu este un PDF valid.';
            }
        } elseif (@getimagesize($upload['tmp_name']) === false) {
            return 'Imaginea nu este validă.';
        }
        if (!is_dir(self::dir()) && !mkdir(self::dir(), 0700, true)) {
            return 'Directorul de documente nu poate fi creat.';
        }
        $file = bin2hex(random_bytes(20)) . '.' . self::MIMES[$mime];
        if (!move_uploaded_file($upload['tmp_name'], self::dir() . '/' . $file)) {
            return 'Fișierul nu a putut fi salvat.';
        }
        @chmod(self::dir() . '/' . $file, 0600);
        $name = preg_replace('/[^\p{L}\p{N}._ \-]/u', '', basename((string) $upload['name'])) ?: 'document';
        return ['file' => $file, 'name' => mb_substr($name, 0, 150), 'mime' => $mime];
    }

    public static function remove(?string $file): void
    {
        if ($file && preg_match('/^[a-f0-9]{40}\.[a-z0-9]+$/', $file)) {
            @unlink(self::dir() . '/' . $file);
        }
    }

    public static function stream(string $file, string $name, string $mime, bool $download = false): never
    {
        $path = self::dir() . '/' . $file;
        if (!preg_match('/^[a-f0-9]{40}\.[a-z0-9]+$/', $file) || !is_file($path) || !isset(self::MIMES[$mime])) {
            throw new HttpError(404);
        }
        $ascii = preg_replace('/[^A-Za-z0-9._\-]/', '_', $name) ?: 'document';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; object-src 'self'; plugin-types application/pdf; frame-ancestors 'none'");
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }
}
