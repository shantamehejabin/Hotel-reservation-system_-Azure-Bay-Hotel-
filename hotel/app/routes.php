<?php
use App\Core\Router;

/**
 * routes.php – All application URL-to-controller mappings.
 *
 * WHY all routes in one file: Having a single place to look up "which
 * controller handles /staff/invoice/42?" makes the application much
 * easier to navigate and explain.
 *
 * Format: Router::get('/path/{param}', 'ControllerName@methodName')
 */

// ── Public ────────────────────────────────────────────────────────────────────
Router::get('/',         'HomeController@index');
Router::get('/rooms',    'HomeController@index');   // alias for navigation link
Router::get('/services', 'HomeController@services');

// ── Authentication ────────────────────────────────────────────────────────────
Router::get( '/login',    'AuthController@loginForm');
Router::post('/login',    'AuthController@loginPost');
Router::get( '/register', 'AuthController@registerForm');
Router::post('/register', 'AuthController@registerPost');
Router::post('/logout',   'AuthController@logout');   // POST with CSRF (not GET)

// ── Customer booking ──────────────────────────────────────────────────────────
Router::get( '/book',                        'BookingController@confirm');
Router::post('/book',                        'BookingController@store');
Router::get( '/reservations/{id}',           'BookingController@show');
Router::post('/reservations/{id}/pay',       'BookingController@pay');
Router::get( '/reservations/{id}/invoice',   'BookingController@invoice');
Router::post('/reservations/{id}/cancel',    'BookingController@cancel');

// ── Customer account ──────────────────────────────────────────────────────────
Router::get( '/account',          'AccountController@index');
Router::get( '/account/profile',  'AccountController@profile');
Router::post('/account/profile',  'AccountController@updateProfile');
Router::post('/account/password', 'AccountController@changePassword');

// ── Staff / Front desk ────────────────────────────────────────────────────────
Router::get( '/staff',           'StaffController@index');
Router::post('/staff/checkin',   'StaffController@checkin');
Router::post('/staff/pay',       'StaffController@pay');
Router::get( '/staff/invoice/{id}', 'StaffController@invoice');

// ── Admin – room management ───────────────────────────────────────────────────
Router::get( '/admin/rooms',                'AdminRoomController@index');
Router::post('/admin/rooms',                'AdminRoomController@store');
Router::post('/admin/rooms/{id}/status',    'AdminRoomController@updateStatus');

// ── Admin – room types & amenities ───────────────────────────────────────────
Router::get( '/admin/room-types',                   'AdminTypeController@index');
Router::post('/admin/room-types',                   'AdminTypeController@store');
Router::post('/admin/room-types/{id}',              'AdminTypeController@update');
Router::post('/admin/amenities',                    'AdminTypeController@storeAmenity');
Router::post('/admin/amenities/{id}/delete',        'AdminTypeController@deleteAmenity');

// ── Admin – user management ───────────────────────────────────────────────────
Router::get( '/admin/users',                        'AdminUserController@index');
Router::post('/admin/users',                        'AdminUserController@store');
Router::post('/admin/users/{id}/toggle',            'AdminUserController@toggle');
Router::post('/admin/users/{id}/role',              'AdminUserController@updateRole');

// ── Reports ───────────────────────────────────────────────────────────────────
Router::get('/admin/reports/export',                'ReportController@exportCsv');
Router::get('/admin/audit',                         'ReportController@auditLog');

// ── JSON API ──────────────────────────────────────────────────────────────────
Router::get('/api/availability',      'ApiController@availability');
Router::get('/api/price-quote',       'ApiController@priceQuote');
Router::get('/api/stats',             'ApiController@stats');
Router::get('/api/stats/revenue',     'ApiController@statsRevenue');
Router::get('/api/stats/occupancy',   'ApiController@statsOccupancy');
