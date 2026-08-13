<?php
/**
 * AJAX endpoint to check if email already exists.
 * GET /ajax/check-email.php?email=user@example.com
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json; charset=utf-8');

$email = clean_input($_GET['email'] ?? '');

if ($email === '') {
    json_response(['valid' => true, 'message' => '']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_response(['valid' => false, 'message' => 'Invalid email format']);
}

$existing = db_fetch_one('SELECT user_id FROM users WHERE email = ? LIMIT 1', [$email]);

if ($existing) {
    json_response(['valid' => false, 'message' => 'This email is already registered']);
}

json_response(['valid' => true, 'message' => '']);
