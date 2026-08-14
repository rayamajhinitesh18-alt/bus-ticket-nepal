<?php
/**
 * Optional sample data for development/testing.
 * Creates: owner account, bus owner profile, bus, seats, and a sample trip.
 *
 * Run AFTER seed_admin.php:
 *   php database/seed_sample_data.php
 *
 * Remove or restrict in production.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/customer/seat-layouts.php';

$ownerEmail = 'owner@nepalbus.com';
$ownerPass  = 'Owner@12345';
$layout     = '30_seater';
$seatLabels = seat_layout_all_numbers($layout);

try {
    db()->beginTransaction();

    // --- Owner user ---
    $ownerUser = db_fetch_one('SELECT user_id FROM users WHERE email = ? LIMIT 1', [$ownerEmail]);

    if (!$ownerUser) {
        $hash = password_hash($ownerPass, PASSWORD_DEFAULT);
        db_execute(
            'INSERT INTO users (full_name, email, phone, password_hash, role, status)
             VALUES (?, ?, ?, ?, ?, ?)',
            ['Himalayan Express', $ownerEmail, '9811111111', $hash, 'owner', 'active']
        );
        $ownerUserId = (int) db_last_insert_id();
        echo "Owner user created.\n";
    } else {
        $ownerUserId = (int) $ownerUser['user_id'];
        echo "Owner user already exists.\n";
    }

    // --- Bus owner profile ---
    $busOwner = db_fetch_one('SELECT owner_id FROM bus_owners WHERE user_id = ? LIMIT 1', [$ownerUserId]);

    if (!$busOwner) {
        db_execute(
            'INSERT INTO bus_owners (user_id, company_name, company_address, pan_number, contact_phone, status)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$ownerUserId, 'Himalayan Express Pvt. Ltd.', 'Balaju, Kathmandu', '123456789', '9811111111', 'active']
        );
        $ownerId = (int) db_last_insert_id();
        echo "Bus owner profile created.\n";
    } else {
        $ownerId = (int) $busOwner['owner_id'];
        echo "Bus owner profile already exists.\n";
    }

    // --- Bus ---
    $bus = db_fetch_one('SELECT bus_id FROM buses WHERE bus_number = ? LIMIT 1', ['BA-1-KHA-1001']);

    if (!$bus) {
        db_execute(
            'INSERT INTO buses (owner_id, bus_name, bus_number, bus_type, total_seats, seat_layout, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$ownerId, 'Saptakoshi Deluxe', 'BA-1-KHA-1001', 'AC Sleeper', count($seatLabels), $layout, 'active']
        );
        $busId = (int) db_last_insert_id();
        echo "Bus created.\n";

        foreach ($seatLabels as $index => $seatNumber) {
            $type = ($index % 3 === 0) ? 'aisle' : 'window';
            db_execute(
                'INSERT INTO seats (bus_id, seat_number, seat_type) VALUES (?, ?, ?)',
                [$busId, $seatNumber, $type]
            );
        }
        echo count($seatLabels) . " layout seats created ({$layout}).\n";
    } else {
        $busId = (int) $bus['bus_id'];
        echo "Bus already exists.\n";

        db_execute(
            'UPDATE buses SET total_seats = ?, seat_layout = ? WHERE bus_id = ?',
            [count($seatLabels), $layout, $busId]
        );

        $existingSeats = db_fetch_all(
            'SELECT seat_number FROM seats WHERE bus_id = ?',
            [$busId]
        );
        $existingNumbers = array_column($existingSeats, 'seat_number');

        foreach ($seatLabels as $index => $seatNumber) {
            if (in_array($seatNumber, $existingNumbers, true)) {
                continue;
            }

            $type = ($index % 3 === 0) ? 'aisle' : 'window';
            db_execute(
                'INSERT INTO seats (bus_id, seat_number, seat_type) VALUES (?, ?, ?)',
                [$busId, $seatNumber, $type]
            );
        }

        echo "Bus layout synced to {$layout}.\n";
    }

    // --- Sample trip (Kathmandu → Pokhara) ---
    $route = db_fetch_one(
        "SELECT route_id FROM routes WHERE source = 'Kathmandu' AND destination = 'Pokhara' LIMIT 1"
    );

    if (!$route) {
        throw new RuntimeException('Kathmandu → Pokhara route not found. Import schema.sql first.');
    }

    $trip = db_fetch_one(
        'SELECT trip_id FROM trips WHERE bus_id = ? AND route_id = ? AND travel_date = ? LIMIT 1',
        [$busId, $route['route_id'], date('Y-m-d', strtotime('+3 days'))]
    );

    if (!$trip) {
        db_execute(
            'INSERT INTO trips (bus_id, route_id, travel_date, departure_time, arrival_time, price, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$busId, $route['route_id'], date('Y-m-d', strtotime('+3 days')), '06:30:00', '12:30:00', 1500.00, 'scheduled']
        );
        echo "Sample trip created (Kathmandu → Pokhara, Rs. 1500).\n";
    } else {
        echo "Sample trip already exists.\n";
    }

    db()->commit();

    echo "\nSample data ready.\n";
    echo "Owner login: {$ownerEmail} / {$ownerPass}\n";
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    http_response_code(500);
    echo 'Seed failed: ' . $e->getMessage() . "\n";
}
