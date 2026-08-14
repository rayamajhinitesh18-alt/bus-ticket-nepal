<?php
/**
 * Shared query helpers for admin trip management.
 */

function admin_trips_build_filters(string $search): array
{
    $where  = ['1=1'];
    $params = [];

    if ($search !== '') {
        $where[]  = '(r.source LIKE ? OR r.destination LIKE ? OR b.bus_name LIKE ? OR b.bus_number LIKE ? OR t.travel_date LIKE ?)';
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    return [
        'sql'    => implode(' AND ', $where),
        'params' => $params,
    ];
}

function admin_trips_fetch(string $search, int $page, int $perPage = 10): array
{
    $filters    = admin_trips_build_filters($search);
    $countSql   = 'SELECT COUNT(*) AS cnt
                   FROM trips t
                   INNER JOIN routes r ON r.route_id = t.route_id
                   INNER JOIN buses b ON b.bus_id = t.bus_id
                   WHERE ' . $filters['sql'];
    $total      = (int) db_fetch_one($countSql, $filters['params'])['cnt'];
    $pagination = paginate($total, $page, $perPage);

    $sql = 'SELECT t.trip_id, t.travel_date, t.departure_time, t.arrival_time, t.price, t.status,
                   r.source, r.destination,
                   b.bus_name, b.bus_number, b.total_seats,
                   (
                       b.total_seats - COALESCE((
                           SELECT COUNT(DISTINCT bs.seat_id)
                           FROM booking_seats bs
                           INNER JOIN bookings bk ON bk.booking_id = bs.booking_id
                           WHERE bs.trip_id = t.trip_id
                             AND bk.booking_status IN (\'pending\', \'awaiting_verification\', \'confirmed\')
                       ), 0)
                   ) AS available_seats
            FROM trips t
            INNER JOIN routes r ON r.route_id = t.route_id
            INNER JOIN buses b ON b.bus_id = t.bus_id
            WHERE ' . $filters['sql'] . '
            ORDER BY t.travel_date DESC, t.departure_time DESC
            LIMIT ' . (int) $pagination['per_page'] . ' OFFSET ' . (int) $pagination['offset'];

    $rows = db_fetch_all($sql, $filters['params']);

    return [
        'rows'       => $rows,
        'pagination' => $pagination,
    ];
}
