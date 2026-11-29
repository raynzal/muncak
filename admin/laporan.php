<?php
/**
 * MUNCAK — Admin: laporan booking.
 *
 * Semua rekap dihitung saat halaman dibuka (tanpa cron / proses latar).
 * Ekspor CSV juga dihasilkan langsung dari query.
 */

require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pdo = db();

$dari    = (string) input('dari', date('Y-m-01'), $_GET);
$sampai  = (string) input('sampai', date('Y-m-d'), $_GET);
$ekspor  = (string) input('ekspor', '', $_GET);

$valid = function (string $tgl): bool {
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    return $d !== false && $d->format('Y-m-d') === $tgl;
};

if (!$valid($dari)) {
    $dari = date('Y-m-01');
}
if (!$valid($sampai)) {
    $sampai = date('Y-m-d');
}
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}


// ---------------------------------------------------------------------------
// Ekspor CSV
// ---------------------------------------------------------------------------
if ($ekspor === 'csv') {
    $stmt = $pdo->prepare(
        "SELECT b.kode_booking, b.tanggal, g.nama AS gunung, j.nama AS jalur,
                b.nama_pemesan, b.email_pemesan, b.telepon_pemesan,
                b.jumlah_peserta, b.status, b.created_at
           FROM booking b
           JOIN jalur j ON j.id = b.jalur_id
           JOIN gunung g ON g.id = j.gunung_id
          WHERE b.created_at BETWEEN ? AND ?
          ORDER BY b.created_at ASC"
    );
    $stmt->execute([$dari . ' 00:00:00', $sampai . ' 23:59:59']);
    $rows = $stmt->fetchAll();

    $namaFile = 'laporan-booking-' . $dari . '_sd_' . $sampai . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $namaFile . '"');
    header('Cache-Control: no-store');

    $out = fopen('php://output', 'w');

    // BOM agar Excel membaca UTF-8 dengan benar.
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, ['Kode Booking', 'Tanggal Daki', 'Gunung', 'Jalur',
        'Nama Pemesan', 'Email', 'Telepon', 'Jumlah Peserta', 'Status', 'Dibuat']);

    foreach ($rows as $r) {
        fputcsv($out, [
            csv_aman($r['kode_booking']),
            csv_aman($r['tanggal']),
            csv_aman($r['gunung']),
            csv_aman($r['jalur']),
            csv_aman($r['nama_pemesan']),
            csv_aman($r['email_pemesan']),
            csv_aman($r['telepon_pemesan']),
            csv_aman($r['jumlah_peserta']),
            csv_aman(label_status_booking((string) $r['status'])),
            csv_aman($r['created_at']),
        ]);
    }

    fclose($out);
    exit;
}

// ---------------------------------------------------------------------------
// Rekap
// ---------------------------------------------------------------------------
$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS booking,
            COALESCE(SUM(b.jumlah_peserta), 0) AS peserta,
            SUM(CASE WHEN b.status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
            SUM(CASE WHEN b.status = 'dikonfirmasi' THEN 1 ELSE 0 END) AS dikonfirmasi,
            SUM(CASE WHEN b.status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
            SUM(CASE WHEN b.status = 'ditolak' THEN 1 ELSE 0 END) AS ditolak,
            SUM(CASE WHEN b.status = 'dibatalkan' THEN 1 ELSE 0 END) AS dibatalkan,
            SUM(CASE WHEN b.status = 'kedaluwarsa' THEN 1 ELSE 0 END) AS kedaluwarsa
       FROM booking b
      WHERE b.created_at BETWEEN ? AND ?"
);
$stmt->execute([$dari . ' 00:00:00', $sampai . ' 23:59:59']);
$ringkas = $stmt->fetch() ?: [];

$stmt = $pdo->prepare(
    "SELECT g.nama AS gunung, COUNT(b.id) AS booking,
            COALESCE(SUM(b.jumlah_peserta), 0) AS peserta
       FROM booking b
       JOIN jalur j ON j.id = b.jalur_id
       JOIN gunung g ON g.id = j.gunung_id
      WHERE b.created_at BETWEEN ? AND ?
      GROUP BY g.id
      ORDER BY peserta DESC, g.nama ASC"
);
$stmt->execute([$dari . ' 00:00:00', $sampai . ' 23:59:59']);
$perGunung = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT j.nama AS jalur, g.nama AS gunung, COUNT(b.id) AS booking,
            COALESCE(SUM(b.jumlah_peserta), 0) AS peserta
       FROM booking b
       JOIN jalur j ON j.id = b.jalur_id
       JOIN gunung g ON g.id = j.gunung_id
      WHERE b.created_at BETWEEN ? AND ?
      GROUP BY j.id
      ORDER BY peserta DESC, j.nama ASC
      LIMIT 10"
);
$stmt->execute([$dari . ' 00:00:00', $sampai . ' 23:59:59']);
$perJalur = $stmt->fetchAll();

