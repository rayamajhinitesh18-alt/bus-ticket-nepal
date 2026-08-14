<?php
/** @var array $rows */
/** @var array|null $pagination */
?>
<div class="admin-table-wrap">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created Date</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)) : ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">No users found.</td>
                </tr>
            <?php else : ?>
                <?php foreach ($rows as $row) :
                    $viewData = json_encode([
                        'full_name'  => $row['full_name'],
                        'email'      => $row['email'],
                        'phone'      => $row['phone'],
                        'role'       => ucfirst($row['role']),
                        'status'     => ucfirst($row['status']),
                        'created_at' => format_date(substr($row['created_at'], 0, 10)),
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                    $isAdmin = $row['role'] === 'admin';
                ?>
                    <tr>
                        <td><?= (int) $row['user_id'] ?></td>
                        <td><?= e($row['full_name']) ?></td>
                        <td><?= e($row['email']) ?></td>
                        <td><?= e($row['phone']) ?></td>
                        <td><span class="badge text-bg-secondary"><?= e(ucfirst($row['role'])) ?></span></td>
                        <td><span class="badge text-bg-<?= status_badge_class($row['status']) ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                        <td><?= e(format_date(substr($row['created_at'], 0, 10))) ?></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary" data-view-user='<?= e($viewData) ?>'>
                                    <i class="bi bi-eye"></i> View
                                </button>
                                <?php if (!$isAdmin && $row['status'] !== 'active') : ?>
                                    <form method="post" class="d-inline" action="<?= url('admin/users.php') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="activate">
                                        <input type="hidden" name="user_id" value="<?= (int) $row['user_id'] ?>">
                                        <button type="submit" class="btn btn-outline-success" title="Activate">
                                            <i class="bi bi-check-circle"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!$isAdmin && $row['status'] === 'active') : ?>
                                    <form method="post" class="d-inline" action="<?= url('admin/users.php') ?>" onsubmit="return confirm('Deactivate this user?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="deactivate">
                                        <input type="hidden" name="user_id" value="<?= (int) $row['user_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger" title="Deactivate">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($isAdmin) : ?>
                                    <span class="btn btn-outline-secondary disabled" title="Admin accounts cannot be deactivated">
                                        <i class="bi bi-shield-lock"></i>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
