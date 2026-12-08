<?php
namespace App\Core;

use PDO;
use PDOStatement;

/**
 * Database – PDO singleton wrapper.
 *
 * WHY singleton: We want exactly one database connection per request so
 * that a transaction begun in one Model method is still open when another
 * Model method runs.  Every call to Database::get() returns the same PDO
 * instance, so beginTransaction / commit / rollBack all affect the same
 * connection.
 *
 * WHY prepared statements: Parameters are sent separately from the SQL
 * text.  The database driver treats them as pure data, never as SQL
 * syntax, making SQL injection structurally impossible.
 */
class Database
{
    private static ?PDO $pdo = null;

    /** Return the shared PDO connection (created lazily on first call). */
    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                // Throw exceptions instead of silently returning false
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Always return rows as associative arrays
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Use real prepared statements (not client-side emulation)
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /** Prepare and execute a query, returning the PDOStatement. */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::get()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Fetch exactly one row, or null if none found. */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return ($row === false) ? null : $row;
    }

    /** Fetch all rows as an array of associative arrays. */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /** Execute a write query (INSERT / UPDATE / DELETE); returns affected rows. */
    public static function execute(string $sql, array $params = []): int
    {
        return self::query($sql, $params)->rowCount();
    }

    /** Return the last auto-increment ID after an INSERT. */
    public static function lastId(): int
    {
        return (int)self::get()->lastInsertId();
    }

    // ── Transaction helpers ───────────────────────────────────────────────────

    public static function beginTransaction(): void { self::get()->beginTransaction(); }
    public static function commit(): void           { self::get()->commit(); }
    public static function rollBack(): void         { self::get()->rollBack(); }
    public static function inTransaction(): bool    { return self::get()->inTransaction(); }
}
