<?php
/**
 * public/index.php – Front controller (single entry point).
 *
 * HOW IT WORKS:
 *   1. The web server routes every request here (via .htaccess or the
 *      PHP built-in server's router argument).
 *   2. We load the PSR-4 autoloader so any App\* class is found
 *      automatically without manual require statements.
 *   3. We start the session, set security headers, and dispatch the
 *      request to the Router.
 *   4. If no route matches we show a 404 page.
 *
 * WHY a front controller: Having one entry point makes it easy to apply
 * global behaviour (security headers, session start, error handling) to
 * every request without duplicating code in every script.
 */

declare(strict_types=1);

// ── Autoloader ────────────────────────────────────────────────────────────────
// A simple PSR-4 autoloader: converts App\Core\Database → app/Core/Database.php
spl_autoload_register(function (string $class): void {
    // Only handle classes in the App\ namespace
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    // Strip the 'App\' prefix, convert backslashes to directory separators
    $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, 4));
    $file     = __DIR__ . '/../app/' . $relative . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// ── Bootstrap ─────────────────────────────────────────────────────────────────
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../app/helpers.php';

use App\Core\{Session, View, Router, Csrf};

// Start the session with secure settings (HttpOnly, SameSite=Lax, idle timeout)
Session::start();

// Tell the View class where to find templates
View::setBasePath(__DIR__ . '/../app/Views');

// ── Global error handler ──────────────────────────────────────────────────────
// WHY: Without this, any unhandled exception would print a PHP stack trace
// containing the database DSN and file paths – a security leak.
set_exception_handler(function (Throwable $e): void {
    error_log((string)$e); // write full details to the PHP error log
    if (APP_ENV === 'development') {
        // In development, show the error so we can debug it
        echo '<pre style="background:#fee;padding:16px;border:2px solid red">'
           . '<strong>' . get_class($e) . ': ' . htmlspecialchars($e->getMessage()) . '</strong>'
           . "\n\n" . htmlspecialchars($e->getTraceAsString())
           . '</pre>';
    } else {
        http_response_code(500);
        View::render('errors.500');
    }
    exit;
});

// ── Security headers (applied to every response) ──────────────────────────────
// WHY X-Frame-Options: Prevents clickjacking by blocking the page from
//   being loaded in an <iframe> on another domain.
// WHY X-Content-Type-Options: Tells browsers not to guess the MIME type,
//   preventing MIME-sniffing attacks (e.g. uploading a text file that
//   the browser treats as JavaScript).
// WHY Content-Security-Policy: Restricts what resources can be loaded,
//   mitigating XSS even if an attacker injects a script tag.
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'");

// ── CSRF check ────────────────────────────────────────────────────────────────
// WHY done globally: Every POST request must carry a valid CSRF token.
// We handle it here once, before dispatch, so individual controllers
// don't need to call Csrf::verify() – they already know the token is good.
// (API GET endpoints and static assets are unaffected.)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
}

// ── Route registration ────────────────────────────────────────────────────────
require __DIR__ . '/../app/routes.php';

// ── Dispatch ──────────────────────────────────────────────────────────────────
$matched = Router::dispatch(
    $_SERVER['REQUEST_URI'],
    $_SERVER['REQUEST_METHOD']
);

if (!$matched) {
    http_response_code(404);
    View::render('errors.404');
}
