<?php
/**
 * MUNCAK — Admin: riwayat perubahan status booking.
 *
 * Membaca tabel booking_status_log yang sudah diisi oleh proses booking,
 * pembatalan, dan verifikasi admin. Hanya-baca (tidak ada perubahan data).
 */

require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pdo = db();

$dari    = (string) input('dari', date('Y-m-01'), $_GET);
$sampai  = (string) input('sampai', date('Y-m-d'), $_GET);
$cari    = mb_substr(trim((string) input('q', '', $_GET)), 0, 40);
$fAktor  = (string) input('aktor', '', $_GET);

$tglValid = static function (string $nilai): string {
    $dt = DateTime::createFromFormat('Y-m-d', $nilai);

    return ($dt && $dt->format('Y-m-d') === $nilai) ? $nilai : '';
};

$dari   = $tglValid($dari);
$sampai = $tglValid($sampai);

if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

if (!in_array($fAktor, ['sistem', 'pemesan', 'admin', ''], true)) {
    $fAktor = '';
}

$sqlDasar = ' FROM booking_status_log l
          JOIN booking b ON b.id = l.booking_id
     LEFT JOIN admin a   ON a.id = l.admin_id
         WHERE 1 = 1';
$param = [];

if ($dari !== '') {
    $sqlDasar .= ' AND l.created_at >= ?';
    $param[] = $dari . ' 00:00:00';
}
if ($sampai !== '') {
    $sqlDasar .= ' AND l.created_at <= ?';
    $param[] = $sampai . ' 23:59:59';
}
if ($cari !== '') {
    $sqlDasar .= ' AND b.kode_booking LIKE ?';
    $param[] = '%' . strtoupper($cari) . '%';
}
if ($fAktor !== '') {
    $sqlDasar .= ' AND l.aktor = ?';
    $param[] = $fAktor;
}

$perHalaman   = 30;
$halaman      = max(1, (int) input('hal', '1', $_GET));
$hitungBaris  = $pdo->prepare('SELECT COUNT(*) ' . $sqlDasar);
$hitungBaris->execute($param);
$totalBaris   = (int) $hitungBaris->fetchColumn();
$totalHalaman = max(1, (int) ceil($totalBaris / $perHalaman));
$halaman      = min($halaman, $totalHalaman);

$stmt = $pdo->prepare(
    'SELECT l.*, b.kode_booking, b.nama_pemesan, a.nama_lengkap AS admin_nama'
    . $sqlDasar
    . ' ORDER BY l.created_at DESC, l.id DESC LIMIT ' . $perHalaman
    . ' OFFSET ' . (($halaman - 1) * $perHalaman)
);
$stmt->execute($param);
$daftar = $stmt->fetchAll();

$page_title = 'Riwayat Status';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Riwayat Status Booking</h1>
                <p class="text-muted-muncak mb-0 text-md">
                    Catatan setiap perubahan status: siapa yang mengubah, kapan, dan alasannya.
                </p>
            </div>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('admin/dashboard.php')) ?>">
                <i class="ri-arrow-left-line me-1"></i>Dashboard
            </a>
        </div>

        <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_url('admin/log.php')) ?>">
            <div class="col-6 col-md-2">
                <label class="form-label" for="dari">Dari</label>
                <input class="form-control form-control-sm" id="dari" name="dari" type="date" value="<?= e($dari) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="sampai">Sampai</label>
                <input class="form-control form-control-sm" id="sampai" name="sampai" type="date" value="<?= e($sampai) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="q">Kode booking</label>
                <input class="form-control form-control-sm" id="q" name="q" type="search"
                       value="<?= e($cari) ?>" placeholder="mis. MNC-ABC123">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="aktor">Aktor</label>
                <select class="form-select form-select-sm" id="aktor" name="aktor">
                    <option value="">Semua</option>
                    <option value="sistem" <?= $fAktor === 'sistem' ? 'selected' : '' ?>>Sistem</option>
                    <option value="pemesan" <?= $fAktor === 'pemesan' ? 'selected' : '' ?>>Pemesan</option>
                    <option value="admin" <?= $fAktor === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-sm btn-muncak" type="submit">Tampilkan</button>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('admin/log.php')) ?>">Reset</a>
            </div>
        </form>

        <?php if ($daftar === []): ?>
            <div class="empty-state">
                <span class="icon-kosong"><i class="ri-history-line"></i></span>
                <h2 class="empty-state-judul">Belum ada riwayat</h2>
                <p class="empty-state-teks">Catatan muncul setelah ada perubahan status booking pada rentang tanggal ini.</p>
            </div>
        <?php else: ?>
            <div class="card-muncak p-0">
                <div class="table-responsive">
                    <table class="table table-admin align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Booking</th>
                                <th>Perubahan</th>
                                <th>Oleh</th>
                                <th>Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftar as $r): ?>
                                <tr>
                                    <td class="text-nowrap text-sm">
                                        <?= e(date('d/m/Y H:i', strtotime((string) $r['created_at']))) ?>
                                    </td>
                                    <td class="text-sm">
                                        <a href="<?= e(base_url('admin/booking.php?id=' . (int) $r['booking_id'])) ?>">
                                            <?= e((string) $r['kode_booking']) ?>
                                        </a>
                                        <span class="d-block text-muted-muncak text-2xs"><?= e((string) $r['nama_pemesan']) ?></span>
                                    </td>
                                    <td class="text-sm">
                                        <?php if (!empty($r['status_dari'])): ?>
                                            <span class="badge <?= e(badge_status_booking((string) $r['status_dari'])) ?>">
                                                <?= e(label_status_booking((string) $r['status_dari'])) ?>
                                            </span>
                                            <i class="ri-arrow-right-line mx-1" aria-hidden="true"></i>
                                        <?php else: ?>
                                            <span class="text-muted-muncak text-xs">Dibuat</span>
                                        <?php endif; ?>
                                        <span class="badge <?= e(badge_status_booking((string) $r['status_ke'])) ?>">
                                            <?= e(label_status_booking((string) $r['status_ke'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-sm">
                                        <?php
                                        $aktor = (string) $r['aktor'];
                                        $namaAktor = $aktor === 'admin'
                                            ? (string) ($r['admin_nama'] ?: 'Admin')
                                            : ($aktor === 'pemesan' ? 'Pemesan' : 'Sistem');
                                        ?>
                                        <i class="<?= $aktor === 'admin' ? 'ri-shield-user-line' : ($aktor === 'pemesan' ? 'ri-user-line' : 'ri-robot-2-line') ?> me-1" aria-hidden="true"></i>
                                        <?= e($namaAktor) ?>
                                    </td>
                                    <td class="text-sm">
                                        <?= e((string) ($r['alasan'] ?: '-')) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php
            render_paginasi(
                $halaman,
                $totalHalaman,
                fn (int $h): string => url_halaman('admin/log.php', [
                    'dari'   => $dari,
                    'sampai' => $sampai,
                    'q'      => $cari,
                    'aktor'  => $fAktor,
                ], $h)
            );
            ?>

            <p class="text-muted-muncak text-xs mt-2 mb-0">
                Menampilkan <?= (int) $totalBaris ?> catatan.
            </p>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
