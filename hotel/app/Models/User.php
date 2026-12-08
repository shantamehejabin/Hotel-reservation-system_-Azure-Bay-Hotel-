<?php
namespace App\Models;

use App\Core\Database;

/**
 * User model – all database operations for the users table.
 *
 * WHY password_hash / password_verify:
 *   Passwords are stored as one-way bcrypt hashes, never as plain text.
 *   password_hash() uses a random salt automatically so two users with the
 *   same password get different hashes.  password_verify() does the
 *   constant-time comparison so the check cannot be timed.
 */
class User
{
    /** Find a user by email address, including a computed is_locked flag. */
    public static function findByEmail(string $email): ?array
    {
        return Database::fetchOne(
            'SELECT *, (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked
             FROM users WHERE email = ?',
            [$email]
        );
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /** All users ordered newest first; optionally filter by role. */
    public static function findAll(?string $role = null): array
    {
        if ($role) {
            return Database::fetchAll(
                'SELECT * FROM users WHERE role = ? ORDER BY created_at DESC', [$role]
            );
        }
        return Database::fetchAll('SELECT * FROM users ORDER BY created_at DESC');
    }

    /** Find users by partial name or email (for walk-in guest search). */
    public static function search(string $term): array
    {
        $like = '%' . $term . '%';
        return Database::fetchAll(
            "SELECT * FROM users WHERE role = 'customer'
             AND (full_name LIKE ? OR email LIKE ?)
             ORDER BY full_name LIMIT 20",
            [$like, $like]
        );
    }

    /**
     * Create a new user account. Returns the new user's ID.
     *
     * WHY PASSWORD_DEFAULT: PHP will automatically use the strongest
     * hashing algorithm available (currently bcrypt), and the constant
     * is updated when better algorithms are added.
     */
    public static function create(array $data): int
    {
        Database::execute(
            'INSERT INTO users (full_name, email, phone, password_hash, role)
             VALUES (?, ?, ?, ?, ?)',
            [
                $data['full_name'],
                $data['email'],
                $data['phone'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['role'] ?? 'customer',
            ]
        );
        return Database::lastId();
    }

    /**
     * Record a failed login attempt and lock the account after 5 failures.
     *
     * WHY >= 4 not >= 5: The UPDATE runs after the increment in SQL, so
     * when failed_attempts is currently 4 (this is the 5th failure), we
     * set the lock.  Using >= 5 would trigger the lock on the 6th failure.
     */
    public static function recordFailedLogin(int $id): void
    {
        Database::execute(
            "UPDATE users
             SET failed_attempts = failed_attempts + 1,
                 locked_until = IF(
                     failed_attempts >= 4,
                     DATE_ADD(NOW(), INTERVAL 10 MINUTE),
                     locked_until
                 )
             WHERE id = ?",
            [$id]
        );
    }

    /** Reset failed-login counters on successful login or after lock expiry. */
    public static function recordSuccessfulLogin(int $id): void
    {
        Database::execute(
            'UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?',
            [$id]
        );
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::execute('UPDATE users SET is_active = ? WHERE id = ?', [(int)$active, $id]);
    }

    public static function updateRole(int $id, string $role): void
    {
        Database::execute(
            'UPDATE users SET role = ? WHERE id = ? AND role <> ?',
            [$role, $id, 'admin'] // prevent demoting the last admin accidentally
        );
    }

    /** Update a user's profile fields (name / phone). */
    public static function updateProfile(int $id, string $fullName, string $phone): void
    {
        Database::execute(
            'UPDATE users SET full_name = ?, phone = ? WHERE id = ?',
            [$fullName, $phone, $id]
        );
    }

    /** Update a user's password hash. */
    public static function updatePassword(int $id, string $newPassword): void
    {
        Database::execute(
            'UPDATE users SET password_hash = ? WHERE id = ?',
            [password_hash($newPassword, PASSWORD_DEFAULT), $id]
        );
    }
}
