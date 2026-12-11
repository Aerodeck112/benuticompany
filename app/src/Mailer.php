<?php
declare(strict_types=1);

namespace Benuti;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Trimiterea e-mailurilor. O eroare SMTP nu oprește niciodată salvarea unei cereri:
 * starea fiecărui mesaj este păstrată în bn_emails și poate fi retrimisă din panou.
 */
final class Mailer
{
    public static function configured(): bool
    {
        return Settings::get('mail.transport') === 'mail' || trim((string) Settings::get('mail.host')) !== '';
    }

    /** @return array{0:bool,1:string} succes și mesajul de eroare (fără date de autentificare) */
    public static function send(string $to, string $subject, string $html, string $text, ?string $replyTo = null, ?string $replyName = null): array
    {
        if (!self::configured()) {
            return [false, 'SMTP nu este configurat.'];
        }
        $password = Crypto::decrypt((string) Settings::get('mail.password'));
        try {
            $m = new PHPMailer(true);
            $m->CharSet = 'UTF-8';
            $m->Encoding = 'base64';
            $m->XMailer = ' ';
            if (Settings::get('mail.transport') === 'mail') {
                $m->isMail();
            } else {
                $m->isSMTP();
                $m->Host = trim((string) Settings::get('mail.host'));
                $m->Port = (int) Settings::get('mail.port', '465');
                $enc = (string) Settings::get('mail.encryption', 'ssl');
                $m->SMTPSecure = $enc === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($enc === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
                $m->SMTPAutoTLS = $enc !== 'none';
                $m->SMTPAuth = trim((string) Settings::get('mail.username')) !== '';
                $m->Username = trim((string) Settings::get('mail.username'));
                $m->Password = $password;
                $m->Timeout = 10;
                $m->SMTPDebug = 0;
            }
            $m->setFrom((string) Settings::get('mail.from_email'), (string) Settings::get('mail.from_name'));
            $m->addAddress($to);
            if ($replyTo) {
                $m->addReplyTo($replyTo, (string) $replyName);
            }
            $m->Subject = $subject;
            $m->isHTML(true);
            $m->Body = $html;
            $m->AltBody = $text;
            $m->send();
            return [true, ''];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if ($password !== '') {
                $msg = str_replace([$password, base64_encode($password)], '***', $msg);
            }
            return [false, mb_substr(trim(strip_tags($msg)), 0, 250)];
        }
    }

    /** Creează mesajele pentru o solicitare nouă (notificare internă + confirmare) și încearcă trimiterea. */
    public static function queueFor(array $request): void
    {
        $now = date('Y-m-d H:i:s');
        $ids = [];
        $ids[] = Db::insert('bn_emails', [
            'request_id' => $request['id'], 'kind' => 'notify', 'recipient' => (string) Settings::get('mail.notify_to'),
            'lang' => 'ro', 'status' => 'pending', 'created_at' => $now,
        ]);
        if (!empty($request['email'])) {
            $ids[] = Db::insert('bn_emails', [
                'request_id' => $request['id'], 'kind' => 'confirm', 'recipient' => $request['email'],
                'lang' => $request['lang'], 'status' => 'pending', 'created_at' => $now,
            ]);
        }
        foreach ($ids as $id) {
            try {
                self::deliver($id);
            } catch (\Throwable $e) {
                App::log($e);
            }
        }
    }

    /** Trimite (sau retrimite) un mesaj din bn_emails și îi actualizează starea. */
    public static function deliver(int $emailId): bool
    {
        $mail = Db::one('SELECT * FROM bn_emails WHERE id = ?', [$emailId]);
        $r = $mail ? Requests::find((int) $mail['request_id']) : null;
        if (!$mail || !$r) {
            return false;
        }
        $lang = $mail['kind'] === 'notify' ? 'ro' : $mail['lang'];
        $data = ['r' => $r, 'lang' => $lang, 'kind' => $mail['kind']];
        if ($mail['kind'] === 'notify') {
            $subject = '[' . $r['reference'] . '] ' . Requests::TYPES[$r['type']] . ($r['type'] === 'transport' ? ': ' . Requests::route($r, 'ro', true) : ' de la ' . $r['contact_name']);
        } else {
            $subject = I18n::t($r['type'] === 'transport' ? 'mail.confirm_quote.subject' : 'mail.confirm_contact.subject', ['ref' => $r['reference']], $lang);
        }
        $html = View::render('emails/' . $mail['kind'], $data, 'emails/layout', ['subject' => $subject]);
        $text = View::partial('emails/' . $mail['kind'] . '.text', $data);
        [$ok, $error] = self::send(
            $mail['recipient'], $subject, $html, $text,
            $mail['kind'] === 'notify' ? ($r['email'] ?: null) : (string) Settings::get('company.email'),
            $mail['kind'] === 'notify' ? $r['contact_name'] : (string) Settings::get('company.brand')
        );
        Db::update('bn_emails', [
            'status' => $ok ? 'sent' : 'failed',
            'error' => $ok ? null : $error,
            'attempts' => (int) $mail['attempts'] + 1,
            'sent_at' => $ok ? date('Y-m-d H:i:s') : null,
        ], 'id = ?', [$emailId]);
        return $ok;
    }
}
