-- =============================================================================
-- Azure Bay Hotel – database schema
-- MySQL 5.7+ / MariaDB 10.3+  |  Engine: InnoDB  |  Charset: utf8mb4
-- =============================================================================
-- HOW TO INSTALL:
--   1. Start MySQL/XAMPP
--   2. Run:  d:\xamp\php\php.exe -r "echo 'mysql ok';"   (verify PHP works)
--   3. Import this file from phpMyAdmin or run:
--        mysql -u root hotel < database/schema.sql
-- =============================================================================

CREATE DATABASE IF NOT EXISTS hotel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel;

-- ── Users ─────────────────────────────────────────────────────────────────────
-- WHY failed_attempts / locked_until: Brute-force login protection.
-- After 5 consecutive wrong passwords the account is locked for 10 minutes.
CREATE TABLE IF NOT EXISTS users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(60)  NOT NULL,
    email           VARCHAR(120) NOT NULL UNIQUE,
    phone           VARCHAR(16),
    password_hash   VARCHAR(255) NOT NULL,
    role            ENUM('customer','receptionist','admin') NOT NULL DEFAULT 'customer',
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    failed_attempts INT        NOT NULL DEFAULT 0,
    locked_until    DATETIME   NULL,
    created_at      TIMESTAMP  DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Room types ────────────────────────────────────────────────────────────────
-- image_path stores only the filename (served from /public/uploads/)
CREATE TABLE IF NOT EXISTS room_types (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(50)   NOT NULL,
    description VARCHAR(255),
    base_price  DECIMAL(10,2) NOT NULL,
    capacity    TINYINT       NOT NULL,
    image_path  VARCHAR(120)  NULL,          -- e.g. 'a3f1b2...abcd.jpg'
    is_active   TINYINT(1)    NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ── Amenities (many-to-many with room_types) ──────────────────────────────────
CREATE TABLE IF NOT EXISTS amenities (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(40) NOT NULL,
    icon VARCHAR(10) DEFAULT ''              -- optional emoji or icon code
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS room_type_amenities (
    room_type_id INT NOT NULL,
    amenity_id   INT NOT NULL,
    PRIMARY KEY (room_type_id, amenity_id),
    FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE CASCADE,
    FOREIGN KEY (amenity_id)   REFERENCES amenities(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Rooms ─────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS rooms (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    room_number  VARCHAR(5)  NOT NULL UNIQUE,
    floor        TINYINT     NOT NULL,
    room_type_id INT         NOT NULL,
    status       ENUM('available','occupied','maintenance','inactive')
                 NOT NULL DEFAULT 'available',
    FOREIGN KEY (room_type_id) REFERENCES room_types(id)
) ENGINE=InnoDB;

-- ── Reservations ──────────────────────────────────────────────────────────────
-- WHY SELECT … FOR UPDATE in Reservation::create(): two simultaneous requests
-- could both pass the overlap check; the row lock makes the second one wait
-- until the first transaction commits, then it re-checks and aborts.
CREATE TABLE IF NOT EXISTS reservations (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref  VARCHAR(20)   NOT NULL UNIQUE,
    user_id      INT           NOT NULL,
    room_id      INT           NOT NULL,
    check_in     DATE          NOT NULL,
    check_out    DATE          NOT NULL,
    guests       TINYINT       NOT NULL,
    status       ENUM('pending','confirmed','checked_in','checked_out','cancelled','no_show')
                 NOT NULL DEFAULT 'confirmed',
    total_amount DECIMAL(10,2) NOT NULL,
    created_by   INT           NULL,
    created_at   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    cancelled_at DATETIME      NULL,
    INDEX idx_res_room_dates  (room_id, check_in, check_out),
    INDEX idx_res_user        (user_id),
    INDEX idx_res_status      (status),
    FOREIGN KEY (user_id)    REFERENCES users(id),
    FOREIGN KEY (room_id)    REFERENCES rooms(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ── Payments ──────────────────────────────────────────────────────────────────
-- Balance validation happens in Payment::create() before the INSERT.
CREATE TABLE IF NOT EXISTS payments (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT           NOT NULL,
    amount         DECIMAL(10,2) NOT NULL,
    method         ENUM('cash','card','bank_transfer') NOT NULL,
    paid_at        DATETIME      DEFAULT CURRENT_TIMESTAMP,
    reference      VARCHAR(40),
    recorded_by    INT           NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    FOREIGN KEY (recorded_by)    REFERENCES users(id)
) ENGINE=InnoDB;

-- ── Audit logs ────────────────────────────────────────────────────────────────
-- Records who did what, when, from which IP. 'entity' is the table name
-- (e.g. 'reservation'), entity_id is the row id. 'details' is free-form text.
CREATE TABLE IF NOT EXISTS audit_logs (
    id         BIGINT     AUTO_INCREMENT PRIMARY KEY,
    user_id    INT        NULL,
    action     VARCHAR(40) NOT NULL,
    entity     VARCHAR(30) NULL,
    entity_id  INT         NULL,
    details    VARCHAR(255) NULL,
    ip_address VARCHAR(45)  NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
