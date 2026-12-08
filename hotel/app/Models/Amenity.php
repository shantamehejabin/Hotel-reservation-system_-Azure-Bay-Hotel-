<?php
namespace App\Models;

use App\Core\Database;

/** Amenity model – many-to-many with room_types via room_type_amenities. */
class Amenity
{
    public static function findAll(): array
    {
        return Database::fetchAll('SELECT * FROM amenities ORDER BY name');
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM amenities WHERE id = ?', [$id]);
    }

    /** Return all amenities attached to a given room type. */
    public static function findByRoomType(int $roomTypeId): array
    {
        return Database::fetchAll(
            'SELECT a.*
             FROM amenities a
             JOIN room_type_amenities rta ON rta.amenity_id = a.id
             WHERE rta.room_type_id = ?
             ORDER BY a.name',
            [$roomTypeId]
        );
    }

    public static function create(string $name, string $icon = ''): int
    {
        Database::execute(
            'INSERT INTO amenities (name, icon) VALUES (?, ?)',
            [$name, $icon]
        );
        return Database::lastId();
    }

    public static function update(int $id, string $name, string $icon = ''): void
    {
        Database::execute('UPDATE amenities SET name = ?, icon = ? WHERE id = ?', [$name, $icon, $id]);
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM amenities WHERE id = ?', [$id]);
    }

    /**
     * Replace all amenities for a room type with the provided list.
     * Passes an empty array to detach all amenities.
     */
    public static function syncRoomType(int $roomTypeId, array $amenityIds): void
    {
        Database::execute(
            'DELETE FROM room_type_amenities WHERE room_type_id = ?',
            [$roomTypeId]
        );
        foreach ($amenityIds as $aid) {
            Database::execute(
                'INSERT INTO room_type_amenities (room_type_id, amenity_id) VALUES (?, ?)',
                [$roomTypeId, (int)$aid]
            );
        }
    }
}
