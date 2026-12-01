<?php
/**
 * MUNCAK — Admin: pemeriksaan bukti pembayaran.
 *
 * Pengganti callback payment gateway: setiap bukti bayar diperiksa manual
 * di sini. Berkas hanya disajikan lewat admin/pembayaran-unduh.php.
 */

require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pdo    = db();
$admin  = current_admin();
$errors = [];

// ---------------------------------------------------------------------------
// Aksi POST: terima / tolak bukti
// ---------------------------------------------------------------------------
if (is_post()) {
    csrf_require();

    if (input('aksi') === 'periksa') {
        $id      = (int) input('id', '0');
        $status  = (string) input('status_bayar', '');
        $catatan = trim((string) input('catatan_admin', ''));
        $nominal = (int) preg_replace('/\D/', '', (string) input('nominal', '0'));

        if (!in_array($status, ['diterima', 'ditolak'], true)) {
            $errors[] = 'Status pembayaran tidak dikenal.';
        }

        if (mb_strlen($catatan) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        if ($status === 'ditolak' && $catatan === '') {
            $errors[] = 'Alasan wajib diisi bila menolak bukti pembayaran.';
        }

        if ($errors === []) {
            $stmt = $pdo->prepare('SELECT id, booking_id, bukti_file, nominal FROM pembayaran WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $bayar = $stmt->fetch();

            if (!$bayar) {
                $errors[] = 'Catatan pembayaran tidak ditemukan.';
            } elseif ((string) $bayar['bukti_file'] === '') {
                $errors[] = 'Belum ada berkas bukti untuk diperiksa.';
            } else {
                $upd = $pdo->prepare(
                    'UPDATE pembayaran
                        SET status = :status,
                            catatan_admin = :catatan,
                            nominal = :nominal,
                            diperiksa_oleh = :admin,
                            diperiksa_pada = NOW()
                      WHERE id = :id'
                );
                $upd->execute([
                    'status'  => $status,
                    'catatan' => $catatan === '' ? null : $catatan,
                    'nominal' => $nominal > 0 ? $nominal : (int) $bayar['nominal'],
                    'admin'   => (int) $admin['id'],
                    'id'      => $id,
                ]);

                flash('sukses', 'Pembayaran #' . $id . ' ditandai "' . label_status_pembayaran($status) . '".');
                redirect('admin/pembayaran.php');
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Filter daftar
// ---------------------------------------------------------------------------
$fStatus = (string) input('status', 'menunggu', $_GET);
if (!in_array($fStatus, ['menunggu', 'diterima', 'ditolak', ''], true)) {
    $fStatus = 'menunggu';
}

$sqlDasar = "FROM pembayaran p
          JOIN booking b ON b.id = p.booking_id
          JOIN jalur j ON j.id = b.jalur_id
          JOIN gunung g ON g.id = j.gunung_id
         WHERE 1 = 1";
$param = [];

if ($fStatus !== '') {
    $sqlDasar .= ' AND p.status = ?';
    $param[] = $fStatus;
}

$hitung = $pdo->prepare('SELECT COUNT(*) ' . $sqlDasar);
$hitung->execute($param);
$totalBaris = (int) $hitung->fetchColumn();

$perHalaman = 25;
$halaman    = max(1, (int) input('hal', '1', $_GET));
$totalHalaman = max(1, (int) ceil($totalBaris / $perHalaman));
$halaman    = min($halaman, $totalHalaman);

$stmt = $pdo->prepare(
    'SELECT p.*, b.kode_booking, b.nama_pemesan, b.telepon_pemesan, b.jumlah_peserta,
            b.status AS status_booking, b.tanggal, j.nama AS jalur_nama, g.nama AS gunung_nama
     ' . $sqlDasar . ' ORDER BY p.created_at ASC LIMIT ' . $perHalaman
    . ' OFFSET ' . (($halaman - 1) * $perHalaman)
);
$stmt->execute($param);
$daftar = $stmt->fetchAll();

$rekap = [];
foreach ($pdo->query('SELECT status, COUNT(*) AS jumlah FROM pembayaran GROUP BY status')->fetchAll() as $r) {
    $rekap[(string) $r['status']] = (int) $r['jumlah'];
}

$page_title = 'Pembayaran';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Pembayaran</h1>
                <p class="text-muted-muncak mb-0 text-md">
                    Verifikasi bukti bayar manual &middot;
                    menunggu: <?= e((string) ($rekap['menunggu'] ?? 0)) ?> &middot;
                    diterima: <?= e((string) ($rekap['diterima'] ?? 0)) ?>
                </p>
            </div>
            <span class="badge text-bg-light border text-xs">
                <i class="ri-information-line me-1"></i>Tanpa payment gateway &mdash; bukti diperiksa manual
            </span>
        </div>

        <?php if (!pembayaran_siap()): ?>
            <div class="alert alert-warning d-flex align-items-start gap-2">
                <i class="ri-alert-line mt-1"></i>
                <div>
                    <strong class="d-block mb-1">Instruksi pembayaran belum diatur.</strong>
                    Isi <code>PEMBAYARAN_REKENING</code> atau <code>PEMBAYARAN_QRIS_LABEL</code> di
                    <code>config/app.php</code>. Selama masih kosong, pendaki tidak melihat
                    instruksi maupun formulir unggah bukti.
                </div>
            </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_url('admin/pembayaran.php')) ?>">
            <div class="col-sm-5 col-lg-3">
                <label class="form-label" for="status">Status pembayaran</label>
                <select class="form-select form-select-sm" id="status" name="status">
                    <option value="">Semua status</option>
                    <?php foreach (['menunggu', 'diterima', 'ditolak'] as $s): ?>
                        <option value="<?= e($s) ?>" <?= $fStatus === $s ? 'selected' : '' ?>>
                            <?= e(label_status_pembayaran($s)) ?> (<?= e((string) ($rekap[$s] ?? 0)) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 d-grid">
                <button class="btn btn-sm btn-muncak" type="submit">Terapkan</button>
            </div>
        </form>

        <?php if ($daftar === []): ?>
            <div class="card-muncak text-center py-5">
                <i class="ri-wallet-3-line icon-kosong"></i>
                <p class="mb-1 mt-2" style="font-weight:600">Tidak ada pembayaran untuk saringan ini.</p>
                <p class="text-muted-muncak mb-0 text-sm">
                    Bukti bayar baru muncul setelah pendaki mengunggahnya dari halaman konfirmasi.
                </p>
            </div>
        <?php else: ?>
            <div class="card-muncak p-0">
                <div class="table-responsive">
                    <table class="table table-admin align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Pemesan</th>
                                <th>Tagihan</th>
                                <th>Bukti</th>
                                <th>Status</th>
                                <th class="text-end">Periksa</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($daftar as $p): ?>
                            <tr>
                                <td class="text-xs" style="white-space:nowrap">
                                    <a class="link-aksen admin-link" href="<?= e(base_url('admin/booking.php?id=' . (int) $p['booking_id'])) ?>">
                                        <?= e((string) $p['kode_booking']) ?>
                                    </a>
                                    <span class="d-block text-muted-muncak text-2xs">
                                        <?= e((string) $p['gunung_nama']) ?> &middot; <?= e(tanggal_indo((string) $p['tanggal'])) ?>
                                    </span>
                                </td>
                                <td class="text-sm">
                                    <?= e((string) $p['nama_pemesan']) ?>
                                    <span class="d-block text-muted-muncak text-xs">
                                        <?= e(PEMBAYARAN_METODE[$p['metode']] ?? (string) $p['metode']) ?>
                                        <?php if (!empty($p['nama_pengirim'])): ?>
                                            &middot; a.n. <?= e((string) $p['nama_pengirim']) ?>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td class="text-sm" style="white-space:nowrap">
                                    <?= e(rupiah((int) $p['nominal'] > 0 ? (int) $p['nominal'] : nominal_pembayaran((int) $p['jumlah_peserta']))) ?>
                                    <span class="d-block text-muted-muncak text-2xs">
                                        <?= e((string) $p['jumlah_peserta']) ?> peserta
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($p['bukti_file'])): ?>
                                        <a class="btn btn-sm btn-outline-secondary"
                                           href="<?= e(base_url('admin/pembayaran-unduh.php?id=' . (int) $p['id'])) ?>"
                                           aria-label="Unduh bukti pembayaran">
                                            <i class="ri-download-2-line"></i>
                                        </a>
                                        <span class="text-muted-muncak d-block text-2xs">
                                            <?= e(number_format((int) $p['bukti_ukuran'] / 1024, 0, ',', '.')) ?> KB
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted-muncak text-xs">Belum ada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= e(badge_status_pembayaran((string) $p['status'])) ?>">
                                        <?= e(label_status_pembayaran((string) $p['status'])) ?>
                                    </span>
                                    <?php if (!empty($p['catatan_admin'])): ?>
                                        <span class="d-block text-muted-muncak text-2xs">
                                            <?= e((string) $p['catatan_admin']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ((string) $p['status'] === 'menunggu' && !empty($p['bukti_file'])): ?>
                                        <form method="post" action="<?= e(base_url('admin/pembayaran.php')) ?>" class="m-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="periksa">
                                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">

                                            <div class="d-flex flex-column align-items-end gap-1">
                                                <input class="form-control form-control-sm" type="number" name="nominal"
                                                       min="0" step="1000" placeholder="Nominal"
                                                       aria-label="Nominal diterima"
                                                       value="<?= (int) $p['nominal'] > 0 ? (int) $p['nominal'] : '' ?>"
                                                       style="max-width:8.5rem">
                                                <input class="form-control form-control-sm" type="text" name="catatan_admin"
                                                       maxlength="255" placeholder="Catatan (wajib bila tolak)"
                                                       aria-label="Catatan pemeriksaan" style="max-width:8.5rem">
                                                <div class="d-flex gap-1">
                                                    <button class="btn btn-sm btn-muncak" type="submit"
                                                            name="status_bayar" value="diterima"
                                                            aria-label="Terima bukti pembayaran">
                                                        <i class="ri-check-line"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger" type="submit"
                                                            name="status_bayar" value="ditolak"
                                                            aria-label="Tolak bukti pembayaran">
                                                        <i class="ri-close-line"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    <?php else: ?>
                                        <?php $wa = wa_tautan((string) $p['telepon_pemesan'], wa_pesan_booking([
                                            'kode_booking' => (string) $p['kode_booking'],
                                            'gunung_nama'  => (string) $p['gunung_nama'],
                                            'jalur_nama'   => (string) $p['jalur_nama'],
                                            'tanggal'      => (string) $p['tanggal'],
                                            'jumlah_peserta' => (int) $p['jumlah_peserta'],
                                            'status'       => (string) $p['status_booking'],
                                        ])); ?>
                                        <?php if ($wa !== null): ?>
                                            <a class="btn btn-sm btn-outline-secondary" href="<?= e($wa) ?>"
                                               target="_blank" rel="noopener" aria-label="Hubungi pemesan lewat WhatsApp">
                                                <i class="ri-whatsapp-line"></i>
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="daftar-kaki">
                <p class="text-muted-muncak mb-0 text-2xs">
                    Menampilkan <?= e((string) count($daftar)) ?> dari <?= e((string) $totalBaris) ?> pembayaran
                    (halaman <?= e((string) $halaman) ?> dari <?= e((string) $totalHalaman) ?>).
                </p>
                <?php render_paginasi($halaman, $totalHalaman, static function (int $ke) use ($fStatus): string {
                    return url_halaman('admin/pembayaran.php', ['status' => $fStatus], $ke);
                }, 'Halaman daftar pembayaran'); ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
