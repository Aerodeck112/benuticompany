<?php
declare(strict_types=1);

use Benuti\App;
use Benuti\Csrf;
use Benuti\I18n;
use Benuti\Settings;

/** Escapare HTML. Orice valoare afișată trece prin e(). */
function e(mixed $v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Text de interfață sau conținut în limba curentă. */
function t(string $key, array $vars = []): string
{
    return I18n::t($key, $vars);
}

/** URL absolut-pe-site (cu prefixul subdirectorului, dacă există). */
function url(string $path = '/'): string
{
    return App::basePath() . '/' . ltrim($path, '/');
}

/** URL complet, cu schemă și domeniu. */
function abs_url(string $path = '/'): string
{
    return App::origin() . url($path);
}

/** URL-ul unei pagini publice în limba dată (implicit limba curentă). */
function page_url(string $page, ?string $lang = null, array $query = []): string
{
    return url(I18n::path($page, $lang)) . ($query ? '?' . http_build_query($query) : '');
}

function asset(string $path): string
{
    static $cache = [];
    if (!isset($cache[$path])) {
        $file = BENUTI_PUBLIC . '/assets/' . $path;
        $cache[$path] = url('assets/' . $path) . '?v=' . (is_file($file) ? substr(md5((string) filemtime($file) . App::version()), 0, 8) : App::version());
    }
    return $cache[$path];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function setting(string $key, mixed $default = ''): mixed
{
    return Settings::get($key, $default);
}

/** Format de dată pentru afișare. */
function fmt_date(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date($withTime ? 'd.m.Y H:i' : 'd.m.Y', $ts) : '';
}

/** Numărul de telefon în formă tel: (E.164 pentru numerele românești scrise național). */
function tel_href(string $phone): string
{
    $digits = preg_replace('/[^\d+]/', '', $phone) ?? '';
    if (str_starts_with($digits, '00')) {
        $digits = '+' . substr($digits, 2);
    } elseif (str_starts_with($digits, '0')) {
        $digits = '+40' . substr($digits, 1);
    }
    return 'tel:' . $digits;
}

/**
 * Formatare sigură pentru textele editabile: paragrafe, titluri (## ), liste (- ),
 * **îngroșat** și [linkuri](adresă). HTML-ul introdus este escapat integral.
 */
function rich(string $text): string
{
    $inline = static function (string $s): string {
        $s = e($s);
        $s = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s) ?? $s;
        return preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/u', static function (array $m): string {
            $href = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
            if (!preg_match('#^(https?://|mailto:|tel:|/)#i', $href)) {
                return $m[0];
            }
            if ($href[0] === '/' && !str_starts_with($href, '//')) {
                $href = url($href);
            }
            return '<a href="' . e($href) . '">' . $m[1] . '</a>';
        }, $s) ?? $s;
    };
    $out = '';
    foreach (preg_split('/\R{2,}/u', trim(str_replace("\r", '', $text))) ?: [] as $block) {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), static fn ($l) => $l !== ''));
        if (!$lines) {
            continue;
        }
        if (str_starts_with($lines[0], '## ')) {
            $out .= '<h2>' . $inline(substr($lines[0], 3)) . '</h2>';
            array_shift($lines);
            if (!$lines) {
                continue;
            }
        }
        if (count(array_filter($lines, static fn ($l) => str_starts_with($l, '- '))) === count($lines)) {
            $out .= '<ul>' . implode('', array_map(static fn ($l) => '<li>' . $inline(substr($l, 2)) . '</li>', $lines)) . '</ul>';
        } else {
            $out .= '<p>' . implode('<br>', array_map($inline, $lines)) . '</p>';
        }
    }
    return $out;
}

/** Scurtare text pe o singură linie. */
function excerpt(?string $s, int $len = 90): string
{
    $s = trim(preg_replace('/\s+/u', ' ', (string) $s) ?? '');
    return mb_strlen($s) > $len ? mb_substr($s, 0, $len - 1) . '…' : $s;
}

/** Fotografie a firmei din assets/img/work, cu variante 640/1280 px. */
function photo(string $name, string $sizes = '100vw', bool $lazy = true): string
{
    static $dims = null;
    $dims ??= require BENUTI_ROOT . '/app/content/photos.php';
    if (!isset($dims[$name])) {
        return '';
    }
    [$w, $h] = $dims[$name];
    $small = asset("img/work/$name-640.webp");
    $large = asset("img/work/$name-1280.webp");
    return '<img src="' . e($large) . '" srcset="' . e($small) . ' 640w, ' . e($large) . ' ' . $w . 'w" sizes="' . e($sizes) . '" alt="' . e(t("photo.$name")) . '" width="' . $w . '" height="' . $h . '"' . ($lazy ? ' loading="lazy"' : '') . ' decoding="async">';
}
