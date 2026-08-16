<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin/payments-data.php';
require_admin();

$pageTitle = 'Payment Verification';
$activeNav = 'payments';

$tab    = clean_input($_GET['tab'] ?? 'pending');
$search = clean_input($_GET['search'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));

if (!in_array($tab, ['pending', 'verified', 'rejected'], true)) {
    $tab = 'pending';
}

$result     = admin_payments_fetch($tab, $search, $page);
$rows       = $result['rows'];
$pagination = $result['pagination'];
$tabCounts  = admin_payments_tab_counts();

require_once __DIR__ . '/../includes/admin/header.php';
?>

<div class="admin-panel">
    <div class="admin-panel-header">
        <div>
            <h2 class="h5 mb-1">Payments</h2>
            <p class="text-muted small mb-0">Review uploaded payment proofs and verify bookings</p>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3" id="paymentsTabs">
        <li class="nav-item">
            <a class="nav-link<?= $tab === 'pending' ? ' active' : '' ?>" href="<?= url('admin/payments.php?tab=pending') ?>">
                Pending
                <span class="badge text-bg-warning ms-1"><?= (int) $tabCounts['pending'] ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link<?= $tab === 'verified' ? ' active' : '' ?>" href="<?= url('admin/payments.php?tab=verified') ?>">
                Verified
                <span class="badge text-bg-success ms-1"><?= (int) $tabCounts['verified'] ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link<?= $tab === 'rejected' ? ' active' : '' ?>" href="<?= url('admin/payments.php?tab=rejected') ?>">
                Rejected
                <span class="badge text-bg-danger ms-1"><?= (int) $tabCounts['rejected'] ?></span>
            </a>
        </li>
    </ul>

    <form method="get" class="row g-2 mb-3" id="paymentsSearchForm"
          data-admin-search="<?= url('ajax/admin/search-payments.php') ?>"
          data-target="paymentsTableBody"
          data-pagination-target="paymentsPagination">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <div class="col-md-10">
            <input type="search" class="form-control" name="search"
                   placeholder="Search by booking ID, customer, or transaction ref..."
                   value="<?= e($search) ?>" autocomplete="off">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-outline-primary w-100">
                <i class="bi bi-search me-1"></i> Search
            </button>
        </div>
    </form>

    <div id="paymentsPageAlert" class="alert d-none" role="alert"></div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div id="paymentsTableBody">
                <?php require __DIR__ . '/../includes/admin/partials/payments-table.php'; ?>
            </div>
            <div class="mt-3" id="paymentsPagination">
                <?= render_pagination($pagination, url('admin/payments.php'), ['tab' => $tab, 'search' => $search]) ?>
            </div>
        </div>
    </div>
</div>

<!-- View payment modal -->
<div class="modal fade" id="viewPaymentModal" tabindex="-1" aria-labelledby="viewPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewPaymentModalLabel">Payment Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-3">
                    <dt class="col-sm-4">Booking ID</dt>
                    <dd class="col-sm-8" data-field="booking_code">—</dd>
                    <dt class="col-sm-4">Customer</dt>
                    <dd class="col-sm-8" data-field="customer_name">—</dd>
                    <dt class="col-sm-4">Email / Phone</dt>
                    <dd class="col-sm-8"><span data-field="customer_email">—</span> · <span data-field="customer_phone">—</span></dd>
                    <dt class="col-sm-4">Trip</dt>
                    <dd class="col-sm-8"><span data-field="route">—</span> · <span data-field="travel_date">—</span></dd>
                    <dt class="col-sm-4">Amount</dt>
                    <dd class="col-sm-8" data-field="amount">—</dd>
                    <dt class="col-sm-4">Method</dt>
                    <dd class="col-sm-8" data-field="payment_method">—</dd>
                    <dt class="col-sm-4">Transaction Ref</dt>
                    <dd class="col-sm-8" data-field="transaction_ref">—</dd>
                    <dt class="col-sm-4">Submitted</dt>
                    <dd class="col-sm-8" data-field="submitted_at">—</dd>
                    <dt class="col-sm-4 verification-field d-none">Verified By</dt>
                    <dd class="col-sm-8 verification-field d-none" data-field="verified_by_name">—</dd>
                    <dt class="col-sm-4 notes-field d-none">Notes</dt>
                    <dd class="col-sm-8 notes-field d-none" data-field="verification_notes">—</dd>
                    <dt class="col-sm-4 receipt-field d-none">Receipt</dt>
                    <dd class="col-sm-8 receipt-field d-none" data-field="receipt_number">—</dd>
                </dl>
                <div class="text-center" id="paymentProofPreviewWrap">
                    <img src="" alt="Payment proof" class="img-fluid rounded border d-none" id="paymentProofPreview" style="max-height: 400px;">
                    <p class="text-muted d-none" id="paymentProofMissing">No proof image available.</p>
                </div>
            </div>
            <div class="modal-footer" id="paymentModalActions">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Approve modal -->
<div class="modal fade" id="approvePaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="approvePaymentForm">
                <div class="modal-header">
                    <h5 class="modal-title">Approve Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="payment_id" id="approvePaymentId" value="">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <label class="form-label" for="approveNotes">Verification Notes (optional)</label>
                    <textarea class="form-control" id="approveNotes" name="verification_notes" rows="3"
                              placeholder="Optional note for internal records"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Approve Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject modal -->
<div class="modal fade" id="rejectPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="rejectPaymentForm">
                <div class="modal-header">
                    <h5 class="modal-title">Reject Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="payment_id" id="rejectPaymentId" value="">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <label class="form-label" for="rejectNotes">Rejection Reason <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="rejectNotes" name="verification_notes" rows="3" required
                              placeholder="Explain why the payment proof was rejected"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.NBT_ADMIN_PAYMENTS = {
    verifyUrl: <?= json_encode(url('ajax/admin/verify-payment.php')) ?>,
    rejectUrl: <?= json_encode(url('ajax/admin/reject-payment.php')) ?>,
    currentTab: <?= json_encode($tab) ?>
};
</script>

<?php require_once __DIR__ . '/../includes/admin/footer.php'; ?>
