<?php
declare(strict_types=1);

namespace Benuti\Controllers\Admin;

use Benuti\Audit;
use Benuti\Auth;
use Benuti\Certs;
use Benuti\Controllers\FormController;
use Benuti\Db;
use Benuti\HttpError;
use Benuti\I18n;
use Benuti\Mailer;
use Benuti\Requests;
use Benuti\Settings;

/** Dashboard și CRM: accesibile Administratorului și Dispecerului. */
final class Crm extends Base
{
    private const PER_PAGE = 25;
    private const FILTERS = ['q', 'status', 'type', 'load_country', 'unload_country', 'assigned', 'from', 'to', 'due'];

    private static function users(): array
    {
        return Db::all('SELECT id, name, active FROM bn_users ORDER BY active DESC, name');
    }

    private static function load(int $id): array
    {
        return Requests::find($id) ?? throw new HttpError(404);
    }

    public static function dashboard(): void
    {
        $counts = ['new' => 0, 'review' => 0, 'offered' => 0];
        foreach (Db::all("SELECT status, COUNT(*) AS n FROM bn_requests WHERE status IN ('new','review','offered') GROUP BY status") as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }
        $due = Requests::count(['due' => 1]);
        $notices = [];
        $failed = (int) Db::val("SELECT COUNT(DISTINCT request_id) FROM bn_emails WHERE status = 'failed'");
        if ($failed) {
            $notices[] = ['text' => $failed . ' solicitări au e-mailuri netrimise. Deschideți solicitarea și folosiți „Retrimite”.', 'href' => null];
        }
        if (Auth::isAdmin()) {
            if (!Mailer::configured()) {
                $notices[] = ['text' => 'E-mailul (SMTP) nu este configurat: notificările și confirmările nu pleacă. Cererile sunt salvate oricum.', 'href' => 'admin/settings/mail'];
            }
            $expired = (int) Db::val('SELECT COUNT(*) FROM bn_certifications WHERE expires_at IS NOT NULL AND expires_at < CURDATE()');
            $soon = (int) Db::val('SELECT COUNT(*) FROM bn_certifications WHERE expires_at IS NOT NULL AND expires_at >= CURDATE() AND expires_at <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)');
            if ($expired) {
                $notices[] = ['text' => $expired . ' document(e) au expirat și au fost retrase automat de pe site.', 'href' => 'admin/certs'];
            }
            if ($soon) {
                $notices[] = ['text' => $soon . ' document(e) expiră în următoarele 30 de zile.', 'href' => 'admin/certs'];
            }
            if (trim((string) Settings::get('company.cui')) === '') {
                $notices[] = ['text' => 'Datele de identificare ale firmei (CUI, Registrul Comerțului, sediu) nu sunt completate.', 'href' => 'admin/settings'];
            }
        }
        self::view('dashboard', [
            'counts' => $counts, 'due' => $due, 'notices' => $notices,
            'latest' => Requests::search([], 8),
            'dueList' => Requests::search(['due' => 1], 5),
            'total' => (int) Db::val('SELECT COUNT(*) FROM bn_requests'),
        ], 'Panou', 'dashboard');
    }

    private static function filters(): array
    {
        $f = [];
        foreach (self::FILTERS as $k) {
            $v = $_GET[$k] ?? '';
            $f[$k] = is_string($v) ? trim($v) : '';
        }
        return $f;
    }