// Pemanfaatan kuota pada rentang tanggal pendakian.
$stmt = $pdo->prepare(
    'SELECT COUNT(*) AS jadwal, COALESCE(SUM(k.kuota_maks), 0) AS kapasitas,
            COALESCE(SUM((
                SELECT SUM(b.jumlah_peserta)
                  FROM booking b
                 WHERE b.jalur_id = k.jalur_id
                   AND b.tanggal = k.tanggal
                   AND ' . sql_menahan_kuota('b') . '
            )), 0) AS terpakai
       FROM kuota k
      WHERE k.tanggal BETWEEN ? AND ?'
);
$stmt->execute([$dari, $sampai]);
$kuota = $stmt->fetch() ?: [];

$page_title = 'Laporan';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Laporan</h1>
                <p class="text-muted-muncak mb-0" style="font-size:.92rem">
                    Periode <?= e(tanggal_indo($dari)) ?> &ndash; <?= e(tanggal_indo($sampai)) ?>
                </p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('admin/dashboard.php')) ?>">
                <i class="ri-arrow-left-line me-1"></i>Dashboard
            </a>
        </div>

        <form class="row g-2 align-items-end mb-4" method="get" action="<?= e(base_url('admin/laporan.php')) ?>">
            <div class="col-sm-4 col-lg-3">
                <label class="form-label" for="dari">Dari tanggal</label>
                <input class="form-control form-control-sm" id="dari" name="dari" type="date" value="<?= e($dari) ?>">
            </div>
            <div class="col-sm-4 col-lg-3">
                <label class="form-label" for="sampai">Sampai tanggal</label>
                <input class="form-control form-control-sm" id="sampai" name="sampai" type="date" value="<?= e($sampai) ?>">
            </div>
            <div class="col-sm-4 col-lg-2 d-grid">
                <button class="btn btn-sm btn-muncak" type="submit">Tampilkan</button>
            </div>
            <div class="col-lg-4 d-grid d-lg-flex justify-content-lg-end">
                <a class="btn btn-sm btn-outline-secondary"
                   href="<?= e(base_url('admin/laporan.php?ekspor=csv&dari=' . urlencode($dari) . '&sampai=' . urlencode($sampai))) ?>">
                    <i class="ri-download-2-line me-1"></i>Ekspor CSV
                </a>
            </div>
        </form>

        <div class="row g-3 g-lg-4 mb-4">
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <span class="stat-label">Booking</span>
                    <span class="stat-value"><?= e((string) ($ringkas['booking'] ?? 0)) ?></span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <span class="stat-label">Total peserta</span>
                    <span class="stat-value"><?= e((string) ($ringkas['peserta'] ?? 0)) ?></span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <span class="stat-label">Menunggu verifikasi</span>
                    <span class="stat-value"><?= e((string) ($ringkas['menunggu'] ?? 0)) ?></span>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <span class="stat-label">Kuota terpakai</span>
                    <span class="stat-value">
                        <?= e((string) ($kuota['terpakai'] ?? 0)) ?>
                        <span class="text-muted-muncak" style="font-size:.8rem;font-weight:400">
                            / <?= e((string) ($kuota['kapasitas'] ?? 0)) ?>
                        </span>
                    </span>
                </div>
            </div>
        </div>

        <div class="row g-4">

            <div class="col-lg-6">
                <div class="card-muncak">
                    <h2 class="h6 mb-3">Booking per status</h2>
                    <ul class="laporan-baris">
                        <?php foreach (BOOKING_LABEL as $nilai => $label): ?>
                            <li>
                                <span><?= e($label) ?></span>
                                <span class="badge <?= e(badge_status_booking($nilai)) ?>">
                                    <?= e((string) ($ringkas[$nilai] ?? 0)) ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card-muncak p-0">
                    <div class="p-3 pb-2"><h2 class="h6 mb-0">Per gunung</h2></div>
                    <div class="table-responsive">
                        <table class="table table-admin align-middle mb-0">
                            <thead>
                                <tr><th>Gunung</th><th class="text-end">Booking</th><th class="text-end">Peserta</th></tr>
                            </thead>
                            <tbody>
                            <?php if ($perGunung === []): ?>
                                <tr><td colspan="3" class="text-center text-muted-muncak py-4">Belum ada data.</td></tr>
                            <?php else: ?>
                                <?php foreach ($perGunung as $r): ?>
                                    <tr>
                                        <td style="font-size:.86rem"><?= e((string) $r['gunung']) ?></td>
                                        <td class="text-end"><?= e((string) $r['booking']) ?></td>
                                        <td class="text-end"><?= e((string) $r['peserta']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card-muncak p-0">
                    <div class="p-3 pb-2"><h2 class="h6 mb-0">10 jalur teratas</h2></div>
                    <div class="table-responsive">
                        <table class="table table-admin align-middle mb-0">
                            <thead>
                                <tr><th>Jalur</th><th>Gunung</th><th class="text-end">Booking</th><th class="text-end">Peserta</th></tr>
                            </thead>
                            <tbody>
                            <?php if ($perJalur === []): ?>
                                <tr><td colspan="4" class="text-center text-muted-muncak py-4">Belum ada data.</td></tr>
                            <?php else: ?>
                                <?php foreach ($perJalur as $r): ?>
                                    <tr>
                                        <td style="font-size:.86rem"><?= e((string) $r['jalur']) ?></td>
                                        <td style="font-size:.86rem"><?= e((string) $r['gunung']) ?></td>
                                        <td class="text-end"><?= e((string) $r['booking']) ?></td>
                                        <td class="text-end"><?= e((string) $r['peserta']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
