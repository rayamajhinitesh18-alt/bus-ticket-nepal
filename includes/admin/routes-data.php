<?php
/**
 * Shared query helpers for admin route management.
 */

function admin_routes_build_filters(string $search): array
{
    $where  = ['1=1'];
    $params = [];

    if ($search !== '') {
        $where[]  = '(r.source LIKE ? OR r.destination LIKE ?)';
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }

    return [
        'sql'    => implode(' AND ', $where),
        'params' => $params,
    ];
}

function admin_routes_fetch(string $search, int $page, int $perPage = 10): array
{
    $filters    = admin_routes_build_filters($search);
    $countSql   = 'SELECT COUNT(*) AS cnt FROM routes r WHERE ' . $filters['sql'];
    $total      = (int) db_fetch_one($countSql, $filters['params'])['cnt'];
    $pagination = paginate($total, $page, $perPage);

    $sql = 'SELECT r.route_id, r.source, r.destination, r.distance_km, r.duration_minutes, r.status, r.created_at
            FROM routes r
            WHERE ' . $filters['sql'] . '
            ORDER BY r.source ASC, r.destination ASC
            LIMIT ' . (int) $pagination['per_page'] . ' OFFSET ' . (int) $pagination['offset'];

    $rows = db_fetch_all($sql, $filters['params']);

    return [
        'rows'       => $rows,
        'pagination' => $pagination,
    ];
}

function admin_route_validate(array $data, ?int $excludeId = null): array
{
    $errors = [];

    $source      = clean_input($data['source'] ?? '');
    $destination = clean_input($data['destination'] ?? '');
    $distanceKm  = trim($data['distance_km'] ?? '');
    $duration    = trim($data['duration_minutes'] ?? '');

    if ($source === '') {
        $errors[] = 'Origin is required.';
    }

    if ($destination === '') {
        $errors[] = 'Destination is required.';
    }

    if ($source !== '' && $destination !== '' && strcasecmp($source, $destination) === 0) {
        $errors[] = 'Origin and destination must be different.';
    }

    if ($distanceKm === '' || !is_numeric($distanceKm) || (float) $distanceKm <= 0) {
        $errors[] = 'Distance (KM) must be a positive number.';
    }

    if ($duration === '' || !ctype_digit($duration) || (int) $duration <= 0) {
        $errors[] = 'Estimated duration (minutes) must be a positive whole number.';
    }

    if (empty($errors)) {
        $params = [$source, $destination];
        $sql    = 'SELECT route_id FROM routes WHERE source = ? AND destination = ?';
        if ($excludeId) {
            $sql     .= ' AND route_id != ?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';

        if (db_fetch_one($sql, $params)) {
            $errors[] = 'A route with this origin and destination already exists.';
        }
    }

    return $errors;
}
