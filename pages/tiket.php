<?php
/**
 * MUNCAK — Tiket digital pemesanan (siap dicetak).
 *
 * Akses sama seperti halaman konfirmasi: penanda sesi setelah memesan, atau
 * kode booking + email pemesan. QR berisi tautan halaman verifikasi publik
 * (pages/verifikasi.php) yang hanya menampilkan data non-pribadi, sehingga
 * petugas basecamp bisa memeriksa tanpa melihat identitas lengkap pendaki.
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

$pdo    = db_soft();
$kode   = strtoupper(trim((string) (input('kode', '', $_GET) ?? '')));
$galat  = [];
$akses  = $kode !== '' && !empty($_SESSION['akses_booking'][$kode]);

// Verifikasi kode + email bila belum punya akses.
if (is_post() && input('aksi') === 'verifikasi') {
    csrf_require();

    $kodeInput  = strtoupper(trim((string) input('kode', '')));
    $emailInput = trim((string) input('email', ''));
    $sisaLaju   = ratelimit('tiket|' . rate_ip(), RATE_KONFIRMASI);

    if ($sisaLaju > 0) {
        $galat[] = rate_pesan($sisaLaju);
    } elseif ($kodeInput === '' || $emailInput === '' || $pdo === null) {
        $galat[] = 'Kode booking dan email wajib diisi.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT kode_booking FROM booking
              WHERE kode_booking = ? AND LOWER(email_pemesan) = LOWER(?) LIMIT 1'
        );
        $stmt->execute([$kodeInput, $emailInput]);
        $ketemu = $stmt->fetchColumn();

        if ($ketemu) {
            $_SESSION['akses_booking'][(string) $ketemu] = true;
            redirect('pages/tiket.php?kode=' . urlencode((string) $ketemu));
        }

        $galat[] = 'Kode booking dan email tidak cocok.';
    }
}

$booking = null;

if ($akses && $pdo !== null) {
    $stmt = $pdo->prepare(
        'SELECT b.*, j.nama AS jalur_nama, j.titik_awal,
                g.nama AS gunung_nama, g.provinsi, g.ketinggian_mdpl
           FROM booking b
           JOIN jalur j  ON j.id = b.jalur_id
           JOIN gunung g ON g.id = j.gunung_id
          WHERE b.kode_booking = ? LIMIT 1'
    );
    $stmt->execute([$kode]);
    $booking = $stmt->fetch() ?: null;

    if ($booking === null) {
        $akses = false;
    }
}

$page_title = $booking !== null ? 'Tiket ' . $kode : 'Buka tiket';
$page_desc  = 'Tiket pendakian digital MUNCAK — tunjukkan QR-nya di basecamp.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section tiket-section">
    <div class="container">

        <?php if ($booking === null): ?>

            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="auth-card">
                        <div class="auth-head">
                            <h1 class="h4 mb-1">Buka tiket</h1>
                            <p class="text-muted-muncak text-sm mb-0">
                                Tiket digital dibuka dengan kode booking dan email pemesan,
                                atau otomatis bila kamu masuk ke akun.
                            </p>
                        </div>

                        <?php if ($galat !== []): ?>
                            <div class="alert alert-danger py-2 text-sm" role="alert">
                                <?php foreach ($galat as $g): ?><div><?= e($g) ?></div><?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?= e(base_url('pages/tiket.php')) ?>" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="verifikasi">

                            <div class="mb-3">
                                <label class="form-label" for="kode">Kode booking</label>
                                <input class="form-control" id="kode" name="kode" type="text" maxlength="12"
                                       required value="<?= e($kode) ?>" autocomplete="off">
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="email">Email pemesan</label>
                                <input class="form-control" id="email" name="email" type="email"
                                       maxlength="120" required autocomplete="email">
                            </div>

                            <button class="btn btn-muncak w-100" type="submit">
                                <i class="ri-qr-code-line me-1"></i>Buka tiket
                            </button>
                        </form>

                        <p class="text-sm text-muted-muncak mt-3 mb-0">
                            <a href="<?= e(base_url('pages/masuk.php')) ?>">Masuk akun</a> untuk membuka
                            semua tiket sekaligus.
                        </p>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <?php
            $kodeBersih = (string) $booking['kode_booking'];
            $qrTeks     = base_url_penuh('pages/verifikasi.php?kode=' . urlencode($kodeBersih));
            $aktif      = in_array((string) $booking['status'], ['menunggu', 'dikonfirmasi', 'selesai'], true);
            ?>

            <div class="tiket-aksi-atas">
                <p class="text-muted-muncak text-sm mb-0">
                    <i class="ri-information-line me-1"></i>
                    Tunjukkan tiket ini di pos pendaftaran. QR dapat dipindai petugas untuk verifikasi cepat.
                </p>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-muncak" type="button" data-cetak>
                        <i class="ri-printer-line me-1"></i>Cetak
                    </button>
                    <a class="btn btn-sm btn-outline-secondary"
                       href="<?= e(base_url('pages/konfirmasi.php?kode=' . urlencode($kodeBersih))) ?>">
                        <i class="ri-arrow-left-line me-1"></i>Kembali
                    </a>
                </div>
            </div>

            <div class="tiket" data-tiket data-qr="<?= e($qrTeks) ?>">
                <div class="tiket-kiri">
                    <p class="tiket-brand">
                        <span class="tiket-brand-mark" aria-hidden="true"><i class="ri-triangle-fill"></i></span>
                        <?= e(APP_NAME) ?>
                    </p>
                    <p class="tiket-eyebrow">Tiket pendakian</p>
                    <h1 class="tiket-gunung"><?= e((string) $booking['gunung_nama']) ?></h1>
                    <p class="tiket-jalur"><i class="ri-signpost-line me-1"></i><?= e((string) $booking['jalur_nama']) ?></p>

                    <dl class="tiket-grid">
                        <div>
                            <dt>Tanggal</dt>
                            <dd><?= e(tanggal_indo((string) $booking['tanggal'], true)) ?></dd>
                        </div>
                        <div>
                            <dt>Jumlah peserta</dt>
                            <dd><?= (int) $booking['jumlah_peserta'] ?> orang</dd>
                        </div>
                        <div>
                            <dt>Pemesan</dt>
                            <dd><?= e((string) $booking['nama_pemesan']) ?></dd>
                        </div>
                        <div>
                            <dt>Status</dt>
                            <dd><span class="badge <?= e(badge_status_booking((string) $booking['status'])) ?>"><?= e(label_status_booking((string) $booking['status'])) ?></span></dd>
                        </div>
                        <?php if (!empty($booking['nomor_simaksi'])): ?>
                            <div>
                                <dt>SIMAKSI</dt>
                                <dd><?= e((string) $booking['nomor_simaksi']) ?></dd>
                            </div>
                        <?php endif; ?>
                    </dl>

                    <p class="tiket-catatan">
                        Tiket ini adalah bukti pencatatan kuota, bukan izin masuk kawasan.
                        SIMAKSI tetap diurus ke pengelola taman nasional resmi.
                    </p>
                </div>

                <div class="tiket-kanan">
                    <div class="tiket-qr" data-qr-target aria-label="Kode QR tiket">
                        <noscript><p class="text-sm">Aktifkan JavaScript untuk menampilkan QR, atau tunjukkan kode di bawah.</p></noscript>
                    </div>
                    <p class="tiket-kode-label">Kode booking</p>
                    <p class="tiket-kode"><?= e($kodeBersih) ?></p>
                    <p class="tiket-verifikasi"><?= e($qrTeks) ?></p>
                    <?php if (!$aktif): ?>
                        <p class="tiket-nonaktif"><i class="ri-error-warning-line me-1"></i>Pesanan sudah tidak aktif</p>
                    <?php endif; ?>
                </div>
            </div>

            <p class="text-sm text-muted-muncak mt-3 mb-0">
                <i class="ri-shield-check-line me-1"></i>
                Halaman verifikasi publik hanya menampilkan gunung, jalur, tanggal, jumlah peserta,
                dan status — tanpa nama, email, atau nomor telepon.
            </p>
        <?php endif; ?>

    </div>
</section>

<?php if ($booking !== null): ?>
    <script src="<?= e(base_url('assets/vendor/qrcode/qrcode.js')) ?>"></script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
