<?php
namespace App\Core;

/**
 * Flash – one-time messages that survive a single POST → redirect → GET cycle.
 *
 * WHY: After a form POST we redirect to avoid the browser re-submitting on
 * refresh (PRG pattern).  The confirmation message ("Booking confirmed.")
 * must cross that redirect.  Storing it in the session for one request
 * and then removing it on read achieves this cleanly.
 */
class Flash
{
    private const KEY = '_flash';

    public static function set(string $type, string $message): void
    {
        // $type should be 'success', 'error', or 'info'
        Session::set(self::KEY, ['type' => $type, 'message' => $message]);
    }

    public static function success(string $msg): void { self::set('success', $msg); }
    public static function error(string $msg): void   { self::set('error',   $msg); }
    public static function info(string $msg): void    { self::set('info',    $msg); }

    /**
     * Return the flash message array and immediately delete it from the session.
     * Returns null when there is no pending flash message.
     */
    public static function get(): ?array
    {
        $flash = Session::get(self::KEY);
        if ($flash !== null) {
            Session::forget(self::KEY);
        }
        return $flash; // e.g. ['type' => 'success', 'message' => 'Booking confirmed.']
    }
}
