<?php
/**
 * Authentication — login, logout, registration helpers.
 */

/**
 * Is any user currently logged in?
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['logged_in']) && !empty($_SESSION['user_id']);
}

/**
 * Get the currently logged-in user's ID.
 */
function current_user_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['user_id'] : null;
}

/**
 * Get the currently logged-in user's role.
 */
function current_user_role(): ?string
{
    return is_logged_in() ? ($_SESSION['role'] ?? null) : null;
}

/**
 * Get basic profile info from the session.
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'user_id'   => (int) $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'] ?? '',
        'email'     => $_SESSION['email'] ?? '',
        'role'      => $_SESSION['role'] ?? '',
    ];
}

/**
 * Attempt login with email and password.
 * Returns user row on success, null on failure.
 */
function auth_login(string $email, string $password): ?array
{
    $email = clean_input($email);

    if ($email === '' || $password === '') {
        return null;
    }

    $user = db_fetch_one(
        'SELECT user_id, full_name, email, password_hash, role, status
         FROM users
         WHERE email = ?
         LIMIT 1',
        [$email]
    );

    if (!$user) {
        return null;
    }

    if ($user['status'] !== 'active') {
        return null;
    }

    if (!password_verify($password, $user['password_hash'])) {
        return null;
    }

    unset($user['password_hash']);
    session_set_user($user);

    return $user;
}

/**
 * Log out the current user.
 */
function auth_logout(): void
{
    session_clear_user();
    session_regenerate();
}

/**
 * Register a new customer account.
 * Returns the new user ID on success, or throws on duplicate email.
 */
function auth_register_customer(
    string $fullName,
    string $email,
    string $phone,
    string $password
): int {
    $fullName = clean_input($fullName);
    $email    = clean_input($email);
    $phone    = clean_input($phone);

    if ($fullName === '' || $email === '' || $phone === '' || $password === '') {
        throw new InvalidArgumentException('All fields are required.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Invalid email address.');
    }

    if (strlen($password) < 8) {
        throw new InvalidArgumentException('Password must be at least 8 characters.');
    }

    $existing = db_fetch_one('SELECT user_id FROM users WHERE email = ? LIMIT 1', [$email]);
    if ($existing) {
        throw new RuntimeException('An account with this email already exists.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    db_execute(
        'INSERT INTO users (full_name, email, phone, password_hash, role, status)
         VALUES (?, ?, ?, ?, ?, ?)',
        [$fullName, $email, $phone, $hash, 'customer', 'active']
    );

    return (int) db_last_insert_id();
}

/**
 * Redirect logged-in users to their role dashboard.
 */
function redirect_to_dashboard(): never
{
    $role = current_user_role();

    match ($role) {
        'admin'    => redirect(url('admin/')),
        'owner'    => redirect(url('owner/')),
        'customer' => redirect(url('customer/')),
        default    => redirect(url()),
    };
}
