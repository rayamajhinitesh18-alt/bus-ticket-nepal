<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/customer/booking-data.php';
require_customer();

$bookingId = (int) ($_GET['booking_id'] ?? 0);
$booking   = $bookingId > 0
    ? customer_get_booking($bookingId, current_user_id())
    : null;

if (!$booking) {
    set_flash('danger', 'Booking not found.');
    redirect(url('customer/bookings.php'));
}

$pageTitle = 'Booking Confirmation';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="text-center mb-4">
                <div class="confirmation-icon mb-3">
                    <i class="bi bi-check-circle-fill text-success"></i>
                </div>
                <h1 class="h3">Booking Confirmed!</h1>
                <p class="text-muted">Your seats have been reserved. Please complete payment to finalize your ticket.</p>
            </div>

            <?= render_flash() ?>

            <div class="card shadow-sm border-0 confirmation-card">
                <div class="card-header bg-success text-white">
                    <h2 class="h6 mb-0"><i class="bi bi-ticket-perforated me-1"></i> Booking Details</h2>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="confirmation-field">
                                <span class="confirmation-label">Booking ID</span>
                                <span class="confirmation-value"><code><?= e($booking['booking_code']) ?></code></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirmation-field">
                                <span class="confirmation-label">Booking Status</span>
                                <span class="badge text-bg-<?= status_badge_class($booking['booking_status']) ?>">
                                    <?= e(booking_status_label($booking['booking_status'])) ?>
                                </span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirmation-field">
                                <span class="confirmation-label">Customer Name</span>
                                <span class="confirmation-value"><?= e($booking['customer_name']) ?></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirmation-field">
                                <span class="confirmation-label">Phone</span>
                                <span class="confirmation-value"><?= e($booking['customer_phone']) ?></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirmation-field">
                                <span class="confirmation-label">Bus</span>
                                <span class="confirmation-value"><?= e($booking['bus_name']) ?> (<?= e($booking['bus_number']) ?>)</span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirmation-field">
                                <span class="confirmation-label">Route</span>
                                <span class="confirmation-value"><?= e($booking['source']) ?> → <?= e($booking['destination']) ?></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirmation-field">
                                <span class="confirmation-label">Travel Date</span>
                                <span class="confirmation-value"><?= e(format_date($booking['travel_date'])) ?></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirmation-field">
                                <span class="confirmation-label">Departure Time</span>
                                <span class="confirmation-value"><?= e(format_time($booking['departure_time'])) ?></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirmation-field">
                                <span class="confirmation-label">Seats</span>
                                <span class="confirmation-value"><?= e($booking['seat_numbers'] ?? '—') ?></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="confirmation-field">
                                <span class="confirmation-label">Total Amount</span>
                                <span class="confirmation-value fw-bold text-primary"><?= e(format_currency($booking['total_amount'])) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-light d-flex flex-wrap gap-2 justify-content-between">
                    <a href="<?= url('customer/bookings.php') ?>" class="btn btn-outline-primary">
                        <i class="bi bi-list-ul me-1"></i> View All Bookings
                    </a>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if (in_array($booking['payment_status'] ?? 'pending', ['pending', 'rejected'], true)
                            && ($booking['booking_status'] ?? '') === 'pending') : ?>
                            <a href="<?= url('customer/payment.php?booking_id=' . $bookingId) ?>" class="btn btn-success">
                                <i class="bi bi-credit-card me-1"></i> Pay Now
                            </a>
                        <?php elseif (($booking['payment_status'] ?? '') === 'approved') : ?>
                            <a href="<?= url('customer/ticket.php?booking_id=' . $bookingId) ?>" class="btn btn-success">
                                <i class="bi bi-ticket-perforated me-1"></i> View Ticket
                            </a>
                        <?php endif; ?>
                        <a href="<?= url('customer/search.php') ?>" class="btn btn-primary">
                            <i class="bi bi-search me-1"></i> Book Another Trip
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="<?= asset('css/customer.css') ?>">

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
