<?php
/** @var array $rows */
?>
<div class="admin-table-wrap">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Route</th>
                <th>Bus</th>
                <th>Departure Date</th>
                <th>Departure Time</th>
                <th>Arrival Time</th>
                <th>Price</th>
                <th>Available Seats</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)) : ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">No trips found.</td>
                </tr>
            <?php else : ?>
                <?php foreach ($rows as $row) :
                    $routeLabel = $row['source'] . ' → ' . $row['destination'];
                    $busLabel   = $row['bus_name'] . ' (' . $row['bus_number'] . ')';
                    $viewData   = json_encode([
                        'route'            => $routeLabel,
                        'bus'              => $busLabel,
                        'travel_date'      => format_date($row['travel_date']),
                        'departure_time'   => format_time($row['departure_time']),
                        'arrival_time'     => format_time($row['arrival_time']),
                        'price'            => format_currency($row['price']),
                        'available_seats'  => (int) $row['available_seats'] . ' / ' . (int) $row['total_seats'],
                        'status'           => ucfirst($row['status']),
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                    $canCancel = in_array($row['status'], ['scheduled'], true);
                ?>
                    <tr>
                        <td><?= e($routeLabel) ?></td>
                        <td><?= e($busLabel) ?></td>
                        <td><?= e(format_date($row['travel_date'])) ?></td>
                        <td><?= e(format_time($row['departure_time'])) ?></td>
                        <td><?= e(format_time($row['arrival_time'])) ?></td>
                        <td><?= e(format_currency($row['price'])) ?></td>
                        <td>
                            <span class="badge text-bg-<?= (int) $row['available_seats'] > 0 ? 'success' : 'danger' ?>">
                                <?= (int) $row['available_seats'] ?> / <?= (int) $row['total_seats'] ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge text-bg-<?= status_badge_class($row['status']) ?>">
                                <?= e(ucfirst($row['status'])) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" data-view-trip='<?= e($viewData) ?>'>
                                    <i class="bi bi-eye"></i> View
                                </button>
                                <?php if ($canCancel) : ?>
                                    <form method="post" class="d-inline" action="<?= url('admin/trips.php') ?>"
                                          onsubmit="return confirm('Cancel this trip? This cannot be undone.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="trip_id" value="<?= (int) $row['trip_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger">
                                            <i class="bi bi-x-octagon"></i> Cancel
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
