<?php
/**
 * AJAX: Search available trips for customers.
 * GET /ajax/customer/search-trips.php
 */

require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/customer/booking-data.php';
require_customer();

$source      = clean_input($_GET['origin'] ?? $_GET['source'] ?? '');
$destination = clean_input($_GET['destination'] ?? '');
$travelDate  = clean_input($_GET['travel_date'] ?? '');

$error = customer_validate_search_input($source, $destination, $travelDate);
if ($error !== null) {
    json_response(['success' => false, 'error' => $error], 422);
}

$trips = customer_search_trips($source, $destination, $travelDate);

ob_start();
require __DIR__ . '/../../includes/customer/partials/trips-results.php';
$html = ob_get_clean();

json_response([
    'success' => true,
    'count'   => count($trips),
    'html'    => $html,
    'trips'   => array_map(static function (array $trip): array {
        return [
            'trip_id'         => (int) $trip['trip_id'],
            'bus_name'        => $trip['bus_name'],
            'bus_number'      => $trip['bus_number'],
            'route'           => $trip['source'] . ' → ' . $trip['destination'],
            'departure_time'  => format_time($trip['departure_time']),
            'arrival_time'    => format_time($trip['arrival_time']),
            'price'           => format_currency($trip['price']),
            'available_seats' => (int) $trip['available_seats'],
            'book_url'        => url('customer/book.php?trip_id=' . (int) $trip['trip_id']),
        ];
    }, $trips),
]);
