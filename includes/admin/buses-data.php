<?php
/**
 * Shared query helpers for admin bus management.
 */

function admin_buses_build_filters(string $search, int $ownerId): array
{
    $where  = ['1=1'];
    $params = [];

    if ($search !== '') {
        $where[]  = '(b.bus_name LIKE ? OR b.bus_number LIKE ? OR bo.company_name LIKE ?)';
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($ownerId > 0) {
        $where[]  = 'b.owner_id = ?';
        $params[] = $ownerId;
    }

    return [
        'sql'    => implode(' AND ', $where),
        'params' => $params,
    ];
}

function admin_buses_fetch(string $search, int $ownerId, int $page, int $perPage = 10): array
{
    $filters    = admin_buses_build_filters($search, $ownerId);
    $countSql   = 'SELECT COUNT(*) AS cnt
                   FROM buses b
                   INNER JOIN bus_owners bo ON bo.owner_id = b.owner_id
                   WHERE ' . $filters['sql'];
    $total      = (int) db_fetch_one($countSql, $filters['params'])['cnt'];
    $pagination = paginate($total, $page, $perPage);

    $sql = 'SELECT b.bus_id, b.bus_name, b.bus_number, b.bus_type, b.total_seats, b.status,
                   bo.company_name AS owner_name, bo.owner_id
            FROM buses b
            INNER JOIN bus_owners bo ON bo.owner_id = b.owner_id
            WHERE ' . $filters['sql'] . '
            ORDER BY b.created_at DESC
            LIMIT ' . (int) $pagination['per_page'] . ' OFFSET ' . (int) $pagination['offset'];

    $rows = db_fetch_all($sql, $filters['params']);

    return [
        'rows'       => $rows,
        'pagination' => $pagination,
    ];
}

function admin_buses_owners_list(): array
{
    return db_fetch_all(
        'SELECT bo.owner_id, bo.company_name
         FROM bus_owners bo
         ORDER BY bo.company_name ASC'
    );
}
