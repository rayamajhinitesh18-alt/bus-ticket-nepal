<?php
require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-section py-5 mb-4">
    <div class="container py-4 text-center">
        <h1 class="display-5 fw-bold mb-3"><?= e(APP_NAME) ?></h1>
        <p class="lead mb-4 opacity-75"><?= e(APP_TAGLINE) ?></p>
        <a href="<?= url('verify-db.php') ?>" class="btn btn-light btn-lg">Check System Status</a>
    </div>
</section>

<div class="container">
    <?= render_flash() ?>

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title">For Customers</h5>
                    <p class="card-text text-muted">Search routes, select seats, and book tickets online.</p>
                    <span class="badge bg-secondary">Coming soon</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title">For Bus Owners</h5>
                    <p class="card-text text-muted">Manage buses, schedules, and view booking reports.</p>
                    <span class="badge bg-secondary">Coming soon</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title">For Administrators</h5>
                    <p class="card-text text-muted">Oversee users, routes, and platform operations.</p>
                    <span class="badge bg-secondary">Coming soon</span>
                </div>
            </div>
        </div>
    </div>

    <div class="placeholder-panel p-4 text-center text-muted">
        <p class="mb-0">Project foundation is ready. Modules will be built in upcoming phases.</p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
