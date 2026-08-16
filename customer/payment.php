<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/customer/payment-data.php';
require_customer();

$bookingId = (int) ($_GET['booking_id'] ?? 0);
$payment   = $bookingId > 0
    ? customer_get_payment($bookingId, current_user_id())
    : null;

if (!$payment) {
    set_flash('danger', 'Booking or payment record not found.');
    redirect(url('customer/bookings.php'));
}

$pageTitle = 'Complete Payment';
$canUpload = customer_payment_can_upload($payment);
$proofUrl  = payment_proof_url($payment);
$methods   = payment_method_options();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="mb-4">
        <h1 class="h3 mb-1">Complete Payment</h1>
        <p class="text-muted mb-0">Booking <code><?= e($payment['booking_code']) ?></code></p>
    </div>

    <?= render_flash() ?>

    <div id="paymentPageAlert" class="alert d-none" role="alert"></div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-white">
                    <h2 class="h6 mb-0"><i class="bi bi-receipt me-1"></i> Booking Summary</h2>
                </div>
                <div class="card-body">
                    <dl class="row mb-0 payment-summary-list">
                        <dt class="col-sm-5">Route</dt>
                        <dd class="col-sm-7"><?= e($payment['source']) ?> → <?= e($payment['destination']) ?></dd>
                        <dt class="col-sm-5">Travel Date</dt>
                        <dd class="col-sm-7"><?= e(format_date($payment['travel_date'])) ?></dd>
                        <dt class="col-sm-5">Departure</dt>
                        <dd class="col-sm-7"><?= e(format_time($payment['departure_time'])) ?></dd>
                        <dt class="col-sm-5">Bus</dt>
                        <dd class="col-sm-7"><?= e($payment['bus_name']) ?> (<?= e($payment['bus_number']) ?>)</dd>
                        <dt class="col-sm-5">Seats</dt>
                        <dd class="col-sm-7"><?= e($payment['seat_numbers'] ?? '—') ?></dd>
                        <dt class="col-sm-5">Amount Due</dt>
                        <dd class="col-sm-7 fw-bold text-primary"><?= e(format_currency($payment['amount'])) ?></dd>
                        <dt class="col-sm-5">Booking Status</dt>
                        <dd class="col-sm-7">
                            <span class="badge text-bg-<?= status_badge_class($payment['booking_status']) ?>" id="bookingStatusBadge">
                                <?= e(booking_status_label($payment['booking_status'])) ?>
                            </span>
                        </dd>
                        <dt class="col-sm-5">Payment Status</dt>
                        <dd class="col-sm-7">
                            <span class="badge text-bg-<?= status_badge_class($payment['payment_status']) ?>" id="paymentStatusBadge">
                                <?= e(payment_status_label($payment['payment_status'])) ?>
                            </span>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <?php if (($payment['payment_status'] ?? '') === 'submitted') : ?>
                <div class="alert alert-warning">
                    <i class="bi bi-hourglass-split me-1"></i>
                    Your payment proof has been submitted and is pending admin verification.
                </div>
                <?php if ($proofUrl) : ?>
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body text-center">
                            <p class="text-muted small mb-2">Uploaded Proof</p>
                            <img src="<?= e($proofUrl) ?>" alt="Payment proof" class="payment-proof-preview img-fluid rounded border">
                        </div>
                    </div>
                <?php endif; ?>
            <?php elseif (customer_payment_is_approved($payment)) : ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle me-1"></i>
                    Payment approved. Your ticket is ready.
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= url('customer/ticket.php?booking_id=' . $bookingId) ?>" class="btn btn-success">
                        <i class="bi bi-ticket-perforated me-1"></i> View Ticket
                    </a>
                    <a href="<?= url('customer/receipt.php?booking_id=' . $bookingId) ?>" class="btn btn-outline-primary">
                        <i class="bi bi-receipt me-1"></i> View Receipt
                    </a>
                </div>
            <?php elseif (($payment['payment_status'] ?? '') === 'rejected') : ?>
                <div class="alert alert-danger">
                    <i class="bi bi-x-circle me-1"></i>
                    Payment was rejected.
                    <?php if (!empty($payment['verification_notes'])) : ?>
                        Reason: <?= e($payment['verification_notes']) ?>
                    <?php endif; ?>
                    Please upload a new payment proof below.
                </div>
            <?php endif; ?>

            <?php if ($canUpload) : ?>
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-light">
                        <h2 class="h6 mb-0"><i class="bi bi-qr-code me-1"></i> Pay & Upload Proof</h2>
                    </div>
                    <div class="card-body">
                        <form id="paymentMethodForm" class="mb-4">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                            <label class="form-label" for="payment_method">Payment Method</label>
                            <select class="form-select" id="payment_method" name="payment_method">
                                <?php foreach ($methods as $method) : ?>
                                    <option value="<?= e($method) ?>" <?= ($payment['payment_method'] ?? '') === $method ? 'selected' : '' ?>>
                                        <?= e(payment_method_label($method)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>

                        <div class="text-center mb-4 payment-qr-wrap">
                            <p class="text-muted small mb-2">Scan QR code to pay <?= e(format_currency($payment['amount'])) ?></p>
                            <img id="paymentQrImage" src="<?= e(payment_qr_image($payment['payment_method'])) ?>"
                                 alt="Payment QR code" class="payment-qr-image img-fluid border rounded">
                        </div>

                        <form id="paymentProofForm" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                            <input type="hidden" name="payment_method" id="proofPaymentMethod" value="<?= e($payment['payment_method']) ?>">

                            <div class="mb-3">
                                <label class="form-label" for="transaction_ref">Transaction Reference</label>
                                <input type="text" class="form-control" id="transaction_ref" name="transaction_ref"
                                       value="<?= e($payment['transaction_ref'] ?? '') ?>"
                                       placeholder="Enter transaction ID from your payment app" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="payment_proof">Payment Proof (JPG, PNG — max 5 MB)</label>
                                <input type="file" class="form-control" id="payment_proof" name="payment_proof"
                                       accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                            </div>

                            <button type="submit" class="btn btn-primary w-100" id="uploadProofBtn">
                                <i class="bi bi-cloud-upload me-1"></i> Upload Proof & Submit
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-3">
        <a href="<?= url('customer/bookings.php') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to My Bookings
        </a>
    </div>
</div>

<link rel="stylesheet" href="<?= asset('css/customer.css') ?>">
<script>
window.NBT_PAYMENT = {
    bookingId: <?= (int) $bookingId ?>,
    updateMethodUrl: <?= json_encode(url('ajax/customer/update-payment-method.php')) ?>,
    uploadProofUrl: <?= json_encode(url('ajax/customer/upload-payment-proof.php')) ?>,
    qrImages: <?= json_encode([
        'esewa'         => payment_qr_image('esewa'),
        'khalti'        => payment_qr_image('khalti'),
        'fonepay'       => payment_qr_image('fonepay'),
        'bank_transfer' => payment_qr_image('bank_transfer'),
    ]) ?>
};
</script>
<script src="<?= asset('js/customer.js') ?>"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
