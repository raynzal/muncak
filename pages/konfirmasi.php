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
$pembayaran = null;
$riwayat = [];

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

        riwayat_status_catat(
            $pdo,
            (int) $dataBatal['id'],
            'menunggu',
            'dibatalkan',
            'pemesan',
            null,
            'Dibatalkan oleh pemesan'
        );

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

    // Pembatasan laju: cegah penebakan kode booking berpasangan dengan email.
    $sisaLaju = ratelimit('konfirmasi|' . rate_ip(), RATE_KONFIRMASI);

    if ($sisaLaju > 0) {
        $errors[] = rate_pesan($sisaLaju);
    } elseif ($kodeInput === '' || $emailInput === '') {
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

            $pembayaran = pembayaran_ambil($pdo, (int) $booking['id']);
            $riwayat    = riwayat_status_ambil($pdo, (int) $booking['id']);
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

// Daftar dokumen wajib yang masih kurang memakai fungsi bersama (satu aturan
// dengan proses unggah dan panel admin).
$belumLengkap = ($booking !== null && $pdo !== null)
    ? array_values(dokumen_wajib_kurang($pdo, (int) $booking['id']))
    : [];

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
            <?php
            $jenisUnggah = (string) input('jenis', '');
            if (!isset(DOKUMEN_JENIS[$jenisUnggah])) {
                $jenisUnggah = 'lainnya';
            }
            ?>
            <div data-aos="fade-up" class="alert alert-success d-flex align-items-start gap-2 mb-4" role="alert">
                <i class="ri-upload-2-line mt-1"></i>
                <div>
                    <strong class="d-block mb-1">Unggahan tersimpan.</strong>
                    <?= e(pesan_unggah_dokumen($jenisUnggah, $belumLengkap)) ?>
                    <?php if ($belumLengkap !== []): ?>
                        Selesaikan sebelum batas <?= (int) BATAS_TUNGGU_JAM ?> jam agar kuota tidak dilepas.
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
                        <p class="text-muted-muncak mb-3 text-md" >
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

                        <p class="text-muted-muncak mt-3 mb-0 text-sm" >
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

            <div class="bukti-pemesanan">
                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak bukti-kartu">
                    <header class="bukti-header">
                        <div class="bukti-brand">
                            <span class="bukti-mark"><i class="ri-mountain-line"></i></span>
                            <div>
                                <span class="bukti-eyebrow">MUNCAK &middot; PLATFORM PENDAKIAN</span>
                                <h1 class="h5 mb-0">Bukti Pemesanan</h1>
                            </div>
                        </div>
                        <div class="bukti-kode">
                            <span class="label-kecil">Kode booking</span>
                            <div class="kode-booking"><?= e((string) $booking['kode_booking']) ?></div>
                            <span class="bukti-kode-note">Simpan kode ini untuk membuka status pemesanan.</span>
                        </div>
                        <span class="badge <?= e(badge_status_booking((string) $booking['status'])) ?> fs-6">
                            <?= e(label_status_booking((string) $booking['status'])) ?>
                        </span>
                    </header>

                    <section class="bukti-bagian">
                        <h2 class="bukti-judul"><span>01</span> Ringkasan pendakian</h2>
                        <div class="bukti-grid">
                            <div class="bukti-field bukti-field-lebar">
                                <span class="label-kecil">Gunung &amp; jalur</span>
                                <strong><?= e((string) $booking['gunung_nama']) ?> &mdash; <?= e((string) $booking['jalur_nama']) ?></strong>
                            </div>
                            <div class="bukti-field">
                                <span class="label-kecil">Tanggal pendakian</span>
                                <strong><?= e(tanggal_indo((string) $booking['tanggal'])) ?></strong>
                            </div>
                            <div class="bukti-field">
                                <span class="label-kecil">Jumlah peserta</span>
                                <strong><?= e((string) $booking['jumlah_peserta']) ?> orang</strong>
                            </div>
                            <div class="bukti-field">
                                <span class="label-kecil">Titik awal</span>
                                <strong><?= e((string) ($booking['titik_awal'] ?: '-')) ?></strong>
                            </div>
                        </div>
                    </section>

                    <section class="bukti-bagian">
                        <h2 class="bukti-judul"><span>02</span> Data pemesan</h2>
                        <div class="bukti-grid">
                            <div class="bukti-field">
                                <span class="label-kecil">Nama pemesan</span>
                                <strong><?= e((string) $booking['nama_pemesan']) ?></strong>
                            </div>
                            <div class="bukti-field">
                                <span class="label-kecil">Email</span>
                                <strong><?= e((string) $booking['email_pemesan']) ?></strong>
                            </div>
                            <div class="bukti-field">
                                <span class="label-kecil">Telepon</span>
                                <strong><?= e((string) $booking['telepon_pemesan']) ?></strong>
                            </div>
                            <?php if (!empty($booking['catatan'])): ?>
                                <div class="bukti-field bukti-field-lebar">
                                    <span class="label-kecil">Catatan pemesan</span>
                                    <span><?= nl2br(e((string) $booking['catatan'])) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="bukti-bagian bukti-status">
                        <h2 class="bukti-judul"><span>03</span> Status pemesanan</h2>
                        <?php if ($kedaluwarsa): ?>
                            <div class="alert alert-danger py-2 mb-0 text-sm" >
                                <i class="ri-time-line me-1"></i>
                                Pemesanan ini melewati batas <?= (int) BATAS_TUNGGU_JAM ?> jam tanpa verifikasi,
                                sehingga tidak lagi menahan kuota. Hubungi pengelola untuk memesan ulang.
                            </div>
                        <?php elseif ($booking['status'] === 'menunggu'): ?>
                            <div class="alert alert-warning py-2 mb-0 text-sm" >
                                <i class="ri-time-line me-1"></i>
                                Menunggu verifikasi pengelola. Lengkapi dokumen wajib di bawah dalam
                                <?= (int) BATAS_TUNGGU_JAM ?> jam sejak pemesanan.
                            </div>
                        <?php elseif ($booking['status'] === 'ditolak' && !empty($booking['alasan_status'])): ?>
                            <div class="alert alert-danger py-2 mb-0 text-sm" >
                                Alasan penolakan: <?= e((string) $booking['alasan_status']) ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success py-2 mb-0 text-sm" >
                                <i class="ri-checkbox-circle-line me-1"></i>
                                Pemesanan telah diverifikasi pengelola. Tunjukkan bukti ini saat keberangkatan.
                            </div>
                        <?php endif; ?>

                        <?php if ($booking['status'] === 'menunggu'): ?>
                            <form method="post" action="<?= e(base_url('pages/konfirmasi.php')) ?>" class="mt-3 no-print"
                                  data-konfirmasi="Batalkan pemesanan ini? Kuota tanggal tersebut akan dilepas dan tidak bisa dikembalikan.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="batal">
                                <input type="hidden" name="kode" value="<?= e((string) $booking['kode_booking']) ?>">
                                <button class="btn btn-outline-danger btn-sm" type="submit">
                                    <i class="ri-close-circle-line me-1"></i>Batalkan pemesanan
                                </button>
                                <span class="text-muted-muncak ms-2 text-xs" >
                                    Bisa dilakukan selama masih menunggu verifikasi.
                                </span>
                            </form>
                        <?php endif; ?>

                        <?php if ($riwayat !== []): ?>
                            <div class="riwayat-ringkas mt-3">
                                <span class="label-kecil">Riwayat perubahan status</span>
                                <ol class="riwayat-status mb-0">
                                    <?php foreach ($riwayat as $r): ?>
                                        <li>
                                            <span class="badge <?= e(badge_status_booking((string) $r['status_ke'])) ?>">
                                                <?= e(label_status_booking((string) $r['status_ke'])) ?>
                                            </span>
                                            <span class="text-muted-muncak ms-1 text-xs" >
                                                <?= e(date('d/m/Y H:i', (int) strtotime((string) $r['created_at']))) ?> WIB
                                                &middot; <?= e(label_aktor_status((string) $r['aktor'], $r['admin_nama'] ?? null)) ?>
                                            </span>
                                            <?php if (!empty($r['alasan'])): ?>
                                                <span class="d-block text-xs" >
                                                    <?= e((string) $r['alasan']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($booking['nomor_simaksi'])): ?>
                            <div class="alert alert-light border py-2 mt-3 mb-0 text-sm" >
                                <i class="ri-file-shield-2-line me-1"></i>
                                Nomor SIMAKSI tercatat: <strong><?= e((string) $booking['nomor_simaksi']) ?></strong>
                            </div>
                        <?php endif; ?>
                    </section>

                    <section class="bukti-bagian">
                        <h2 class="bukti-judul"><span>04</span> Daftar peserta</h2>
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
                                        <td  class="text-sm"><?= e(substr((string) $p['nik'], 0, 6)) ?>••••••<?= e(substr((string) $p['nik'], -4)) ?></td>
                                        <td><?= e((string) $p['jenis_kelamin']) ?></td>
                                        <td  class="text-sm">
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
                    </section>

                    <section class="bukti-bagian">
                        <h2 class="bukti-judul"><span>05</span> Kelengkapan dokumen</h2>
                        <p class="bukti-keterangan">
                            Format PDF/JPG/PNG, maksimal 2 MB per dokumen. Berkas tidak dapat diakses publik
                            dan hanya diperiksa pengelola.
                        </p>

                        <?php if ($belumLengkap !== []): ?>
                            <div class="alert alert-warning py-2 text-sm" >
                                Belum lengkap: <?= e(implode(', ', $belumLengkap)) ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-success py-2 text-sm" >
                                Data dan dokumen wajib lengkap. Menunggu verifikasi pengelola.
                            </div>
                        <?php endif; ?>

                        <?php
                        $templateQuery = http_build_query([
                            'gunung'  => (string) $booking['gunung_nama'],
                            'jalur'   => (string) $booking['jalur_nama'],
                            'tanggal' => (string) $booking['tanggal'],
                            'nama'    => (string) ($peserta[0]['nama'] ?? ''),
                        ]);
                        ?>
                        <?php foreach (DOKUMEN_JENIS as $jenis => $label): ?>
                            <?php
                            $wajib = in_array($jenis, DOKUMEN_WAJIB, true);
                            $punya = $dokumenAda[$jenis] ?? [];
                            ?>
                            <div class="dokumen-baris bukti-dokumen">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <span class="d-block text-sm"  style="font-weight:600">
                                            <?= e($label) ?>
                                            <?php if ($wajib): ?><span class="text-danger">*</span><?php endif; ?>
                                        </span>
                                        <?php if ($punya !== []): ?>
                                            <span class="text-muted-muncak text-xs" >
                                                Terunggah &middot; <?= e(badge_label_dokumen((string) $punya[0]['status'])) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted-muncak text-xs" >Belum diunggah</span>
                                        <?php endif; ?>
                                        <?php if ($jenis === 'surat_izin'): ?>
                                            <a class="bukti-template-link" target="_blank" rel="noopener"
                                               href="<?= e(base_url('pages/template-surat-izin.php') . '?' . $templateQuery) ?>">
                                                <i class="ri-file-download-line me-1"></i>Template surat
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($punya !== []): ?>
                                        <span class="badge text-bg-light border"><?= e(number_format((int) $punya[0]['ukuran'] / 1024, 0, ',', '.')) ?> KB</span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($bolehUnggah): ?>
                                    <form class="d-flex gap-2 mt-2 no-print" method="post"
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
                                        <button class="btn btn-sm btn-muncak" type="submit" aria-label="Unggah dokumen">
                                            <i class="ri-upload-2-line"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </section>

                    <section class="bukti-bagian">
                        <h2 class="bukti-judul"><span>06</span> Pembayaran</h2>

                        <?php if (!pembayaran_siap()): ?>
                            <div class="alert alert-info py-2 mb-0 text-sm" >
                                <i class="ri-information-line me-1"></i>
                                Instruksi pembayaran belum diatur pengelola. Hubungi pengelola
                                basecamp untuk menyelesaikan biaya pendakian.
                            </div>
                        <?php else: ?>
                            <?php
                            $batasBayar   = pembayaran_batas($booking);
                            $terlambat    = pembayaran_terlambat($booking, $pembayaran);
                            $tagihan      = nominal_pembayaran((int) $booking['jumlah_peserta']);
                            $statusBayar  = $pembayaran['status'] ?? null;
                            $bolehBayar   = $bolehUnggah && $statusBayar !== 'diterima';
                            ?>

                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="badge <?= e(badge_status_pembayaran($statusBayar)) ?> fs-6">
                                    <?= e(label_status_pembayaran($statusBayar)) ?>
                                </span>
                                <span class="text-muted-muncak text-sm" >
                                    Tagihan: <strong><?= e(rupiah($tagihan)) ?></strong>
                                    <?php if (!empty($pembayaran['nominal'])): ?>
                                        &middot; dibayar <?= e(rupiah((int) $pembayaran['nominal'])) ?>
                                    <?php endif; ?>
                                </span>
                            </div>

                            <?php if ($statusBayar === 'ditolak' && !empty($pembayaran['catatan_admin'])): ?>
                                <div class="alert alert-danger py-2 text-sm" >
                                    Bukti sebelumnya ditolak: <?= e((string) $pembayaran['catatan_admin']) ?>
                                    Silakan unggah ulang bukti yang benar.
                                </div>
                            <?php elseif ($statusBayar === 'menunggu'): ?>
                                <div class="alert alert-warning py-2 text-sm" >
                                    Bukti sudah diterima dan sedang diperiksa pengelola.
                                </div>
                            <?php elseif ($statusBayar === 'diterima'): ?>
                                <div class="alert alert-success py-2 text-sm" >
                                    <i class="ri-checkbox-circle-line me-1"></i>
                                    Pembayaran sudah diterima pengelola.
                                </div>
                            <?php endif; ?>

                            <?php if ($terlambat && $statusBayar !== 'diterima' && $batasBayar !== null): ?>
                                <div class="alert alert-danger py-2 text-sm" >
                                    Batas waktu pembayaran (<?= (int) PEMBAYARAN_BATAS_JAM ?> jam) sudah lewat.
                                    Kirim bukti tetap bisa, tetapi hubungi pengelola agar booking tidak ditolak.
                                </div>
                            <?php endif; ?>

                            <?php if ($bolehBayar): ?>
                                <p class="bukti-keterangan">
                                    Bayar maksimal <?= (int) PEMBAYARAN_BATAS_JAM ?> jam setelah pemesanan,
                                    lalu unggah bukti (PDF/JPG/PNG, maks. 2 MB). Bukti hanya diperiksa
                                    pengelola, tidak tampil publik.
                                </p>

                                <div class="pembayaran-instruksi">
                                    <?php foreach (PEMBAYARAN_REKENING as $rek): ?>
                                        <?php if (str_starts_with((string) $rek['nomor'], 'ISI-')) { continue; } ?>
                                        <div class="pembayaran-baris">
                                            <span class="label-kecil"><?= e((string) $rek['bank']) ?></span>
                                            <strong><?= e((string) $rek['nomor']) ?></strong>
                                            <span class="text-muted-muncak text-xs" >
                                                a.n. <?= e((string) $rek['atas_nama']) ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (PEMBAYARAN_QRIS_LABEL !== ''): ?>
                                        <div class="pembayaran-baris">
                                            <span class="label-kecil">QRIS</span>
                                            <span  class="text-sm"><?= e(PEMBAYARAN_QRIS_LABEL) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <form class="row g-2 mt-1 no-print" method="post"
                                      action="<?= e(base_url('proses/upload-pembayaran.php')) ?>"
                                      enctype="multipart/form-data">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="kode" value="<?= e((string) $booking['kode_booking']) ?>">

                                    <div class="col-sm-4">
                                        <label class="form-label" for="metode">Metode</label>
                                        <select class="form-select form-select-sm" id="metode" name="metode">
                                            <?php foreach (PEMBAYARAN_METODE as $nilai => $label): ?>
                                                <option value="<?= e($nilai) ?>"
                                                    <?= ($pembayaran['metode'] ?? '') === $nilai ? 'selected' : '' ?>>
                                                    <?= e($label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="form-label" for="nama_pengirim">Nama pengirim</label>
                                        <input class="form-control form-control-sm" id="nama_pengirim"
                                               name="nama_pengirim" type="text" maxlength="100"
                                               value="<?= e((string) ($pembayaran['nama_pengirim'] ?? '')) ?>">
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="form-label" for="bukti">Berkas bukti</label>
                                        <input class="form-control form-control-sm" id="bukti" name="bukti"
                                               type="file" accept=".pdf,.jpg,.jpeg,.png" required>
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-sm btn-muncak" type="submit">
                                            <i class="ri-upload-2-line me-1"></i>
                                            <?= $pembayaran === null ? 'Kirim bukti pembayaran' : 'Perbarui bukti pembayaran' ?>
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </section>

                    <footer class="bukti-footer">
                        <div class="bukti-footer-teks">
                            <strong>Catatan penting</strong>
                            <p>
                                Bukti ini merupakan tanda terima pemesanan, bukan tiket final. Status
                                berubah setelah pengelola memverifikasi dokumen dan pembayaran. Tidak ada
                                notifikasi email; simpan kode booking dan halaman ini sebagai PDF.
                            </p>

                            <?php $waAdmin = wa_tautan(KONTAK_WA_ADMIN, wa_pesan_booking($booking)); ?>
                            <?php if ($waAdmin !== null): ?>
                                <a class="btn btn-sm btn-outline-secondary no-print" href="<?= e($waAdmin) ?>"
                                   target="_blank" rel="noopener">
                                    <i class="ri-whatsapp-line me-1"></i>Tanyakan lewat WhatsApp
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="bukti-ttd">
                            <span>Diterbitkan pada</span>
                            <strong><?= e(tanggal_indo(date('Y-m-d')) . ' &middot; ' . date('H:i') . ' WIB') ?></strong>
                            <span class="bukti-garis"></span>
                            <span>Pengelola MUNCAK</span>
                        </div>
                    </footer>

                    <div class="bukti-aksi no-print">
                        <button class="btn btn-muncak" type="button" onclick="window.print()">
                            <i class="ri-printer-line me-1"></i>Cetak / simpan PDF
                        </button>
                        <a class="btn btn-outline-secondary" href="<?= e(base_url('pages/tiket.php?kode=' . urlencode($kode))) ?>">
                            <i class="ri-qr-code-line me-1"></i>Tiket QR
                        </a>
                        <span class="text-muted-muncak text-sm" >
                            Semua bagian tersusun dalam satu halaman panjang yang siap dicetak.
                        </span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($akses && $booking !== null): ?>
            <div class="no-print mt-4">
                <?php $promoVarian = 'ringkas'; require __DIR__ . '/../includes/promo-mitra.php'; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
