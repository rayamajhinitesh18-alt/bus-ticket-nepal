<?php
/** @var array $rows */
?>
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Booking ID</th>
                <th>Trip</th>
                <th>Seats</th>
                <th>Total</th>
                <th>Booking Status</th>
                <th>Payment Status</th>
                <th>Booking Date</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)) : ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">No bookings found.</td>
                </tr>
            <?php else : ?>
                <?php foreach ($rows as $row) :
                    $tripLabel = e($row['source']) . ' → ' . e($row['destination'])
                        . ' (' . e(format_date($row['travel_date'])) . ')';
                    $paymentStatus = $row['payment_status'] ?? 'pending';
                    $bookingId     = (int) $row['booking_id'];
                    $proofUrl      = payment_proof_url($row);
                    $isApproved    = $paymentStatus === 'approved' && ($row['booking_status'] ?? '') === 'confirmed';
                    $canPay        = in_array($paymentStatus, ['pending', 'rejected'], true)
                        && ($row['booking_status'] ?? '') === 'pending';
                    $canViewProof  = in_array($paymentStatus, ['submitted', 'approved', 'rejected'], true) && $proofUrl;
                ?>
                    <tr>
                        <td><code><?= e($row['booking_code']) ?></code></td>
                        <td>
                            <div><?= $tripLabel ?></div>
                            <small class="text-muted"><?= e($row['bus_name']) ?> · <?= e(format_time($row['departure_time'])) ?></small>
                        </td>
                        <td><?= e($row['seat_numbers'] ?? '—') ?></td>
                        <td><?= e(format_currency($row['total_amount'])) ?></td>
                        <td>
                            <span class="badge text-bg-<?= status_badge_class($row['booking_status']) ?>">
                                <?= e(booking_status_label($row['booking_status'])) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge text-bg-<?= status_badge_class($paymentStatus) ?>">
                                <?= e(payment_status_label($paymentStatus)) ?>
                            </span>
                            <?php if ($paymentStatus === 'submitted') : ?>
                                <small class="d-block text-muted">Pending verification</small>
                            <?php elseif ($paymentStatus === 'rejected' && !empty($row['verification_notes'])) : ?>
                                <small class="d-block text-danger"><?= e($row['verification_notes']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= e(format_date(substr($row['created_at'], 0, 10))) ?></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm flex-wrap justify-content-end">
                                <?php if ($canPay) : ?>
                                    <a href="<?= url('customer/payment.php?booking_id=' . $bookingId) ?>"
                                       class="btn btn-primary">
                                        <i class="bi bi-credit-card"></i> Pay Now
                                    </a>
                                <?php endif; ?>
                                <?php if ($canViewProof) : ?>
                                    <a href="<?= e($proofUrl) ?>" target="_blank" rel="noopener"
                                       class="btn btn-outline-secondary">
                                        <i class="bi bi-image"></i> View Proof
                                    </a>
                                <?php endif; ?>
                                <?php if ($isApproved) : ?>
                                    <a href="<?= url('customer/ticket.php?booking_id=' . $bookingId) ?>"
                                       class="btn btn-outline-success">
                                        <i class="bi bi-ticket-perforated"></i> Ticket
                                    </a>
                                    <a href="<?= url('customer/receipt.php?booking_id=' . $bookingId) ?>"
                                       class="btn btn-outline-primary">
                                        <i class="bi bi-receipt"></i> Receipt
                                    </a>
                                <?php endif; ?>
                                <a href="<?= url('customer/booking-confirmation.php?booking_id=' . $bookingId) ?>"
                                   class="btn btn-outline-secondary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
