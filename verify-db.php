<?php
/**
 * Database connection verification page.
 * Use this to confirm XAMPP MySQL is running and the schema is imported.
 */

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'System Status';

$dbConnected = false;
$dbError     = null;
$dbInfo      = [];
$tables      = [];

try {
    $pdo = db();
    $dbConnected = true;

    $dbInfo = $pdo->query('SELECT DATABASE() AS db_name, VERSION() AS db_version')->fetch();

    $tables = db_fetch_all('SHOW TABLES');
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="h3 mb-4">System Status</h1>
            <?= render_flash() ?>

            <div class="card status-card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="status-icon <?= $dbConnected ? 'success' : 'danger' ?>">
                            <?= $dbConnected ? '&#10003;' : '&#10007;' ?>
                        </span>
                        <div>
                            <h2 class="h5 mb-1">Database Connection</h2>
                            <p class="mb-0 text-muted">
                                <?= $dbConnected
                                    ? 'Successfully connected to MySQL via PDO.'
                                    : 'Connection failed. See details below.' ?>
                            </p>
                        </div>
                    </div>

                    <?php if ($dbConnected) : ?>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Host</span>
                                <strong><?= e(DB_HOST) ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Database</span>
                                <strong><?= e($dbInfo['db_name'] ?? DB_NAME) ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>MySQL Version</span>
                                <strong><?= e($dbInfo['db_version'] ?? '—') ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between">
                                <span>Tables Found</span>
                                <strong><?= count($tables) ?></strong>
                            </li>
                        </ul>

                        <?php if (count($tables) === 0) : ?>
                            <div class="alert alert-warning mt-3 mb-0">
                                Database exists but has no tables. Import
                                <code>database/schema.sql</code> via phpMyAdmin or MySQL CLI.
                            </div>
                        <?php elseif (count($tables) < 11) : ?>
                            <div class="alert alert-warning mt-3 mb-0">
                                Some tables may be missing. Expected 11 tables; found <?= count($tables) ?>.
                            </div>
                        <?php else : ?>
                            <div class="alert alert-success mt-3 mb-0">
                                All 11 core tables are present. Database foundation is ready.
                            </div>
                        <?php endif; ?>
                    <?php else : ?>
                        <div class="alert alert-danger mb-0">
                            <strong>Error:</strong> <?= e($dbError) ?>
                        </div>
                        <hr>
                        <h3 class="h6">Troubleshooting</h3>
                        <ol class="small text-muted mb-0">
                            <li>Start Apache and MySQL from the XAMPP Control Panel.</li>
                            <li>Import <code>database/schema.sql</code> to create the <code>nepal_bus_ticket</code> database.</li>
                            <li>Verify credentials in <code>config/database.php</code> (default XAMPP: root, no password).</li>
                        </ol>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h6 mb-3">Configuration</h2>
                    <ul class="list-unstyled small text-muted mb-0">
                        <li><strong>Base URL:</strong> <?= e(BASE_URL) ?></li>
                        <li><strong>PHP Version:</strong> <?= e(PHP_VERSION) ?></li>
                        <li><strong>PDO MySQL:</strong> <?= extension_loaded('pdo_mysql') ? 'Enabled' : 'Not available' ?></li>
                        <li><strong>Timezone:</strong> <?= e(date_default_timezone_get()) ?></li>
                    </ul>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="<?= url() ?>" class="btn btn-outline-primary">Back to Home</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
