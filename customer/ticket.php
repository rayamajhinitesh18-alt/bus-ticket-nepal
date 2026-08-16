<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/customer/payment-data.php';
require_customer();

$bookingId = (int) ($_GET['booking_id'] ?? 0);
$payment   = $bookingId > 0
    ? customer_get_payment($bookingId, current_user_id())
    : null;

if (!$payment || !customer_payment_is_approved($payment)) {
    set_flash('warning', 'Ticket is available only after your payment has been approved.');
    redirect(url('customer/bookings.php'));
}

if (empty($payment['ticket_number'])) {
    customer_issue_ticket_for_booking($bookingId);
    $payment = customer_get_payment($bookingId, current_user_id());
}

$passengers = customer_get_passengers($bookingId);
$pageTitle  = 'Your Ticket';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h1 class="h3 mb-1">Digital Ticket</h1>
            <p class="text-muted mb-0">Present this ticket when boarding</p>
        </div>
        <a href="<?= url('customer/bookings.php') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> My Bookings
        </a>
    </div>

    <?= render_flash() ?>

    <div class="card shadow-sm border-0 ticket-card mx-auto">
        <div class="card-header ticket-card-header d-flex justify-content-between align-items-center">
            <div>
                <div class="ticket-brand"><?= e(APP_NAME) ?></div>
                <div class="ticket-number"><code><?= e($payment['ticket_number']) ?></code></div>
            </div>
            <span class="badge text-bg-success"><?= e(ucfirst($payment['ticket_status'] ?? 'active')) ?></span>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-8">
                    <h2 class="h6 text-muted text-uppercase mb-3">Journey Details</h2>
                    <dl class="row ticket-details">
                        <dt class="col-sm-4">Route</dt>
                        <dd class="col-sm-8"><?= e($payment['source']) ?> → <?= e($payment['destination']) ?></dd>
                        <dt class="col-sm-4">Travel Date</dt>
                        <dd class="col-sm-8"><?= e(format_date($payment['travel_date'])) ?></dd>
                        <dt class="col-sm-4">Departure</dt>
                        <dd class="col-sm-8"><?= e(format_time($payment['departure_time'])) ?></dd>
                        <dt class="col-sm-4">Arrival</dt>
                        <dd class="col-sm-8"><?= e(format_time($payment['arrival_time'])) ?></dd>
                        <dt class="col-sm-4">Bus</dt>
                        <dd class="col-sm-8"><?= e($payment['bus_name']) ?> (<?= e($payment['bus_number']) ?>)</dd>
                        <dt class="col-sm-4">Booking ID</dt>
                        <dd class="col-sm-8"><code><?= e($payment['booking_code']) ?></code></dd>
                        <dt class="col-sm-4">Payment Status</dt>
                        <dd class="col-sm-8">
                            <span class="badge text-bg-success"><?= e(payment_status_label($payment['payment_status'])) ?></span>
                        </dd>
                    </dl>

                    <h2 class="h6 text-muted text-uppercase mb-3 mt-2">Passengers</h2>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Seat</th>
                                    <th>Passenger</th>
                                    <th>Fare</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($passengers as $passenger) : ?>
                                    <tr>
                                        <td><?= e($passenger['seat_number']) ?></td>
                                        <td><?= e($passenger['passenger_name']) ?></td>
                                        <td><?= e(format_currency($passenger['price'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <p class="text-muted small mb-2">Scan at boarding</p>
                    <img src="<?= e(customer_ticket_qr_url($payment['verification_code'])) ?>"
                         alt="Ticket QR code" class="ticket-qr img-fluid border rounded">
                    <p class="small text-muted mt-2 mb-0">Verification: <?= e($payment['verification_code']) ?></p>
                </div>
            </div>
        </div>
        <div class="card-footer bg-light d-flex flex-wrap gap-2 justify-content-between">
            <span class="text-muted small">Customer: <?= e($payment['customer_name']) ?> · <?= e($payment['customer_phone']) ?></span>
            <a href="<?= url('customer/receipt.php?booking_id=' . $bookingId) ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-receipt me-1"></i> View Receipt
            </a>
        </div>
    </div>
</div>

<link rel="stylesheet" href="<?= asset('css/customer.css') ?>">

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
