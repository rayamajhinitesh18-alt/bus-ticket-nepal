<?php
require_once __DIR__ . '/includes/init.php';

if (is_logged_in()) {
    auth_logout();
}

session_destroy_all();
redirect(url('login.php'));
