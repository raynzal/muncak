<?php
/**
 * MUNCAK — Dashboard admin (tahap autentikasi).
 * Hanya ringkasan data. Modul pengelolaan dikerjakan pada tahap berikutnya.
 */

require_once __DIR__ . '/../includes/functions.php';

require_admin();   // gerbang: wajib login

$admin = current_admin();
$pdo   = db();

// Ringkasan ringan (indeks tersedia; aman untuk hosting gratis).
$ringkasan = [
    'gunung'  => (int) $pdo->query('SELECT COUNT(*) FROM gunung')->fetchColumn(),
    'jalur'   => (int) $pdo->query('SELECT COUNT(*) FROM jalur')->fetchColumn(),
    'kuota'   => (int) $pdo->query('SELECT COUNT(*) FROM kuota WHERE tanggal >= CURDATE()')->fetchColumn(),
    'booking' => (int) $pdo->query("SELECT COUNT(*) FROM booking WHERE status = 'menunggu'")->fetchColumn(),
];

$page_title = 'Dashboard Admin';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Dashboard</h1>
                <p class="section-title mb-0 text-muted-muncak" style="font-size:1rem;font-weight:400">
                    Selamat datang, <?= e($admin['nama_lengkap'] ?: $admin['username']) ?>.
                </p>
            </div>
            <span class="badge text-bg-light border">
                <i class="ri-shield-user-line me-1"></i><?= e($admin['role']) ?>
            </span>
        </div>

        <div class="row g-3 g-lg-4 mb-4">
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <span class="stat-label">Gunung</span>
                    <span class="stat-value"><?= e((string) $ringkasan['gunung']) ?></span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <span class="stat-label">Jalur</span>
                    <span class="stat-value"><?= e((string) $ringkasan['jalur']) ?></span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <span class="stat-label">Kuota Mendatang</span>
                    <span class="stat-value"><?= e((string) $ringkasan['kuota']) ?></span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <span class="stat-label">Booking Menunggu</span>
                    <span class="stat-value"><?= e((string) $ringkasan['booking']) ?></span>
                </div>
            </div>
        </div>

        <div class="row g-3 g-lg-4">
            <div class="col-lg-8">
                <div class="card-muncak">
                    <h2 class="h5 mb-3">Langkah berikutnya</h2>
                    <ol class="mb-0 ps-3 text-muted-muncak" style="font-size:.95rem">
                        <li class="mb-2">Tambahkan data gunung dan jalur pendakian.</li>
                        <li class="mb-2">Tetapkan kuota per jalur dan tanggal.</li>
                        <li class="mb-0">Periksa booking yang masuk, lalu verifikasi dokumen.</li>
                    </ol>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card-muncak">
                    <h2 class="h5 mb-3">Modul</h2>
                    <div class="d-grid gap-2">
                        <a class="btn btn-sm btn-outline-secondary text-start" href="<?= e(base_url('admin/gunung.php')) ?>"><i class="ri-triangle-line me-2"></i>Gunung</a>
                        <a class="btn btn-sm btn-outline-secondary text-start" href="<?= e(base_url('admin/jalur.php')) ?>"><i class="ri-signpost-line me-2"></i>Jalur</a>
                        <a class="btn btn-sm btn-outline-secondary text-start" href="<?= e(base_url('admin/kuota.php')) ?>"><i class="ri-calendar-check-line me-2"></i>Kuota</a>
                        <a class="btn btn-sm btn-outline-secondary text-start" href="<?= e(base_url('admin/booking.php')) ?>"><i class="ri-file-list-3-line me-2"></i>Booking</a>
                        <a class="btn btn-sm btn-outline-secondary text-start" href="<?= e(base_url('admin/dokumen.php')) ?>"><i class="ri-folder-shield-2-line me-2"></i>Dokumen</a>
                        <a class="btn btn-sm btn-outline-secondary text-start" href="<?= e(base_url('admin/laporan.php')) ?>"><i class="ri-bar-chart-box-line me-2"></i>Laporan</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
