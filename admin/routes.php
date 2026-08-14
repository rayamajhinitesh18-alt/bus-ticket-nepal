<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin/routes-data.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = clean_input($_POST['action'] ?? '');
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($token)) {
        set_flash('danger', 'Invalid security token. Please try again.');
        redirect(url('admin/routes.php'));
    }

    if ($action === 'create' || $action === 'update') {
        $routeId = (int) ($_POST['route_id'] ?? 0);
        $errors  = admin_route_validate($_POST, $action === 'update' ? $routeId : null);

        if (!empty($errors)) {
            set_flash('danger', implode(' ', $errors));
            redirect(url('admin/routes.php'));
        }

        $source      = clean_input($_POST['source']);
        $destination = clean_input($_POST['destination']);
        $distanceKm  = (float) $_POST['distance_km'];
        $duration    = (int) $_POST['duration_minutes'];

        if ($action === 'create') {
            db_execute(
                'INSERT INTO routes (source, destination, distance_km, duration_minutes, status)
                 VALUES (?, ?, ?, ?, ?)',
                [$source, $destination, $distanceKm, $duration, 'active']
            );
            set_flash('success', 'Route added successfully.');
        } else {
            if ($routeId <= 0) {
                set_flash('danger', 'Invalid route selected.');
                redirect(url('admin/routes.php'));
            }

            db_execute(
                'UPDATE routes SET source = ?, destination = ?, distance_km = ?, duration_minutes = ?
                 WHERE route_id = ?',
                [$source, $destination, $distanceKm, $duration, $routeId]
            );
            set_flash('success', 'Route updated successfully.');
        }
    } elseif ($action === 'disable') {
        $routeId = (int) ($_POST['route_id'] ?? 0);
        if ($routeId > 0) {
            db_execute('UPDATE routes SET status = ? WHERE route_id = ?', ['inactive', $routeId]);
            set_flash('success', 'Route disabled successfully.');
        }
    } elseif ($action === 'enable') {
        $routeId = (int) ($_POST['route_id'] ?? 0);
        if ($routeId > 0) {
            db_execute('UPDATE routes SET status = ? WHERE route_id = ?', ['active', $routeId]);
            set_flash('success', 'Route enabled successfully.');
        }
    } else {
        set_flash('danger', 'Invalid action.');
    }

    redirect(url('admin/routes.php'));
}

$pageTitle = 'Manage Routes';
$activeNav = 'routes';

$search = clean_input($_GET['search'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));

$result     = admin_routes_fetch($search, $page);
$rows       = $result['rows'];
$pagination = $result['pagination'];

require_once __DIR__ . '/../includes/admin/header.php';
?>

<div class="admin-panel mb-4">
    <h2 class="h5 mb-3" id="routeFormTitle">Add Route</h2>
    <form method="post" id="routeForm" class="row g-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="route_id" value="">
        <div class="col-md-3">
            <label class="form-label">Origin <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="source" required maxlength="100" placeholder="e.g. Kathmandu">
        </div>
        <div class="col-md-3">
            <label class="form-label">Destination <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="destination" required maxlength="100" placeholder="e.g. Pokhara">
        </div>
        <div class="col-md-2">
            <label class="form-label">Distance (KM) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" name="distance_km" required min="0.01" step="0.01" placeholder="200">
        </div>
        <div class="col-md-2">
            <label class="form-label">Est. Duration (min) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" name="duration_minutes" required min="1" step="1" placeholder="360">
        </div>
        <div class="col-md-2 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1" id="routeSubmitBtn">Add Route</button>
            <button type="button" class="btn btn-outline-secondary d-none" id="routeCancelEdit" onclick="resetRouteForm()">Cancel</button>
        </div>
    </form>
</div>

<div class="admin-panel">
    <div class="admin-panel-header">
        <div>
            <h2 class="h5 mb-1">All Routes</h2>
            <p class="text-muted small mb-0"><?= number_format($pagination['total']) ?> total routes</p>
        </div>
    </div>

    <form class="row g-2 mb-3" method="get" id="routesSearchForm"
          data-admin-search="<?= url('ajax/admin/search-routes.php') ?>"
          data-target="routesTableBody"
          data-pagination-target="routesPagination">
        <div class="col-md-10">
            <input type="search" class="form-control" name="search" placeholder="Search by origin or destination..."
                   value="<?= e($search) ?>" autocomplete="off">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-search me-1"></i> Search
            </button>
        </div>
    </form>

    <div id="routesTableBody">
        <?php require __DIR__ . '/../includes/admin/partials/routes-table.php'; ?>
    </div>

    <div class="mt-3" id="routesPagination">
        <?= render_pagination($pagination, url('admin/routes.php'), ['search' => $search]) ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin/footer.php'; ?>
