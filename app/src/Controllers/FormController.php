<?php
declare(strict_types=1);

namespace Benuti\Controllers;

use Benuti\App;
use Benuti\Csrf;
use Benuti\Db;
use Benuti\HttpError;
use Benuti\I18n;
use Benuti\Mailer;
use Benuti\RateLimiter;
use Benuti\Requests;
use Benuti\Settings;

/** Formularele publice: cerere de ofertă și mesaj de contact. */
final class FormController
{
    private static function str(string $key, int $max): string
    {
        $v = $_POST[$key] ?? '';
        $v = is_string($v) ? trim(str_replace("\0", '', $v)) : '';
        return mb_substr($v, 0, $max + 1);
    }

    /** Validarea părții de contact, comună ambelor formulare. */
    public static function validateContact(array &$c, array &$err, callable $get): void
    {
        $c['contact_name'] = $get('contact_name', 120);
        $c['company'] = $get('company', 160);
        $c['phone'] = $get('phone', 40);
        $c['email'] = mb_strtolower($get('email', 190));
        if (mb_strlen($c['contact_name']) < 2 || mb_strlen($c['contact_name']) > 120) {
            $err['contact_name'] = t('err.contact_name');
        }
        if (mb_strlen($c['company']) > 160) {
            $err['company'] = t('err.too_long');
        }
        if ($c['phone'] === '' && $c['email'] === '') {
            $err['phone'] = t('err.contact_one');
        }
        if ($c['phone'] !== '') {
            $compact = preg_replace('/[\s().\/\-]/', '', $c['phone']) ?? '';
            if (!preg_match('/^\+?\d{7,15}$/', $compact)) {
                $err['phone'] = t('err.phone');
            }
        }
        if ($c['email'] !== '' && (mb_strlen($c['email']) > 190 || !filter_var($c['email'], FILTER_VALIDATE_EMAIL))) {
            $err['email'] = t('err.email');
        }
    }

