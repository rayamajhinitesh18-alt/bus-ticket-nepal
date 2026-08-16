<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/customer/payment-data.php';
require_customer();

$bookingId = (int) ($_GET['booking_id'] ?? 0);
$payment   = $bookingId > 0
    ? customer_get_payment($bookingId, current_user_id())
    : null;

if (!$payment || !customer_payment_is_approved($payment)) {
    set_flash('warning', 'Receipt is available only after your payment has been approved.');
    redirect(url('customer/bookings.php'));
}

$pageTitle = 'Payment Receipt';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="d-print-none d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h1 class="h3 mb-1">Payment Receipt</h1>
            <p class="text-muted mb-0">Official receipt for your booking payment</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print Receipt
            </button>
            <a href="<?= url('customer/bookings.php') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> My Bookings
            </a>
        </div>
    </div>

    <div class="card shadow-sm border-0 receipt-card mx-auto">
        <div class="card-body p-4 p-md-5">
            <div class="receipt-header text-center mb-4">
                <h2 class="h4 mb-1"><?= e(APP_NAME) ?></h2>
                <p class="text-muted mb-0">Payment Receipt</p>
            </div>

            <div class="row mb-4">
                <div class="col-sm-6">
                    <p class="mb-1"><strong>Receipt No:</strong> <code><?= e($payment['receipt_number'] ?? '—') ?></code></p>
                    <p class="mb-1"><strong>Date:</strong> <?= e(format_date(substr($payment['verified_at'] ?? date('Y-m-d'), 0, 10))) ?></p>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <p class="mb-1"><strong>Booking ID:</strong> <code><?= e($payment['booking_code']) ?></code></p>
                    <p class="mb-1"><strong>Transaction Ref:</strong> <?= e($payment['transaction_ref'] ?? '—') ?></p>
                </div>
            </div>

            <hr>

            <h3 class="h6 text-uppercase text-muted mb-3">Customer</h3>
            <p class="mb-4">
                <?= e($payment['customer_name']) ?><br>
                <?= e($payment['customer_email']) ?><br>
                <?= e($payment['customer_phone']) ?>
            </p>

            <h3 class="h6 text-uppercase text-muted mb-3">Booking Details</h3>
            <dl class="row mb-4">
                <dt class="col-sm-4">Route</dt>
                <dd class="col-sm-8"><?= e($payment['source']) ?> → <?= e($payment['destination']) ?></dd>
                <dt class="col-sm-4">Travel Date</dt>
                <dd class="col-sm-8"><?= e(format_date($payment['travel_date'])) ?></dd>
                <dt class="col-sm-4">Departure</dt>
                <dd class="col-sm-8"><?= e(format_time($payment['departure_time'])) ?></dd>
                <dt class="col-sm-4">Bus</dt>
                <dd class="col-sm-8"><?= e($payment['bus_name']) ?> (<?= e($payment['bus_number']) ?>)</dd>
                <dt class="col-sm-4">Seats</dt>
                <dd class="col-sm-8"><?= e($payment['seat_numbers'] ?? '—') ?></dd>
            </dl>

            <h3 class="h6 text-uppercase text-muted mb-3">Payment Details</h3>
            <dl class="row mb-0">
                <dt class="col-sm-4">Payment Method</dt>
                <dd class="col-sm-8"><?= e(payment_method_label($payment['payment_method'])) ?></dd>
                <dt class="col-sm-4">Amount Paid</dt>
                <dd class="col-sm-8 fw-bold"><?= e(format_currency($payment['amount'])) ?></dd>
                <dt class="col-sm-4">Payment Status</dt>
                <dd class="col-sm-8">
                    <span class="badge text-bg-success"><?= e(payment_status_label($payment['payment_status'])) ?></span>
                </dd>
                <dt class="col-sm-4">Verified On</dt>
                <dd class="col-sm-8"><?= e($payment['verified_at'] ? format_date(substr($payment['verified_at'], 0, 10)) : '—') ?></dd>
            </dl>

            <hr class="my-4">

            <p class="text-center text-muted small mb-0">
                Thank you for booking with <?= e(APP_NAME) ?>. This is a computer-generated receipt.
            </p>
        </div>
    </div>
</div>

<link rel="stylesheet" href="<?= asset('css/customer.css') ?>">

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
