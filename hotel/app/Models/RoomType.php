<?php
namespace App\Models;

use App\Core\Database;

/**
 * RoomType model – database operations for the room_types table.
 */
class RoomType
{
    public static function findAll(bool $activeOnly = false): array
    {
        $sql    = 'SELECT * FROM room_types';
        $params = [];
        if ($activeOnly) {
            $sql    .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY base_price';
        return Database::fetchAll($sql, $params);
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM room_types WHERE id = ?', [$id]);
    }

    /** Create a new room type; returns the new ID. */
    public static function create(array $data): int
    {
        Database::execute(
            'INSERT INTO room_types (name, description, base_price, capacity, image_path)
             VALUES (?, ?, ?, ?, ?)',
            [
                $data['name'],
                $data['description'] ?? null,
                $data['base_price'],
                $data['capacity'],
                $data['image_path'] ?? null,
            ]
        );
        return Database::lastId();
    }

    /** Update whichever fields are provided. */
    public static function update(int $id, array $data): void
    {
        $allowed = ['name', 'description', 'base_price', 'capacity', 'image_path', 'is_active'];
        $set     = [];
        $params  = [];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $data)) {
                $set[]   = "$col = ?";
                $params[] = $data[$col];
            }
        }
        if (empty($set)) return;
        $params[] = $id;
        Database::execute('UPDATE room_types SET ' . implode(', ', $set) . ' WHERE id = ?', $params);
    }
}
