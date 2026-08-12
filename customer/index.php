<?php
require_once __DIR__ . '/../includes/init.php';
require_customer();

$pageTitle = 'Customer Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1 class="h3 mb-3">Customer Dashboard</h1>
    <?= render_flash() ?>

    <div class="placeholder-panel p-5 text-center text-muted">
        <p class="mb-0">Customer module will be implemented in a future phase.</p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
