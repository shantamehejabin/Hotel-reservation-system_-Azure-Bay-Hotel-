# Azure Bay Hotel Reservation System (PHP + MySQL)
## Run
1. Start MySQL (XAMPP/Laragon). Import `database/schema.sql`, then `database/seed.sql` (phpMyAdmin Import tab).
2. Edit `config/config.php` if your MySQL user or password is not root / empty.
3. In this folder run: `php -S localhost:8000 -t public`  then open http://localhost:8000
   (On Apache, point the document root at `public/`; `.htaccess` handles routing.)
## Demo logins (password for all: Password1)
admin@azurebay.test (admin), desk@azurebay.test (receptionist), guest@azurebay.test (customer)
## Concepts used
PDO prepared statements, sessions + session_regenerate_id, password_hash, CSRF tokens, htmlspecialchars, regex validation, role-based access (403), DB transaction with SELECT ... FOR UPDATE to stop double bookings, JSON API (/api/availability, /api/stats), audit log, front-controller routing.
