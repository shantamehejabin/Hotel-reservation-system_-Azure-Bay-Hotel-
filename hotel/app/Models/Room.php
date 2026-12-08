<?php
namespace App\Models;

use App\Core\Database;

/** Room model – database operations for the rooms table. */
class Room
{
    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT r.*, t.name AS type_name, t.base_price, t.capacity,
                    t.description AS type_description, t.image_path
             FROM rooms r
             JOIN room_types t ON t.id = r.room_type_id
             WHERE r.id = ?',
            [$id]
        );
    }

    public static function findAll(): array
    {
        return Database::fetchAll(
            'SELECT r.*, t.name AS type_name, t.base_price
             FROM rooms r
             JOIN room_types t ON t.id = r.room_type_id
             ORDER BY r.room_number'
        );
    }

    /** Paginated room list; returns ['rows' => […], 'total' => n]. */
    public static function paginate(int $page = 1, int $perPage = 15): array
    {
        $offset = ($page - 1) * $perPage;
        $total  = (int)(Database::fetchOne('SELECT COUNT(*) AS n FROM rooms')['n'] ?? 0);
        $rows   = Database::fetchAll(
            'SELECT r.*, t.name AS type_name, t.base_price
             FROM rooms r
             JOIN room_types t ON t.id = r.room_type_id
             ORDER BY r.room_number
             LIMIT ? OFFSET ?',
            [$perPage, $offset]
        );
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => $perPage];
    }

    /**
     * Find rooms that are free for the given dates and guest count.
     *
     * WHY NOT IN with an overlap check:
     *   A room is busy if any active reservation overlaps the window, i.e.
     *     new_check_in  < existing_check_out
     *     new_check_out > existing_check_in
     *   Every room not matching that sub-query is free.
     */
    public static function findAvailable(string $checkIn, string $checkOut, int $guests): array
    {
        return Database::fetchAll(
            "SELECT r.id, r.room_number, r.floor, r.room_type_id,
                    t.name AS type_name, t.base_price, t.capacity,
                    t.description AS type_description, t.image_path
             FROM rooms r
             JOIN room_types t ON t.id = r.room_type_id
             WHERE r.status <> 'inactive'
               AND t.capacity >= ?
               AND r.id NOT IN (
                   SELECT room_id FROM reservations
                   WHERE status IN ('pending','confirmed','checked_in')
                     AND ? < check_out
                     AND ? > check_in
               )
             ORDER BY t.base_price, r.room_number",
            [$guests, $checkIn, $checkOut]
        );
    }

    /** Create a room; returns new ID. */
    public static function create(array $data): int
    {
        Database::execute(
            'INSERT INTO rooms (room_number, floor, room_type_id) VALUES (?, ?, ?)',
            [$data['room_number'], (int)$data['floor'], (int)$data['room_type_id']]
        );
        return Database::lastId();
    }

    public static function updateStatus(int $id, string $status): void
    {
        Database::execute('UPDATE rooms SET status = ? WHERE id = ?', [$status, $id]);
    }

    /** Check whether a room number already exists (for duplicate prevention). */
    public static function numberExists(string $roomNumber, int $excludeId = 0): bool
    {
        $row = Database::fetchOne(
            'SELECT id FROM rooms WHERE room_number = ? AND id <> ?',
            [$roomNumber, $excludeId]
        );
        return $row !== null;
    }
}
