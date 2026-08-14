<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

$pageTitle = 'Admin Dashboard';
$activeNav = 'dashboard';

$stats = [
    'users'       => (int) db_fetch_one('SELECT COUNT(*) AS cnt FROM users')['cnt'],
    'owners'      => (int) db_fetch_one('SELECT COUNT(*) AS cnt FROM bus_owners')['cnt'],
    'buses'       => (int) db_fetch_one('SELECT COUNT(*) AS cnt FROM buses')['cnt'],
    'routes'      => (int) db_fetch_one('SELECT COUNT(*) AS cnt FROM routes')['cnt'],
    'trips'       => (int) db_fetch_one('SELECT COUNT(*) AS cnt FROM trips')['cnt'],
    'bookings'    => (int) db_fetch_one('SELECT COUNT(*) AS cnt FROM bookings')['cnt'],
    'payments'    => (int) db_fetch_one('SELECT COUNT(*) AS cnt FROM payments')['cnt'],
];

$statCards = [
    ['label' => 'Total Users', 'value' => $stats['users'], 'icon' => 'bi-people-fill', 'color' => 'primary'],
    ['label' => 'Total Bus Owners', 'value' => $stats['owners'], 'icon' => 'bi-building', 'color' => 'info'],
    ['label' => 'Total Buses', 'value' => $stats['buses'], 'icon' => 'bi-bus-front-fill', 'color' => 'success'],
    ['label' => 'Total Routes', 'value' => $stats['routes'], 'icon' => 'bi-signpost-split-fill', 'color' => 'warning'],
    ['label' => 'Total Trips', 'value' => $stats['trips'], 'icon' => 'bi-calendar-check-fill', 'color' => 'secondary'],
    ['label' => 'Total Bookings', 'value' => $stats['bookings'], 'icon' => 'bi-ticket-perforated-fill', 'color' => 'danger'],
    ['label' => 'Total Payments', 'value' => $stats['payments'], 'icon' => 'bi-credit-card-fill', 'color' => 'dark'],
];

$quickLinks = [
    ['label' => 'Manage Users', 'desc' => 'View and manage all accounts', 'icon' => 'bi-people', 'url' => url('admin/users.php'), 'color' => 'primary'],
    ['label' => 'Manage Routes', 'desc' => 'Add and edit intercity routes', 'icon' => 'bi-signpost-split', 'url' => url('admin/routes.php'), 'color' => 'warning'],
    ['label' => 'Manage Buses', 'desc' => 'Monitor fleet and owners', 'icon' => 'bi-bus-front', 'url' => url('admin/buses.php'), 'color' => 'success'],
    ['label' => 'Manage Trips', 'desc' => 'View schedules and cancel trips', 'icon' => 'bi-calendar-event', 'url' => url('admin/trips.php'), 'color' => 'info'],
];

require_once __DIR__ . '/../includes/admin/header.php';
?>

<div class="row g-3 mb-4">
    <?php foreach ($statCards as $card) : ?>
        <div class="col-sm-6 col-xl-4 col-xxl-3">
            <div class="card admin-stat-card">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="admin-stat-icon bg-<?= e($card['color']) ?> bg-opacity-10 text-<?= e($card['color']) ?>">
                        <i class="bi <?= e($card['icon']) ?>"></i>
                    </div>
                    <div>
                        <div class="text-muted small"><?= e($card['label']) ?></div>
                        <div class="fs-4 fw-bold"><?= number_format($card['value']) ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="admin-panel">
    <h2 class="h5 mb-3">Quick Links</h2>
    <div class="row g-3">
        <?php foreach ($quickLinks as $link) : ?>
            <div class="col-md-6 col-xl-3">
                <a href="<?= e($link['url']) ?>" class="admin-quick-link">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex align-items-start gap-3">
                                <div class="admin-stat-icon bg-<?= e($link['color']) ?> bg-opacity-10 text-<?= e($link['color']) ?>">
                                    <i class="bi <?= e($link['icon']) ?>"></i>
                                </div>
                                <div>
                                    <h3 class="h6 mb-1"><?= e($link['label']) ?></h3>
                                    <p class="text-muted small mb-0"><?= e($link['desc']) ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin/footer.php'; ?>
