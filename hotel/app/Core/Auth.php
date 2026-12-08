<?php
namespace App\Core;

/**
 * Auth – centralises authentication state and access control.
 *
 * WHY a central class: Scattering $_SESSION reads through controllers
 * and views makes it easy to miss a role check.  One place to read and
 * write the authenticated user means one place to fix if the storage
 * strategy changes (e.g. moving from sessions to JWTs later).
 */
class Auth
{
    private const USER_KEY = '_user';

    /**
     * Store the user in the session after a successful login.
     *
     * WHY session_regenerate_id: If an attacker set a known session ID
     * before the victim logged in (session fixation), they could hijack
     * the authenticated session.  Regenerating the ID on login makes the
     * old ID worthless.
     */
    public static function login(array $user): void
    {
        session_regenerate_id(true); // prevent session fixation
        Session::set(self::USER_KEY, [
            'id'   => (int)$user['id'],
            'name' => $user['full_name'],
            'role' => $user['role'],
        ]);
    }

    /** Destroy the session on logout. */
    public static function logout(): void
    {
        Session::destroy();
    }

    /** Return the authenticated user array, or null if not logged in. */
    public static function user(): ?array
    {
        return Session::get(self::USER_KEY);
    }

    /** Return the authenticated user's ID, or null. */
    public static function id(): ?int
    {
        return Session::get(self::USER_KEY)['id'] ?? null;
    }

    /** Return the authenticated user's role string, or null. */
    public static function role(): ?string
    {
        return Session::get(self::USER_KEY)['role'] ?? null;
    }

    /** True if any user is currently logged in. */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * Gate: redirect to login if not authenticated; send 403 if wrong role.
     *
     * Usage:
     *   Auth::require();                     // any logged-in user
     *   Auth::require('admin');              // admin only
     *   Auth::require('receptionist','admin'); // staff or admin
     */
    public static function require(string ...$roles): void
    {
        if (!self::check()) {
            Flash::info('Please log in to continue.');
            redirect('/login');
        }

        if (!empty($roles) && !in_array(self::role(), $roles, true)) {
            http_response_code(403);
            View::render('errors.403');
            exit;
        }
    }
}
