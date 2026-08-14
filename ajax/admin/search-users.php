<?php
/**
 * AJAX: Search and filter users (admin).
 * GET /ajax/admin/search-users.php
 */

require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/admin/users-data.php';
require_admin();

$search = clean_input($_GET['search'] ?? '');
$role   = clean_input($_GET['role'] ?? '');
$status = clean_input($_GET['status'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));

$result     = admin_users_fetch($search, $role, $status, $page);
$rows       = $result['rows'];
$pagination = $result['pagination'];

ob_start();
require __DIR__ . '/../../includes/admin/partials/users-table.php';
$html = ob_get_clean();

ob_start();
echo render_pagination($pagination, url('admin/users.php'), [
    'search' => $search,
    'role'   => $role,
    'status' => $status,
]);
$paginationHtml = ob_get_clean();

json_response([
    'html'       => $html,
    'pagination' => $paginationHtml,
    'total'      => $pagination['total'],
    'page'       => $pagination['page'],
]);
