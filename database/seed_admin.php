<?php
/**
 * One-time seed script for default admin account.
 * Run once in browser: http://localhost/nepal-bus-ticket/database/seed_admin.php
 * Delete or restrict access after use in production.
 */

require_once __DIR__ . '/../includes/init.php';

$adminEmail = 'admin@nepalbus.com';
$adminPass  = 'Admin@12345';

try {
    $existing = db_fetch_one('SELECT user_id FROM users WHERE email = ? LIMIT 1', [$adminEmail]);

    if ($existing) {
        echo '<p style="font-family:sans-serif;color:#856404;">Admin account already exists. No changes made.</p>';
        exit;
    }

    $hash = password_hash($adminPass, PASSWORD_DEFAULT);

    db_execute(
        'INSERT INTO users (full_name, email, phone, password_hash, role, status)
         VALUES (?, ?, ?, ?, ?, ?)',
        ['System Administrator', $adminEmail, '9800000000', $hash, 'admin', 'active']
    );

    echo '<p style="font-family:sans-serif;color:#155724;">Admin account created successfully.</p>';
    echo '<p style="font-family:sans-serif;">Email: <strong>' . e($adminEmail) . '</strong><br>Password: <strong>' . e($adminPass) . '</strong></p>';
    echo '<p style="font-family:sans-serif;color:#721c24;">Change this password after first login. Remove or protect this file in production.</p>';
} catch (Throwable $e) {
    http_response_code(500);
    echo '<p style="font-family:sans-serif;color:#721c24;">Seed failed: ' . e($e->getMessage()) . '</p>';
}
