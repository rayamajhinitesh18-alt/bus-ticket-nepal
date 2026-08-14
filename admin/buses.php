<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin/buses-data.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = clean_input($_POST['action'] ?? '');
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($token)) {
        set_flash('danger', 'Invalid security token. Please try again.');
        redirect(url('admin/buses.php'));
    }

    $busId = (int) ($_POST['bus_id'] ?? 0);

    if ($busId <= 0) {
        set_flash('danger', 'Invalid bus selected.');
        redirect(url('admin/buses.php'));
    }

    $bus = db_fetch_one('SELECT bus_id FROM buses WHERE bus_id = ? LIMIT 1', [$busId]);

    if (!$bus) {
        set_flash('danger', 'Bus not found.');
        redirect(url('admin/buses.php'));
    }

    if ($action === 'activate') {
        db_execute('UPDATE buses SET status = ? WHERE bus_id = ?', ['active', $busId]);
        set_flash('success', 'Bus activated successfully.');
    } elseif ($action === 'suspend') {
        db_execute('UPDATE buses SET status = ? WHERE bus_id = ?', ['inactive', $busId]);
        set_flash('success', 'Bus suspended successfully.');
    } else {
        set_flash('danger', 'Invalid action.');
    }

    redirect(url('admin/buses.php'));
}

$pageTitle = 'Manage Buses';
$activeNav = 'buses';

$search  = clean_input($_GET['search'] ?? '');
$ownerId = (int) ($_GET['owner_id'] ?? 0);
$page    = max(1, (int) ($_GET['page'] ?? 1));

$result     = admin_buses_fetch($search, $ownerId, $page);
$rows       = $result['rows'];
$pagination = $result['pagination'];
$owners     = admin_buses_owners_list();

require_once __DIR__ . '/../includes/admin/header.php';
?>

<div class="admin-panel">
    <div class="admin-panel-header">
        <div>
            <h2 class="h5 mb-1">Buses</h2>
            <p class="text-muted small mb-0"><?= number_format($pagination['total']) ?> total buses</p>
        </div>
    </div>

    <form class="row g-2 mb-3" method="get" id="busesSearchForm"
          data-admin-search="<?= url('ajax/admin/search-buses.php') ?>"
          data-target="busesTableBody"
          data-pagination-target="busesPagination">
        <div class="col-md-5">
            <input type="search" class="form-control" name="search"
                   placeholder="Search by bus name, number, or owner..."
                   value="<?= e($search) ?>" autocomplete="off">
        </div>
        <div class="col-md-5">
            <select class="form-select" name="owner_id">
                <option value="">All Owners</option>
                <?php foreach ($owners as $owner) : ?>
                    <option value="<?= (int) $owner['owner_id'] ?>"
                        <?= $ownerId === (int) $owner['owner_id'] ? ' selected' : '' ?>>
                        <?= e($owner['company_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-search me-1"></i> Search
            </button>
        </div>
    </form>

    <div id="busesTableBody">
        <?php require __DIR__ . '/../includes/admin/partials/buses-table.php'; ?>
    </div>

    <div class="mt-3" id="busesPagination">
        <?= render_pagination($pagination, url('admin/buses.php'), [
            'search'   => $search,
            'owner_id' => $ownerId ?: '',
        ]) ?>
    </div>
</div>

<!-- View Bus Modal -->
<div class="modal fade" id="viewBusModal" tabindex="-1" aria-labelledby="viewBusModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewBusModalLabel">Bus Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Bus Name</dt>
                    <dd class="col-sm-8" data-field="bus_name">—</dd>
                    <dt class="col-sm-4">Bus Number</dt>
                    <dd class="col-sm-8" data-field="bus_number">—</dd>
                    <dt class="col-sm-4">Bus Type</dt>
                    <dd class="col-sm-8" data-field="bus_type">—</dd>
                    <dt class="col-sm-4">Seat Capacity</dt>
                    <dd class="col-sm-8" data-field="total_seats">—</dd>
                    <dt class="col-sm-4">Owner Name</dt>
                    <dd class="col-sm-8" data-field="owner_name">—</dd>
                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8" data-field="status">—</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin/footer.php'; ?>
