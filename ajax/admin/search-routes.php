<?php
/**
 * AJAX: Search routes (admin).
 */

require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/admin/routes-data.php';
require_admin();

$search = clean_input($_GET['search'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));

$result     = admin_routes_fetch($search, $page);
$rows       = $result['rows'];
$pagination = $result['pagination'];

ob_start();
require __DIR__ . '/../../includes/admin/partials/routes-table.php';
$html = ob_get_clean();

ob_start();
echo render_pagination($pagination, url('admin/routes.php'), ['search' => $search]);
$paginationHtml = ob_get_clean();

json_response([
    'html'       => $html,
    'pagination' => $paginationHtml,
    'total'      => $pagination['total'],
    'page'       => $pagination['page'],
]);
