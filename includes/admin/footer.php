        </div><!-- /.admin-content -->
    </div><!-- /.admin-main -->
</div><!-- /.admin-wrapper -->

<!-- Mobile sidebar offcanvas -->
<div class="offcanvas offcanvas-start admin-offcanvas d-lg-none" tabindex="-1" id="adminSidebarMobile">
    <div class="offcanvas-header bg-dark text-white">
        <h5 class="offcanvas-title"><?= e(APP_NAME) ?></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0 bg-dark">
        <nav class="admin-sidebar-nav">
            <ul class="nav flex-column">
                <?php
                $mobileNav = [
                    'dashboard' => ['label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'url' => url('admin/')],
                    'users'     => ['label' => 'Users', 'icon' => 'bi-people', 'url' => url('admin/users.php')],
                    'routes'    => ['label' => 'Routes', 'icon' => 'bi-signpost-split', 'url' => url('admin/routes.php')],
                    'buses'     => ['label' => 'Buses', 'icon' => 'bi-bus-front', 'url' => url('admin/buses.php')],
                    'trips'     => ['label' => 'Trips', 'icon' => 'bi-calendar-event', 'url' => url('admin/trips.php')],
                    'payments'  => ['label' => 'Payments', 'icon' => 'bi-credit-card', 'url' => url('admin/payments.php')],
                ];
                foreach ($mobileNav as $key => $item) :
                ?>
                    <li class="nav-item">
                        <a class="nav-link text-white<?= ($activeNav ?? '') === $key ? ' active' : '' ?>"
                           href="<?= e($item['url']) ?>">
                            <i class="bi <?= e($item['icon']) ?> me-2"></i>
                            <?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
