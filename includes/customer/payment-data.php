<?php
/**
 * Customer payment — shared queries and payment logic.
 */

require_once __DIR__ . '/booking-data.php';

/** Maximum upload size for payment proof (bytes). */
define('PAYMENT_PROOF_MAX_BYTES', 5 * 1024 * 1024);

/** Allowed MIME types for payment proof uploads. */
define('PAYMENT_PROOF_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
]);

function payment_method_label(string $method): string
{
    return match ($method) {
        'esewa'         => 'eSewa',
        'khalti'        => 'Khalti',
        'fonepay'       => 'Fonepay',
        'bank_transfer' => 'Bank Transfer',
        default         => ucfirst(str_replace('_', ' ', $method)),
    };
}

function payment_method_options(): array
{
    return ['esewa', 'khalti', 'fonepay', 'bank_transfer'];
}

/**
 * QR image asset path for a payment method.
 */
function payment_qr_image(string $method): string
{
    return match ($method) {
        'esewa'         => asset('images/payments/esewa-qr.jpg'),
        'bank_transfer' => asset('images/payments/rbb-qr.jpg'),
        'khalti'        => asset('images/payments/esewa-qr.jpg'),
        'fonepay'       => asset('images/payments/esewa-qr.jpg'),
        default         => asset('images/payments/esewa-qr.jpg'),
    };
}

function customer_get_payment(int $bookingId, int $customerId): ?array
{
    return db_fetch_one(
        "SELECT p.payment_id, p.booking_id, p.payment_method, p.amount, p.transaction_ref,
                p.screenshot_path, p.payment_proof, p.payment_status, p.verified_by, p.verified_at,
                p.verification_notes, p.receipt_number, p.submitted_at, p.created_at,
                bk.booking_code, bk.booking_status, bk.total_amount, bk.total_seats,
                u.full_name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
                t.travel_date, t.departure_time, t.arrival_time,
                r.source, r.destination,
                b.bus_name, b.bus_number,
                (
                    SELECT GROUP_CONCAT(CONCAT(s.seat_number, ' (', bs.passenger_name, ')')
                           ORDER BY s.seat_number SEPARATOR ', ')
                    FROM booking_seats bs
                    INNER JOIN seats s ON s.seat_id = bs.seat_id
                    WHERE bs.booking_id = bk.booking_id
                ) AS seat_details,
                (
                    SELECT GROUP_CONCAT(s.seat_number ORDER BY s.seat_number SEPARATOR ', ')
                    FROM booking_seats bs
                    INNER JOIN seats s ON s.seat_id = bs.seat_id
                    WHERE bs.booking_id = bk.booking_id
                ) AS seat_numbers,
                tk.ticket_id, tk.ticket_number, tk.verification_code, tk.ticket_status
         FROM payments p
         INNER JOIN bookings bk ON bk.booking_id = p.booking_id
         INNER JOIN users u ON u.user_id = bk.customer_id
         INNER JOIN trips t ON t.trip_id = bk.trip_id
         INNER JOIN routes r ON r.route_id = t.route_id
         INNER JOIN buses b ON b.bus_id = t.bus_id
         LEFT JOIN tickets tk ON tk.booking_id = bk.booking_id
         WHERE p.booking_id = ? AND bk.customer_id = ?
         LIMIT 1",
        [$bookingId, $customerId]
    );
}

function customer_payment_can_upload(array $payment): bool
{
    $bookingStatus = $payment['booking_status'] ?? '';
    $paymentStatus = $payment['payment_status'] ?? '';

    if (in_array($bookingStatus, ['cancelled', 'expired', 'confirmed'], true)) {
        return false;
    }

    return in_array($paymentStatus, ['pending', 'rejected'], true);
}

function customer_payment_is_approved(array $payment): bool
{
    return ($payment['payment_status'] ?? '') === 'approved'
        && ($payment['booking_status'] ?? '') === 'confirmed';
}

function customer_update_payment_method(int $bookingId, int $customerId, string $method): array
{
    if (!in_array($method, payment_method_options(), true)) {
        return ['success' => false, 'error' => 'Invalid payment method selected.'];
    }

    $payment = customer_get_payment($bookingId, $customerId);
    if (!$payment) {
        return ['success' => false, 'error' => 'Payment record not found.'];
    }

    if (!customer_payment_can_upload($payment) && ($payment['payment_status'] ?? '') !== 'submitted') {
        return ['success' => false, 'error' => 'Payment method cannot be changed at this stage.'];
    }

    db_execute(
        'UPDATE payments SET payment_method = ? WHERE booking_id = ?',
        [$method, $bookingId]
    );

    return ['success' => true];
}

/**
 * Validate and store a payment proof upload.
 */
