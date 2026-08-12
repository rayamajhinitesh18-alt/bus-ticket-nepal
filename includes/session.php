<?php
/**
 * Secure session configuration and helpers.
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Regenerate session ID (call after login to prevent fixation).
 */
function session_regenerate(): void
{
    session_regenerate_id(true);
}

/**
 * Destroy the current session completely.
 */
function session_destroy_all(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'] ?? '',
            $params['secure'] ?? false,
            $params['httponly'] ?? true
        );
    }

    session_destroy();
}

/**
 * Store authenticated user data in the session.
 */
function session_set_user(array $user): void
{
    session_regenerate();

    $_SESSION['user_id']    = (int) $user['user_id'];
    $_SESSION['full_name']  = $user['full_name'];
    $_SESSION['email']      = $user['email'];
    $_SESSION['role']       = $user['role'];
    $_SESSION['logged_in']  = true;
    $_SESSION['login_time'] = time();
}

/**
 * Clear user session data (logout).
 */
function session_clear_user(): void
{
    unset(
        $_SESSION['user_id'],
        $_SESSION['full_name'],
        $_SESSION['email'],
        $_SESSION['role'],
        $_SESSION['logged_in'],
        $_SESSION['login_time']
    );
}

/**
 * Get a value from the session with optional default.
 */
function session_get(string $key, mixed $default = null): mixed
{
    return $_SESSION[$key] ?? $default;
}