    /** @return array{0:array,1:array} valorile curățate și erorile pe câmpuri */
    public static function validateQuote(callable $get, bool $manual = false): array
    {
        $c = [];
        $err = [];
        $countries = I18n::countries();
        foreach (['load', 'unload'] as $side) {
            $country = strtoupper($get($side . '_country', 2));
            $c[$side . '_country'] = $country;
            if (!isset($countries[$country]) && $country !== 'ZZ') {
                $err[$side . '_country'] = t('err.' . $side . '_country');
            }
            $city = $get($side . '_city', 120);
            $c[$side . '_city'] = $city;
            if (mb_strlen($city) < 2 || mb_strlen($city) > 120) {
                $err[$side . '_city'] = t('err.' . $side . '_city');
            }
        }
        $c['date_flexible'] = $get('date_flexible', 2) !== '' ? 1 : 0;
        $date = $get('load_date', 10);
        $c['load_date'] = $date;
        if ($date === '') {
            if (!$c['date_flexible']) {
                $err['load_date'] = t('err.date_or_flex');
            }
        } else {
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date || $d > new \DateTimeImmutable('+3 years')) {
                $err['load_date'] = t('err.date_invalid');
            } elseif (!$manual && $d < new \DateTimeImmutable('today')) {
                $err['load_date'] = t('err.date_past');
            }
        }
        $c['cargo'] = $get('cargo', 2000);
        if (mb_strlen($c['cargo']) < 3) {
            $err['cargo'] = t('err.cargo');
        } elseif (mb_strlen($c['cargo']) > 2000) {
            $err['cargo'] = t('err.too_long');
        }
        $weight = str_replace([' ', ','], ['', '.'], $get('weight', 14));
        $c['weight'] = $weight;
        $c['weight_unit'] = $get('weight_unit', 2) === 't' ? 't' : 'kg';
        if ($weight !== '' && (!is_numeric($weight) || (float) $weight <= 0 || (float) $weight > 99999999)) {
            $err['weight'] = t('err.weight');
        }
        $pieces = $get('pieces', 7);
        $c['pieces'] = $pieces;
        $c['pieces_unit'] = $get('pieces_unit', 8) === 'parcels' ? 'parcels' : 'pallets';
        if ($pieces !== '' && (!ctype_digit($pieces) || (int) $pieces < 1 || (int) $pieces > 99999)) {
            $err['pieces'] = t('err.pieces');
        }
        $c['dimensions'] = $get('dimensions', 190);
        if (mb_strlen($c['dimensions']) > 190) {
            $err['dimensions'] = t('err.too_long');
        }
        $c['notes'] = $get('notes', 2000);
        if (mb_strlen($c['notes']) > 2000) {
            $err['notes'] = t('err.too_long');
        }
        self::validateContact($c, $err, $get);
        return [$c, $err];
    }

    /** Transformă valorile validate în coloanele tabelei. */
    public static function quoteRow(array $c): array
    {
        return [
            'type' => 'transport',
            'load_country' => $c['load_country'], 'load_city' => $c['load_city'],
            'unload_country' => $c['unload_country'], 'unload_city' => $c['unload_city'],
            'load_date' => $c['load_date'] ?: null, 'date_flexible' => $c['date_flexible'],
            'cargo' => $c['cargo'],
            'weight' => $c['weight'] === '' ? null : round((float) $c['weight'], 2),
            'weight_unit' => $c['weight'] === '' ? null : $c['weight_unit'],
            'pieces' => $c['pieces'] === '' ? null : (int) $c['pieces'],
            'pieces_unit' => $c['pieces'] === '' ? null : $c['pieces_unit'],
            'dimensions' => $c['dimensions'] ?: null, 'notes' => $c['notes'] ?: null,
            'contact_name' => $c['contact_name'], 'company' => $c['company'] ?: null,
            'phone' => $c['phone'] ?: null, 'email' => $c['email'] ?: null,
        ];
    }

    /**
     * Verificările comune înaintea validării: capcană pentru roboți, jeton semnat, trimitere repetată, limită de frecvență.
     * @return array{error:?string,key:?string}
     */
    private static function guard(string $form): array
    {
        if (self::str('website', 200) !== '') {
            return ['error' => t('err.token'), 'key' => null];
        }
        $token = Csrf::readFormToken($form, self::str('_token', 200));
        if ($token === null || time() - $token['ts'] < 2) {
            return ['error' => t('err.token'), 'key' => null];
        }
        // Dublu click sau retrimitere: aceeași cheie duce la aceeași confirmare, fără o a doua înregistrare.
        $existing = Db::one('SELECT reference, type FROM bn_requests WHERE idem_key = ?', [$token['key']]);
        if ($existing) {
            self::toSent($existing['type'] === 'contact' ? 'contact' : 'quote', $existing['reference']);
        }
        return ['error' => null, 'key' => $token['key']];
    }

    private static function rateOk(): bool
    {
        $ip = App::ip();
        return RateLimiter::hit('form-10m|' . $ip, 6, 600) && RateLimiter::hit('form-day|' . $ip, 30, 86400);
    }

    private static function toSent(string $page, string $reference): never
    {
        $lang = I18n::lang();
        App::redirect(url(I18n::path($page, $lang) . '/' . I18n::SENT_SLUG[$lang]) . '?ref=' . rawurlencode($reference) . '&k=' . Csrf::sign('sent|' . $reference), 303);
    }

    private static function persist(array $row, string $key, string $page): never
    {
        try {
            $request = Requests::create($row + ['lang' => I18n::lang(), 'source' => 'web', 'idem_key' => $key]);
        } catch (\PDOException $e) {
            // Două trimiteri simultane cu aceeași cheie: a doua găsește înregistrarea primei.
            $existing = Db::one('SELECT reference FROM bn_requests WHERE idem_key = ?', [$key]);
            if ($existing) {
                self::toSent($page, $existing['reference']);
            }
            throw $e;
        }
        try {
            Mailer::queueFor($request);
        } catch (\Throwable $e) {
            App::log($e);
        }
        self::toSent($page, $request['reference']);
    }

    public static function submitQuote(): void
    {
        $guard = self::guard('quote');
        [$clean, $errors] = self::validateQuote(self::str(...));
        $formError = $guard['error'];
        if (!$formError && !$errors && !self::rateOk()) {
            $formError = t('err.rate');
        }
        if ($formError || $errors) {
            http_response_code(422);
            PublicController::page('quote', ['old' => $clean, 'errors' => $errors, 'formError' => $formError]);
            return;
        }
        try {
            self::persist(self::quoteRow($clean), (string) $guard['key'], 'quote');
        } catch (\Throwable $e) {
            App::log($e);
            http_response_code(500);
            $phone = Settings::phones()[0]['number'] ?? '';
            PublicController::page('quote', ['old' => $clean, 'errors' => [], 'formError' => t('err.save', ['phone' => $phone])]);
        }
    }

    public static function submitContact(): void
    {
        $guard = self::guard('contact');
        $clean = [];
        $errors = [];
        self::validateContact($clean, $errors, self::str(...));
        unset($clean['company']);
        $clean['message'] = self::str('message', 3000);
        if (mb_strlen($clean['message']) < 10) {
            $errors['message'] = t('err.message');
        } elseif (mb_strlen($clean['message']) > 3000) {
            $errors['message'] = t('err.too_long');
        }
        $formError = $guard['error'];
        if (!$formError && !$errors && !self::rateOk()) {
            $formError = t('err.rate');
        }
        if ($formError || $errors) {
            http_response_code(422);
            PublicController::page('contact', ['old' => $clean, 'errors' => $errors, 'formError' => $formError]);
            return;
        }
        try {
            self::persist([
                'type' => 'contact', 'message' => $clean['message'], 'contact_name' => $clean['contact_name'],
                'phone' => $clean['phone'] ?: null, 'email' => $clean['email'] ?: null,
            ], (string) $guard['key'], 'contact');
        } catch (\Throwable $e) {
            App::log($e);
            http_response_code(500);
            $phone = Settings::phones()[0]['number'] ?? '';
            PublicController::page('contact', ['old' => $clean, 'errors' => [], 'formError' => t('err.save', ['phone' => $phone])]);
        }
    }

    /** Confirmarea apare numai pentru o referință semnată de server, adică după o salvare reușită. */
    public static function sent(string $page): void
    {
        $ref = (string) ($_GET['ref'] ?? '');
        $sig = (string) ($_GET['k'] ?? '');
        if (!preg_match('/^BEN-\d{4}-\d{4,}$/', $ref) || !hash_equals(Csrf::sign('sent|' . $ref), $sig)) {
            App::redirect(page_url($page));
        }
        header('Cache-Control: no-store');
        echo \Benuti\View::render('public/sent', ['kind' => $page, 'reference' => $ref], 'public/layout', [
            'page' => $page, 'title' => t('sent.' . $page . '.title'), 'noindex' => true, 'hideBar' => true, 'sentPage' => true,
        ]);
    }
}
