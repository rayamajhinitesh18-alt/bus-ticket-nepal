<?php
/**
 * Application-wide constants and settings.
 */

define('APP_NAME', 'Nepal Bus Ticket');
define('APP_TAGLINE', 'Book bus tickets across Nepal with ease');

// Adjust if your XAMPP virtual host or folder name differs.
define('BASE_URL', 'http://localhost/bus-ticket-nepal/');
define('BASE_PATH', dirname(__DIR__));

define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('UPLOAD_URL', BASE_URL . 'uploads/');

define('SESSION_LIFETIME', 3600); // 1 hour (seconds)
define('TIMEZONE', 'Asia/Kathmandu');

date_default_timezone_set(TIMEZONE);

// Development: show errors. Set display_errors to 0 in production.
error_reporting(E_ALL);
ini_set('display_errors', '1');
