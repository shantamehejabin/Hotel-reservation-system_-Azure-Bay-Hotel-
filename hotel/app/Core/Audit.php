<?php
namespace App\Core;

/**
 * Audit – logs sensitive actions to the audit_logs table.
 *
 * WHY audit logs: They provide accountability.  If a reservation is
 * mysteriously cancelled, the audit log shows who cancelled it, from
 * which IP address, and at what time.  We log every login, booking,
 * cancellation, check-in, check-out, payment, and admin change.
 *
 * Usage:
 *   Audit::log('login', 'user', $userId, 'email: ' . $email);
 *   Audit::log('booking', 'reservation', $reservationId);
 */
class Audit
{
    public static function log(
        string  $action,
        string  $entity,
        ?int    $entityId = null,
        ?string $details  = null
    ): void {
        // Prefer the real IP; fall back to X-Forwarded-For behind a local proxy
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        }

        // We use a silent try/catch so that an audit failure never
        // crashes the main operation (e.g. a booking should still succeed
        // even if the audit_logs table is momentarily locked).
        try {
            Database::execute(
                'INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [Auth::id(), $action, $entity, $entityId, $details, $ip]
            );
        } catch (\Throwable) {
            // Audit errors are non-fatal – log to PHP error log but continue
            error_log("Audit log failed: $action $entity $entityId");
        }
    }
}
