<?php
/**
 * AJAX: Upload payment proof for a booking.
 * POST /ajax/customer/upload-payment-proof.php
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

if ($method !== '' && in_array($method, payment_method_options(), true)) {
    customer_update_payment_method($bookingId, current_user_id(), $method);
}

$file = $_FILES['payment_proof'] ?? [];
$result = customer_save_payment_proof(
    $bookingId,
    current_user_id(),
    $file,
    $_POST['transaction_ref'] ?? ''
);

if (!$result['success']) {
    json_response($result, 422);
}

json_response($result);
