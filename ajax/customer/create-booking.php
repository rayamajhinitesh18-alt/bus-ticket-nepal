<?php
/**
 * AJAX: Create a customer booking.
 * POST /ajax/customer/create-booking.php
 */

require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/customer/booking-data.php';
require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed.'], 405);
}

$token = $_POST['csrf_token'] ?? '';
if (!verify_csrf($token)) {
    json_response(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
}

$tripId = (int) ($_POST['trip_id'] ?? 0);
$seatIds = $_POST['seat_ids'] ?? [];

if (!is_array($seatIds)) {
    $seatIds = [];
}

$passengerName  = $_POST['passenger_name'] ?? '';
$passengerPhone = $_POST['passenger_phone'] ?? '';

if ($tripId <= 0) {
    json_response(['success' => false, 'error' => 'Invalid trip.'], 422);
}

$result = customer_create_booking(
    current_user_id(),
    $tripId,
    $seatIds,
    $passengerName,
    $passengerPhone
);

if (!$result['success']) {
    json_response(['success' => false, 'error' => $result['error']], 422);
}

json_response([
    'success'      => true,
    'booking_id'   => $result['booking_id'],
    'booking_code' => $result['booking_code'],
    'redirect_url' => $result['redirect_url'],
    'message'      => 'Booking created successfully.',
]);
