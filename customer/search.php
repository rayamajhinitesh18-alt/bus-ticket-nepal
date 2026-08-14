<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/customer/booking-data.php';
require_customer();

$pageTitle = 'Search Buses';
$cities    = customer_active_route_cities();
$routes    = customer_route_pairs();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h1 class="h3 mb-1">Search Buses</h1>
            <p class="text-muted mb-0">Find available trips across Nepal</p>
        </div>
        <a href="<?= url('customer/bookings.php') ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-list-ul me-1"></i> My Bookings
        </a>
    </div>

    <?= render_flash() ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form id="tripSearchForm" novalidate>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="origin" class="form-label">Origin</label>
                        <select class="form-select" id="origin" name="origin" required>
                            <option value="">Select origin</option>
                            <?php foreach ($cities as $city) : ?>
                                <option value="<?= e($city) ?>"><?= e($city) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="destination" class="form-label">Destination</label>
                        <select class="form-select" id="destination" name="destination" required>
                            <option value="">Select destination</option>
                            <?php foreach ($cities as $city) : ?>
                                <option value="<?= e($city) ?>"><?= e($city) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="travel_date" class="form-label">Travel Date</label>
                        <input type="date" class="form-control" id="travel_date" name="travel_date"
                               min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary" id="searchTripsBtn">
                            <i class="bi bi-search me-1"></i> Search Trips
                        </button>
                    </div>
                </div>
            </form>
            <div id="searchFormError" class="alert alert-danger mt-3 d-none" role="alert"></div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h2 class="h6 mb-0">Available Trips</h2>
        </div>
        <div class="card-body" id="tripsResults">
            <p class="text-muted mb-0">Enter your route and date above to see available trips.</p>
        </div>
    </div>
</div>

<script>
window.NBT_ROUTES = <?= json_encode($routes, JSON_UNESCAPED_UNICODE) ?>;
window.NBT_SEARCH_TRIPS_URL = <?= json_encode(url('ajax/customer/search-trips.php')) ?>;
</script>
<link rel="stylesheet" href="<?= asset('css/customer.css') ?>">
<script src="<?= asset('js/customer.js') ?>"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
