-- =============================================================================
-- Azure Bay Hotel – seed data
-- All demo users share the password: Password1
-- password_hash = password_hash('Password1', PASSWORD_BCRYPT)
-- =============================================================================
USE hotel;

-- ── Users ─────────────────────────────────────────────────────────────────────
-- Password for all accounts: Password1
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('Admin User',          'admin@azurebay.test',  '+8801711111111', '$2y$10$CYqhEeyOs1OtFo5GJfSW5.q6vXlCHK7PH.Jho0BbuXZp/OtPk5cZ.', 'admin'),
('Front Desk',          'desk@azurebay.test',   '+8801711111112', '$2y$10$CYqhEeyOs1OtFo5GJfSW5.q6vXlCHK7PH.Jho0BbuXZp/OtPk5cZ.', 'receptionist'),
('Guest User',          'guest@azurebay.test',  '+8801711111113', '$2y$10$CYqhEeyOs1OtFo5GJfSW5.q6vXlCHK7PH.Jho0BbuXZp/OtPk5cZ.', 'customer'),
('Rahima Begum',        'rahima@example.test',  '+8801811111114', '$2y$10$CYqhEeyOs1OtFo5GJfSW5.q6vXlCHK7PH.Jho0BbuXZp/OtPk5cZ.', 'customer'),
('Kabir Hossain',       'kabir@example.test',   '+8801911111115', '$2y$10$CYqhEeyOs1OtFo5GJfSW5.q6vXlCHK7PH.Jho0BbuXZp/OtPk5cZ.', 'customer'),
('Fatema Akter',        'fatema@example.test',  '+8801711111116', '$2y$10$CYqhEeyOs1OtFo5GJfSW5.q6vXlCHK7PH.Jho0BbuXZp/OtPk5cZ.', 'customer'),
('Tanvir Ahmed',        'tanvir@example.test',  '+8801611111117', '$2y$10$CYqhEeyOs1OtFo5GJfSW5.q6vXlCHK7PH.Jho0BbuXZp/OtPk5cZ.', 'customer'),
('Nadia Islam',         'nadia@example.test',   '+8801511111118', '$2y$10$CYqhEeyOs1OtFo5GJfSW5.q6vXlCHK7PH.Jho0BbuXZp/OtPk5cZ.', 'customer'),
('Rafiq Miah',          'rafiq@example.test',   '+8801411111119', '$2y$10$CYqhEeyOs1OtFo5GJfSW5.q6vXlCHK7PH.Jho0BbuXZp/OtPk5cZ.', 'customer'),
('Sumaiya Khatun',      'sumaiya@example.test', '+8801311111120', '$2y$10$CYqhEeyOs1OtFo5GJfSW5.q6vXlCHK7PH.Jho0BbuXZp/OtPk5cZ.', 'customer');

-- ── Room types ────────────────────────────────────────────────────────────────
INSERT INTO room_types (name, description, base_price, capacity, image_path) VALUES
('Standard Bay View',   'Comfortable room with a partial view of the bay.',      3500.00, 2, 'standard-bay.jpg'),
('Deluxe Sea View',     'Spacious room with a full panoramic view of the sea.',  5500.00, 2, 'deluxe-sea.jpg'),
('Superior Twin',       'Two single beds, ideal for colleagues or friends.',      4200.00, 2, 'superior-twin.jpg'),
('Junior Suite',        'Separate seating area with premium bay view.',           8000.00, 3, 'junior-suite.jpg'),
('Executive Suite',     'Luxury suite with private balcony and hot tub.',        12000.00, 2, 'executive-suite.jpg'),
('Family Room',         'Large interconnected room for families up to 4.',        7000.00, 4, 'family-room.jpg');

-- ── Amenities ─────────────────────────────────────────────────────────────────
INSERT INTO amenities (name, icon) VALUES
('Free WiFi',       '📶'),
('Air Conditioning','❄️'),
('Mini Bar',        '🍸'),
('Ocean View',      '🌊'),
('Balcony',         '🏠'),
('Hot Tub',         '♨️'),
('Breakfast',       '☕'),
('King Bed',        '🛏️');

-- ── Room type ↔ Amenity links ─────────────────────────────────────────────────
-- Standard Bay View: WiFi, AC
INSERT INTO room_type_amenities VALUES (1,1),(1,2);
-- Deluxe Sea View: WiFi, AC, Ocean View
INSERT INTO room_type_amenities VALUES (2,1),(2,2),(2,4);
-- Superior Twin: WiFi, AC
INSERT INTO room_type_amenities VALUES (3,1),(3,2);
-- Junior Suite: WiFi, AC, Mini Bar, Breakfast
INSERT INTO room_type_amenities VALUES (4,1),(4,2),(4,3),(4,7);
-- Executive Suite: everything
INSERT INTO room_type_amenities VALUES (5,1),(5,2),(5,3),(5,4),(5,5),(5,6),(5,7),(5,8);
-- Family Room: WiFi, AC, Breakfast
INSERT INTO room_type_amenities VALUES (6,1),(6,2),(6,7);

