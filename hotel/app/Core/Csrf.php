<?php
namespace App\Core;

/**
 * Csrf – Cross-Site Request Forgery protection.
 *
 * HOW IT WORKS:
 * 1. We generate a random 256-bit token and store it in the session.
 * 2. Every HTML POST form includes a hidden field containing this token.
 * 3. On POST, we compare the submitted token to the stored one using
 *    hash_equals() (constant-time comparison to prevent timing attacks).
 * 4. A third-party page cannot read our session token, so it cannot
 *    forge a valid POST – the CSRF attack is blocked.
 *
 * WHY hash_equals instead of ===:
 *    A simple string comparison stops early at the first differing byte,
 *    which leaks information about the token through timing.
 *    hash_equals() always takes the same time regardless of where strings
 *    diverge, preventing this side-channel.
 */
class Csrf
{
    private const KEY    = '_csrf';
    private const FIELD  = '_csrf';

    /** Return (and generate if needed) the CSRF token for this session. */
    public static function token(): string
    {
        $token = Session::get(self::KEY);
        if ($token === null) {
            $token = bin2hex(random_bytes(32)); // 256-bit cryptographically secure token
            Session::set(self::KEY, $token);
        }
        return $token;
    }

    /** Return an HTML hidden input field pre-filled with the CSRF token. */
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . self::token() . '">';
    }

    /**
     * Verify the token from $_POST.
     * Terminates with HTTP 419 if the token is absent or incorrect.
     */
    public static function verify(): void
    {
        $submitted = $_POST[self::FIELD] ?? '';
        if (!hash_equals(self::token(), $submitted)) {
            http_response_code(419);
            View::render('errors.419', [], false);
            exit;
        }
    }
}
