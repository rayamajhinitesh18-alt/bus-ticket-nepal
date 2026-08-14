<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/customer/booking-data.php';
require_customer();

$tripId = (int) ($_GET['trip_id'] ?? 0);
$trip   = $tripId > 0 ? customer_get_bookable_trip($tripId) : null;

if (!$trip || !customer_trip_is_bookable($trip)) {
    set_flash('danger', 'This trip is not available for booking.');
    redirect(url('customer/search.php'));
}

$pageTitle = 'Book Seats';
$routeLabel = $trip['source'] . ' → ' . $trip['destination'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="mb-3">
        <a href="<?= url('customer/search.php') ?>" class="text-decoration-none small">
            <i class="bi bi-arrow-left"></i> Back to search
        </a>
    </div>

    <h1 class="h3 mb-3">Book Your Seats</h1>
    <?= render_flash() ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h2 class="h5 mb-1"><?= e($trip['bus_name']) ?></h2>
                            <p class="text-muted mb-0">
                                <?= e($routeLabel) ?> · <?= e(format_date($trip['travel_date'])) ?>
                                · Departs <?= e(format_time($trip['departure_time'])) ?>
                            </p>
                        </div>
                        <span class="badge text-bg-secondary" id="layoutBadge">Loading layout...</span>
                    </div>

                    <div class="seat-map-legend mb-3">
                        <span><span class="seat-legend seat-legend-available"></span> Available</span>
                        <span><span class="seat-legend seat-legend-booked"></span> Booked</span>
                        <span><span class="seat-legend seat-legend-selected"></span> Selected</span>
                    </div>

                    <div class="seat-map-container">
                        <div class="seat-map-driver">
                            <i class="bi bi-steering-wheel"></i> Driver
                        </div>
                        <div id="seatMap" class="seat-map">
                            <div class="text-center text-muted py-4">
                                <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                                Loading seat map...
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 sticky-top" style="top: 1rem;">
                <div class="card-header bg-primary text-white">
                    <h2 class="h6 mb-0">Booking Summary</h2>
                </div>
                <div class="card-body">
                    <form id="bookingForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="trip_id" value="<?= (int) $trip['trip_id'] ?>">

                        <dl class="row small mb-3">
                            <dt class="col-5">Bus</dt>
                            <dd class="col-7"><?= e($trip['bus_name']) ?></dd>
                            <dt class="col-5">Route</dt>
                            <dd class="col-7"><?= e($routeLabel) ?></dd>
                            <dt class="col-5">Date</dt>
                            <dd class="col-7"><?= e(format_date($trip['travel_date'])) ?></dd>
                            <dt class="col-5">Fare / seat</dt>
                            <dd class="col-7"><?= e(format_currency($trip['price'])) ?></dd>
                        </dl>

                        <div class="mb-3">
                            <label class="form-label">Selected Seats</label>
                            <div id="selectedSeatsDisplay" class="form-control bg-light text-muted">
                                No seats selected
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="passenger_name" class="form-label">Passenger Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="passenger_name" name="passenger_name"
                                   maxlength="100" required value="<?= e(current_user()['full_name'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label for="passenger_phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="passenger_phone" name="passenger_phone"
                                   maxlength="20" required placeholder="e.g. 9801234567">
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <strong>Total Amount</strong>
                            <strong class="text-primary" id="totalAmount"><?= e(format_currency(0)) ?></strong>
                        </div>

                        <div id="bookingFormError" class="alert alert-danger d-none small"></div>

                        <button type="submit" class="btn btn-primary w-100" id="confirmBookingBtn" disabled>
                            <i class="bi bi-check-circle me-1"></i> Confirm Booking
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.NBT_TRIP_ID = <?= (int) $trip['trip_id'] ?>;
window.NBT_SEAT_PRICE = <?= (float) $trip['price'] ?>;
window.NBT_LOAD_SEATS_URL = <?= json_encode(url('ajax/customer/load-seats.php')) ?>;
window.NBT_CREATE_BOOKING_URL = <?= json_encode(url('ajax/customer/create-booking.php')) ?>;
</script>
<link rel="stylesheet" href="<?= asset('css/customer.css') ?>">
<script src="<?= asset('js/customer.js') ?>"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
