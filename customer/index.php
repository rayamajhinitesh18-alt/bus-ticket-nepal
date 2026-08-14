<?php
require_once __DIR__ . '/../includes/init.php';
require_customer();

$pageTitle = 'Customer Dashboard';
$user      = current_user();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="mb-4">
        <h1 class="h3 mb-1">Customer Dashboard</h1>
        <p class="text-muted mb-0">Welcome back, <?= e($user['full_name'] ?? 'Customer') ?></p>
    </div>

    <?= render_flash() ?>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card customer-dash-card h-100 shadow-sm border-0">
                <div class="card-body d-flex flex-column">
                    <div class="mb-3">
                        <i class="bi bi-search text-primary fs-2"></i>
                    </div>
                    <h2 class="h5 card-title">Search Buses</h2>
                    <p class="card-text text-muted flex-grow-1">
                        Find available trips by origin, destination, and travel date.
                    </p>
                    <a href="<?= url('customer/search.php') ?>" class="btn btn-primary">
                        <i class="bi bi-search me-1"></i> Search Trips
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card customer-dash-card h-100 shadow-sm border-0">
                <div class="card-body d-flex flex-column">
                    <div class="mb-3">
                        <i class="bi bi-ticket-perforated text-success fs-2"></i>
                    </div>
                    <h2 class="h5 card-title">My Bookings</h2>
                    <p class="card-text text-muted flex-grow-1">
                        View your booking history, payment status, and ticket details.
                    </p>
                    <a href="<?= url('customer/bookings.php') ?>" class="btn btn-outline-primary">
                        <i class="bi bi-list-ul me-1"></i> View Bookings
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="<?= asset('css/customer.css') ?>">

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
