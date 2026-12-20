<?php
/**
 * MUNCAK — Verifikasi tiket (publik, data minimal).
 *
 * Dibuka dari hasil pindai QR tiket oleh petugas basecamp. Sengaja TIDAK
 * menampilkan nama, email, atau nomor telepon pemesan: hanya data yang
 * tercetak di tiket agar tidak membocorkan data pribadi lewat kode booking.
 */

require_once __DIR__ . '/../includes/functions.php';

$pdo  = db_soft();
$kode = strtoupper(trim((string) (input('kode', '', $_GET) ?? '')));
$data = null;
$galat = '';

if ($kode !== '') {
    $sisaLaju = ratelimit('verifikasi|' . rate_ip(), RATE_KONFIRMASI);

    if ($sisaLaju > 0) {
        $galat = rate_pesan($sisaLaju);
    } elseif ($pdo === null) {
        $galat = 'Data tiket tidak dapat dimuat saat ini.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT b.kode_booking, b.tanggal, b.jumlah_peserta, b.status,
                    j.nama AS jalur_nama, g.nama AS gunung_nama
               FROM booking b
               JOIN jalur j  ON j.id = b.jalur_id
               JOIN gunung g ON g.id = j.gunung_id
              WHERE b.kode_booking = ? LIMIT 1'
        );
        $stmt->execute([$kode]);
        $data = $stmt->fetch() ?: null;

        if ($data === null) {
            $galat = 'Tiket dengan kode tersebut tidak ditemukan.';
        }
    }
}

$page_title = 'Verifikasi tiket';
$page_desc  = 'Halaman verifikasi tiket pendakian MUNCAK untuk petugas basecamp.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">

                <h1 class="section-title mb-2">Verifikasi tiket</h1>
                <p class="section-lead mb-4">
                    Pindai QR pada tiket pendaki, atau masukkan kode booking secara manual.
                </p>

                <?php if ($galat !== ''): ?>
                    <div class="alert alert-warning py-2 text-sm" role="alert"><?= e($galat) ?></div>
                <?php endif; ?>

                <form method="get" action="<?= e(base_url('pages/verifikasi.php')) ?>" class="d-flex gap-2 mb-4">
                    <label class="visually-hidden" for="kode">Kode booking</label>
                    <input class="form-control" id="kode" name="kode" type="text" maxlength="12"
                           placeholder="Kode booking" value="<?= e($kode) ?>" required autocomplete="off">
                    <button class="btn btn-muncak" type="submit">Periksa</button>
                </form>

                <?php if ($data !== null): ?>
                    <?php
                    $status = (string) $data['status'];
                    $sah    = in_array($status, ['menunggu', 'dikonfirmasi', 'selesai'], true);
                    ?>
                    <div class="akun-kartu verifikasi-kartu <?= $sah ? 'sah' : 'tidak-sah' ?>">
                        <p class="verifikasi-lencana">
                            <?php if ($sah): ?>
                                <i class="ri-checkbox-circle-fill" aria-hidden="true"></i> Tiket terdaftar
                            <?php else: ?>
                                <i class="ri-close-circle-fill" aria-hidden="true"></i> Tiket tidak aktif
                            <?php endif; ?>
                        </p>

                        <h2 class="h5 mb-3"><?= e((string) $data['gunung_nama']) ?></h2>

                        <dl class="pesanan-meta">
                            <div><dt>Jalur</dt><dd><?= e((string) $data['jalur_nama']) ?></dd></div>
                            <div><dt>Tanggal</dt><dd><?= e(tanggal_indo((string) $data['tanggal'], true)) ?></dd></div>
                            <div><dt>Peserta</dt><dd><?= (int) $data['jumlah_peserta'] ?> orang</dd></div>
                            <div><dt>Kode</dt><dd><code><?= e((string) $data['kode_booking']) ?></code></dd></div>
                            <div>
                                <dt>Status</dt>
                                <dd><span class="badge <?= e(badge_status_booking($status)) ?>"><?= e(label_status_booking($status)) ?></span></dd>
                            </div>
                        </dl>

                        <?php if ($status === 'menunggu'): ?>
                            <p class="text-sm text-muted-muncak mb-0">
                                <i class="ri-time-line me-1"></i>
                                Menunggu verifikasi pengelola. Pesanan "menunggu" yang lewat
                                <?= (int) BATAS_TUNGGU_JAM ?> jam otomatis melepas kuotanya.
                            </p>
                        <?php elseif ($status === 'dikonfirmasi'): ?>
                            <p class="text-sm text-muted-muncak mb-0">
                                <i class="ri-shield-check-line me-1"></i>
                                Sudah diverifikasi pengelola. Tetap periksa identitas pendaki secara fisik.
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
