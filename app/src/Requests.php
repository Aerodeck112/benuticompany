<?php
declare(strict_types=1);

namespace Benuti;

/** Solicitările din CRM: cereri de transport și mesaje de contact. */
final class Requests
{
    public const TYPES = ['transport' => 'Cerere de transport', 'contact' => 'Mesaj de contact'];
    public const STATUSES = ['new' => 'Nouă', 'review' => 'În analiză', 'offered' => 'Ofertă trimisă', 'won' => 'Câștigată', 'lost' => 'Pierdută', 'closed' => 'Închisă'];
    public const SOURCES = ['web' => 'Formular site', 'phone' => 'Telefon', 'email' => 'E-mail', 'other' => 'Altă sursă'];
    public const OPEN = ['new', 'review', 'offered'];

    /** Tranzițiile permise: starea curentă => [stare nouă => eticheta acțiunii]. */
    public static function transitions(array $r): array
    {
        $contact = $r['type'] === 'contact';
        return match ($r['status']) {
            'new' => $contact ? ['review' => 'Preia mesajul', 'closed' => 'Închide'] : ['review' => 'Preia în analiză'],
            'review' => $contact ? ['closed' => 'Închide'] : ['offered' => 'Marchează „Ofertă trimisă”', 'lost' => 'Pierdută'],
            'offered' => ['won' => 'Câștigată', 'lost' => 'Pierdută', 'review' => 'Înapoi în analiză'],
            'won', 'lost', 'closed' => ['review' => 'Redeschide'],
            default => [],
        };
    }

    /** Referință publică BEN-AN-NUMĂR, numerotată atomic pe an. */
    public static function nextReference(): string
    {
        $year = date('Y');
        Db::run('INSERT INTO bn_counters (name, value) VALUES (?, LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE value = LAST_INSERT_ID(value + 1)', ['ref-' . $year]);
        $n = (int) Db::pdo()->lastInsertId();
        return sprintf('BEN-%s-%04d', $year, $n);
    }

    /** Salvează o solicitare și primul eveniment din istoric, într-o singură tranzacție. */
    public static function create(array $data, ?array $actor = null): array
    {
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $now = date('Y-m-d H:i:s');
            $row = $data + [
                'type' => 'transport', 'status' => 'new', 'lang' => 'ro', 'source' => 'web',
                'created_at' => $now, 'updated_at' => $now, 'created_by' => $actor['id'] ?? null,
            ];
            $row['reference'] = self::nextReference();
            $row['phone_digits'] = self::digits($row['phone'] ?? '');
            $id = Db::insert('bn_requests', $row);
            self::event($id, 'created', 'Solicitare înregistrată: ' . self::SOURCES[$row['source']] . '.', $actor);
            $pdo->commit();
            return self::find($id);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function digits(?string $phone): ?string
    {
        $d = preg_replace('/\D/', '', (string) $phone) ?? '';
        return $d === '' ? null : substr($d, -15);
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT r.*, u.name AS assignee FROM bn_requests r LEFT JOIN bn_users u ON u.id = r.assigned_to WHERE r.id = ?', [$id]);
    }

    public static function event(int $requestId, string $kind, string $body, ?array $actor = null, bool $system = false): void
    {
        $actor ??= $system ? null : Auth::user();
        Db::insert('bn_request_events', [
            'request_id' => $requestId,
            'user_id' => $actor['id'] ?? null,
            'user_label' => $actor['name'] ?? null,
            'kind' => $kind,
            'body' => $body,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function route(array $r, ?string $lang = 'ro', bool $short = false): string
    {
        if ($r['type'] === 'contact') {
            return '';
        }
        $part = static fn ($c, $city) => trim(($short ? (string) $c : I18n::country($c, $lang)) . ($city ? ($short ? ' ' : ', ') . $city : ''));
        return $part($r['load_country'], $r['load_city']) . ' → ' . $part($r['unload_country'], $r['unload_city']);
    }

    /** @return array{0:string,1:array} clauza WHERE și parametrii, din filtrele listei */
    public static function where(array $f): array
    {
        $w = ['1=1'];
        $p = [];
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';
            $cond = 'r.reference LIKE ? OR r.company LIKE ? OR r.contact_name LIKE ? OR r.email LIKE ? OR r.phone LIKE ?';
            array_push($p, $like, $like, $like, $like, $like);
            $digits = preg_replace('/\D/', '', $q) ?? '';
            if (strlen($digits) >= 4) {
                $cond .= ' OR r.phone_digits LIKE ?';
                $p[] = '%' . ltrim($digits, '0') . '%';
            }
            $w[] = '(' . $cond . ')';
        }
        foreach (['status' => self::STATUSES, 'type' => self::TYPES] as $key => $allowed) {
            if (isset($allowed[$f[$key] ?? ''])) {
                $w[] = "r.$key = ?";
                $p[] = $f[$key];
            }
        }
        if (($f['status'] ?? '') === 'open') {
            $w[] = "r.status IN ('new','review','offered')";
        }
        foreach (['load_country', 'unload_country'] as $key) {
            if (preg_match('/^[A-Z]{2}$/', (string) ($f[$key] ?? ''))) {
                $w[] = "r.$key = ?";
                $p[] = $f[$key];
            }
        }
        $assigned = (string) ($f['assigned'] ?? '');
        if ($assigned === 'none') {
            $w[] = 'r.assigned_to IS NULL';
        } elseif (ctype_digit($assigned)) {
            $w[] = 'r.assigned_to = ?';
            $p[] = (int) $assigned;
        }
        foreach (['from' => '>=', 'to' => '<='] as $key => $op) {
            $d = (string) ($f[$key] ?? '');
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                $w[] = "r.created_at $op ?";
                $p[] = $d . ($key === 'from' ? ' 00:00:00' : ' 23:59:59');
            }
        }
        if (!empty($f['due'])) {
            $w[] = "r.follow_up_at IS NOT NULL AND r.follow_up_at <= CURDATE() AND r.status IN ('new','review','offered')";
        }
        return [implode(' AND ', $w), $p];
    }

    public static function search(array $filters, int $limit, int $offset = 0): array
    {
        [$where, $params] = self::where($filters);
        return Db::all(
            "SELECT r.*, u.name AS assignee FROM bn_requests r LEFT JOIN bn_users u ON u.id = r.assigned_to
             WHERE $where ORDER BY r.created_at DESC, r.id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        );
    }

    public static function count(array $filters): int
    {
        [$where, $params] = self::where($filters);
        return (int) Db::val("SELECT COUNT(*) FROM bn_requests r WHERE $where", $params);
    }
}
