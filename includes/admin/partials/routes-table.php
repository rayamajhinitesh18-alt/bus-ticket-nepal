<?php
/** @var array $rows */
?>
<div class="admin-table-wrap">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>ID</th>
                <th>Origin</th>
                <th>Destination</th>
                <th>Distance (KM)</th>
                <th>Est. Duration</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)) : ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">No routes found.</td>
                </tr>
            <?php else : ?>
                <?php foreach ($rows as $row) :
                    $editData = json_encode([
                        'route_id'         => (int) $row['route_id'],
                        'source'           => $row['source'],
                        'destination'      => $row['destination'],
                        'distance_km'      => $row['distance_km'],
                        'duration_minutes' => (int) $row['duration_minutes'],
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                ?>
                    <tr>
                        <td><?= (int) $row['route_id'] ?></td>
                        <td><?= e($row['source']) ?></td>
                        <td><?= e($row['destination']) ?></td>
                        <td><?= e(number_format((float) $row['distance_km'], 2)) ?></td>
                        <td><?= e(format_duration((int) $row['duration_minutes'])) ?></td>
                        <td>
                            <span class="badge text-bg-<?= status_badge_class($row['status']) ?>">
                                <?= e(ucfirst($row['status'])) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" data-edit-route='<?= e($editData) ?>'>
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <?php if ($row['status'] === 'active') : ?>
                                    <form method="post" class="d-inline" action="<?= url('admin/routes.php') ?>"
                                          onsubmit="return confirm('Disable this route?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="disable">
                                        <input type="hidden" name="route_id" value="<?= (int) $row['route_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger">
                                            <i class="bi bi-slash-circle"></i> Disable
                                        </button>
                                    </form>
                                <?php else : ?>
                                    <form method="post" class="d-inline" action="<?= url('admin/routes.php') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="enable">
                                        <input type="hidden" name="route_id" value="<?= (int) $row['route_id'] ?>">
                                        <button type="submit" class="btn btn-outline-success">
                                            <i class="bi bi-check-circle"></i> Enable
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
