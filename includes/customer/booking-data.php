<?php
/**
 * Customer booking — shared queries and booking logic.
 */

require_once __DIR__ . '/seat-layouts.php';

/**
 * Human-readable booking status labels.
 */
function booking_status_label(string $status): string
{
    return match ($status) {
        'pending'               => 'Pending Payment',
        'awaiting_verification' => 'Awaiting Verification',
        'confirmed'             => 'Confirmed',
        'expired'               => 'Expired',
        'cancelled'             => 'Cancelled',
        default                 => ucfirst(str_replace('_', ' ', $status)),
    };
}

function payment_status_label(string $status): string
{
    return match ($status) {
        'pending'   => 'Pending',
        'submitted' => 'Submitted',
        'approved'  => 'Approved',
        'rejected'  => 'Rejected',
        'refunded'  => 'Refunded',
        default     => ucfirst($status),
    };
}

function customer_active_route_cities(): array
{
    $rows = db_fetch_all(
        "SELECT DISTINCT source AS city FROM routes WHERE status = 'active'
         UNION
         SELECT DISTINCT destination AS city FROM routes WHERE status = 'active'
         ORDER BY city ASC"
    );

    return array_column($rows, 'city');
}

function customer_route_pairs(): array
{
    return db_fetch_all(
        "SELECT route_id, source, destination
         FROM routes
         WHERE status = 'active'
         ORDER BY source ASC, destination ASC"
    );
}

function customer_search_trips(string $source, string $destination, string $travelDate): array
{
    $sql = "SELECT t.trip_id, t.travel_date, t.departure_time, t.arrival_time, t.price,
                   b.bus_id, b.bus_name, b.bus_number, b.total_seats, b.seat_layout,
                   r.route_id, r.source, r.destination,
                   (
                       b.total_seats - COALESCE((
                           SELECT COUNT(DISTINCT bs.seat_id)
                           FROM booking_seats bs
                           INNER JOIN bookings bk ON bk.booking_id = bs.booking_id
                           WHERE bs.trip_id = t.trip_id
                             AND bk.booking_status IN ('pending', 'awaiting_verification', 'confirmed')
                       ), 0)
                   ) AS available_seats
            FROM trips t
            INNER JOIN routes r ON r.route_id = t.route_id
            INNER JOIN buses b ON b.bus_id = t.bus_id
            WHERE r.source = ?
              AND r.destination = ?
              AND t.travel_date = ?
              AND r.status = 'active'
              AND b.status = 'active'
              AND t.status = 'scheduled'
            ORDER BY t.departure_time ASC";

    return db_fetch_all($sql, [$source, $destination, $travelDate]);
}

function customer_get_bookable_trip(int $tripId): ?array
{
    return db_fetch_one(
        "SELECT t.trip_id, t.travel_date, t.departure_time, t.arrival_time, t.price, t.status AS trip_status,
                b.bus_id, b.bus_name, b.bus_number, b.total_seats, b.seat_layout, b.status AS bus_status,
                r.route_id, r.source, r.destination, r.status AS route_status
         FROM trips t
         INNER JOIN routes r ON r.route_id = t.route_id
         INNER JOIN buses b ON b.bus_id = t.bus_id
         WHERE t.trip_id = ?
         LIMIT 1",
        [$tripId]
    );
}

function customer_trip_is_bookable(array $trip): bool
{
    return $trip['trip_status'] === 'scheduled'
        && $trip['bus_status'] === 'active'
        && $trip['route_status'] === 'active'
        && $trip['travel_date'] >= date('Y-m-d');
}

/**
 * Ensure seats table has all layout seats for a bus.
 */
