<?php
/**
 * Role-based authorization guards.
 */

/** Role constants */
define('ROLE_ADMIN', 'admin');
define('ROLE_OWNER', 'owner');
define('ROLE_CUSTOMER', 'customer');

/**
 * Check if the current user has a specific role.
 */
function has_role(string $role): bool
{
    return is_logged_in() && current_user_role() === $role;
}

function is_admin(): bool
{
    return has_role(ROLE_ADMIN);
}

function is_owner(): bool
{
    return has_role(ROLE_OWNER);
}

function is_customer(): bool
{
    return has_role(ROLE_CUSTOMER);
}

/**
 * Require login; redirect to home if not authenticated.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        redirect(url());
    }
}

/**
 * Require a specific role; redirect if unauthorized.
 */
function require_role(string $role): void
{
    require_login();

    if (!has_role($role)) {
        set_flash('danger', 'You do not have permission to access that page.');
        redirect_to_dashboard();
    }
}

function require_admin(): void
{
    require_role(ROLE_ADMIN);
}

function require_owner(): void
{
    require_role(ROLE_OWNER);
}

function require_customer(): void
{
    require_role(ROLE_CUSTOMER);
}

/**
 * Allow access if user has any of the given roles.
 */
function require_any_role(array $roles): void
{
    require_login();

    if (!in_array(current_user_role(), $roles, true)) {
        set_flash('danger', 'You do not have permission to access that page.');
        redirect_to_dashboard();
    }
}

/**
 * Deny access if the user is logged in (e.g. login/register pages).
 */
function require_guest(): void
{
    if (is_logged_in()) {
        redirect_to_dashboard();
    }
}
