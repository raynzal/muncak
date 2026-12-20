<?php
/**
 * MUNCAK — Navbar.
 *  - layout 'public' : menu pengunjung
 *  - layout 'admin'  : bilah admin + tombol keluar
 */

$layout = $layout ?? 'public';
$admin  = $layout === 'admin' ? current_admin() : null;

if ($layout === 'admin' && $admin !== null):
    // Jumlah pekerjaan yang menunggu admin (tanpa notifikasi email/WA).
    $perluTindakan = ['booking' => 0, 'bayar' => 0, 'dokumen' => 0];

    try {
        $pdoBar = db_soft();

        if ($pdoBar !== null) {
            $perluTindakan['booking'] = (int) $pdoBar->query(
                "SELECT COUNT(*) FROM booking WHERE status = 'menunggu'"
            )->fetchColumn();
            $perluTindakan['bayar'] = (int) $pdoBar->query(
                "SELECT COUNT(*) FROM pembayaran WHERE status = 'menunggu' AND bukti_file IS NOT NULL"
            )->fetchColumn();
            $perluTindakan['dokumen'] = (int) $pdoBar->query(
                "SELECT COUNT(*) FROM dokumen WHERE status = 'menunggu'"
            )->fetchColumn();
        }
    } catch (Throwable $e) {
        error_log('[MUNCAK][NAVBAR] ' . $e->getMessage());
    }

    $totalPerlu = array_sum($perluTindakan);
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
                            <?php if ($totalPerlu > 0): ?>
                                <span class="badge text-bg-danger ms-1" title="Perlu tindakan"><?= (int) $totalPerlu ?></span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/dashboard.php')) ?>"><i class="ri-dashboard-line me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/gunung.php')) ?>"><i class="ri-triangle-line me-2"></i>Gunung</a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/jalur.php')) ?>"><i class="ri-signpost-line me-2"></i>Jalur</a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/kuota.php')) ?>"><i class="ri-calendar-check-line me-2"></i>Kuota</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/booking.php')) ?>"><i class="ri-file-list-3-line me-2"></i>Booking
                                <?php if ($perluTindakan['booking'] > 0): ?><span class="badge text-bg-danger ms-1"><?= (int) $perluTindakan['booking'] ?></span><?php endif; ?></a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/pembayaran.php')) ?>"><i class="ri-wallet-3-line me-2"></i>Pembayaran
                                <?php if ($perluTindakan['bayar'] > 0): ?><span class="badge text-bg-danger ms-1"><?= (int) $perluTindakan['bayar'] ?></span><?php endif; ?></a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/dokumen.php')) ?>"><i class="ri-folder-shield-2-line me-2"></i>Dokumen
                                <?php if ($perluTindakan['dokumen'] > 0): ?><span class="badge text-bg-danger ms-1"><?= (int) $perluTindakan['dokumen'] ?></span><?php endif; ?></a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/laporan.php')) ?>"><i class="ri-bar-chart-box-line me-2"></i>Laporan</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/ulasan.php')) ?>"><i class="ri-star-smile-line me-2"></i>Moderasi ulasan</a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/pengguna.php')) ?>"><i class="ri-group-line me-2"></i>Akun pendaki</a></li>
                            <li><a class="dropdown-item" href="<?= e(base_url('admin/log.php')) ?>"><i class="ri-history-line me-2"></i>Riwayat status</a></li>
                            <?php if (admin_peran() === 'superadmin'): ?>
                                <li><a class="dropdown-item" href="<?= e(base_url('admin/kelola-admin.php')) ?>"><i class="ri-shield-keyhole-line me-2"></i>Kelola admin</a></li>
                            <?php endif; ?>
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

// Akun pendaki: tampil sebagai avatar bila sudah masuk.
$penggunaAktif = pengguna_saat_ini();
$akunAktif     = str_contains($uri, '/pages/akun.php') || str_contains($uri, '/pages/masuk.php');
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
                    <button class="btn-tema" type="button" data-tema-toggle
                            aria-pressed="false" aria-label="Aktifkan mode gelap"
                            title="Mode gelap">
                        <i class="ri-moon-line" data-tema-ikon aria-hidden="true"></i>
                    </button>

                    <?php if ($penggunaAktif !== null): ?>
                        <a class="btn-nav-akun<?= $akunAktif ? ' active' : '' ?>"
                           href="<?= e(base_url('pages/akun.php')) ?>"
                           aria-label="Akun saya: <?= e($penggunaAktif['nama']) ?>"
                           <?= $akunAktif ? 'aria-current="page"' : '' ?>>
                            <span class="nav-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($penggunaAktif['nama'], 0, 1))) ?></span>
                            <span class="d-none d-lg-inline"><?= e(mb_strimwidth($penggunaAktif['nama'], 0, 14, '…')) ?></span>
                        </a>
                    <?php else: ?>
                        <a class="btn-nav-masuk" href="<?= e(base_url('pages/masuk.php')) ?>"
                           aria-label="Masuk akun pendaki">
                            <i class="ri-user-line" aria-hidden="true"></i>
                            <span class="d-none d-sm-inline">Masuk</span>
                        </a>
                    <?php endif; ?>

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
