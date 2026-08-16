-- ============================================================
-- Nepal Bus Ticket Booking System - Database Schema v2
-- Engine: MySQL / MariaDB (XAMPP)
--
-- Supports: Customer, Bus Owner, Admin roles
-- Workflow: Search → Book → Pay (QR) → Upload Screenshot →
--           Admin Verify → Ticket → QR Verification
--
-- Import via phpMyAdmin or:
--   mysql -u root < database/schema.sql
--
-- WARNING: Drops and recreates all tables. Use only on dev/fresh install.
-- ============================================================

CREATE DATABASE IF NOT EXISTS nepal_bus_ticket
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE nepal_bus_ticket;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS booking_seats;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS seats;
DROP TABLE IF EXISTS trips;
DROP TABLE IF EXISTS buses;
DROP TABLE IF EXISTS routes;
DROP TABLE IF EXISTS bus_owners;
DROP TABLE IF EXISTS users;

-- Legacy table name from v1 (safe to drop if present)
DROP TABLE IF EXISTS schedules;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 1. USERS
-- Roles: customer | owner | admin
-- ============================================================
CREATE TABLE users (
    user_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(100)  NOT NULL,
    email          VARCHAR(150)  NOT NULL,
    phone          VARCHAR(20)   NOT NULL,
    password_hash  VARCHAR(255)  NOT NULL,
    role           ENUM('admin', 'owner', 'customer') NOT NULL DEFAULT 'customer',
    status         ENUM('active', 'blocked', 'pending') NOT NULL DEFAULT 'active',
    profile_image  VARCHAR(255)  DEFAULT NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_users_email (email),
    INDEX idx_users_role (role),
    INDEX idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='All system accounts: customers, bus owners, and admins';

-- ============================================================
-- 2. BUS OWNERS
-- One profile per owner user; holds operator/company details
-- ============================================================
CREATE TABLE bus_owners (
    owner_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    company_name     VARCHAR(150)  NOT NULL,
    company_address  VARCHAR(255)  DEFAULT NULL,
    pan_number       VARCHAR(20)   DEFAULT NULL,
    contact_phone    VARCHAR(20)   NOT NULL,
    status           ENUM('pending', 'active', 'suspended', 'rejected') NOT NULL DEFAULT 'pending',
    created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_bus_owners_user (user_id),
    INDEX idx_bus_owners_status (status),

    CONSTRAINT fk_bus_owners_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Bus operator profiles linked to owner user accounts';

-- ============================================================
-- 3. BUSES
-- Each bus belongs to exactly one bus owner
-- ============================================================
CREATE TABLE buses (
    bus_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id       INT UNSIGNED NOT NULL,
    bus_name       VARCHAR(100)  NOT NULL,
    bus_number     VARCHAR(30)   NOT NULL,
    bus_type       ENUM('AC Seater', 'Non-AC Seater', 'AC Sleeper', 'Non-AC Sleeper') NOT NULL,
    total_seats    INT UNSIGNED  NOT NULL DEFAULT 40,
    seat_layout    ENUM('30_seater', '42_seater', 'luxury') NOT NULL DEFAULT '42_seater',
    status         ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_buses_number (bus_number),
    INDEX idx_buses_owner (owner_id),
    INDEX idx_buses_status (status),

    CONSTRAINT fk_buses_owner
        FOREIGN KEY (owner_id) REFERENCES bus_owners(owner_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Physical buses operated by a bus owner';

-- ============================================================
-- 4. ROUTES
-- Real Nepal intercity routes — sourced from MySQL, not JS
-- ============================================================
CREATE TABLE routes (
    route_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    source           VARCHAR(100) NOT NULL,
    destination      VARCHAR(100) NOT NULL,
    distance_km      DECIMAL(7,2) DEFAULT NULL,
    duration_minutes INT UNSIGNED DEFAULT NULL COMMENT 'Estimated travel duration',
    status           ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_routes_pair (source, destination),
    INDEX idx_routes_status (status),
    INDEX idx_routes_search (source, destination, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Intercity routes across Nepal';

-- ============================================================
-- 5. TRIPS  (formerly "schedules")
-- A bus running a route on a specific date/time at a set price
-- Price always comes from this table — never from JavaScript
-- ============================================================
CREATE TABLE trips (
    trip_id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bus_id           INT UNSIGNED NOT NULL,
    route_id         INT UNSIGNED NOT NULL,
    travel_date      DATE         NOT NULL,
    departure_time   TIME         NOT NULL,
    arrival_time     TIME         NOT NULL,
    price            DECIMAL(10,2) NOT NULL COMMENT 'Per-seat price in NPR',
    status           ENUM('scheduled', 'cancelled', 'completed', 'departed') NOT NULL DEFAULT 'scheduled',
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_trips_search (travel_date, route_id, status),
    INDEX idx_trips_bus_date (bus_id, travel_date),
    INDEX idx_trips_route (route_id),

    CONSTRAINT fk_trips_bus
        FOREIGN KEY (bus_id) REFERENCES buses(bus_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_trips_route
        FOREIGN KEY (route_id) REFERENCES routes(route_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Scheduled bus departures with authoritative pricing';

-- ============================================================
-- 6. SEATS
-- Physical seat layout per bus (not per trip)
-- ============================================================
CREATE TABLE seats (
    seat_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bus_id       INT UNSIGNED NOT NULL,
    seat_number  VARCHAR(10)  NOT NULL,
    seat_type    ENUM('window', 'aisle', 'sleeper') NOT NULL DEFAULT 'window',
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_bus_seat (bus_id, seat_number),
    INDEX idx_seats_bus (bus_id),

    CONSTRAINT fk_seats_bus
        FOREIGN KEY (bus_id) REFERENCES buses(bus_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Seat map belonging to a bus';

-- ============================================================
-- 7. BOOKINGS
-- Customer reservation for a trip; expires if payment not completed
-- ============================================================
CREATE TABLE bookings (
    booking_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_code     VARCHAR(20)  NOT NULL COMMENT 'Human-readable code e.g. NBT-20260810-A1B2',
    customer_id      INT UNSIGNED NOT NULL,
    trip_id          INT UNSIGNED NOT NULL,
    total_seats      INT UNSIGNED NOT NULL,
    total_amount     DECIMAL(10,2) NOT NULL COMMENT 'Sum of seat prices at booking time',
    booking_status   ENUM(
        'pending',               -- seats held, awaiting payment upload
        'awaiting_verification', -- payment screenshot submitted
        'confirmed',             -- admin approved payment; ticket issued
        'expired',               -- reservation timed out
        'cancelled'              -- manually cancelled
    ) NOT NULL DEFAULT 'pending',
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at       DATETIME     NOT NULL COMMENT 'Auto-expire abandoned reservations',
    confirmed_at     DATETIME     NULL DEFAULT NULL,
    cancelled_at     DATETIME     NULL DEFAULT NULL,

    UNIQUE KEY uniq_bookings_code (booking_code),
    INDEX idx_bookings_customer (customer_id),
    INDEX idx_bookings_trip (trip_id),
    INDEX idx_bookings_status (booking_status),
    INDEX idx_bookings_expires (expires_at, booking_status),

    CONSTRAINT fk_bookings_customer
        FOREIGN KEY (customer_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bookings_trip
        FOREIGN KEY (trip_id) REFERENCES trips(trip_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Customer booking for one trip; payment tracked separately';

-- ============================================================
-- 8. BOOKING SEATS
-- Links seats to a booking; prevents double-booking per trip
--
-- IMPORTANT: uniq_trip_seat blocks the same seat on the same trip.
-- When a booking expires/is cancelled, DELETE its booking_seats
-- rows (via CASCADE on booking delete) to release the seat.
-- ============================================================
CREATE TABLE booking_seats (
    booking_seat_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id       INT UNSIGNED NOT NULL,
    trip_id          INT UNSIGNED NOT NULL,
    seat_id          INT UNSIGNED NOT NULL,
    price            DECIMAL(10,2) NOT NULL COMMENT 'Price locked at booking time from trips.price',
    passenger_name   VARCHAR(100) DEFAULT NULL,
    passenger_age    TINYINT UNSIGNED DEFAULT NULL,
    passenger_gender ENUM('male', 'female', 'other') DEFAULT NULL,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_trip_seat (trip_id, seat_id),
    INDEX idx_booking_seats_booking (booking_id),
    INDEX idx_booking_seats_trip (trip_id),

    CONSTRAINT fk_booking_seats_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_booking_seats_trip
        FOREIGN KEY (trip_id) REFERENCES trips(trip_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_booking_seats_seat
        FOREIGN KEY (seat_id) REFERENCES seats(seat_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Seats assigned to a booking; enforces no double booking';

-- ============================================================
-- 9. PAYMENTS
-- One payment record per booking; admin must verify (never customer)
-- ============================================================
CREATE TABLE payments (
    payment_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id       INT UNSIGNED NOT NULL,
    payment_method   ENUM('esewa', 'khalti', 'fonepay', 'bank_transfer') NOT NULL DEFAULT 'esewa',
    amount           DECIMAL(10,2) NOT NULL,
    transaction_ref  VARCHAR(100) DEFAULT NULL COMMENT 'Customer-entered reference/transaction ID',
    screenshot_path  VARCHAR(255) DEFAULT NULL COMMENT 'Legacy uploaded proof path (use payment_proof)',
    payment_proof    VARCHAR(255) DEFAULT NULL COMMENT 'Uploaded payment proof image path',
    payment_status   ENUM(
        'pending',    -- awaiting customer screenshot upload
        'submitted',  -- screenshot uploaded, awaiting admin review
        'approved',   -- admin verified — triggers ticket generation
        'rejected',   -- admin rejected the payment proof
        'refunded'
    ) NOT NULL DEFAULT 'pending',
    verified_by         INT UNSIGNED DEFAULT NULL COMMENT 'Admin user_id who approved/rejected',
    verified_at         DATETIME     NULL DEFAULT NULL,
    verification_notes  TEXT         NULL DEFAULT NULL COMMENT 'Admin notes on verification decision',
    receipt_number      VARCHAR(30)  NULL DEFAULT NULL COMMENT 'Generated when payment is approved',
    submitted_at        DATETIME     NULL DEFAULT NULL COMMENT 'When customer uploaded screenshot',
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_payments_booking (booking_id),
    INDEX idx_payments_status (payment_status),
    INDEX idx_payments_verified_by (verified_by),
    UNIQUE KEY uniq_payments_receipt (receipt_number),

    CONSTRAINT fk_payments_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_payments_verified_by
        FOREIGN KEY (verified_by) REFERENCES users(user_id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Payment proof and admin verification; ticket issued only after approved';

-- ============================================================
-- 10. TICKETS
-- Generated ONLY after payment_status = approved
-- ============================================================
CREATE TABLE tickets (
    ticket_id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id         INT UNSIGNED NOT NULL,
    ticket_number      VARCHAR(25)  NOT NULL COMMENT 'Display number e.g. TKT-20260810-XXXX',
    verification_code  VARCHAR(64)  NOT NULL COMMENT 'Embedded in QR for scan verification',
    ticket_status      ENUM('active', 'used', 'cancelled', 'expired') NOT NULL DEFAULT 'active',
    issued_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_tickets_booking (booking_id),
    UNIQUE KEY uniq_tickets_number (ticket_number),
    UNIQUE KEY uniq_tickets_verification (verification_code),
    INDEX idx_tickets_status (ticket_status),

    CONSTRAINT fk_tickets_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Digital ticket issued after admin payment approval';

-- ============================================================
-- 11. NOTIFICATIONS
-- In-app alerts for booking/payment/ticket events
-- ============================================================
CREATE TABLE notifications (
    notification_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           INT UNSIGNED NOT NULL,
    notification_type ENUM(
        'booking_created',
        'payment_submitted',
        'payment_approved',
        'payment_rejected',
        'ticket_issued',
        'booking_expired',
        'booking_cancelled',
        'trip_reminder',
        'general'
    ) NOT NULL DEFAULT 'general',
    message           TEXT         NOT NULL,
    is_read           TINYINT(1)   NOT NULL DEFAULT 0,
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_notifications_user (user_id, is_read),
    INDEX idx_notifications_created (created_at),

    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='User notifications for booking workflow events';

-- ============================================================
-- SEED DATA: Real Nepal routes (active)
-- ============================================================
INSERT INTO routes (source, destination, distance_km, duration_minutes, status) VALUES
('Kathmandu',  'Pokhara',     200.00, 360, 'active'),
('Kathmandu',  'Chitwan',     150.00, 270, 'active'),
('Kathmandu',  'Butwal',      260.00, 420, 'active'),
('Kathmandu',  'Biratnagar',  390.00, 600, 'active'),
('Kathmandu',  'Nepalgunj',   520.00, 720, 'active'),
('Kathmandu',  'Dhangadhi',   630.00, 840, 'active'),
('Kathmandu',  'Bharatpur',   145.00, 270, 'active'),
('Kathmandu',  'Hetauda',     132.00, 240, 'active'),
('Kathmandu',  'Dharan',      370.00, 570, 'active'),
('Kathmandu',  'Janakpur',    390.00, 600, 'active'),
('Pokhara',    'Kathmandu',   200.00, 360, 'active'),
('Pokhara',    'Chitwan',     100.00, 180, 'active'),
('Pokhara',    'Butwal',      180.00, 300, 'active'),
('Pokhara',    'Nepalgunj',   280.00, 480, 'active'),
('Chitwan',    'Kathmandu',   150.00, 270, 'active'),
('Chitwan',    'Pokhara',     100.00, 180, 'active'),
('Biratnagar', 'Kathmandu',   390.00, 600, 'active'),
('Biratnagar', 'Dharan',       45.00,  90, 'active'),
('Butwal',     'Kathmandu',   260.00, 420, 'active'),
('Nepalgunj',  'Kathmandu',   520.00, 720, 'active');
