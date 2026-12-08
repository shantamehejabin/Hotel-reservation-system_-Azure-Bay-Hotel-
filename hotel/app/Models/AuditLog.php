<?php
namespace App\Models;

use App\Core\Database;

/** AuditLog model – querying the audit_logs table for the admin viewer. */
class AuditLog
{
    /** Return a paginated, optionally filtered list of audit log entries. */
    public static function findAll(
        int   $limit   = 50,
        int   $offset  = 0,
        array $filters = []
    ): array {
        $where  = [];
        $params = [];

        if (!empty($filters['action'])) {
            $where[]  = 'al.action = ?';
            $params[] = $filters['action'];
        }
        if (!empty($filters['user_id'])) {
            $where[]  = 'al.user_id = ?';
            $params[] = (int)$filters['user_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[]  = 'DATE(al.created_at) >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[]  = 'DATE(al.created_at) <= ?';
            $params[] = $filters['date_to'];
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $params[] = $limit;
        $params[] = $offset;

        return Database::fetchAll(
            "SELECT al.id, al.user_id, al.action,
                    al.entity AS entity_type, al.entity_id,
                    al.details, al.ip_address, al.created_at,
                    u.full_name AS user_name
             FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             $whereClause
             ORDER BY al.id DESC
             LIMIT ? OFFSET ?",
            $params
        );
    }

    public static function count(array $filters = []): int
    {
        $where  = [];
        $params = [];
        if (!empty($filters['action'])) { $where[] = 'action = ?'; $params[] = $filters['action']; }
        if (!empty($filters['user_id'])) { $where[] = 'user_id = ?'; $params[] = (int)$filters['user_id']; }
        $sql = 'SELECT COUNT(*) AS n FROM audit_logs' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
        return (int)(Database::fetchOne($sql, $params)['n'] ?? 0);
    }

    /** All distinct action values (for filter dropdown). */
    public static function distinctActions(): array
    {
        return Database::fetchAll('SELECT DISTINCT action FROM audit_logs ORDER BY action');
    }
}
