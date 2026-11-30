<?php
/**
 * MUNCAK — Konfirmasi & status pemesanan (publik).
 *
 * Akses dibuka dengan dua cara:
 *   - barusan mengirim pemesanan (penanda di session), atau
 *   - memasukkan kode booking + email pemesan.
 * Halaman ini juga menjadi tempat mengunggah dokumen pendaki.
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

$pdo  = db_soft();
$kode = strtoupper(trim((string) (input('kode', '', $_GET) ?? '')));

$errors = [];
$akses  = false;
$booking = null;
$peserta = [];
$dokumen = [];

// ---------------------------------------------------------------------------
// Pembatalan oleh pemesan (POST)
// ---------------------------------------------------------------------------
if (is_post() && input('aksi') === 'batal') {
    csrf_require();

    $kodeBatal = strtoupper(trim((string) input('kode', '')));

    if ($kodeBatal === '' || empty($_SESSION['akses_booking'][$kodeBatal]) || $pdo === null) {
        flash('danger', 'Sesi pemesanan tidak ditemukan. Buka kembali dengan kode booking dan email.');
        redirect('pages/konfirmasi.php');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT id, status, jalur_id, tanggal FROM booking WHERE kode_booking = ? LIMIT 1');
        $stmt->execute([$kodeBatal]);
        $dataBatal = $stmt->fetch();

        if (!$dataBatal) {
            $pdo->rollBack();
            flash('danger', 'Pemesanan tidak ditemukan.');
            redirect('pages/konfirmasi.php');
        }

        if ($dataBatal['status'] !== 'menunggu') {
            $pdo->rollBack();
            flash('danger', 'Pemesanan berstatus "' . label_status_booking((string) $dataBatal['status'])
                . '" tidak bisa dibatalkan sendiri. Hubungi pengelola.');
            redirect('pages/konfirmasi.php?kode=' . urlencode($kodeBatal));
        }

        // Kunci baris kuota agar pelepasan slot konsisten dengan proses lain.
        $lock = $pdo->prepare('SELECT id FROM kuota WHERE jalur_id = ? AND tanggal = ? FOR UPDATE');
        $lock->execute([(int) $dataBatal['jalur_id'], (string) $dataBatal['tanggal']]);

        $upd = $pdo->prepare(
            "UPDATE booking
                SET status = 'dibatalkan', alasan_status = 'Dibatalkan oleh pemesan',
                    diproses_pada = NOW()
              WHERE id = ? AND status = 'menunggu'"
        );
        $upd->execute([(int) $dataBatal['id']]);

        $pdo->commit();

        flash('sukses', 'Pemesanan dibatalkan. Kuota tanggal tersebut dilepas untuk pendaki lain.');
        redirect('pages/konfirmasi.php?kode=' . urlencode($kodeBatal));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[MUNCAK][BATAL] ' . $e->getMessage());
        flash('danger', 'Pembatalan gagal diproses. Coba lagi atau hubungi pengelola.');
        redirect('pages/konfirmasi.php?kode=' . urlencode($kodeBatal));
    }
}

// ---------------------------------------------------------------------------
// Verifikasi kode + email (POST)
// ---------------------------------------------------------------------------
if (is_post() && input('aksi') === 'verifikasi') {
    csrf_require();

    $kodeInput  = strtoupper(trim((string) input('kode', '')));
    $emailInput = trim((string) input('email', ''));

    if ($kodeInput === '' || $emailInput === '') {
        $errors[] = 'Kode booking dan email wajib diisi.';
    } elseif ($pdo === null) {
        $errors[] = 'Data pemesanan tidak dapat dimuat saat ini.';
    } else {
        $stmt = $pdo->prepare('SELECT kode_booking FROM booking WHERE kode_booking = ? AND LOWER(email_pemesan) = LOWER(?) LIMIT 1');
        $stmt->execute([$kodeInput, $emailInput]);

        $ketemu = $stmt->fetchColumn();

        if ($ketemu) {
            $_SESSION['akses_booking'][(string) $ketemu] = true;
            redirect('pages/konfirmasi.php?kode=' . urlencode((string) $ketemu));
        }

        $errors[] = 'Kode booking dan email tidak cocok. Periksa kembali.';
    }
}

if ($kode !== '' && !empty($_SESSION['akses_booking'][$kode])) {
    $akses = true;
}

// ---------------------------------------------------------------------------
// Ambil data pemesanan
// ---------------------------------------------------------------------------
if ($akses && $pdo !== null) {
    try {
        $stmt = $pdo->prepare(
            'SELECT b.*, j.nama AS jalur_nama, j.titik_awal,
                    g.nama AS gunung_nama, g.slug AS gunung_slug
               FROM booking b
               JOIN jalur j ON j.id = b.jalur_id
               JOIN gunung g ON g.id = j.gunung_id
              WHERE b.kode_booking = ?
              LIMIT 1'
        );
        $stmt->execute([$kode]);
        $booking = $stmt->fetch() ?: null;

        if ($booking === null) {
            $akses = false;
            $errors[] = 'Pemesanan dengan kode tersebut tidak ditemukan.';
        } else {
            $stmt = $pdo->prepare('SELECT * FROM peserta WHERE booking_id = ? ORDER BY urutan ASC');
            $stmt->execute([(int) $booking['id']]);
            $peserta = $stmt->fetchAll();

            $stmt = $pdo->prepare('SELECT d.*, p.nama AS peserta_nama FROM dokumen d LEFT JOIN peserta p ON p.id = d.peserta_id WHERE d.booking_id = ? ORDER BY d.jenis ASC, d.id ASC');
            $stmt->execute([(int) $booking['id']]);
            $dokumen = $stmt->fetchAll();
        }
    } catch (Throwable $e) {
        error_log('[MUNCAK][KONFIRMASI] ' . $e->getMessage());
        $errors[] = 'Data pemesanan tidak dapat dimuat saat ini.';
    }
}

// Kelengkapan dokumen wajib.
$dokumenAda = [];
foreach ($dokumen as $d) {
    $dokumenAda[$d['jenis']][] = $d;
}

$belumLengkap = [];
foreach (DOKUMEN_WAJIB as $jenis) {
    if (empty($dokumenAda[$jenis])) {
        $belumLengkap[] = DOKUMEN_JENIS[$jenis] ?? $jenis;
    }
}

$page_title = $akses && $booking !== null ? 'Pemesanan ' . $kode : 'Cek Status Pemesanan';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <?php if ($akses && $booking !== null && isset($_GET['baru']) && $_GET['baru'] === '1'): ?>
            <div data-aos="fade-up" class="alert alert-success d-flex align-items-start gap-2 mb-4" role="alert">
                <i class="ri-checkbox-circle-line mt-1"></i>
                <div>
                    <strong class="d-block mb-1">Pemesanan berhasil dikirim.</strong>
                    Kode booking kamu: <strong><?= e((string) $kode) ?></strong>. Simpan kode ini karena
                    tidak ada notifikasi email. Lengkapi dokumen wajib di bawah sebelum batas
                    <?= (int) BATAS_TUNGGU_JAM ?> jam agar kuota tetap tersedia.
                </div>
            </div>
        <?php elseif ($akses && $booking !== null && isset($_GET['unggah']) && $_GET['unggah'] === '1'): ?>
            <div data-aos="fade-up" class="alert alert-success d-flex align-items-start gap-2 mb-4" role="alert">
                <i class="ri-upload-2-line mt-1"></i>
                <div>
                    <strong class="d-block mb-1">Dokumen berhasil diunggah.</strong>
                    <?php if ($belumLengkap === []): ?>
                        Semua dokumen wajib sudah lengkap. Data pendaki tersimpan dan pemesanan kamu
                        sekarang menunggu verifikasi pengelola.
                    <?php else: ?>
                        Masih perlu diunggah: <?= e(implode(', ', $belumLengkap)) ?>. Selesaikan sebelum
                        batas <?= (int) BATAS_TUNGGU_JAM ?> jam agar kuota tidak dilepas.
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div data-aos="fade-up" class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e((string) $err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!$akses || $booking === null): ?>
            <!-- ---------------------------------------------------------- -->
            <!-- Form verifikasi                                             -->
            <!-- ---------------------------------------------------------- -->
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                        <h1 class="h4 mb-1">Cek status pemesanan</h1>
                        <p class="text-muted-muncak mb-3" style="font-size:.9rem">
                            Masukkan kode booking dan email yang dipakai saat memesan.
                        </p>

                        <form method="post" action="<?= e(base_url('pages/konfirmasi.php')) ?>" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="verifikasi">

                            <div class="mb-3">
                                <label class="form-label" for="kode">Kode booking</label>
                                <input class="form-control" id="kode" name="kode" type="text"
                                       placeholder="MNC-XXXXXXXX" maxlength="12" required
                                       style="text-transform:uppercase" value="<?= e($kode) ?>">
                            </div>

                            <div class="mb-4">
                                <label class="form-label" for="email">Email pemesan</label>
                                <input class="form-control" id="email" name="email" type="email" maxlength="120" required>
                            </div>

                            <button class="btn btn-muncak w-100" type="submit">
                                <i class="ri-search-line me-1"></i>Buka pemesanan
                            </button>
                        </form>

                        <p class="text-muted-muncak mt-3 mb-0" style="font-size:.82rem">
                            Belum punya kode? <a href="<?= e(base_url('pages/booking.php')) ?>">Ajukan pemesanan</a>.
                        </p>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- ---------------------------------------------------------- -->
            <!-- Detail pemesanan                                            -->
            <!-- ---------------------------------------------------------- -->
            <?php
            $kedaluwarsa  = booking_kedaluwarsa($booking);
            $bolehUnggah = !$kedaluwarsa && in_array($booking['status'], ['menunggu', 'dikonfirmasi'], true);
            ?>

            <div class="row g-4">

                <div class="col-lg-7">
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <span class="text-muted-muncak" style="font-size:.78rem;letter-spacing:.08em;text-transform:uppercase">
                                    Kode booking
                                </span>
                                <div data-aos="fade-up" class="kode-booking"><?= e((string) $booking['kode_booking']) ?></div>
                                <p class="text-muted-muncak mb-0" style="font-size:.85rem">
                                    Simpan kode ini. Gunakan bersama email untuk membuka status pemesanan.
                                </p>
                            </div>
                            <span class="badge <?= e(badge_status_booking((string) $booking['status'])) ?> fs-6">
                                <?= e(label_status_booking((string) $booking['status'])) ?>
                            </span>
                        </div>

                        <hr style="border-color:var(--muncak-pasir-tua)">

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <span class="label-kecil">Gunung &amp; jalur</span>
                                <span class="d-block"><?= e((string) $booking['gunung_nama']) ?> &mdash; <?= e((string) $booking['jalur_nama']) ?></span>
                            </div>
                            <div class="col-sm-3">
                                <span class="label-kecil">Tanggal</span>
                                <span class="d-block"><?= e(tanggal_indo((string) $booking['tanggal'])) ?></span>
                            </div>
                            <div class="col-sm-3">
                                <span class="label-kecil">Peserta</span>
                                <span class="d-block"><?= e((string) $booking['jumlah_peserta']) ?> orang</span>
                            </div>
                            <div class="col-sm-6">
                                <span class="label-kecil">Pemesan</span>
                                <span class="d-block"><?= e((string) $booking['nama_pemesan']) ?></span>
                            </div>
                            <div class="col-sm-6">
                                <span class="label-kecil">Kontak</span>
                                <span class="d-block" style="font-size:.9rem">
                                    <?= e((string) $booking['email_pemesan']) ?><br>
                                    <?= e((string) $booking['telepon_pemesan']) ?>
                                </span>
                            </div>
                            <?php if (!empty($booking['catatan'])): ?>
                                <div class="col-12">
                                    <span class="label-kecil">Catatan</span>
                                    <span class="d-block" style="font-size:.9rem"><?= nl2br(e((string) $booking['catatan'])) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($kedaluwarsa): ?>
                            <div data-aos="fade-up" class="alert alert-danger mt-3 mb-0 py-2" style="font-size:.85rem">
                                <i class="ri-time-line me-1"></i>
                                Pemesanan ini melewati batas <?= e((string) BATAS_TUNGGU_JAM) ?> jam tanpa verifikasi,
                                sehingga tidak lagi menahan kuota. Hubungi pengelola untuk memesan ulang.
                            </div>
                        <?php elseif ($booking['status'] === 'menunggu'): ?>
                            <div data-aos="fade-up" class="alert alert-warning mt-3 mb-0 py-2" style="font-size:.85rem">
                                <i class="ri-time-line me-1"></i>
                                Pemesanan menunggu verifikasi pengelola. Lengkapi dokumen di samping
                                dalam <?= e((string) BATAS_TUNGGU_JAM) ?> jam sejak pemesanan.
                            </div>
                        <?php elseif ($booking['status'] === 'ditolak' && !empty($booking['alasan_status'])): ?>
                            <div data-aos="fade-up" class="alert alert-danger mt-3 mb-0 py-2" style="font-size:.85rem">
                                Alasan: <?= e((string) $booking['alasan_status']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($booking['status'] === 'menunggu'): ?>
                            <form method="post" action="<?= e(base_url('pages/konfirmasi.php')) ?>" class="mt-3"
                                  data-konfirmasi="Batalkan pemesanan ini? Kuota tanggal tersebut akan dilepas dan tidak bisa dikembalikan.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="batal">
                                <input type="hidden" name="kode" value="<?= e((string) $booking['kode_booking']) ?>">
                                <button class="btn btn-outline-danger btn-sm" type="submit">
                                    <i class="ri-close-circle-line me-1"></i>Batalkan pemesanan
                                </button>
                                <span class="text-muted-muncak ms-2" style="font-size:.8rem">
                                    Bisa dilakukan selama masih menunggu verifikasi.
                                </span>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak p-0 mt-4">
                        <div class="p-3 pb-2">
                            <h2 class="h6 mb-0">Daftar peserta</h2>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-admin align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Nama</th>
                                        <th>NIK</th>
                                        <th>JK</th>
                                        <th>Kontak darurat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($peserta as $p): ?>
                                    <tr>
                                        <td><?= e((string) $p['urutan']) ?></td>
                                        <td><?= e((string) $p['nama']) ?></td>
                                        <td style="font-size:.82rem"><?= e(substr((string) $p['nik'], 0, 6)) ?>••••••<?= e(substr((string) $p['nik'], -4)) ?></td>
                                        <td><?= e((string) $p['jenis_kelamin']) ?></td>
                                        <td style="font-size:.82rem">
                                            <?= e((string) ($p['kontak_darurat_nama'] ?: '-')) ?>
                                            <?php if (!empty($p['kontak_darurat_telepon'])): ?>
                                                <br><span class="text-muted-muncak"><?= e((string) $p['kontak_darurat_telepon']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                        <h2 class="h6 mb-2">Dokumen pendaki</h2>
                        <p class="text-muted-muncak mb-3" style="font-size:.85rem;line-height:1.6">
                            Format PDF/JPG/PNG, maksimal 2 MB per dokumen. Dokumen tidak dapat
                            diakses publik dan hanya diperiksa pengelola.
                        </p>

                        <?php if ($belumLengkap !== []): ?>
                            <div data-aos="fade-up" class="alert alert-warning py-2" style="font-size:.82rem">
                                Belum lengkap: <?= e(implode(', ', $belumLengkap)) ?>
                            </div>
                        <?php else: ?>
                            <div data-aos="fade-up" class="alert alert-success py-2" style="font-size:.82rem">
                                Data dan dokumen wajib lengkap. Menunggu verifikasi pengelola.
                            </div>
                        <?php endif; ?>

                        <?php foreach (DOKUMEN_JENIS as $jenis => $label): ?>
                            <?php
                            $wajib = in_array($jenis, DOKUMEN_WAJIB, true);
                            $punya = $dokumenAda[$jenis] ?? [];
                            ?>
                            <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="dokumen-baris">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <span class="d-block" style="font-size:.88rem;font-weight:600">
                                            <?= e($label) ?>
                                            <?php if ($wajib): ?><span class="text-danger">*</span><?php endif; ?>
                                        </span>
                                        <?php if ($punya !== []): ?>
                                            <span class="text-muted-muncak" style="font-size:.76rem">
                                                Terunggah &middot; <?= e(badge_label_dokumen((string) $punya[0]['status'])) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted-muncak" style="font-size:.76rem">Belum diunggah</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($punya !== []): ?>
                                        <span class="badge text-bg-light border"><?= e(number_format((int) $punya[0]['ukuran'] / 1024, 0, ',', '.')) ?> KB</span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($bolehUnggah): ?>
                                    <form class="d-flex gap-2 mt-2" method="post"
                                          action="<?= e(base_url('proses/upload-dokumen.php')) ?>"
                                          enctype="multipart/form-data">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="kode" value="<?= e((string) $booking['kode_booking']) ?>">
                                        <input type="hidden" name="jenis" value="<?= e((string) $jenis) ?>">
                                        <?php if (count($peserta) > 1): ?>
                                            <select class="form-select form-select-sm" name="peserta_id"
                                                    aria-label="Dokumen untuk peserta" style="max-width:11rem">
                                                <option value="0">Umum (semua peserta)</option>
                                                <?php foreach ($peserta as $p): ?>
                                                    <option value="<?= (int) $p['id'] ?>">
                                                        <?= e((string) $p['urutan']) ?>. <?= e((string) $p['nama']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php endif; ?>
                                        <input class="form-control form-control-sm" type="file" name="berkas"
                                               accept=".pdf,.jpg,.jpeg,.png" required
                                               aria-label="Berkas <?= e((string) ($DOKUMEN_JENIS[$jenis] ?? $jenis)) ?>">
                                        <button class="btn btn-sm btn-muncak" type="submit">
                                            <i class="ri-upload-2-line"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mt-4">
                        <h2 class="h6 mb-2">Butuh bukti pemesanan?</h2>
                        <p class="text-muted-muncak" style="font-size:.85rem">
                            Cetak atau simpan halaman ini sebagai PDF.
                        </p>
                        <button class="btn btn-outline-secondary w-100" type="button" onclick="window.print()">
                            <i class="ri-printer-line me-1"></i>Cetak bukti
                        </button>
                    </div>
                </div>

            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
