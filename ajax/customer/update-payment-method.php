<?php
/**
 * AJAX: Update payment method for a booking.
 * POST /ajax/customer/update-payment-method.php
 */

require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/customer/payment-data.php';
require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Invalid request method.'], 405);
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    json_response(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
}

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$method    = clean_input($_POST['payment_method'] ?? '');

if ($bookingId <= 0) {
    json_response(['success' => false, 'error' => 'Invalid booking.'], 400);
}

$result = customer_update_payment_method($bookingId, current_user_id(), $method);

if (!$result['success']) {
    json_response($result, 422);
}

json_response([
    'success'  => true,
    'message'  => 'Payment method updated.',
    'qr_image' => payment_qr_image($method),
]);
