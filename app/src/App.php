<?php
declare(strict_types=1);

namespace Benuti;

use Benuti\Controllers\Admin;
use Benuti\Controllers\FormController;
use Benuti\Controllers\PublicController;
use Throwable;

/** Nucleul aplicației: rutare, antete de securitate, mentenanță, tratarea erorilor. */
final class App
{
    private static ?string $basePath = null;

    public static function version(): string
    {
        static $v = null;
        return $v ??= (string) require BENUTI_ROOT . '/app/version.php';
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443')
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    }

    public static function origin(): string
    {
        $configured = (string) Config::get('base_url', '');
        if ($configured !== '') {
            $p = parse_url($configured);
            return ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? 'localhost') . (isset($p['port']) ? ':' . $p['port'] : '');
        }
        $host = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        return (self::isHttps() ? 'https' : 'http') . '://' . $host;
    }

    /** Prefixul de cale când site-ul rulează într-un subdirector ('' la rădăcina domeniului). */
    public static function basePath(): string
    {
        if (self::$basePath === null) {
            $dir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
            self::$basePath = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
        }
        return self::$basePath;
    }

    public static function path(): string
    {
        $uri = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $uri = rawurldecode($uri);
        $base = self::basePath();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $uri = '/' . ltrim($uri, '/');
        return $uri === '/index.php' ? '/' : $uri;
    }

    public static function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public static function maintenanceFile(): string
    {
        return BENUTI_ROOT . '/storage/maintenance.flag';
    }

    public static function run(): void
    {
        $path = self::path();
        try {
            self::headers($path);
            if (!Config::installed()) {
                self::notInstalled();
                return;
            }
            $isAdmin = $path === '/admin' || str_starts_with($path, '/admin/');
            if (is_file(self::maintenanceFile()) && !$isAdmin) {
                http_response_code(503);
                header('Retry-After: 600');
                header('X-Robots-Tag: noindex');
                I18n::boot(I18n::fromPath($path) ?? I18n::detect());
                echo View::render('public/maintenance', [], null);
                return;
            }
            if ($isAdmin) {
                Admin\Router::dispatch($path);
                return;
            }
            self::dispatchPublic($path);
        } catch (HttpError $e) {
            self::fail($e->status, $path);
        } catch (Throwable $e) {
            self::log($e);
            self::fail(500, $path);
        }
    }

    private static function headers(string $path): void
    {
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; connect-src 'self'; frame-src https://www.openstreetmap.org; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    private static function dispatchPublic(string $path): void
    {
        $method = self::method();
        if ($path === '/robots.txt') {
            PublicController::robots();
            return;
        }
        if ($path === '/sitemap.xml') {
            PublicController::sitemap();
            return;
        }
        if (preg_match('#^/doc/(\d+)(?:-[a-z0-9\-]*)?$#', $path, $m)) {
            PublicController::document((int) $m[1]);
            return;
        }
        if ($path === '/') {
            self::redirect(url(I18n::detect() . '/'), 302);
        }
        if (!preg_match('#^/(ro|it|en)(?:/(.*))?$#', $path, $m)) {
            throw new HttpError(404);
        }
        $lang = $m[1];
        $rest = trim($m[2] ?? '', '/');
        if (!isset($m[2])) {
            self::redirect(url($lang . '/'), 301);
        }
        I18n::boot($lang);
        if (isset($m[2]) && $m[2] !== '' && str_ends_with($m[2], '/')) {
            self::redirect(url($lang . '/' . $rest), 301);
        }
        [$slug, $sub] = array_pad(explode('/', $rest, 2), 2, null);
        $page = I18n::pageBySlug($lang, $slug);
        if ($page === null) {
            throw new HttpError(404);
        }
        if ($sub !== null) {
            if ($page === 'quote' && $sub === I18n::SENT_SLUG[$lang] && $method === 'GET') {
                FormController::sent('quote');
                return;
            }
            if ($page === 'contact' && $sub === I18n::SENT_SLUG[$lang] && $method === 'GET') {
                FormController::sent('contact');
                return;
            }
            throw new HttpError(404);
        }
        if ($method === 'POST') {
            match ($page) {
                'quote' => FormController::submitQuote(),
                'contact' => FormController::submitContact(),
                default => throw new HttpError(405),
            };
            return;
        }
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            throw new HttpError(405);
        }
        PublicController::page($page);
    }

    public static function redirect(string $to, int $status = 302): never
    {
        header('Location: ' . $to, true, $status);
        exit;
    }

    private static function notInstalled(): void
    {
        http_response_code(503);
        header('X-Robots-Tag: noindex');
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="ro"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Benuti Company</title>'
            . '<body style="font:17px/1.5 system-ui,sans-serif;background:#0A2530;color:#F3EEE4;display:grid;place-items:center;min-height:100vh;margin:0;padding:1.5rem;text-align:center">'
            . '<div><h1 style="font-size:1.6rem">Site în curs de configurare</h1><p>Instalarea nu este încheiată. Administratorul o poate continua din <a style="color:#FF6A13" href="' . e(url('install.php')) . '">install.php</a>.</p></div>';
    }

    public static function fail(int $status, string $path = '/'): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('X-Robots-Tag: noindex');
        }
        try {
            if (str_starts_with($path, '/admin')) {
                echo View::render('admin/error', ['status' => $status], null);
                return;
            }
            if (!I18n::booted()) {
                I18n::boot(I18n::fromPath($path) ?? I18n::detect());
            }
            echo View::render('public/error', ['status' => $status], 'public/layout', [
                'page' => 'error', 'title' => t('ui.error.' . ($status === 404 ? '404' : '500') . '.title'), 'noindex' => true,
            ]);
        } catch (Throwable $e) {
            self::log($e);
            echo $status === 404 ? 'Pagina nu a fost găsită.' : 'A apărut o eroare. Vă rugăm să reveniți.';
        }
    }

    /** Jurnal de erori al aplicației. Nu primește parole și nici conținutul formularelor. */
    public static function log(Throwable|string $e): void
    {
        $line = '[' . date('c') . '] ' . ($e instanceof Throwable
            ? get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()
            : $e);
        @file_put_contents(BENUTI_ROOT . '/storage/logs/app.log', $line . "\n", FILE_APPEND | LOCK_EX);
    }
}
