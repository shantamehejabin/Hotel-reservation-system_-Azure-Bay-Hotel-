<?php
namespace App\Models;

use App\Core\Database;

/** Reservation model – the core business entity. */
class Reservation
{
    // ── Price helpers ─────────────────────────────────────────────────────────

    /**
     * Calculate nights between two Y-m-d strings.
     *
     * WHY diff()->days (not a subtraction): PHP's DateInterval->days gives
     * the total calendar days between two dates, handling month-end and DST
     * correctly.  The old code had a critical bug where (int) was applied to
     * the DateInterval object instead of to ->days, always returning 1.
     */
    public static function nights(string $checkIn, string $checkOut): int
    {
        return (new \DateTime($checkIn))->diff(new \DateTime($checkOut))->days;
    }

    /** Total amount: nights × base rate + tax. */
    public static function totalAmount(int $nights, float $basePrice): float
    {
        return round($nights * $basePrice * (1 + TAX_RATE), 2);
    }

    // ── Booking reference ─────────────────────────────────────────────────────

    /**
     * Generate a unique booking reference, retrying up to 5 times.
     *
     * Format: ABR-20261124-0042
     * WHY retry loop: random_int(0,9999) gives only 10 000 slots per day.
     * On a busy day a collision is possible, so we retry rather than
     * crashing with a UNIQUE constraint violation.
     */
    public static function generateRef(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $ref = BOOKING_PREFIX . '-' . date('Ymd') . '-' . str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            if (!Database::fetchOne('SELECT id FROM reservations WHERE booking_ref = ?', [$ref])) {
                return $ref;
            }
        }
        // Fallback: microsecond-based suffix (effectively unique)
        return BOOKING_PREFIX . '-' . date('Ymd') . '-' . substr(str_replace('.', '', (string)microtime(true)), -6);
    }

    // ── Finders ───────────────────────────────────────────────────────────────

    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT res.*,
                    u.full_name AS guest_name, u.email AS guest_email, u.phone AS guest_phone,
                    r.room_number, t.name AS type_name, t.base_price
             FROM reservations res
             JOIN users      u  ON u.id  = res.user_id
             JOIN rooms      r  ON r.id  = res.room_id
             JOIN room_types t  ON t.id  = r.room_type_id
             WHERE res.id = ?',
            [$id]
        );
    }

    public static function findByUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT res.*, r.room_number, t.name AS type_name
             FROM reservations res
             JOIN rooms      r  ON r.id  = res.room_id
             JOIN room_types t  ON t.id  = r.room_type_id
             WHERE res.user_id = ?
             ORDER BY res.id DESC',
            [$userId]
        );
    }

    /** All reservations with paid amount, paginated. */
    public static function findAll(int $limit = 50, int $offset = 0): array
    {
        return Database::fetchAll(
            'SELECT res.*,
                    u.full_name AS guest_name,
                    r.room_number,
                    t.name AS type_name,
                    COALESCE((SELECT SUM(amount) FROM payments WHERE reservation_id = res.id), 0) AS paid
             FROM reservations res
             JOIN users      u  ON u.id  = res.user_id
             JOIN rooms      r  ON r.id  = res.room_id
             JOIN room_types t  ON t.id  = r.room_type_id
             ORDER BY res.check_in DESC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );
    }

    public static function count(): int
    {
        return (int)(Database::fetchOne('SELECT COUNT(*) AS n FROM reservations')['n'] ?? 0);
    }

    // ── Write operations ──────────────────────────────────────────────────────

    /**
     * Create a reservation inside a database transaction with row locking.
     *
     * WHY SELECT … FOR UPDATE:
     *   Two simultaneous requests (e.g. two tabs or two users) could both
     *   pass the availability check and both INSERT a conflicting record.
     *   Locking the room row forces the second transaction to wait until
     *   the first commits, then it re-checks availability and finds the
     *   room is now taken – the double booking is prevented.
     *
     * @throws \RuntimeException if the room is no longer available
     */
    public static function create(array $data): int
    {
        Database::beginTransaction();
        try {
            // Lock this room's row for the duration of the transaction
            Database::query(
                'SELECT id FROM rooms WHERE id = ? FOR UPDATE',
                [$data['room_id']]
            );

            // Re-check with the lock held – this is the authoritative check
            $conflict = Database::fetchOne(
                "SELECT id FROM reservations
                 WHERE room_id = ?
                   AND status IN ('pending','confirmed','checked_in')
                   AND ? < check_out
                   AND ? > check_in",
                [$data['room_id'], $data['check_in'], $data['check_out']]
            );
            if ($conflict) {
                Database::rollBack();
                throw new \RuntimeException('Sorry, that room was just booked by someone else. Please search again.');
            }

            $ref = self::generateRef();
            Database::execute(
                'INSERT INTO reservations
                 (booking_ref, user_id, room_id, check_in, check_out,
                  guests, status, total_amount, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $ref,
                    $data['user_id'],
                    $data['room_id'],
                    $data['check_in'],
                    $data['check_out'],
                    $data['guests'],
                    'confirmed',
                    $data['total_amount'],
                    $data['created_by'],
                ]
            );
            $id = Database::lastId();
            Database::commit();
            return $id;
        } catch (\Throwable $e) {
            if (Database::inTransaction()) Database::rollBack();
            throw $e;
        }
    }

    public static function updateStatus(int $id, string $status): void
    {
        $extra = ($status === 'cancelled') ? ', cancelled_at = NOW()' : '';
        Database::execute(
            "UPDATE reservations SET status = ? $extra WHERE id = ?",
            [$status, $id]
        );
    }

    /** Update dates/room for an existing reservation (staff only). */
    public static function update(int $id, array $data): void
    {
        $allowed = ['room_id', 'check_in', 'check_out', 'guests', 'total_amount', 'status'];
        $set     = [];
        $params  = [];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $data)) {
                $set[]    = "$col = ?";
                $params[] = $data[$col];
            }
        }
        $params[] = $id;
        Database::execute('UPDATE reservations SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
    }

    // ── Reporting ─────────────────────────────────────────────────────────────

    /** Export reservations in a date range (for CSV). */
    public static function exportByDateRange(string $from, string $to): array
    {
        return Database::fetchAll(
            'SELECT res.booking_ref, u.full_name AS guest, r.room_number,
                    res.check_in, res.check_out, res.guests,
                    res.status, res.total_amount,
                    COALESCE((SELECT SUM(amount) FROM payments WHERE reservation_id = res.id), 0) AS paid
             FROM reservations res
             JOIN users u ON u.id = res.user_id
             JOIN rooms r ON r.id = res.room_id
             WHERE res.check_in BETWEEN ? AND ?
             ORDER BY res.check_in',
            [$from, $to]
        );
    }

    /** Monthly revenue for the last N months (for the chart API). */
    public static function monthlyRevenue(int $months = 12): array
    {
        return Database::fetchAll(
            "SELECT DATE_FORMAT(paid_at, '%Y-%m') AS month,
                    COALESCE(SUM(amount), 0)        AS revenue
             FROM payments
             WHERE paid_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
             GROUP BY DATE_FORMAT(paid_at, '%Y-%m')
             ORDER BY month",
            [$months]
        );
    }

    /** Counts grouped by status (for the booking status chart). */
    public static function countByStatus(): array
    {
        return Database::fetchAll(
            'SELECT status, COUNT(*) AS count FROM reservations GROUP BY status'
        );
    }

    /** Dashboard KPIs. */
    public static function dashboardStats(): array
    {
        $totalRooms = (int)(Database::fetchOne(
            "SELECT COUNT(*) AS n FROM rooms WHERE status <> 'inactive'"
        )['n'] ?? 0);

        $occupied = (int)(Database::fetchOne(
            "SELECT COUNT(*) AS n FROM reservations WHERE status = 'checked_in'"
        )['n'] ?? 0);

        $arrivalsToday = (int)(Database::fetchOne(
            "SELECT COUNT(*) AS n FROM reservations
             WHERE check_in = CURDATE() AND status = 'confirmed'"
        )['n'] ?? 0);

        $departuresToday = (int)(Database::fetchOne(
            "SELECT COUNT(*) AS n FROM reservations
             WHERE check_out = CURDATE() AND status = 'checked_in'"
        )['n'] ?? 0);

        $monthRevenue = (float)(Database::fetchOne(
            'SELECT COALESCE(SUM(amount), 0) AS rev FROM payments
             WHERE YEAR(paid_at) = YEAR(CURDATE()) AND MONTH(paid_at) = MONTH(CURDATE())'
        )['rev'] ?? 0);

        $pending = (int)(Database::fetchOne(
            "SELECT COUNT(*) AS n FROM reservations WHERE status = 'confirmed'"
        )['n'] ?? 0);

        return compact(
            'totalRooms', 'occupied', 'arrivalsToday',
            'departuresToday', 'monthRevenue', 'pending'
        );
    }
}
