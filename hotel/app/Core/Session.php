<?php
namespace App\Core;

/**
 * Session – centralises all session configuration and lifecycle.
 *
 * WHY a dedicated class: PHP's defaults are insecure (no HttpOnly,
 * no SameSite).  By configuring the session once here we guarantee
 * the cookie cannot be read by JavaScript (HttpOnly) and cannot be
 * sent in cross-site POST requests (SameSite=Lax).
 *
 * Idle timeout: if the user has been inactive longer than SESSION_LIFETIME
 * seconds we clear the session.  Without this a stolen session cookie
 * would be valid indefinitely.
 */
class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        // WHY project-local storage/sessions:
        //   XAMPP's php.ini often points session.save_path to D:\xamp\tmp (or
        //   system temp), which can fail with "Permission denied (13)" under
        //   Windows user permissions. Keeping sessions in storage/sessions
        //   (outside public/ so they are never web-accessible) ensures
        //   session_start() always has write access.
        $savePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions';
        if (!is_dir($savePath)) {
            mkdir($savePath, 0700, true);
        }
        session_save_path($savePath);

        session_set_cookie_params([
            'lifetime' => 0,                              // expire on browser close
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']),      // HTTPS-only when available
            'httponly' => true,                           // not readable by JavaScript
            'samesite' => 'Lax',                         // blocks cross-site POST
        ]);

        session_start();
        self::$started = true;

        // Enforce idle timeout – restart with same save path
        if (isset($_SESSION['_last_activity'])) {
            if (time() - $_SESSION['_last_activity'] > SESSION_LIFETIME) {
                self::destroy();
                session_save_path($savePath);
                session_start();
            }
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::$started = false;
    }
}
