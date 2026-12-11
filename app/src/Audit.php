<?php
declare(strict_types=1);

namespace Benuti;

/** Jurnal de autentificări și modificări importante. Nu primește parole și nici conținutul documentelor. */
final class Audit
{
    public static function log(string $action, string $entity = '', int|string|null $entityId = null, string $details = '', ?array $user = null): void
    {
        $user ??= Auth::user();
        try {
            Db::insert('bn_audit', [
                'user_id' => $user['id'] ?? null,
                'user_label' => mb_substr((string) ($user['name'] ?? ($user['email'] ?? '')), 0, 120),
                'action' => $action,
                'entity' => $entity,
                'entity_id' => $entityId === null ? null : (string) $entityId,
                'details' => mb_substr($details, 0, 500),
                'ip' => App::ip(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            App::log($e);
        }
    }
}
