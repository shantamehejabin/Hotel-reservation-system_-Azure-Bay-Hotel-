<?php
/**
 * helpers.php – Global utility functions available everywhere.
 *
 * These are intentionally kept as plain functions (not static methods) so
 * they can be called without a class prefix in views and controllers.
 * Keep this file small; complex logic belongs in Core classes or Models.
 */

use App\Core\Auth;
use App\Core\Flash;

/**
 * Escape a value for safe HTML output.
 *
 * WHY: htmlspecialchars converts characters like < > " ' & into their
 * HTML entity equivalents, so a user who typed <script>alert(1)</script>
 * will see that text on screen instead of executing it (XSS prevention).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Send an HTTP redirect and stop execution.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Calculate the number of nights between two Y-m-d date strings.
 *
 * WHY this helper exists: The original code had a critical bug —
 *   (int)(new DateTime($i))->diff(new DateTime($o))->days
 * The (int) cast was applied to the DateInterval object, not to ->days,
 * so it always returned 1.  The fix is simply to call ->days directly.
 */
function nights(string $checkIn, string $checkOut): int
{
    return (new DateTime($checkIn))->diff(new DateTime($checkOut))->days;
}

/**
 * Format a money amount with the configured currency symbol.
 */
function money(float $amount): string
{
    return CURRENCY . number_format($amount, 2);
}

/**
 * Return the currently authenticated user array, or null.
 * Shortcut so views can call user() without a use statement.
 */
function user(): ?array
{
    return Auth::user();
}

/**
 * Retrieve and clear the pending flash message.
 * Returns null if none is queued.
 */
function flash(): ?array
{
    return Flash::get();
}