-- ── Rooms (20 rooms) ──────────────────────────────────────────────────────────
INSERT INTO rooms (room_number, floor, room_type_id, status) VALUES
('101', 1, 1, 'available'),
('102', 1, 1, 'available'),
('103', 1, 2, 'available'),
('104', 1, 3, 'available'),
('105', 1, 3, 'maintenance'),
('201', 2, 1, 'available'),
('202', 2, 2, 'available'),
('203', 2, 2, 'available'),
('204', 2, 3, 'available'),
('205', 2, 4, 'available'),
('301', 3, 2, 'available'),
('302', 3, 2, 'available'),
('303', 3, 4, 'available'),
('304', 3, 4, 'available'),
('305', 3, 1, 'available'),
('401', 4, 5, 'available'),
('402', 4, 5, 'available'),
('403', 4, 6, 'available'),
('404', 4, 6, 'available'),
('405', 4, 4, 'available');

-- ── Reservations ──────────────────────────────────────────────────────────────
-- Past: checked_out
INSERT INTO reservations (booking_ref,user_id,room_id,check_in,check_out,guests,status,total_amount,created_by) VALUES
('ABR-20261001-0001', 3, 1, '2026-10-01','2026-10-04', 2,'checked_out', 12390.00, 3),
('ABR-20261005-0002', 4, 3, '2026-10-05','2026-10-08', 2,'checked_out', 18865.50, 1),
('ABR-20261010-0003', 5, 7, '2026-10-10','2026-10-13', 1,'checked_out', 19057.50, 1),
('ABR-20261015-0004', 6, 2, '2026-10-15','2026-10-18', 2,'cancelled',   12390.00, 1),
('ABR-20261101-0005', 7, 5, '2026-11-01','2026-11-05', 2,'checked_out', 16520.00, 1),
('ABR-20261110-0006', 8, 10,'2026-11-10','2026-11-14', 2,'checked_out', 36800.00, 1);

-- Current: checked_in (today ± a few days)
INSERT INTO reservations (booking_ref,user_id,room_id,check_in,check_out,guests,status,total_amount,created_by) VALUES
('ABR-20261122-0007', 9, 16,'2026-11-22','2026-11-26', 2,'checked_in', 55200.00, 1),
('ABR-20261123-0008', 3, 4, '2026-11-23','2026-11-25', 2,'checked_in', 11500.50, 3);

-- Future: confirmed
INSERT INTO reservations (booking_ref,user_id,room_id,check_in,check_out,guests,status,total_amount,created_by) VALUES
('ABR-20261125-0009', 4, 6, '2026-11-25','2026-11-28', 2,'confirmed', 19057.50, 1),
('ABR-20261128-0010', 5, 1, '2026-11-28','2026-12-01', 1,'confirmed',  12390.00, 1),
('ABR-20261201-0011', 6, 17,'2026-12-01','2026-12-05', 2,'confirmed',  55200.00, 1),
('ABR-20261210-0012', 7, 19,'2026-12-10','2026-12-14', 4,'confirmed',  32200.00, 1);

-- ── Payments ──────────────────────────────────────────────────────────────────
-- Past reservations – fully paid
INSERT INTO payments (reservation_id, amount, method, recorded_by) VALUES
(1, 12390.00, 'cash',          1),
(2, 18865.50, 'card',          1),
(3, 19057.50, 'bank_transfer', 1),
(5, 16520.00, 'cash',          1),
(6, 36800.00, 'card',          1);

-- Current – partially paid
INSERT INTO payments (reservation_id, amount, method, recorded_by) VALUES
(7, 30000.00, 'cash', 1),
(8,  5000.00, 'card', 2);

-- ── Audit log samples ─────────────────────────────────────────────────────────
INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip_address) VALUES
(1, 'login',    'user', 1, 'email: admin@azurebay.test',  '127.0.0.1'),
(2, 'login',    'user', 2, 'email: desk@azurebay.test',   '127.0.0.1'),
(3, 'register', 'user', 3, 'email: guest@azurebay.test',  '127.0.0.1'),
(1, 'booking',  'reservation', 1, 'room_id:1',            '127.0.0.1'),
(1, 'check_in', 'reservation', 7, 'room: 401',            '127.0.0.1');
