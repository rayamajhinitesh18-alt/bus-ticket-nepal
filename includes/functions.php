<?php
/**
 * Shared helper functions used across the application.
 */

/**
 * Sanitize user input for storage (trim + strip tags).
 */
function clean_input(?string $value): string
{
    return trim(strip_tags($value ?? ''));
}

/**
 * Escape output for safe HTML display.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect and stop script execution.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Build an absolute URL from a path relative to BASE_URL.
 */
function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * Build an asset URL (css, js, images).
 */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Store a one-time flash message in the session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the flash message, if any.
 */
function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Render a Bootstrap alert for the current flash message.
 */
function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) {
        return '';
    }

    $type = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true)
        ? $flash['type']
        : 'info';

    return sprintf(
        '<div class="alert alert-%s alert-dismissible fade show" role="alert">%s<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>',
        e($type),
        e($flash['message'])
    );
}

/**
 * Format NPR currency for display.
 */
function format_currency(float|int|string $amount): string
{
    return 'Rs. ' . number_format((float) $amount, 2);
}

/**
 * Format MySQL DATE (Y-m-d) for display.
 */
function format_date(?string $date): string
{
    if (!$date) {
        return '';
    }

    $timestamp = strtotime($date);
    return $timestamp ? date('d M Y', $timestamp) : $date;
}

/**
 * Format MySQL TIME (H:i:s) for display.
 */
function format_time(?string $time): string
{
    if (!$time) {
        return '';
    }

    $timestamp = strtotime($time);
    return $timestamp ? date('g:i A', $timestamp) : $time;
}

/**
 * Generate a unique booking code.
 */
function generate_booking_code(): string
{
    return 'NBT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

/** @deprecated Use generate_booking_code() */
function generate_booking_ref(): string
{
    return generate_booking_code();
}

/**
 * Generate a unique ticket number.
 */
function generate_ticket_number(): string
{
    return 'TKT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Generate a QR verification code for tickets.
 */
function generate_verification_code(): string
{
    return strtoupper(bin2hex(random_bytes(16)));
}

/**
 * Generate a unique receipt number for approved payments.
 */
function generate_receipt_number(): string
{
    return 'RCP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Resolve payment proof file path (prefers payment_proof, falls back to screenshot_path).
 */
function payment_proof_path(?array $payment): ?string
{
    if (!$payment) {
        return null;
    }

    $path = trim((string) ($payment['payment_proof'] ?? ''));
    if ($path !== '') {
        return $path;
    }

    $legacy = trim((string) ($payment['screenshot_path'] ?? ''));

    return $legacy !== '' ? $legacy : null;
}

/**
 * Build a public URL for an uploaded payment proof file.
 */
function payment_proof_url(?array $payment): ?string
{
    $path = payment_proof_path($payment);
    if (!$path) {
        return null;
    }

    return url(ltrim($path, '/'));
}

/**
 * Return JSON response and exit (for AJAX endpoints).
 */
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Verify CSRF token from POST request.
 */
function verify_csrf(?string $token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate or return the session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF input field for forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Pagination metadata for list queries.
 */
function paginate(int $total, int $page, int $perPage = 10): array
{
    $perPage    = max(1, $perPage);
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page       = max(1, min($page, $totalPages));
    $offset     = ($page - 1) * $perPage;

    return [
        'page'        => $page,
        'per_page'    => $perPage,
        'total'       => $total,
        'total_pages' => $totalPages,
        'offset'      => $offset,
    ];
}

/**
 * Format duration in minutes for display (e.g. "6h 30m").
 */
function format_duration(?int $minutes): string
{
    if ($minutes === null || $minutes <= 0) {
        return '—';
    }

    $hours = intdiv($minutes, 60);
    $mins  = $minutes % 60;

    if ($hours > 0 && $mins > 0) {
        return sprintf('%dh %dm', $hours, $mins);
    }

    if ($hours > 0) {
        return sprintf('%dh', $hours);
    }

    return sprintf('%dm', $mins);
}

/**
 * Render Bootstrap pagination links.
 */
function render_pagination(array $pagination, string $baseUrl, array $queryParams = []): string
{
    if ($pagination['total_pages'] <= 1) {
        return '';
    }

    $current = $pagination['page'];
    $total   = $pagination['total_pages'];
    $html    = '<nav aria-label="Page navigation"><ul class="pagination pagination-sm mb-0 justify-content-center">';

    $buildUrl = static function (int $page) use ($baseUrl, $queryParams): string {
        $params = array_merge($queryParams, ['page' => $page]);
        $params = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
        $query  = http_build_query($params);

        return $baseUrl . ($query !== '' ? '?' . $query : '');
    };

    $html .= sprintf(
        '<li class="page-item%s"><a class="page-link" href="%s" data-page="%d">Previous</a></li>',
        $current <= 1 ? ' disabled' : '',
        $current <= 1 ? '#' : e($buildUrl($current - 1)),
        max(1, $current - 1)
    );

    $start = max(1, $current - 2);
    $end   = min($total, $current + 2);

    for ($i = $start; $i <= $end; $i++) {
        $html .= sprintf(
            '<li class="page-item%s"><a class="page-link" href="%s" data-page="%d">%d</a></li>',
            $i === $current ? ' active' : '',
            e($buildUrl($i)),
            $i,
            $i
        );
    }

    $html .= sprintf(
        '<li class="page-item%s"><a class="page-link" href="%s" data-page="%d">Next</a></li>',
        $current >= $total ? ' disabled' : '',
        $current >= $total ? '#' : e($buildUrl($current + 1)),
        min($total, $current + 1)
    );

    $html .= '</ul></nav>';

    return $html;
}

/**
 * Map user status to Bootstrap badge class.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'active', 'scheduled', 'approved', 'confirmed' => 'success',
        'pending', 'awaiting_verification', 'submitted' => 'warning',
        'blocked', 'cancelled', 'inactive', 'rejected', 'suspended', 'expired' => 'danger',
        'completed', 'departed', 'used' => 'secondary',
        default => 'info',
    };
}
