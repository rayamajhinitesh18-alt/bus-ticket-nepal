<?php
/**
 * AJAX: Search buses (admin).
 */

require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/admin/buses-data.php';
require_admin();

$search  = clean_input($_GET['search'] ?? '');
$ownerId = (int) ($_GET['owner_id'] ?? 0);
$page    = max(1, (int) ($_GET['page'] ?? 1));

$result     = admin_buses_fetch($search, $ownerId, $page);
$rows       = $result['rows'];
$pagination = $result['pagination'];

ob_start();
require __DIR__ . '/../../includes/admin/partials/buses-table.php';
$html = ob_get_clean();

ob_start();
echo render_pagination($pagination, url('admin/buses.php'), [
    'search'   => $search,
    'owner_id' => $ownerId ?: '',
]);
$paginationHtml = ob_get_clean();

json_response([
    'html'       => $html,
    'pagination' => $paginationHtml,
    'total'      => $pagination['total'],
    'page'       => $pagination['page'],
]);
