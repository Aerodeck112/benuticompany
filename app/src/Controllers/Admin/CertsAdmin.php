<?php
declare(strict_types=1);

namespace Benuti\Controllers\Admin;

use Benuti\Audit;
use Benuti\Certs;
use Benuti\Db;
use Benuti\HttpError;

/** Certificări și documente. Numai Administrator. */
final class CertsAdmin extends Base
{
    private static function load(int $id): array
    {
        return Db::one('SELECT * FROM bn_certifications WHERE id = ?', [$id]) ?? throw new HttpError(404);
    }

    public static function index(): void
    {
        self::view('certs', ['rows' => Db::all('SELECT * FROM bn_certifications ORDER BY (expires_at IS NOT NULL AND expires_at < CURDATE()) DESC, expires_at IS NULL, expires_at, id DESC')], 'Certificări și documente', 'certs');
    }

    public static function form(?int $id = null, ?array $old = null, ?string $error = null): void
    {
        $c = $id ? self::load($id) : null;
        self::view('cert-form', ['c' => $c, 'old' => $old ?? $c ?? [], 'error' => $error], $c ? 'Document: ' . $c['name'] : 'Document nou', 'certs');
    }

    public static function save(?int $id = null): void
    {
        $c = $id ? self::load($id) : null;
        $data = [
            'name' => self::post('name', 190), 'name_it' => self::post('name_it', 190) ?: null, 'name_en' => self::post('name_en', 190) ?: null,
            'issuer' => self::post('issuer', 190) ?: null, 'number' => self::post('number', 80) ?: null,
            'issued_at' => self::dateOrNull(self::post('issued_at', 10)), 'expires_at' => self::dateOrNull(self::post('expires_at', 10)),
        ];
        $fail = function (string $msg) use ($id, $data): never {
            http_response_code(422);
            self::form($id, $data, $msg);
            exit;
        };
        if (mb_strlen($data['name']) < 3) {
            $fail('Completați denumirea documentului.');
        }
        if (self::post('issued_at', 10) !== '' && !$data['issued_at'] || self::post('expires_at', 10) !== '' && !$data['expires_at']) {
            $fail('Datele trebuie alese din calendar.');
        }
        if ($data['issued_at'] && $data['expires_at'] && $data['expires_at'] < $data['issued_at']) {
            $fail('Data expirării nu poate fi înaintea datei de emitere.');
        }
        foreach (['private', 'public'] as $slot) {
            $up = $_FILES[$slot . '_file'] ?? null;
            if ($up && ($up['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $stored = Certs::store($up);
                if (is_string($stored)) {
                    $fail($stored);
                }
                Certs::remove($c[$slot . '_file'] ?? null);
                $data[$slot . '_file'] = $stored['file'];
                $data[$slot . '_name'] = $stored['name'];
                $data[$slot . '_mime'] = $stored['mime'];
            } elseif ($c && isset($_POST['remove_' . $slot])) {
                Certs::remove($c[$slot . '_file']);
                $data[$slot . '_file'] = $data[$slot . '_name'] = $data[$slot . '_mime'] = null;
            }
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        if ($c) {
            Db::update('bn_certifications', $data, 'id = ?', [$id]);
            Audit::log('document_modificat', 'cert', $id, $data['name']);
        } else {
            // Un document nou este întotdeauna privat; publicarea se face separat, explicit.
            $id = Db::insert('bn_certifications', $data + ['published' => 0, 'created_at' => $data['updated_at']]);
            Audit::log('document_adaugat', 'cert', $id, $data['name']);
        }
        self::go("admin/certs/$id", 'Documentul a fost salvat.' . (!$c ? ' Este privat până îl publicați.' : ''));
    }

    public static function publish(int $id): void
    {
        $c = self::load($id);
        $publish = self::post('publish', 1) === '1';
        if ($publish && Certs::expired($c)) {
            self::go("admin/certs/$id", null, 'Documentul este expirat și nu poate fi publicat. Actualizați data de expirare sau încărcați documentul nou.');
        }
        Db::update('bn_certifications', ['published' => $publish ? 1 : 0, 'published_at' => $publish ? date('Y-m-d H:i:s') : null, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
        Audit::log($publish ? 'document_publicat' : 'document_retras', 'cert', $id, $c['name']);
        self::go("admin/certs/$id", $publish ? 'Documentul este acum public pe site.' : 'Documentul a fost retras de pe site.');
    }

    public static function delete(int $id): void
    {
        $c = self::load($id);
        Certs::remove($c['private_file']);
        Certs::remove($c['public_file']);
        Db::run('DELETE FROM bn_certifications WHERE id = ?', [$id]);
        Audit::log('document_sters', 'cert', $id, $c['name']);
        self::go('admin/certs', 'Documentul a fost șters.');
    }

    public static function file(int $id, string $slot): void
    {
        $c = self::load($id);
        if (empty($c[$slot . '_file'])) {
            throw new HttpError(404);
        }
        Certs::stream($c[$slot . '_file'], (string) $c[$slot . '_name'], (string) $c[$slot . '_mime']);
    }
}
