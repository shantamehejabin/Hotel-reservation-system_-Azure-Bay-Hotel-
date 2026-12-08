<?php
namespace App\Models;

use App\Core\Database;

/** Payment model – simulated payment recording. */
class Payment
{
    /** Sum of all recorded payments for a reservation. */
    public static function totalPaid(int $reservationId): float
    {
        $row = Database::fetchOne(
            'SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE reservation_id = ?',
            [$reservationId]
        );
        return (float)($row['total'] ?? 0);
    }

    public static function findByReservation(int $reservationId): array
    {
        return Database::fetchAll(
            'SELECT p.*, u.full_name AS recorded_by_name
             FROM payments p
             LEFT JOIN users u ON u.id = p.recorded_by
             WHERE p.reservation_id = ?
             ORDER BY p.paid_at',
            [$reservationId]
        );
    }

    /**
     * Record a payment.
     *
     * WHY balance check: Without it a receptionist could record an
     * amount exceeding the total, causing accounting errors that are
     * hard to reverse.  We compare with a small epsilon because
     * floating-point arithmetic is not exact.
     *
     * @throws \InvalidArgumentException if amount exceeds remaining balance
     */
    public static function create(array $data): int
    {
        $totalPaid = self::totalPaid($data['reservation_id']);
        $res       = Database::fetchOne(
            'SELECT total_amount FROM reservations WHERE id = ?',
            [$data['reservation_id']]
        );
        $balance = (float)($res['total_amount'] ?? 0) - $totalPaid;

        if ((float)$data['amount'] > $balance + 0.001) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Payment of %s%.2f exceeds the remaining balance of %s%.2f.',
                    CURRENCY, $data['amount'],
                    CURRENCY, $balance
                )
            );
        }

        Database::execute(
            'INSERT INTO payments (reservation_id, amount, method, reference, recorded_by)
             VALUES (?, ?, ?, ?, ?)',
            [
                $data['reservation_id'],
                $data['amount'],
                $data['method'],
                $data['reference'] ?? null,
                $data['recorded_by'],
            ]
        );
        return Database::lastId();
    }

    /**
     * Return a human-readable payment status label.
     *
     * 'unpaid'  → no payments yet
     * 'partial' → some payment but not full
     * 'paid'    → balance fully covered (within floating-point epsilon)
     */
    public static function statusLabel(float $paid, float $total): string
    {
        if ($paid <= 0)              return 'unpaid';
        if ($paid >= $total - 0.001) return 'paid';
        return 'partial';
    }

    public static function remainingBalance(int $reservationId): float
    {
        $res  = Database::fetchOne(
            'SELECT total_amount FROM reservations WHERE id = ?', [$reservationId]
        );
        $paid = self::totalPaid($reservationId);
        return max(0.0, (float)($res['total_amount'] ?? 0) - $paid);
    }
}
