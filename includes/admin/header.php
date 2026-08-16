<?php
/**
 * Admin dashboard layout — header, sidebar, top navbar.
 *
 * @var string $pageTitle
 * @var string $activeNav  dashboard|users|routes|buses|trips
 */

$pageTitle = $pageTitle ?? 'Admin Dashboard';
$activeNav = $activeNav ?? 'dashboard';
$user      = current_user();

$navItems = [
    'dashboard' => ['label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'url' => url('admin/')],
    'users'     => ['label' => 'Users', 'icon' => 'bi-people', 'url' => url('admin/users.php')],
    'routes'    => ['label' => 'Routes', 'icon' => 'bi-signpost-split', 'url' => url('admin/routes.php')],
    'buses'     => ['label' => 'Buses', 'icon' => 'bi-bus-front', 'url' => url('admin/buses.php')],
    'trips'     => ['label' => 'Trips', 'icon' => 'bi-calendar-event', 'url' => url('admin/trips.php')],
    'payments'  => ['label' => 'Payments', 'icon' => 'bi-credit-card', 'url' => url('admin/payments.php')],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?> | Admin | <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin-body">

<div class="admin-wrapper">
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-sidebar-brand">
            <a href="<?= url('admin/') ?>" class="text-decoration-none text-white">
                <i class="bi bi-bus-front-fill me-2"></i>
                <span><?= e(APP_NAME) ?></span>
            </a>
            <small class="d-block text-white-50 mt-1">Admin Panel</small>
        </div>
        <nav class="admin-sidebar-nav">
            <ul class="nav flex-column">
                <?php foreach ($navItems as $key => $item) : ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $activeNav === $key ? ' active' : '' ?>"
                           href="<?= e($item['url']) ?>">
                            <i class="bi <?= e($item['icon']) ?> me-2"></i>
                            <?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <div class="admin-sidebar-footer">
            <a href="<?= url() ?>" class="text-white-50 small text-decoration-none">
                <i class="bi bi-house me-1"></i> Back to Site
            </a>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-link admin-sidebar-toggle d-lg-none" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#adminSidebarMobile" aria-label="Toggle menu">
                <i class="bi bi-list fs-4"></i>
            </button>
            <h1 class="admin-page-title h5 mb-0"><?= e($pageTitle) ?></h1>
            <div class="admin-topbar-actions ms-auto d-flex align-items-center gap-3">
                <span class="text-muted small d-none d-sm-inline">
                    <i class="bi bi-person-circle me-1"></i><?= e($user['full_name'] ?? 'Admin') ?>
                </span>
                <a href="<?= url('logout.php') ?>" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                </a>
            </div>
        </header>

        <div class="admin-content">
            <?= render_flash() ?>