function customer_save_payment_proof(int $bookingId, int $customerId, array $file, ?string $transactionRef): array
{
    $payment = customer_get_payment($bookingId, $customerId);
    if (!$payment) {
        return ['success' => false, 'error' => 'Payment record not found.'];
    }

    if (!customer_payment_can_upload($payment)) {
        return ['success' => false, 'error' => 'Payment proof cannot be uploaded for this booking.'];
    }

    $upload = payment_validate_proof_upload($file);
    if (!$upload['success']) {
        return $upload;
    }

    $transactionRef = clean_input($transactionRef ?? '');
    if ($transactionRef === '') {
        return ['success' => false, 'error' => 'Please enter your transaction reference number.'];
    }

    $stored = payment_store_proof_file($upload['tmp_path'], $upload['extension'], $bookingId);
    if (!$stored['success']) {
        return $stored;
    }

    $relativePath = $stored['path'];
    $pdo          = db();

    try {
        $pdo->beginTransaction();

        db_execute(
            'UPDATE payments
             SET payment_proof = ?,
                 screenshot_path = ?,
                 transaction_ref = ?,
                 payment_status = ?,
                 submitted_at = NOW(),
                 verified_by = NULL,
                 verified_at = NULL,
                 verification_notes = NULL
             WHERE booking_id = ?',
            [$relativePath, $relativePath, $transactionRef, 'submitted', $bookingId]
        );

        db_execute(
            'UPDATE bookings SET booking_status = ? WHERE booking_id = ?',
            ['awaiting_verification', $bookingId]
        );

        $pdo->commit();

        return [
            'success'        => true,
            'message'        => 'Payment proof uploaded successfully. Your booking is pending admin verification.',
            'payment_status' => 'submitted',
            'booking_status' => 'awaiting_verification',
            'proof_url'      => url(ltrim($relativePath, '/')),
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (is_file($stored['absolute'])) {
            @unlink($stored['absolute']);
        }

        error_log('Payment proof upload failed: ' . $e->getMessage());

        return ['success' => false, 'error' => 'Unable to save payment proof. Please try again.'];
    }
}

function payment_validate_proof_upload(array $file): array
{
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'error' => 'Please select a payment proof image to upload.'];
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => payment_upload_error_message((int) ($file['error'] ?? 0))];
    }

    if (($file['size'] ?? 0) > PAYMENT_PROOF_MAX_BYTES) {
        return ['success' => false, 'error' => 'File is too large. Maximum allowed size is 5 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']) ?: '';

    if (!isset(PAYMENT_PROOF_MIMES[$mime])) {
        return ['success' => false, 'error' => 'Invalid file type. Only JPG, JPEG, and PNG images are allowed.'];
    }

    $extension = PAYMENT_PROOF_MIMES[$mime];
    if ($extension === 'jpg' && preg_match('/\.jpe?g$/i', (string) ($file['name'] ?? ''))) {
        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) === 'jpeg' ? 'jpeg' : 'jpg';
    }

    return [
        'success'   => true,
        'tmp_path'  => $file['tmp_name'],
        'extension' => $extension,
        'mime'      => $mime,
    ];
}

function payment_upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File is too large. Maximum allowed size is 5 MB.',
        UPLOAD_ERR_PARTIAL                       => 'Upload was interrupted. Please try again.',
        UPLOAD_ERR_NO_FILE                       => 'Please select a payment proof image to upload.',
        default                                  => 'Upload failed. Please try again.',
    };
}

function payment_store_proof_file(string $tmpPath, string $extension, int $bookingId): array
{
    $subdir      = 'payment-proofs';
    $absoluteDir = rtrim(UPLOAD_PATH, '/\\') . DIRECTORY_SEPARATOR . $subdir;

    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0755, true) && !is_dir($absoluteDir)) {
        return ['success' => false, 'error' => 'Unable to create upload directory. Please contact support.'];
    }

    $filename = sprintf(
        'payment_%d_%s_%s.%s',
        $bookingId,
        date('YmdHis'),
        bin2hex(random_bytes(4)),
        $extension
    );

    $absolute = $absoluteDir . DIRECTORY_SEPARATOR . $filename;
    $relative = 'uploads/' . $subdir . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $absolute)) {
        return ['success' => false, 'error' => 'Failed to save uploaded file. Please try again.'];
    }

    return [
        'success'  => true,
        'path'     => $relative,
        'absolute' => $absolute,
    ];
}

function customer_issue_ticket_for_booking(int $bookingId): ?array
{
    $existing = db_fetch_one(
        'SELECT ticket_id, ticket_number, verification_code FROM tickets WHERE booking_id = ? LIMIT 1',
        [$bookingId]
    );

    if ($existing) {
        return $existing;
    }

    $ticketNumber       = generate_ticket_number();
    $verificationCode   = generate_verification_code();

    db_execute(
        'INSERT INTO tickets (booking_id, ticket_number, verification_code, ticket_status)
         VALUES (?, ?, ?, ?)',
        [$bookingId, $ticketNumber, $verificationCode, 'active']
    );

    return [
        'ticket_id'          => (int) db_last_insert_id(),
        'ticket_number'      => $ticketNumber,
        'verification_code'  => $verificationCode,
    ];
}

function customer_get_passengers(int $bookingId): array
{
    return db_fetch_all(
        'SELECT bs.passenger_name, s.seat_number, bs.price
         FROM booking_seats bs
         INNER JOIN seats s ON s.seat_id = bs.seat_id
         WHERE bs.booking_id = ?
         ORDER BY s.seat_number ASC',
        [$bookingId]
    );
}

function customer_ticket_qr_url(string $verificationCode): string
{
    $data = urlencode($verificationCode);

    return 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . $data;
}
