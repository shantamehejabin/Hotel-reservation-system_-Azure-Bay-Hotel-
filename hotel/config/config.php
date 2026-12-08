<?php
/**
 * config.php – Central configuration constants.
 *
 * WHY constants instead of a class: PHP constants are globally accessible
 * without importing, which keeps configuration reads simple anywhere in
 * the codebase.  All environment-specific values live here so changing
 * the deployment target means editing one file, not hunting through code.
 */

// ── Application ──────────────────────────────────────────────────────────────
define('APP_NAME',    'Azure Bay Hotel');
define('APP_ENV',     'development');   // change to 'production' on a live server

// ── Database (XAMPP defaults) ─────────────────────────────────────────────────
define('DB_HOST',    '127.0.0.1'); // Use IP, not 'localhost' – avoids Windows socket issues
define('DB_NAME',    'hotel');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ── Pricing ───────────────────────────────────────────────────────────────────
define('TAX_RATE',  0.10);   // 10 % tax added to room rate
define('CURRENCY',  '$');

// ── Session ───────────────────────────────────────────────────────────────────
define('SESSION_LIFETIME', 1800);   // seconds of idle time before auto-logout (30 min)

// ── Business rules ────────────────────────────────────────────────────────────
define('CANCEL_HOURS',    48);     // free cancellation up to this many hours before check-in
define('MAX_NIGHTS',      30);     // maximum stay length
define('BOOKING_PREFIX',  'ABR'); // e.g. ABR-20261124-0042

// ── File uploads ──────────────────────────────────────────────────────────────
define('UPLOAD_DIR', dirname(__DIR__) . '/public/uploads/');
define('UPLOAD_MAX', 2 * 1024 * 1024);  // 2 MB maximum image size
