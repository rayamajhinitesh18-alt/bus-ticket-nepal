<?php
/**
 * Admin payment management — shared queries and verification logic.
 */

require_once __DIR__ . '/../customer/payment-data.php';

function admin_payments_tab_status(string $tab): string
{
    return match ($tab) {
        'verified' => 'approved',
        'rejected' => 'rejected',
        default    => 'submitted',
    };
}

function admin_payments_build_filters(string $tab, string $search): array
{
    $status = admin_payments_tab_status($tab);
    $where  = ['p.payment_status = ?'];
    $params = [$status];

    if ($search !== '') {
        $where[]  = '(bk.booking_code LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR p.transaction_ref LIKE ?)';
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    return [
        'sql'    => implode(' AND ', $where),
        'params' => $params,
    ];
}

function admin_payments_fetch(string $tab, string $search, int $page, int $perPage = 10): array
{
    $filters    = admin_payments_build_filters($tab, $search);
    $countSql   = 'SELECT COUNT(*) AS cnt
                   FROM payments p
                   INNER JOIN bookings bk ON bk.booking_id = p.booking_id
                   INNER JOIN users u ON u.user_id = bk.customer_id
                   WHERE ' . $filters['sql'];
    $total      = (int) db_fetch_one($countSql, $filters['params'])['cnt'];
    $pagination = paginate($total, $page, $perPage);

    $sql = "SELECT p.payment_id, p.booking_id, p.payment_method, p.amount, p.transaction_ref,
                   p.screenshot_path, p.payment_proof, p.payment_status, p.submitted_at,
                   p.verified_at, p.verification_notes, p.receipt_number,
                   bk.booking_code, bk.booking_status, bk.total_seats, bk.total_amount, bk.created_at AS booking_date,
                   u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                   t.travel_date, t.departure_time,
                   r.source, r.destination,
                   b.bus_name,
                   verifier.full_name AS verified_by_name
            FROM payments p
            INNER JOIN bookings bk ON bk.booking_id = p.booking_id
            INNER JOIN users u ON u.user_id = bk.customer_id
            INNER JOIN trips t ON t.trip_id = bk.trip_id
            INNER JOIN routes r ON r.route_id = t.route_id
            INNER JOIN buses b ON b.bus_id = t.bus_id
            LEFT JOIN users verifier ON verifier.user_id = p.verified_by
            WHERE {$filters['sql']}
            ORDER BY COALESCE(p.submitted_at, p.created_at) DESC
            LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}";

    $rows = db_fetch_all($sql, $filters['params']);

    return [
        'rows'       => $rows,
        'pagination' => $pagination,
    ];
}

function admin_get_payment(int $paymentId): ?array
{
    return db_fetch_one(
        "SELECT p.payment_id, p.booking_id, p.payment_method, p.amount, p.transaction_ref,
                p.screenshot_path, p.payment_proof, p.payment_status, p.submitted_at,
                p.verified_at, p.verification_notes, p.receipt_number, p.verified_by,
                bk.booking_code, bk.booking_status, bk.total_seats, bk.total_amount,
                u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                t.travel_date, t.departure_time, t.arrival_time,
                r.source, r.destination,
                b.bus_name, b.bus_number,
                tk.ticket_number
         FROM payments p
         INNER JOIN bookings bk ON bk.booking_id = p.booking_id
         INNER JOIN users u ON u.user_id = bk.customer_id
         INNER JOIN trips t ON t.trip_id = bk.trip_id
         INNER JOIN routes r ON r.route_id = t.route_id
         INNER JOIN buses b ON b.bus_id = t.bus_id
         LEFT JOIN tickets tk ON tk.booking_id = bk.booking_id
         WHERE p.payment_id = ?
         LIMIT 1",
        [$paymentId]
    );
}

function admin_approve_payment(int $paymentId, int $adminId, ?string $notes): array
{
    $payment = admin_get_payment($paymentId);
    if (!$payment) {
        return ['success' => false, 'error' => 'Payment not found.'];
    }

    if (($payment['payment_status'] ?? '') !== 'submitted') {
        return ['success' => false, 'error' => 'Only submitted payments can be approved.'];
    }

    $notes = clean_input($notes ?? '');
    $pdo   = db();

    try {
        $pdo->beginTransaction();

        $receiptNumber = $payment['receipt_number'] ?? null;
        if (!$receiptNumber) {
            $receiptNumber = generate_receipt_number();
        }

        db_execute(
            'UPDATE payments
             SET payment_status = ?, verified_by = ?, verified_at = NOW(),
                 verification_notes = ?, receipt_number = ?
             WHERE payment_id = ?',
            ['approved', $adminId, $notes !== '' ? $notes : null, $receiptNumber, $paymentId]
        );

        db_execute(
            'UPDATE bookings SET booking_status = ?, confirmed_at = NOW() WHERE booking_id = ?',
            ['confirmed', (int) $payment['booking_id']]
        );

        customer_issue_ticket_for_booking((int) $payment['booking_id']);

        $pdo->commit();

        return [
            'success'         => true,
            'message'         => 'Payment approved. Ticket has been issued to the customer.',
            'receipt_number'  => $receiptNumber,
            'payment_status'  => 'approved',
            'booking_status'  => 'confirmed',
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Payment approval failed: ' . $e->getMessage());

        return ['success' => false, 'error' => 'Unable to approve payment. Please try again.'];
    }
}

function admin_reject_payment(int $paymentId, int $adminId, ?string $notes): array
{
    $payment = admin_get_payment($paymentId);
    if (!$payment) {
        return ['success' => false, 'error' => 'Payment not found.'];
    }

    if (($payment['payment_status'] ?? '') !== 'submitted') {
        return ['success' => false, 'error' => 'Only submitted payments can be rejected.'];
    }

    $notes = clean_input($notes ?? '');
    if ($notes === '') {
        return ['success' => false, 'error' => 'Please provide a reason for rejection.'];
    }

    $pdo = db();

    try {
        $pdo->beginTransaction();

        db_execute(
            'UPDATE payments
             SET payment_status = ?, verified_by = ?, verified_at = NOW(), verification_notes = ?
             WHERE payment_id = ?',
            ['rejected', $adminId, $notes, $paymentId]
        );

        db_execute(
            'UPDATE bookings SET booking_status = ? WHERE booking_id = ?',
            ['pending', (int) $payment['booking_id']]
        );

        $pdo->commit();

        return [
            'success'        => true,
            'message'        => 'Payment rejected. Customer can upload a new proof.',
            'payment_status' => 'rejected',
            'booking_status' => 'pending',
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Payment rejection failed: ' . $e->getMessage());

        return ['success' => false, 'error' => 'Unable to reject payment. Please try again.'];
    }
}

function admin_payments_tab_counts(): array
{
    $rows = db_fetch_all(
        "SELECT payment_status, COUNT(*) AS cnt
         FROM payments
         WHERE payment_status IN ('submitted', 'approved', 'rejected')
         GROUP BY payment_status"
    );

    $counts = ['pending' => 0, 'verified' => 0, 'rejected' => 0];
    foreach ($rows as $row) {
        match ($row['payment_status']) {
            'submitted' => $counts['pending'] = (int) $row['cnt'],
            'approved'  => $counts['verified'] = (int) $row['cnt'],
            'rejected'  => $counts['rejected'] = (int) $row['cnt'],
            default     => null,
        };
    }

    return $counts;
}