function customer_sync_bus_seats(int $busId, string $layout): void
{
    if (!seat_layout_is_valid($layout)) {
        $layout = '42_seater';
    }

    $expected = seat_layout_all_numbers($layout);
    $existing = db_fetch_all(
        'SELECT seat_number FROM seats WHERE bus_id = ?',
        [$busId]
    );
    $existingNumbers = array_column($existing, 'seat_number');

    foreach ($expected as $index => $seatNumber) {
        if (in_array($seatNumber, $existingNumbers, true)) {
            continue;
        }

        $type = ($index % 3 === 0) ? 'aisle' : 'window';
        db_execute(
            'INSERT INTO seats (bus_id, seat_number, seat_type) VALUES (?, ?, ?)',
            [$busId, $seatNumber, $type]
        );
    }

    $totalSeats = count($expected);
    db_execute(
        'UPDATE buses SET total_seats = ?, seat_layout = ? WHERE bus_id = ?',
        [$totalSeats, $layout, $busId]
    );
}

function customer_get_booked_seat_ids(int $tripId): array
{
    $rows = db_fetch_all(
        "SELECT DISTINCT bs.seat_id
         FROM booking_seats bs
         INNER JOIN bookings bk ON bk.booking_id = bs.booking_id
         WHERE bs.trip_id = ?
           AND bk.booking_status IN ('pending', 'awaiting_verification', 'confirmed')",
        [$tripId]
    );

    return array_map('intval', array_column($rows, 'seat_id'));
}

function customer_load_seat_map(int $tripId): ?array
{
    $trip = customer_get_bookable_trip($tripId);
    if (!$trip || !customer_trip_is_bookable($trip)) {
        return null;
    }

    $layout = $trip['seat_layout'] ?? '42_seater';
    if (!seat_layout_is_valid($layout)) {
        $layout = '42_seater';
    }

    customer_sync_bus_seats((int) $trip['bus_id'], $layout);

    $definitions = seat_layout_definitions()[$layout];
    $seatsInDb   = db_fetch_all(
        'SELECT seat_id, seat_number, seat_type FROM seats WHERE bus_id = ? ORDER BY seat_id ASC',
        [(int) $trip['bus_id']]
    );
    $seatsByNumber = [];
    foreach ($seatsInDb as $seat) {
        $seatsByNumber[$seat['seat_number']] = $seat;
    }

    $bookedIds = customer_get_booked_seat_ids($tripId);
    $rows      = [];

    foreach ($definitions['rows'] as $row) {
        $rowData = ['left' => [], 'right' => []];

        foreach (['left', 'right'] as $side) {
            foreach ($row[$side] as $seatNumber) {
                $dbSeat = $seatsByNumber[$seatNumber] ?? null;
                if (!$dbSeat) {
                    continue;
                }

                $seatId  = (int) $dbSeat['seat_id'];
                $booked  = in_array($seatId, $bookedIds, true);
                $rowData[$side][] = [
                    'seat_id'     => $seatId,
                    'seat_number' => $seatNumber,
                    'seat_type'   => $dbSeat['seat_type'],
                    'status'      => $booked ? 'booked' : 'available',
                    'price'       => (float) $trip['price'],
                ];
            }
        }

        $rows[] = $rowData;
    }

    return [
        'trip_id'     => (int) $trip['trip_id'],
        'bus_name'    => $trip['bus_name'],
        'bus_number'  => $trip['bus_number'],
        'route'       => $trip['source'] . ' → ' . $trip['destination'],
        'travel_date' => $trip['travel_date'],
        'departure'   => $trip['departure_time'],
        'arrival'     => $trip['arrival_time'],
        'price'       => (float) $trip['price'],
        'layout'      => $layout,
        'layout_label'=> seat_layout_label($layout),
        'rows'        => $rows,
    ];
}

