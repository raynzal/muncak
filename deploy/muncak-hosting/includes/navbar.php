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
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/pembayaran.php')) ?>"><i class="ri-wallet-3-line me-2"></i>Pembayaran</a></li>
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

$uri = str_replace('\\', '/', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if ($uri === BASE_PATH || $uri === rtrim(BASE_PATH, '/')) {
    $uri = BASE_PATH . 'index.php';
}
$cekBookingAktif = str_ends_with($uri, '/pages/konfirmasi.php');
?>
<a class="skip-link" href="#konten">Lewati ke konten</a>
<header class="site-header pub-header" id="siteHeader">
    <nav class="navbar navbar-expand-lg" aria-label="Navigasi utama">
        <div class="container-fluid">

            <a class="navbar-brand brand-mark" href="<?= e(base_url('index.php')) ?>" aria-label="MUNCAK — beranda">
                <span class="brand-icon"><i class="ri-triangle-fill"></i></span>
                <span class="brand-text">
                    <span class="brand-name">MUNCAK</span>
                    <span class="brand-sub">Pendakian Indonesia</span>
                </span>
            </a>

            <div class="navbar-collapse nav-menu" id="navUtama">
                <ul class="navbar-nav mx-auto align-items-lg-center gap-lg-2 mb-2 mb-lg-0">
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

                <div class="nav-actions">
                    <a class="btn-nav-check<?= $cekBookingAktif ? ' active' : '' ?>"
                       href="<?= e(base_url('pages/konfirmasi.php')) ?>"
                       <?= $cekBookingAktif ? 'aria-current="page"' : '' ?>>
                        <i class="ri-file-list-3-line me-1" aria-hidden="true"></i>Cek Booking
                    </a>
                    <a class="btn-nav-cta" href="<?= e(base_url('pages/cek-kuota.php')) ?>">
                        Cek Kuota <i class="ri-arrow-right-up-line ms-1" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

        </div>
    </nav>
</header>
