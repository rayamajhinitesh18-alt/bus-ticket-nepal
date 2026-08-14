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
                <th class="text-end">Action</th>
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
                        </td>
                        <td><?= e(format_date(substr($row['created_at'], 0, 10))) ?></td>
                        <td class="text-end">
                            <a href="<?= url('customer/booking-confirmation.php?booking_id=' . (int) $row['booking_id']) ?>"
                               class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-eye"></i> View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
