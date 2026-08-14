<?php
/** @var array $rows */
?>
<div class="admin-table-wrap">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Bus Name</th>
                <th>Bus Number</th>
                <th>Bus Type</th>
                <th>Seat Capacity</th>
                <th>Owner Name</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)) : ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">No buses found.</td>
                </tr>
            <?php else : ?>
                <?php foreach ($rows as $row) :
                    $viewData = json_encode([
                        'bus_name'    => $row['bus_name'],
                        'bus_number'  => $row['bus_number'],
                        'bus_type'    => $row['bus_type'],
                        'total_seats' => (int) $row['total_seats'],
                        'owner_name'  => $row['owner_name'],
                        'status'      => ucfirst($row['status']),
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                ?>
                    <tr>
                        <td><?= e($row['bus_name']) ?></td>
                        <td><code><?= e($row['bus_number']) ?></code></td>
                        <td><?= e($row['bus_type']) ?></td>
                        <td><?= (int) $row['total_seats'] ?></td>
                        <td><?= e($row['owner_name']) ?></td>
                        <td>
                            <span class="badge text-bg-<?= status_badge_class($row['status']) ?>">
                                <?= e(ucfirst($row['status'])) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" data-view-bus='<?= e($viewData) ?>'>
                                    <i class="bi bi-eye"></i> View
                                </button>
                                <?php if ($row['status'] !== 'active') : ?>
                                    <form method="post" class="d-inline" action="<?= url('admin/buses.php') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="activate">
                                        <input type="hidden" name="bus_id" value="<?= (int) $row['bus_id'] ?>">
                                        <button type="submit" class="btn btn-outline-success" title="Activate">
                                            <i class="bi bi-check-circle"></i>
                                        </button>
                                    </form>
                                <?php else : ?>
                                    <form method="post" class="d-inline" action="<?= url('admin/buses.php') ?>"
                                          onsubmit="return confirm('Suspend this bus?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="suspend">
                                        <input type="hidden" name="bus_id" value="<?= (int) $row['bus_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger" title="Suspend">
                                            <i class="bi bi-pause-circle"></i>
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
