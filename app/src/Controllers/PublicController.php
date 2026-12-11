<?php
declare(strict_types=1);

namespace Benuti\Controllers;

use Benuti\App;
use Benuti\Certs;
use Benuti\Db;
use Benuti\HttpError;
use Benuti\I18n;
use Benuti\Settings;
use Benuti\View;

/** Paginile publice, sitemap, robots și documentele publicate. */
final class PublicController
{
    public static function page(string $page, array $extra = []): void
    {
        $certs = Certs::published();
        $data = $extra + [
            'page' => $page,
            'phones' => Settings::phones(),
            'email' => (string) Settings::get('company.email'),
            'certs' => $certs,
            'old' => [],
            'errors' => [],
            'formError' => null,
        ];
        $layout = [
            'page' => $page,
            'title' => t('meta.' . $page . '.title'),
            'description' => t('meta.' . $page . '.description'),
            'noindex' => $page === 'certs' && !$certs,
            'hideBar' => $page === 'quote',
        ];
        if (in_array($page, ['quote', 'home', 'italy', 'europe'], true)) {
            $data['italyHint'] = $page === 'quote' && isset($_GET['italia']);
        }
        echo View::render('public/' . $page, $data, 'public/layout', $layout);
    }

    /** Pagini indexabile: [pagină => prioritate]. Certificările apar după publicarea primului document valid. */
    public static function indexable(): array
    {
        $pages = ['home' => '1.0', 'quote' => '0.9', 'italy' => '0.9', 'europe' => '0.8', 'company' => '0.6', 'contact' => '0.6', 'privacy' => '0.2'];
        if (Certs::published()) {
            $pages['certs'] = '0.5';
        }
        return $pages;
    }

    public static function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach (self::indexable() as $page => $priority) {
            foreach (array_keys(I18n::LANGS) as $lang) {
                echo '  <url><loc>' . e(abs_url(I18n::path($page, $lang))) . '</loc>';
                foreach (array_keys(I18n::LANGS) as $alt) {
                    echo '<xhtml:link rel="alternate" hreflang="' . $alt . '" href="' . e(abs_url(I18n::path($page, $alt))) . '"/>';
                }
                echo '<xhtml:link rel="alternate" hreflang="x-default" href="' . e(abs_url(I18n::path($page, I18n::DEFAULT))) . '"/>';
                echo '<priority>' . $priority . '</priority></url>' . "\n";
            }
        }
        echo '</urlset>';
    }

    public static function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nDisallow: " . url('admin') . "\nDisallow: " . url('install.php') . "\nDisallow: " . url('doc/') . "\n\nSitemap: " . abs_url('sitemap.xml') . "\n";
    }

    /** Servește documentul public al unei certificări numai dacă este publicată și neexpirată. */
    public static function document(int $id): void
    {
        $c = Db::one('SELECT * FROM bn_certifications WHERE id = ?', [$id]);
        $file = $c && Certs::isPublic($c) ? Certs::publicFile($c) : null;
        if (!$file) {
            throw new HttpError(404);
        }
        header('X-Robots-Tag: noindex');
        Certs::stream($file['file'], $file['name'], $file['mime']);
    }
}
