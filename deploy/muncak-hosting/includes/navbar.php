<?php
/**
 * MUNCAK — Navbar.
 *  - layout 'public' : menu pengunjung
 *  - layout 'admin'  : bilah admin + tombol keluar
 */

$layout = $layout ?? 'public';
$admin  = $layout === 'admin' ? current_admin() : null;

if ($layout === 'admin' && $admin !== null):
    ?>
    <header class="site-header admin-bar" id="siteHeader">
        <nav class="navbar navbar-expand navbar-dark">
            <div class="container">
                <a class="navbar-brand brand-mark" href="<?= e(base_url('admin/dashboard.php')) ?>">
                    <i class="ri-triangle-fill me-1"></i>MUNCAK
                    <span class="admin-tag">Admin</span>
                </a>

                <div class="admin-bar-actions">
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-light dropdown-toggle" type="button"
                                data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu admin">
                            <i class="ri-apps-2-line"></i><span class="btn-label ms-1">Menu</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/dashboard.php')) ?>"><i class="ri-dashboard-line me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/gunung.php')) ?>"><i class="ri-triangle-line me-2"></i>Gunung</a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/jalur.php')) ?>"><i class="ri-signpost-line me-2"></i>Jalur</a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/kuota.php')) ?>"><i class="ri-calendar-check-line me-2"></i>Kuota</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/booking.php')) ?>"><i class="ri-file-list-3-line me-2"></i>Booking</a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/dokumen.php')) ?>"><i class="ri-folder-shield-2-line me-2"></i>Dokumen</a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/laporan.php')) ?>"><i class="ri-bar-chart-box-line me-2"></i>Laporan</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/akun.php')) ?>"><i class="ri-user-settings-line me-2"></i>Akun saya</a></li>
                        </ul>
                    </div>
                    <span class="admin-user d-none d-md-inline">
                        <i class="ri-user-3-line me-1"></i><?= e($admin['nama_lengkap'] ?: $admin['username']) ?>
                    </span>
                    <a class="nav-link d-none d-lg-inline" href="<?= e(base_url('index.php')) ?>" target="_blank" rel="noopener" aria-label="Buka situs publik">
                        <i class="ri-external-link-line"></i><span class="btn-label ms-1">Situs</span>
                    </a>
                    <form method="post" action="<?= e(base_url('admin/logout.php')) ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-outline-light" type="submit" aria-label="Keluar dari akun admin">
                            <i class="ri-logout-box-r-line"></i><span class="btn-label ms-1">Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </nav>
    </header>
    <?php
    return;
endif;

$nav_items = [
    ['label' => 'Beranda', 'href' => base_url('index.php'),        'match' => '/index.php'],
    ['label' => 'Gunung',  'href' => base_url('pages/gunung.php'), 'match' => '/pages/gunung.php'],
    ['label' => 'Jalur',   'href' => base_url('pages/jalur.php'),  'match' => '/pages/jalur.php'],
    ['label' => 'Peta',    'href' => base_url('pages/peta.php'),   'match' => '/pages/peta.php'],
    ['label' => 'Panduan', 'href' => base_url('pages/panduan-booking.php'), 'match' => '/pages/panduan-booking.php'],
];

$nav_icons = [
    ['label' => 'Cari gunung', 'href' => base_url('pages/gunung.php'),      'icon' => 'ri-search-line',        'match' => '/pages/gunung.php'],
    ['label' => 'Cek kuota',   'href' => base_url('pages/cek-kuota.php'),   'icon' => 'ri-calendar-check-line', 'match' => '/pages/cek-kuota.php'],
    ['label' => 'Pesan tiket', 'href' => base_url('pages/booking.php'),     'icon' => 'ri-ticket-line',        'match' => '/pages/booking.php'],
];

$uri = str_replace('\\', '/', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if ($uri === BASE_PATH || $uri === rtrim(BASE_PATH, '/')) {
    $uri = BASE_PATH . 'index.php';
}
?>
<header class="site-header pub-header" id="siteHeader">
    <nav class="navbar navbar-expand-lg">
        <div class="container">

            <a class="navbar-brand brand-mark" href="<?= e(base_url('index.php')) ?>">
                <span class="brand-icon"><i class="ri-triangle-fill"></i></span>
                <span class="brand-text">
                    <span class="brand-name">MUNCAK</span>
                    <span class="brand-sub">Pendakian Indonesia</span>
                </span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navUtama" aria-controls="navUtama"
                    aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navUtama">
                <ul class="navbar-nav mx-auto align-items-lg-center gap-lg-3 mb-2 mb-lg-0">
                    <?php foreach ($nav_items as $item): ?>
                        <?php $aktif = str_ends_with($uri, $item['match']); ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $aktif ? ' active' : '' ?>"
                               href="<?= e($item['href']) ?>"
                               <?= $aktif ? 'aria-current="page"' : '' ?>>
                                <?= e($item['label']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="nav-icons">
                    <?php foreach ($nav_icons as $icon): ?>
                        <?php $ikon_aktif = str_ends_with($uri, $icon['match']); ?>
                        <a class="btn-nav-icon<?= $ikon_aktif ? ' active' : '' ?>"
                           href="<?= e($icon['href']) ?>"
                           aria-label="<?= e($icon['label']) ?>"
                           title="<?= e($icon['label']) ?>"
                           <?= $ikon_aktif ? 'aria-current="page"' : '' ?>>
                            <i class="<?= e($icon['icon']) ?>"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </nav>
</header>