function customer_bookings_build_filters(int $customerId, string $search): array
{
    $where  = ['bk.customer_id = ?'];
    $params = [$customerId];

    if ($search !== '') {
        $where[]  = '(bk.booking_code LIKE ? OR r.source LIKE ? OR r.destination LIKE ? OR b.bus_name LIKE ?)';
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    return [
        'sql'    => implode(' AND ', $where),
        'params' => $params,
    ];
}

function customer_bookings_fetch(int $customerId, string $search, int $page, int $perPage = 10): array
{
    $filters    = customer_bookings_build_filters($customerId, $search);
    $countSql   = 'SELECT COUNT(*) AS cnt
                   FROM bookings bk
                   INNER JOIN trips t ON t.trip_id = bk.trip_id
                   INNER JOIN routes r ON r.route_id = t.route_id
                   INNER JOIN buses b ON b.bus_id = t.bus_id
                   WHERE ' . $filters['sql'];
    $total      = (int) db_fetch_one($countSql, $filters['params'])['cnt'];
    $pagination = paginate($total, $page, $perPage);

    $sql = "SELECT bk.booking_id, bk.booking_code, bk.total_seats, bk.total_amount,
                   bk.booking_status, bk.created_at,
                   t.travel_date, t.departure_time,
                   r.source, r.destination,
                   b.bus_name,
                   p.payment_id, p.payment_status, p.payment_proof, p.screenshot_path,
                   p.verification_notes,
                   (
                       SELECT GROUP_CONCAT(s.seat_number ORDER BY s.seat_number SEPARATOR ', ')
                       FROM booking_seats bs
                       INNER JOIN seats s ON s.seat_id = bs.seat_id
                       WHERE bs.booking_id = bk.booking_id
                   ) AS seat_numbers
            FROM bookings bk
            INNER JOIN trips t ON t.trip_id = bk.trip_id
            INNER JOIN routes r ON r.route_id = t.route_id
            INNER JOIN buses b ON b.bus_id = t.bus_id
            LEFT JOIN payments p ON p.booking_id = bk.booking_id
            WHERE {$filters['sql']}
            ORDER BY bk.created_at DESC
            LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}";

    $rows = db_fetch_all($sql, $filters['params']);

    return [
        'rows'       => $rows,
        'pagination' => $pagination,
    ];
}

function customer_get_booking(int $bookingId, int $customerId): ?array
{
    return db_fetch_one(
        "SELECT bk.booking_id, bk.booking_code, bk.total_seats, bk.total_amount,
                bk.booking_status, bk.created_at,
                u.full_name AS customer_name, u.phone AS customer_phone,
                t.travel_date, t.departure_time, t.arrival_time,
                r.source, r.destination,
                b.bus_name, b.bus_number,
                p.payment_status,
                (
                    SELECT GROUP_CONCAT(s.seat_number ORDER BY s.seat_number SEPARATOR ', ')
                    FROM booking_seats bs
                    INNER JOIN seats s ON s.seat_id = bs.seat_id
                    WHERE bs.booking_id = bk.booking_id
                ) AS seat_numbers
         FROM bookings bk
         INNER JOIN users u ON u.user_id = bk.customer_id
         INNER JOIN trips t ON t.trip_id = bk.trip_id
         INNER JOIN routes r ON r.route_id = t.route_id
         INNER JOIN buses b ON b.bus_id = t.bus_id
         LEFT JOIN payments p ON p.booking_id = bk.booking_id
         WHERE bk.booking_id = ? AND bk.customer_id = ?
         LIMIT 1",
        [$bookingId, $customerId]
    );
}

