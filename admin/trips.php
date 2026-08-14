<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin/trips-data.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = clean_input($_POST['action'] ?? '');
    $token  = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($token)) {
        set_flash('danger', 'Invalid security token. Please try again.');
        redirect(url('admin/trips.php'));
    }

    $tripId = (int) ($_POST['trip_id'] ?? 0);

    if ($tripId <= 0) {
        set_flash('danger', 'Invalid trip selected.');
        redirect(url('admin/trips.php'));
    }

    $trip = db_fetch_one('SELECT trip_id, status FROM trips WHERE trip_id = ? LIMIT 1', [$tripId]);

    if (!$trip) {
        set_flash('danger', 'Trip not found.');
        redirect(url('admin/trips.php'));
    }

    if ($action === 'cancel') {
        if ($trip['status'] !== 'scheduled') {
            set_flash('danger', 'Only scheduled trips can be cancelled.');
            redirect(url('admin/trips.php'));
        }

        db_execute('UPDATE trips SET status = ? WHERE trip_id = ?', ['cancelled', $tripId]);
        set_flash('success', 'Trip cancelled successfully.');
    } else {
        set_flash('danger', 'Invalid action.');
    }

    redirect(url('admin/trips.php'));
}

$pageTitle = 'Manage Trips';
$activeNav = 'trips';

$search = clean_input($_GET['search'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));

$result     = admin_trips_fetch($search, $page);
$rows       = $result['rows'];
$pagination = $result['pagination'];

require_once __DIR__ . '/../includes/admin/header.php';
?>

<div class="admin-panel">
    <div class="admin-panel-header">
        <div>
            <h2 class="h5 mb-1">Trips</h2>
            <p class="text-muted small mb-0"><?= number_format($pagination['total']) ?> total trips</p>
        </div>
    </div>

    <form class="row g-2 mb-3" method="get" id="tripsSearchForm"
          data-admin-search="<?= url('ajax/admin/search-trips.php') ?>"
          data-target="tripsTableBody"
          data-pagination-target="tripsPagination">
        <div class="col-md-10">
            <input type="search" class="form-control" name="search"
                   placeholder="Search by route, bus, or date..."
                   value="<?= e($search) ?>" autocomplete="off">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-search me-1"></i> Search
            </button>
        </div>
    </form>

    <div id="tripsTableBody">
        <?php require __DIR__ . '/../includes/admin/partials/trips-table.php'; ?>
    </div>

    <div class="mt-3" id="tripsPagination">
        <?= render_pagination($pagination, url('admin/trips.php'), ['search' => $search]) ?>
    </div>
</div>

<!-- View Trip Modal -->
<div class="modal fade" id="viewTripModal" tabindex="-1" aria-labelledby="viewTripModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewTripModalLabel">Trip Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Route</dt>
                    <dd class="col-sm-7" data-field="route">—</dd>
                    <dt class="col-sm-5">Bus</dt>
                    <dd class="col-sm-7" data-field="bus">—</dd>
                    <dt class="col-sm-5">Departure Date</dt>
                    <dd class="col-sm-7" data-field="travel_date">—</dd>
                    <dt class="col-sm-5">Departure Time</dt>
                    <dd class="col-sm-7" data-field="departure_time">—</dd>
                    <dt class="col-sm-5">Arrival Time</dt>
                    <dd class="col-sm-7" data-field="arrival_time">—</dd>
                    <dt class="col-sm-5">Price</dt>
                    <dd class="col-sm-7" data-field="price">—</dd>
                    <dt class="col-sm-5">Available Seats</dt>
                    <dd class="col-sm-7" data-field="available_seats">—</dd>
                    <dt class="col-sm-5">Status</dt>
                    <dd class="col-sm-7" data-field="status">—</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin/footer.php'; ?>
