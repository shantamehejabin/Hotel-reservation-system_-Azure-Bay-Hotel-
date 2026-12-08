# Azure Bay Hotel — Room Reservation & Management System

A full-stack **PHP 8 + MySQL** web application for boutique hotel room reservations, front-desk operations, online/desk billing, and administrative management. Built from scratch using a lightweight **custom PSR-4 MVC architecture** with zero external framework or Composer dependencies.

---

## Key Features

### Guest / Customer
- **Landing Page & Live Availability Search:** Search available rooms by check-in date, check-out date, and guest count, enhanced with real-time `fetch()` availability previews (`/api/availability`).
- **Room Catalog & Amenities:** Browse room categories with photography, pricing, capacity, and linked amenities, plus a dedicated **Services & Amenities** page (`/services`).
- **Transactional Booking:** Prevents double bookings under concurrent requests using MySQL InnoDB row-level locking (`SELECT ... FOR UPDATE`).
- **Online Payments & Printable Receipts:** Pay balances in full or partially (`/reservations/{id}/pay`) and print/save itemized invoices (`/reservations/{id}/invoice`).
- **Self-Service Account & Profile:** View booking history, cancel eligible reservations (within the configured cancellation window), update profile details, and change passwords (`/account`, `/account/profile`).

### Front-Desk Staff (`receptionist` & `admin`)
- **Operations Dashboard (`/staff`):** Live KPIs for room occupancy, today's arrivals, today's departures, monthly revenue, and pending check-ins.
- **Check-In / Check-Out / No-Show:** Enforces arrival-date guards on check-in and automatically restores room availability on check-out.
- **Payment Recording & Invoicing:** Record cash, card, or bank transfer payments with automatic balance-overflow protection and printable invoices (`/staff/invoice/{id}`).
- **CSV Export:** Export reservation and payment reports by date range (`/admin/reports/export`).

### Administrator (`admin`)
- **Room Management (`/admin/rooms`):** Paginated room inventory, new room creation, and room status updates (`available`, `maintenance`, `inactive`).
- **Room Types & Amenities (`/admin/room-types`):** Full CRUD with validated image uploads (MIME `finfo` check, 2 MB limit, random filenames) and many-to-many amenity assignments.
- **User Management (`/admin/users`):** Create staff or customer accounts, assign roles, and activate/deactivate users.
- **Audit Log Viewer (`/admin/audit`):** Filterable, paginated trail of logins, bookings, cancellations, payments, and administrative actions.

---

## Tech Stack

- **Back-End:** PHP 8.x (Custom PSR-4 Autoloader + MVC)
- **Database:** MySQL / MariaDB (InnoDB, native PDO prepared statements)
- **Front-End:** HTML5, CSS3 (Custom sea-teal & brass theme), Vanilla JavaScript (Fetch API)
- **Server Support:** PHP Built-in Development Server (primary) & Apache (`public/.htaccess`)

---

## Project Structure

```text
hotel/
├── app/
│   ├── Controllers/          # Thin request handlers (Home, Auth, Booking, Account, Staff, Admin*, Report, Api)
│   ├── Core/                 # Framework primitives (Router, Database, Session, Auth, Csrf, Validator, View, Flash, Audit)
│   ├── Models/               # Database queries & business rules (User, RoomType, Room, Amenity, Reservation, Payment, AuditLog)
│   ├── Views/                # Presentation templates (layouts/, home/, auth/, booking/, account/, staff/, admin/, errors/)
│   ├── helpers.php           # Global helpers (e(), redirect(), nights(), money(), user(), flash())
│   └── routes.php            # Central GET/POST route definitions
├── config/
│   └── config.php            # App, database, pricing, session, and upload constants
├── database/
│   ├── schema.sql            # 8-table normalized InnoDB schema
│   └── seed.sql              # Demo users, 6 room types, 8 amenities, 20 rooms, sample reservations & payments
├── docs/
│   └── CIS324_Assignment_Report.md
├── public/
│   ├── assets/               # style.css, app.js, hero-bay.jpg
│   ├── uploads/              # Room-type photographs
│   ├── .htaccess             # Apache URL rewrite rules
│   └── index.php             # Single front controller (autoloader, security headers, CSRF, dispatch)
└── storage/
    └── sessions/             # Project-local PHP session storage
```

---

## Security Highlights

- **SQL Injection Prevention:** Native PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) across all models.
- **XSS Protection:** Context-aware HTML escaping via `htmlspecialchars()` (`e()`) and a `Content-Security-Policy` header.
- **CSRF Protection:** Per-session 256-bit tokens verified globally on every `POST` request with `hash_equals()`; logout requires `POST`.
- **Authentication Hardening:** `password_hash()` (bcrypt), `session_regenerate_id(true)` on login, and a 5-attempt / 10-minute database-backed account lockout.
- **Session & Header Security:** `HttpOnly`, `SameSite=Lax`, 30-minute idle timeout, `X-Frame-Options: SAMEORIGIN`, and `X-Content-Type-Options: nosniff`.
- **Server-Side Validation:** Strict regex, email, date-range, and numeric checks in `App\Core\Validator`.

---

## Local Setup (Windows + XAMPP)

1. **Clone the repository** and open the `hotel` directory:
   ```bash
   cd hotel-reservation/hotel
   ```
2. **Start MySQL** from the XAMPP Control Panel.
3. **Create and seed the database** (via phpMyAdmin or MySQL CLI):
   ```sql
   CREATE DATABASE IF NOT EXISTS hotel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Import `database/schema.sql`, then import `database/seed.sql`.
4. **Verify database config** in `config/config.php` (defaults to `127.0.0.1`, database `hotel`, user `root`, empty password).
5. **Start the PHP development server:**
   ```bash
   D:\xamp\php\php.exe -S localhost:8000 -t public
   ```
6. **Open in your browser:**  
   `http://localhost:8000/`

---

## Demo Accounts

All seeded demo accounts use the password **`Password1`**:

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@azurebay.test` | `Password1` |
| **Receptionist** | `desk@azurebay.test` | `Password1` |
| **Customer** | `guest@azurebay.test` | `Password1` |

---

## JSON API Endpoints

| Endpoint | Method | Access | Description |
| :--- | :--- | :--- | :--- |
| `/api/availability` | `GET` | Public | Available rooms for `check_in`, `check_out`, and `guests` |
| `/api/price-quote` | `GET` | Public | Nightly subtotal, 10% tax, and total for a room and date range |
| `/api/stats` | `GET` | Staff / Admin | Dashboard KPI summary |
| `/api/stats/revenue` | `GET` | Staff / Admin | Monthly revenue for the last 12 months |
| `/api/stats/occupancy` | `GET` | Staff / Admin | Reservation counts grouped by status |
