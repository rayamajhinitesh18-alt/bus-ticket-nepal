<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/customer/booking-data.php';
require_customer();

$pageTitle = 'My Bookings';
$search    = clean_input($_GET['search'] ?? '');
$page      = max(1, (int) ($_GET['page'] ?? 1));

$result     = customer_bookings_fetch(current_user_id(), $search, $page);
$rows       = $result['rows'];
$pagination = $result['pagination'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h1 class="h3 mb-1">My Bookings</h1>
            <p class="text-muted mb-0"><?= number_format($pagination['total']) ?> booking<?= $pagination['total'] !== 1 ? 's' : '' ?></p>
        </div>
        <a href="<?= url('customer/search.php') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-search me-1"></i> Search Trips
        </a>
    </div>

    <?= render_flash() ?>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="get" class="row g-2 mb-3">
                <div class="col-md-10">
                    <input type="search" class="form-control" name="search"
                           placeholder="Search by booking ID, route, or bus name..."
                           value="<?= e($search) ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="bi bi-search me-1"></i> Search
                    </button>
                </div>
            </form>

            <?php require __DIR__ . '/../includes/customer/partials/bookings-table.php'; ?>

            <div class="mt-3">
                <?= render_pagination($pagination, url('customer/bookings.php'), ['search' => $search]) ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
