<?php
/**
 * Shared query helpers for admin user management.
 */

function admin_users_build_filters(string $search, string $role, string $status): array
{
    $where  = ['1=1'];
    $params = [];

    if ($search !== '') {
        $where[]  = '(u.full_name LIKE ? OR u.email LIKE ?)';
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }

    if ($role !== '' && in_array($role, ['admin', 'owner', 'customer'], true)) {
        $where[]  = 'u.role = ?';
        $params[] = $role;
    }

    if ($status !== '' && in_array($status, ['active', 'blocked', 'pending'], true)) {
        $where[]  = 'u.status = ?';
        $params[] = $status;
    }

    return [
        'sql'    => implode(' AND ', $where),
        'params' => $params,
    ];
}

function admin_users_fetch(string $search, string $role, string $status, int $page, int $perPage = 10): array
{
    $filters    = admin_users_build_filters($search, $role, $status);
    $countSql   = 'SELECT COUNT(*) AS cnt FROM users u WHERE ' . $filters['sql'];
    $total      = (int) db_fetch_one($countSql, $filters['params'])['cnt'];
    $pagination = paginate($total, $page, $perPage);

    $sql = 'SELECT u.user_id, u.full_name, u.email, u.phone, u.role, u.status, u.created_at
            FROM users u
            WHERE ' . $filters['sql'] . '
            ORDER BY u.created_at DESC
            LIMIT ' . (int) $pagination['per_page'] . ' OFFSET ' . (int) $pagination['offset'];

    $rows = db_fetch_all($sql, $filters['params']);

    return [
        'rows'       => $rows,
        'pagination' => $pagination,
    ];
}
