<?php
/**
 * AJAX: Approve a submitted payment (admin).
 * POST /ajax/admin/verify-payment.php
 */

require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/admin/payments-data.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Invalid request method.'], 405);
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    json_response(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'], 403);
}

$paymentId = (int) ($_POST['payment_id'] ?? 0);
$notes     = $_POST['verification_notes'] ?? null;

if ($paymentId <= 0) {
    json_response(['success' => false, 'error' => 'Invalid payment selected.'], 400);
}

$result = admin_approve_payment($paymentId, current_user_id(), $notes);

if (!$result['success']) {
    json_response($result, 422);
}

json_response($result);
