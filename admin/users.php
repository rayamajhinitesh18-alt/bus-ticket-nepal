<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin/users-data.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = clean_input($_POST['action'] ?? '');
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($token)) {
        set_flash('danger', 'Invalid security token. Please try again.');
        redirect(url('admin/users.php'));
    }

    $userId = (int) ($_POST['user_id'] ?? 0);

    if ($userId <= 0) {
        set_flash('danger', 'Invalid user selected.');
        redirect(url('admin/users.php'));
    }

    $user = db_fetch_one('SELECT user_id, role, status FROM users WHERE user_id = ? LIMIT 1', [$userId]);

    if (!$user) {
        set_flash('danger', 'User not found.');
        redirect(url('admin/users.php'));
    }

    if ($user['role'] === 'admin') {
        set_flash('danger', 'Admin accounts cannot be modified.');
        redirect(url('admin/users.php'));
    }

    if ($action === 'activate') {
        db_execute('UPDATE users SET status = ? WHERE user_id = ?', ['active', $userId]);
        set_flash('success', 'User activated successfully.');
    } elseif ($action === 'deactivate') {
        db_execute('UPDATE users SET status = ? WHERE user_id = ?', ['blocked', $userId]);
        set_flash('success', 'User deactivated successfully.');
    } else {
        set_flash('danger', 'Invalid action.');
    }

    redirect(url('admin/users.php'));
}

$pageTitle = 'Manage Users';
$activeNav = 'users';

$search = clean_input($_GET['search'] ?? '');
$role   = clean_input($_GET['role'] ?? '');
$status = clean_input($_GET['status'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));

$result     = admin_users_fetch($search, $role, $status, $page);
$rows       = $result['rows'];
$pagination = $result['pagination'];

require_once __DIR__ . '/../includes/admin/header.php';
?>

<div class="admin-panel">
    <div class="admin-panel-header">
        <div>
            <h2 class="h5 mb-1">Users</h2>
            <p class="text-muted small mb-0"><?= number_format($pagination['total']) ?> total users</p>
        </div>
    </div>

    <form class="row g-2 mb-3" method="get" id="usersSearchForm"
          data-admin-search="<?= url('ajax/admin/search-users.php') ?>"
          data-target="usersTableBody"
          data-pagination-target="usersPagination">
        <div class="col-md-4">
            <input type="search" class="form-control" name="search" placeholder="Search by name or email..."
                   value="<?= e($search) ?>" autocomplete="off">
        </div>
        <div class="col-md-3">
            <select class="form-select" name="role">
                <option value="">All Roles</option>
                <option value="admin"<?= $role === 'admin' ? ' selected' : '' ?>>Admin</option>
                <option value="owner"<?= $role === 'owner' ? ' selected' : '' ?>>Owner</option>
                <option value="customer"<?= $role === 'customer' ? ' selected' : '' ?>>Customer</option>
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select" name="status">
                <option value="">All Statuses</option>
                <option value="active"<?= $status === 'active' ? ' selected' : '' ?>>Active</option>
                <option value="blocked"<?= $status === 'blocked' ? ' selected' : '' ?>>Blocked</option>
                <option value="pending"<?= $status === 'pending' ? ' selected' : '' ?>>Pending</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-search me-1"></i> Search
            </button>
        </div>
    </form>

    <div id="usersTableBody">
        <?php require __DIR__ . '/../includes/admin/partials/users-table.php'; ?>
    </div>

    <div class="mt-3" id="usersPagination">
        <?= render_pagination($pagination, url('admin/users.php'), [
            'search' => $search,
            'role'   => $role,
            'status' => $status,
        ]) ?>
    </div>
</div>

<!-- View User Modal -->
<div class="modal fade" id="viewUserModal" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewUserModalLabel">User Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Full Name</dt>
                    <dd class="col-sm-8" data-field="full_name">—</dd>
                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8" data-field="email">—</dd>
                    <dt class="col-sm-4">Phone</dt>
                    <dd class="col-sm-8" data-field="phone">—</dd>
                    <dt class="col-sm-4">Role</dt>
                    <dd class="col-sm-8" data-field="role">—</dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8" data-field="status">—</dd>
                    <dt class="col-sm-4">Created Date</dt>
                    <dd class="col-sm-8" data-field="created_at">—</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin/footer.php'; ?>
