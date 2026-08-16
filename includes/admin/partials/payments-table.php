<?php
/** @var array $rows */
/** @var string $tab */
?>
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Booking</th>
                <th>Customer</th>
                <th>Trip</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Submitted</th>
                <?php if ($tab === 'verified') : ?>
                    <th>Receipt</th>
                <?php elseif ($tab === 'rejected') : ?>
                    <th>Notes</th>
                <?php endif; ?>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)) : ?>
                <tr>
                    <td colspan="<?= $tab === 'pending' ? 7 : 8 ?>" class="text-center text-muted py-4">
                        No payments in this category.
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ($rows as $row) :
                    $proofUrl = payment_proof_url($row);
                    $payload  = htmlspecialchars(json_encode([
                        'payment_id'       => (int) $row['payment_id'],
                        'booking_code'     => $row['booking_code'],
                        'customer_name'    => $row['customer_name'],
                        'customer_email'   => $row['customer_email'],
                        'customer_phone'   => $row['customer_phone'],
                        'amount'           => format_currency($row['amount']),
                        'payment_method'   => payment_method_label($row['payment_method']),
                        'transaction_ref'  => $row['transaction_ref'] ?? '—',
                        'submitted_at'     => $row['submitted_at'] ? format_date(substr($row['submitted_at'], 0, 10)) : '—',
                        'route'            => $row['source'] . ' → ' . $row['destination'],
                        'travel_date'      => format_date($row['travel_date']),
                        'departure_time'   => format_time($row['departure_time']),
                        'bus_name'         => $row['bus_name'],
                        'proof_url'        => $proofUrl,
                        'verification_notes' => $row['verification_notes'] ?? '',
                        'receipt_number'   => $row['receipt_number'] ?? '',
                        'verified_by_name' => $row['verified_by_name'] ?? '',
                        'verified_at'      => $row['verified_at'] ?? '',
                    ]), ENT_QUOTES, 'UTF-8');
                ?>
                    <tr data-payment-row="<?= (int) $row['payment_id'] ?>">
                        <td><code><?= e($row['booking_code']) ?></code></td>
                        <td>
                            <div><?= e($row['customer_name']) ?></div>
                            <small class="text-muted"><?= e($row['customer_email']) ?></small>
                        </td>
                        <td>
                            <div><?= e($row['source']) ?> → <?= e($row['destination']) ?></div>
                            <small class="text-muted"><?= e(format_date($row['travel_date'])) ?> · <?= e(format_time($row['departure_time'])) ?></small>
                        </td>
                        <td><?= e(format_currency($row['amount'])) ?></td>
                        <td><?= e(payment_method_label($row['payment_method'])) ?></td>
                        <td><?= e($row['submitted_at'] ? format_date(substr($row['submitted_at'], 0, 10)) : '—') ?></td>
                        <?php if ($tab === 'verified') : ?>
                            <td><code><?= e($row['receipt_number'] ?? '—') ?></code></td>
                        <?php elseif ($tab === 'rejected') : ?>
                            <td><small><?= e($row['verification_notes'] ?? '—') ?></small></td>
                        <?php endif; ?>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary" data-view-payment="<?= $payload ?>">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <?php if ($tab === 'pending') : ?>
                                    <button type="button" class="btn btn-outline-success" data-approve-payment="<?= (int) $row['payment_id'] ?>">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" data-reject-payment="<?= (int) $row['payment_id'] ?>">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