    public static function index(): void
    {
        $f = self::filters();
        $total = Requests::count($f);
        $page = max(1, (int) ($_GET['p'] ?? 1));
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        self::view('requests', [
            'f' => $f, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'rows' => Requests::search($f, self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'users' => self::users(), 'countries' => I18n::countries('ro'),
            'canExport' => self::canExport(),
            'query' => http_build_query(array_filter($f, static fn ($v) => $v !== '')),
        ], 'Solicitări', 'requests');
    }

    private static function canExport(): bool
    {
        return Auth::isAdmin() || Settings::get('crm.dispatcher_export') === '1';
    }

    /** Protecție împotriva formulelor: celulele care încep cu = + - @ sau tab primesc un apostrof. */
    public static function csvCell(mixed $v): string
    {
        $s = (string) ($v ?? '');
        if ($s !== '' && (in_array($s[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true) || preg_match('/^\s+[=+\-@]/', $s))) {
            $s = "'" . $s;
        }
        return $s;
    }

    public static function export(): void
    {
        if (!self::canExport()) {
            Audit::log('acces_refuzat', 'export', null, 'Export CSV');
            throw new HttpError(403);
        }
        $f = self::filters();
        $rows = Requests::search($f, 5000);
        Audit::log('export_csv', 'requests', null, count($rows) . ' rânduri; filtre: ' . json_encode(array_filter($f), JSON_UNESCAPED_UNICODE));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="solicitari-benuti-' . date('Ymd-Hi') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        $head = ['Referință', 'Tip', 'Stare', 'Primită la', 'Sursă', 'Limbă', 'Țară încărcare', 'Localitate încărcare', 'Țară descărcare', 'Localitate descărcare', 'Data încărcării', 'Dată flexibilă', 'Marfă', 'Greutate', 'Unitate', 'Paleți/colete', 'Tip ambalaj', 'Dimensiuni', 'Observații', 'Mesaj', 'Persoană de contact', 'Companie', 'Telefon', 'E-mail', 'Responsabil', 'Revenire la'];
        fputcsv($out, $head, ';', '"', '');
        foreach ($rows as $r) {
            fputcsv($out, array_map(self::csvCell(...), [
                $r['reference'], Requests::TYPES[$r['type']] ?? $r['type'], Requests::STATUSES[$r['status']] ?? $r['status'], $r['created_at'],
                Requests::SOURCES[$r['source']] ?? $r['source'], $r['lang'],
                I18n::country($r['load_country'], 'ro'), $r['load_city'], I18n::country($r['unload_country'], 'ro'), $r['unload_city'],
                $r['load_date'], $r['date_flexible'] ? 'da' : 'nu', $r['cargo'], $r['weight'], $r['weight_unit'], $r['pieces'],
                ['pallets' => 'paleți', 'parcels' => 'colete'][$r['pieces_unit']] ?? '', $r['dimensions'], $r['notes'], $r['message'],
                $r['contact_name'], $r['company'], $r['phone'], $r['email'], $r['assignee'], $r['follow_up_at'],
            ]), ';', '"', '');
        }
        fclose($out);
    }

    public static function show(int $id): void
    {
        $r = self::load($id);
        self::view('request', [
            'r' => $r,
            'events' => Db::all('SELECT * FROM bn_request_events WHERE request_id = ? ORDER BY created_at DESC, id DESC', [$id]),
            'emails' => Db::all('SELECT * FROM bn_emails WHERE request_id = ? ORDER BY id', [$id]),
            'users' => self::users(),
            'transitions' => Requests::transitions($r),
        ], $r['reference'], 'requests');
    }

    public static function status(int $id): void
    {
        $r = self::load($id);
        $to = self::post('to', 12);
        $allowed = Requests::transitions($r);
        if (!isset($allowed[$to])) {
            self::go("admin/requests/$id", null, 'Schimbarea de stare nu este permisă din starea curentă.');
        }
        $closing = in_array($to, ['won', 'lost', 'closed'], true);
        Db::update('bn_requests', [
            'status' => $to, 'updated_at' => date('Y-m-d H:i:s'), 'closed_at' => $closing ? date('Y-m-d H:i:s') : null,
            'assigned_to' => $r['assigned_to'] ?: ($to === 'review' ? Auth::id() : null),
            'follow_up_at' => $closing ? null : $r['follow_up_at'],
        ], 'id = ?', [$id]);
        $reason = self::post('reason', 500);
        $reopened = in_array($r['status'], ['won', 'lost', 'closed'], true);
        Requests::event($id, 'status', ($reopened ? 'Redeschisă: ' : 'Stare: ') . Requests::STATUSES[$r['status']] . ' → ' . Requests::STATUSES[$to] . ($reason !== '' ? '. ' . $reason : ''));
        if (!$r['assigned_to'] && $to === 'review') {
            Requests::event($id, 'assign', 'Responsabil: ' . Auth::user()['name'] . ' (preluare).');
        }
        self::go("admin/requests/$id", 'Stare actualizată: ' . Requests::STATUSES[$to] . '.');
    }

    public static function manage(int $id): void
    {
        $r = self::load($id);
        $assigned = self::post('assigned_to', 10);
        $assignedId = ctype_digit($assigned) ? (int) $assigned : null;
        $name = 'nimeni';
        if ($assignedId !== null) {
            $u = Db::one('SELECT id, name FROM bn_users WHERE id = ? AND active = 1', [$assignedId]);
            if (!$u && $assignedId !== (int) $r['assigned_to']) {
                self::go("admin/requests/$id", null, 'Utilizatorul ales nu există sau este dezactivat.');
            }
            $name = $u['name'] ?? (string) $r['assignee'];
        }
        $follow = self::dateOrNull(self::post('follow_up_at', 10));
        Db::update('bn_requests', ['assigned_to' => $assignedId, 'follow_up_at' => $follow, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
        if ($assignedId !== ($r['assigned_to'] === null ? null : (int) $r['assigned_to'])) {
            Requests::event($id, 'assign', 'Responsabil: ' . $name . '.');
        }
        if ($follow !== $r['follow_up_at']) {
            Requests::event($id, 'followup', $follow ? 'Revenire programată pentru ' . fmt_date($follow) . '.' : 'Data de revenire a fost ștearsă.');
        }
        self::go("admin/requests/$id", 'Modificările au fost salvate.');
    }

    public static function note(int $id): void
    {
        self::load($id);
        $body = self::post('body', 4000);
        if (mb_strlen($body) < 2) {
            self::go("admin/requests/$id", null, 'Scrieți notița înainte de a o salva.');
        }
        Requests::event($id, 'note', $body);
        Db::update('bn_requests', ['updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
        self::go("admin/requests/$id#istoric", 'Notița a fost salvată.');
    }

    public static function resend(int $id, int $emailId): void
    {
        $mail = Db::one('SELECT * FROM bn_emails WHERE id = ? AND request_id = ?', [$emailId, $id]) ?? throw new HttpError(404);
        $ok = Mailer::deliver($emailId);
        $label = $mail['kind'] === 'notify' ? 'Notificarea internă' : 'Confirmarea către solicitant';
        Requests::event($id, 'email', $label . ($ok ? ' a fost retrimisă.' : ' nu a putut fi retrimisă.'));
        $error = $ok ? null : (string) Db::val('SELECT error FROM bn_emails WHERE id = ?', [$emailId]);
        self::go("admin/requests/$id#emailuri", $ok ? $label . ' a fost trimisă.' : null, $ok ? null : 'Trimiterea a eșuat: ' . $error);
    }

    public static function delete(int $id): void
    {
        $r = self::load($id);
        if (self::post('confirm', 30) !== $r['reference']) {
            self::go("admin/requests/$id", null, 'Pentru ștergere, scrieți referința exact așa cum apare.');
        }
        Db::run('DELETE FROM bn_request_events WHERE request_id = ?', [$id]);
        Db::run('DELETE FROM bn_emails WHERE request_id = ?', [$id]);
        Db::run('DELETE FROM bn_requests WHERE id = ?', [$id]);
        Audit::log('solicitare_stearsa', 'request', $id, $r['reference']);
        self::go('admin/requests', 'Solicitarea ' . $r['reference'] . ' a fost ștearsă definitiv.');
    }

    public static function createForm(array $old = [], array $errors = []): void
    {
        self::view('request-form', ['r' => null, 'old' => $old + ['type' => 'transport', 'source' => 'phone', 'lang' => 'ro'], 'errors' => $errors, 'countries' => I18n::countries('ro')], 'Solicitare nouă', 'new');
    }

    /** Validarea formularului din panou; folosește aceleași reguli ca formularul public, cu mesaje în română. */
    private static function validated(): array
    {
        I18n::boot('ro');
        $type = self::post('type', 12) === 'contact' ? 'contact' : 'transport';
        $get = static fn (string $k, int $max) => self::post($k, $max + 1);
        if ($type === 'transport') {
            [$clean, $errors] = FormController::validateQuote($get, true);
            $row = FormController::quoteRow($clean);
        } else {
            $clean = [];
            $errors = [];
            FormController::validateContact($clean, $errors, $get);
            $clean['message'] = self::post('message', 3000);
            if (mb_strlen($clean['message']) < 3) {
                $errors['message'] = 'Scrieți pe scurt despre ce este vorba.';
            }
            $row = ['type' => 'contact', 'message' => $clean['message'], 'contact_name' => $clean['contact_name'], 'company' => $clean['company'] ?: null, 'phone' => $clean['phone'] ?: null, 'email' => $clean['email'] ?: null];
        }
        $row['source'] = isset(Requests::SOURCES[self::post('source', 12)]) ? self::post('source', 12) : 'phone';
        $row['lang'] = isset(I18n::LANGS[self::post('lang', 2)]) ? self::post('lang', 2) : 'ro';
        return [$row, $errors, $clean + ['type' => $type, 'source' => $row['source'], 'lang' => $row['lang']]];
    }

    public static function create(): void
    {
        [$row, $errors, $old] = self::validated();
        if ($errors) {
            http_response_code(422);
            self::createForm($old, $errors);
            return;
        }
        $row['assigned_to'] = Auth::id();
        $r = Requests::create($row, Auth::user());
        $note = self::post('first_note', 2000);
        if ($note !== '') {
            Requests::event((int) $r['id'], 'note', $note);
        }
        self::go('admin/requests/' . $r['id'], 'Solicitarea ' . $r['reference'] . ' a fost înregistrată.');
    }

    public static function editForm(int $id, ?array $old = null, array $errors = []): void
    {
        $r = self::load($id);
        self::view('request-form', ['r' => $r, 'old' => $old ?? $r, 'errors' => $errors, 'countries' => I18n::countries('ro')], 'Editare ' . $r['reference'], 'requests');
    }

    public static function edit(int $id): void
    {
        $r = self::load($id);
        $_POST['type'] = $r['type'];
        [$row, $errors, $old] = self::validated();
        if ($errors) {
            http_response_code(422);
            self::editForm($id, $old, $errors);
            return;
        }
        unset($row['type']);
        $row['phone_digits'] = Requests::digits($row['phone'] ?? '');
        $row['updated_at'] = date('Y-m-d H:i:s');
        $changed = array_keys(array_filter($row, static fn ($v, $k) => !in_array($k, ['updated_at', 'phone_digits'], true) && (is_numeric($v) && is_numeric($r[$k] ?? null) ? (float) $v !== (float) $r[$k] : (string) ($v ?? '') !== (string) ($r[$k] ?? '')), ARRAY_FILTER_USE_BOTH));
        Db::update('bn_requests', $row, 'id = ?', [$id]);
        if ($changed) {
            Requests::event($id, 'edit', 'Date modificate: ' . implode(', ', $changed) . '.');
        }
        self::go("admin/requests/$id", 'Datele solicitării au fost salvate.');
    }
}
