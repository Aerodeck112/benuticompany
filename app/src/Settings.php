<?php
declare(strict_types=1);

namespace Benuti;

/** Setări cheie/valoare din baza de date, cu valori implicite pentru datele confirmate ale firmei. */
final class Settings
{
    public const DEFAULTS = [
        'company.legal_name' => 'Benuti Company SRL',
        'company.brand' => 'Benuti Company',
        'company.email' => 'office@benuticompany.ro',
        'company.phones' => '[{"number":"0720 013 625","label":""},{"number":"0740 480 313","label":""},{"number":"0751 280 933","label":""}]',
        'company.cui' => '25656087',
        'company.reg_com' => 'J2009000576261',
        'company.address_street' => 'Str. Prof. Dr. Simion C. Mândrescu nr. 1',
        'company.address_city' => 'Târgu Mureș',
        'company.address_county' => 'Mureș',
        'company.address_postal' => '',
        'company.address_country' => 'RO',
        'company.geo_lat' => '',
        'company.geo_lng' => '',
        'company.schedule' => '',
        'mail.transport' => 'smtp',
        'mail.host' => '',
        'mail.port' => '465',
        'mail.encryption' => 'ssl',
        'mail.username' => '',
        'mail.password' => '',
        'mail.from_email' => 'office@benuticompany.ro',
        'mail.from_name' => 'Benuti Company',
        'mail.notify_to' => 'office@benuticompany.ro',
        'brand.logo_light' => '',
        'brand.logo_dark' => '',
        'brand.og_image' => '',
        'brand.accent' => '#FF6A13',
        'crm.dispatcher_export' => '0',
    ];

    private static ?array $cache = null;

    private static function load(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Db::all('SELECT k, v FROM bn_settings') as $row) {
                self::$cache[$row['k']] = (string) $row['v'];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, mixed $default = ''): mixed
    {
        $all = self::load();
        return $all[$key] ?? self::DEFAULTS[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        Db::run('INSERT INTO bn_settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, $value]);
        if (self::$cache !== null) {
            self::$cache[$key] = $value;
        }
    }

    /** @return list<array{number:string,label:string}> */
    public static function phones(): array
    {
        $list = json_decode((string) self::get('company.phones', '[]'), true);
        $out = [];
        foreach (is_array($list) ? $list : [] as $p) {
            $num = trim((string) ($p['number'] ?? ''));
            if ($num !== '') {
                $out[] = ['number' => $num, 'label' => trim((string) ($p['label'] ?? ''))];
            }
        }
        return $out;
    }

    /** Adresa sediului, numai dacă strada și localitatea sunt completate. */
    public static function address(): ?array
    {
        $street = trim((string) self::get('company.address_street'));
        $city = trim((string) self::get('company.address_city'));
        if ($street === '' || $city === '') {
            return null;
        }
        return [
            'street' => $street,
            'city' => $city,
            'county' => trim((string) self::get('company.address_county')),
            'postal' => trim((string) self::get('company.address_postal')),
            'country' => trim((string) self::get('company.address_country')) ?: 'RO',
            'lat' => trim((string) self::get('company.geo_lat')),
            'lng' => trim((string) self::get('company.geo_lng')),
        ];
    }
}
