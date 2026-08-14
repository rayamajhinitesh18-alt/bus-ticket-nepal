<?php
/**
 * AJAX: Load seat map for a trip.
 * GET /ajax/customer/load-seats.php?trip_id=1
 */

require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/customer/booking-data.php';
require_customer();

$tripId = (int) ($_GET['trip_id'] ?? 0);

if ($tripId <= 0) {
    json_response(['success' => false, 'error' => 'Invalid trip.'], 422);
}

$seatMap = customer_load_seat_map($tripId);

if (!$seatMap) {
    json_response(['success' => false, 'error' => 'Trip is not available for booking.'], 404);
}

json_response([
    'success' => true,
    'data'    => $seatMap,
]);