function customer_create_booking(
    int $customerId,
    int $tripId,
    array $seatIds,
    string $passengerName,
    string $passengerPhone
): array {
    $passengerName  = clean_input($passengerName);
    $passengerPhone = clean_input($passengerPhone);
    $seatIds        = array_values(array_unique(array_map('intval', $seatIds)));

    if ($passengerName === '') {
        return ['success' => false, 'error' => 'Passenger name is required.'];
    }

    if ($passengerPhone === '' || !preg_match('/^[0-9+\-\s]{7,20}$/', $passengerPhone)) {
        return ['success' => false, 'error' => 'A valid phone number is required.'];
    }

    if (empty($seatIds)) {
        return ['success' => false, 'error' => 'Please select at least one seat.'];
    }

    $pdo = db();

    try {
        $pdo->beginTransaction();

        $trip = db_fetch_one(
            "SELECT t.trip_id, t.price, t.status AS trip_status, t.travel_date,
                    b.bus_id, b.status AS bus_status,
                    r.status AS route_status
             FROM trips t
             INNER JOIN buses b ON b.bus_id = t.bus_id
             INNER JOIN routes r ON r.route_id = t.route_id
             WHERE t.trip_id = ?
             FOR UPDATE",
            [$tripId]
        );

        if (!$trip) {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'Trip not found.'];
        }

        if ($trip['trip_status'] !== 'scheduled') {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'This trip is no longer available for booking.'];
        }

        if ($trip['bus_status'] !== 'active' || $trip['route_status'] !== 'active') {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'This trip cannot be booked at this time.'];
        }

        if ($trip['travel_date'] < date('Y-m-d')) {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'Cannot book trips in the past.'];
        }

        $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
        $seatParams   = array_merge([(int) $trip['bus_id']], $seatIds);
        $validSeats   = db_fetch_all(
            "SELECT seat_id, seat_number FROM seats WHERE bus_id = ? AND seat_id IN ({$placeholders})",
            $seatParams
        );

        if (count($validSeats) !== count($seatIds)) {
            $pdo->rollBack();
            return ['success' => false, 'error' => 'One or more selected seats are invalid.'];
        }

        $booked = customer_get_booked_seat_ids($tripId);
        foreach ($seatIds as $seatId) {
            if (in_array($seatId, $booked, true)) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'One or more selected seats are no longer available.'];
            }
        }

        $pricePerSeat = (float) $trip['price'];
        $totalSeats   = count($seatIds);
        $totalAmount  = $pricePerSeat * $totalSeats;
        $bookingCode  = generate_booking_code();
        $expiresAt    = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        db_execute(
            'INSERT INTO bookings (booking_code, customer_id, trip_id, total_seats, total_amount, booking_status, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$bookingCode, $customerId, $tripId, $totalSeats, $totalAmount, 'pending', $expiresAt]
        );

        $bookingId = (int) db_last_insert_id();

        foreach ($seatIds as $seatId) {
            db_execute(
                'INSERT INTO booking_seats (booking_id, trip_id, seat_id, price, passenger_name)
                 VALUES (?, ?, ?, ?, ?)',
                [$bookingId, $tripId, $seatId, $pricePerSeat, $passengerName]
            );
        }

        db_execute(
            'INSERT INTO payments (booking_id, payment_method, amount, payment_status)
             VALUES (?, ?, ?, ?)',
            [$bookingId, 'esewa', $totalAmount, 'pending']
        );

        $pdo->commit();

        return [
            'success'      => true,
            'booking_id'   => $bookingId,
            'booking_code' => $bookingCode,
            'redirect_url' => url('customer/booking-confirmation.php?booking_id=' . $bookingId),
        ];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ((int) $e->getCode() === 23000) {
            return ['success' => false, 'error' => 'One or more seats were just booked by another customer. Please try again.'];
        }

        error_log('Booking failed: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Unable to complete booking. Please try again.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Booking failed: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Unable to complete booking. Please try again.'];
    }
}

function customer_validate_search_input(string $source, string $destination, string $travelDate): ?string
{
    if ($source === '' || $destination === '') {
        return 'Please select origin and destination.';
    }

    if (strcasecmp($source, $destination) === 0) {
        return 'Origin and destination cannot be the same.';
    }

    if ($travelDate === '') {
        return 'Please select a travel date.';
    }

    $date = DateTime::createFromFormat('Y-m-d', $travelDate);
    if (!$date || $date->format('Y-m-d') !== $travelDate) {
        return 'Invalid travel date.';
    }

    if ($travelDate < date('Y-m-d')) {
        return 'Travel date cannot be in the past.';
    }

    $route = db_fetch_one(
        "SELECT route_id FROM routes WHERE source = ? AND destination = ? AND status = 'active' LIMIT 1",
        [$source, $destination]
    );

    if (!$route) {
        return 'No active route found for the selected cities.';
    }

    return null;
}
