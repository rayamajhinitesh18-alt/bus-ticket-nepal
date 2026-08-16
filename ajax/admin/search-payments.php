<?php
/**
 * AJAX: Search and filter payments (admin).
 * GET /ajax/admin/search-payments.php
 */

require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/admin/payments-data.php';
require_admin();

$tab    = clean_input($_GET['tab'] ?? 'pending');
$search = clean_input($_GET['search'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));

if (!in_array($tab, ['pending', 'verified', 'rejected'], true)) {
    $tab = 'pending';
}

$result     = admin_payments_fetch($tab, $search, $page);
$rows       = $result['rows'];
$pagination = $result['pagination'];

ob_start();
require __DIR__ . '/../../includes/admin/partials/payments-table.php';
$html = ob_get_clean();

ob_start();
echo render_pagination($pagination, url('admin/payments.php'), ['tab' => $tab, 'search' => $search]);
$paginationHtml = ob_get_clean();

json_response([
    'html'       => $html,
    'pagination' => $paginationHtml,
    'total'      => $pagination['total'],
    'page'       => $pagination['page'],
]);
