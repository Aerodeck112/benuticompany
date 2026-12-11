<?php
declare(strict_types=1);

namespace Benuti;

/** Limbi, adrese localizate și texte (implicite din app/content, suprascrise din baza de date). */
final class I18n
{
    public const LANGS = ['ro' => 'Română', 'it' => 'Italiano', 'en' => 'English'];
    public const DEFAULT = 'ro';
    public const LOCALES = ['ro' => 'ro_RO', 'it' => 'it_IT', 'en' => 'en_GB'];

    /** Adresele paginilor, pe limbi. */
    public const SLUGS = [
        'home' => ['ro' => '', 'it' => '', 'en' => ''],
        'europe' => ['ro' => 'transport-europa', 'it' => 'trasporto-europa', 'en' => 'europe-road-freight'],
        'italy' => ['ro' => 'transport-italia', 'it' => 'trasporto-italia', 'en' => 'italy-road-freight'],
        'company' => ['ro' => 'companie', 'it' => 'azienda', 'en' => 'company'],
        'certs' => ['ro' => 'certificari', 'it' => 'certificazioni', 'en' => 'certifications'],
        'quote' => ['ro' => 'cere-oferta', 'it' => 'richiedi-preventivo', 'en' => 'request-quote'],
        'contact' => ['ro' => 'contact', 'it' => 'contatti', 'en' => 'contact'],
        'privacy' => ['ro' => 'confidentialitate', 'it' => 'privacy', 'en' => 'privacy'],
    ];
    public const SENT_SLUG = ['ro' => 'trimisa', 'it' => 'inviata', 'en' => 'sent'];

    private static ?string $lang = null;
    private static array $strings = [];
    private static array $defaults = [];
    private static ?array $overrides = null;

    public static function booted(): bool
    {
        return self::$lang !== null;
    }

    public static function boot(string $lang): void
    {
        self::$lang = isset(self::LANGS[$lang]) ? $lang : self::DEFAULT;
        self::$strings[self::$lang] ??= self::load(self::$lang);
    }

    public static function lang(): string
    {
        return self::$lang ?? self::DEFAULT;
    }

    public static function defaults(string $lang): array
    {
        return self::$defaults[$lang] ??= (array) require BENUTI_ROOT . '/app/content/' . $lang . '.php';
    }

    private static function load(string $lang): array
    {
        $strings = self::defaults($lang);
        if (self::$overrides === null) {
            self::$overrides = [];
            try {
                if (Config::installed()) {
                    foreach (Db::all('SELECT lang, k, v FROM bn_content') as $row) {
                        self::$overrides[$row['lang']][$row['k']] = (string) $row['v'];
                    }
                }
            } catch (\Throwable $e) {
                App::log($e);
            }
        }
        foreach (self::$overrides[$lang] ?? [] as $k => $v) {
            if (trim($v) !== '') {
                $strings[$k] = $v;
            }
        }
        return $strings;
    }

    public static function t(string $key, array $vars = [], ?string $lang = null): string
    {
        $lang ??= self::lang();
        self::$strings[$lang] ??= self::load($lang);
        $s = self::$strings[$lang][$key] ?? (self::defaults(self::DEFAULT)[$key] ?? $key);
        foreach ($vars as $k => $v) {
            $s = str_replace('{' . $k . '}', (string) $v, $s);
        }
        return $s;
    }

    public static function path(string $page, ?string $lang = null): string
    {
        $lang ??= self::lang();
        $slug = self::SLUGS[$page][$lang] ?? '';
        return $lang . '/' . $slug;
    }

    public static function pageBySlug(string $lang, string $slug): ?string
    {
        foreach (self::SLUGS as $page => $slugs) {
            if ($slugs[$lang] === $slug) {
                return $page;
            }
        }
        return null;
    }

    public static function fromPath(string $path): ?string
    {
        return preg_match('#^/(ro|it|en)(/|$)#', $path, $m) ? $m[1] : null;
    }

    /** Limba preferată din antetul Accept-Language (fără cookie). */
    public static function detect(): string
    {
        $header = strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
        $best = self::DEFAULT;
        $bestQ = 0.0;
        foreach (explode(',', $header) as $part) {
            if (!preg_match('/^\s*([a-z]{2})(?:-[a-z0-9]+)?\s*(?:;\s*q=([0-9.]+))?/', $part, $m)) {
                continue;
            }
            $q = isset($m[2]) ? (float) $m[2] : 1.0;
            if (isset(self::LANGS[$m[1]]) && $q > $bestQ) {
                $best = $m[1];
                $bestQ = $q;
            }
        }
        return $best;
    }

    /** @return array<string,string> cod => denumire, în limba dată */
    public static function countries(?string $lang = null): array
    {
        static $all = null;
        $all ??= (array) require BENUTI_ROOT . '/app/content/countries.php';
        return $all[$lang ?? self::lang()] ?? $all[self::DEFAULT];
    }

    public static function country(?string $code, ?string $lang = null): string
    {
        if (!$code) {
            return '';
        }
        return self::countries($lang)[$code] ?? ($code === 'ZZ' ? self::t('form.country_other', [], $lang) : $code);
    }

    public static function resetOverrides(): void
    {
        self::$overrides = null;
        self::$strings = [];
    }
}
