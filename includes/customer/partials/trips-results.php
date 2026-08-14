<?php
/** @var array $trips */
?>
<?php if (empty($trips)) : ?>
    <div class="alert alert-info mb-0">
        <i class="bi bi-info-circle me-1"></i> No trips found for this route and date. Try another date.
    </div>
<?php else : ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Bus Name</th>
                    <th>Bus Number</th>
                    <th>Route</th>
                    <th>Departure</th>
                    <th>Arrival</th>
                    <th>Fare</th>
                    <th>Available</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($trips as $trip) :
                    $route = e($trip['source']) . ' → ' . e($trip['destination']);
                    $available = (int) $trip['available_seats'];
                ?>
                    <tr>
                        <td><?= e($trip['bus_name']) ?></td>
                        <td><code><?= e($trip['bus_number']) ?></code></td>
                        <td><?= $route ?></td>
                        <td><?= e(format_time($trip['departure_time'])) ?></td>
                        <td><?= e(format_time($trip['arrival_time'])) ?></td>
                        <td><?= e(format_currency($trip['price'])) ?></td>
                        <td>
                            <span class="badge text-bg-<?= $available > 0 ? 'success' : 'danger' ?>">
                                <?= $available ?> seat<?= $available !== 1 ? 's' : '' ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <?php if ($available > 0) : ?>
                                <a href="<?= url('customer/book.php?trip_id=' . (int) $trip['trip_id']) ?>"
                                   class="btn btn-primary btn-sm">
                                    <i class="bi bi-ticket-perforated me-1"></i> Book Now
                                </a>
                            <?php else : ?>
                                <button class="btn btn-secondary btn-sm" disabled>Sold Out</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
