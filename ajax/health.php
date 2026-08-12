<?php
/**
 * AJAX health check endpoint.
 * GET /ajax/health.php
 */

require_once __DIR__ . '/../includes/init.php';

$connected = false;
$error     = null;

try {
    $connected = db_is_connected();
} catch (Throwable $e) {
    $error = $e->getMessage();
}

json_response([
    'success'   => $connected,
    'app'       => APP_NAME,
    'database'  => DB_NAME,
    'connected' => $connected,
    'error'     => $error,
    'timestamp' => date('c'),
]);
