<?php
/**
 * MUNCAK — Admin: kelola booking.
 *
 * Daftar + detail pemesanan, perubahan status ber-transaksi (menahan/menambah
 * kuota lewat agregat), serta penandaan kedaluwarsa tanpa cron.
 */

require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pdo    = db();
$admin  = current_admin();
$errors = [];

$detailId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// ---------------------------------------------------------------------------
// Aksi POST
// ---------------------------------------------------------------------------
if (is_post()) {
    csrf_require();
    $aksi = (string) input('aksi', '');

    if ($aksi === 'status') {
        $id       = (int) input('id', '0');
        $baru     = (string) input('status_baru', '');
        $alasan   = (string) input('alasan_status', '');

        if (mb_strlen($alasan) > 255) {
            $errors[] = 'Alasan maksimal 255 karakter.';
        }

        $stmt = $pdo->prepare('SELECT id, status, jalur_id, tanggal FROM booking WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $booking = $stmt->fetch();

        if (!$booking) {
            $errors[] = 'Booking tidak ditemukan.';
        } elseif (!isset(BOOKING_LABEL[$baru])) {
            $errors[] = 'Status tujuan tidak dikenal.';
        } elseif (!booking_boleh_transisi((string) $booking['status'], $baru)) {
            $errors[] = 'Perubahan dari "' . label_status_booking((string) $booking['status'])
                . '" ke "' . label_status_booking($baru) . '" tidak diizinkan.';
        } elseif (in_array($baru, ['ditolak', 'dibatalkan'], true) && $alasan === '') {
            $errors[] = 'Alasan wajib diisi untuk menolak/membatalkan booking.';
        } elseif ($baru === 'dikonfirmasi') {
            // Konfirmasi hanya boleh setelah dokumen wajib masuk dan tidak ditolak.
            $kurangDokumen = dokumen_wajib_kurang($pdo, (int) $booking['id']);
            if ($kurangDokumen !== []) {
                $errors[] = 'Booking belum bisa dikonfirmasi, dokumen wajib belum lengkap: '
                    . implode(', ', $kurangDokumen) . '.';
            }
        }

        if ($errors === []) {
            try {
                $pdo->beginTransaction();

                // Kunci baris kuota terkait agar agregat tetap konsisten.
                $lock = $pdo->prepare('SELECT id FROM kuota WHERE jalur_id = ? AND tanggal = ? FOR UPDATE');
                $lock->execute([(int) $booking['jalur_id'], (string) $booking['tanggal']]);

                $upd = $pdo->prepare(
                    'UPDATE booking
                        SET status = :status, alasan_status = :alasan,
                            diproses_oleh = :admin, diproses_pada = NOW()
                      WHERE id = :id'
                );
                $upd->execute([
                    'status' => $baru,
                    'alasan' => $alasan === '' ? null : $alasan,
                    'admin'  => (int) $admin['id'],
                    'id'     => $id,
                ]);

                riwayat_status_catat(
                    $pdo,
                    (int) $id,
                    (string) $booking['status'],
                    $baru,
                    'admin',
                    (int) $admin['id'],
                    $alasan === '' ? null : $alasan
                );

                $pdo->commit();

                flash('sukses', 'Status booking ' . $booking['id'] . ' diubah menjadi "' . label_status_booking($baru) . '".');
                redirect('admin/booking.php?id=' . $id);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('[MUNCAK][ADMIN-BOOKING] ' . $e->getMessage());
                $errors[] = 'Status gagal diubah. Coba lagi.';
            }
        }
    }

    if ($aksi === 'peserta_simpan') {
        $idBooking = (int) input('id', '0');

        $stmt = $pdo->prepare('SELECT id, status FROM booking WHERE id = ? LIMIT 1');
        $stmt->execute([$idBooking]);
        $bookingPeserta = $stmt->fetch();

        if (!$bookingPeserta) {
            $errors[] = 'Booking tidak ditemukan.';
        } elseif (!in_array((string) $bookingPeserta['status'], ['menunggu', 'dikonfirmasi'], true)) {
            $errors[] = 'Data peserta tidak bisa diubah pada status "'
                . label_status_booking((string) $bookingPeserta['status']) . '".';
        } else {
            $masuk  = $_POST['peserta'] ?? [];
            $bersih = [];

            if (!is_array($masuk) || $masuk === []) {
                $errors[] = 'Tidak ada data peserta yang dikirim.';
            } else {
                $nikDipakai = [];

                foreach ($masuk as $pid => $baris) {
                    if (!is_array($baris)) {
                        continue;
                    }

                    $pid    = (int) $pid;
                    $namaP  = trim((string) ($baris['nama'] ?? ''));
                    $nikP   = preg_replace('/\D/', '', (string) ($baris['nik'] ?? '')) ?? '';
                    $jkP    = ($baris['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L';
                    $kdNama = trim((string) ($baris['kontak_darurat_nama'] ?? ''));
                    $kdTelp = trim((string) ($baris['kontak_darurat_telepon'] ?? ''));

                    if (mb_strlen($namaP) < 3 || mb_strlen($namaP) > 100) {
                        $errors[] = 'Nama peserta #' . $pid . ' harus 3–100 karakter.';
                        continue;
                    }

                    if (strlen($nikP) !== 16) {
                        $errors[] = 'NIK peserta #' . $pid . ' harus tepat 16 angka.';
                        continue;
                    }

                    if (isset($nikDipakai[$nikP])) {
                        $errors[] = 'NIK ' . $nikP . ' tercantum lebih dari sekali.';
                        continue;
                    }
                    $nikDipakai[$nikP] = true;

                    if (mb_strlen($kdNama) > 100 || mb_strlen($kdTelp) > 20) {
                        $errors[] = 'Kontak darurat peserta #' . $pid . ' terlalu panjang.';
                        continue;
                    }

                    $bersih[$pid] = [
                        'nama'     => $namaP,
                        'nik'      => $nikP,
                        'jk'       => $jkP,
                        'kd_nama'  => $kdNama === '' ? null : $kdNama,
                        'kd_telp'  => $kdTelp === '' ? null : $kdTelp,
                    ];
                }
            }

            if ($errors === [] && $bersih !== []) {
                try {
                    $pdo->beginTransaction();

                    $upd = $pdo->prepare(
                        'UPDATE peserta
                            SET nama = ?, nik = ?, jenis_kelamin = ?,
                                kontak_darurat_nama = ?, kontak_darurat_telepon = ?
                          WHERE id = ? AND booking_id = ?'
                    );

                    foreach ($bersih as $pid => $data) {
                        $upd->execute([
                            $data['nama'], $data['nik'], $data['jk'],
                            $data['kd_nama'], $data['kd_telp'],
                            $pid, $idBooking,
                        ]);
                    }

                    $pdo->commit();
                    flash('sukses', 'Data peserta diperbarui.');
                    redirect('admin/booking.php?id=' . $idBooking);
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('[MUNCAK][ADMIN-PESERTA] ' . $e->getMessage());
                    $errors[] = 'Data peserta gagal disimpan. Coba lagi.';
                }
            }
        }
    }

    if ($aksi === 'simaksi_simpan') {
        $idBooking = (int) input('id', '0');
        $nomor     = trim((string) input('nomor_simaksi', ''));

        if ($nomor !== '' && !preg_match('/^[A-Za-z0-9\-\/\. ]{3,60}$/', $nomor)) {
            $errors[] = 'Nomor SIMAKSI hanya boleh huruf, angka, - / . dan spasi (3–60 karakter).';
        }

        if ($errors === []) {
            $upd = $pdo->prepare('UPDATE booking SET nomor_simaksi = ? WHERE id = ?');
            $upd->execute([$nomor === '' ? null : $nomor, $idBooking]);

            flash('sukses', $nomor === ''
                ? 'Nomor SIMAKSI dikosongkan.'
                : 'Nomor SIMAKSI dicatat: ' . $nomor . '.');
            redirect('admin/booking.php?id=' . $idBooking);
        }
    }

    if ($aksi === 'kedaluwarsa_massal') {
        $batas = date('Y-m-d H:i:s', time() - (BATAS_TUNGGU_JAM * 3600));

        // Kumpulkan dulu id-nya agar riwayat bisa dicatat untuk baris yang sama.
        $pilih = $pdo->prepare("SELECT id FROM booking WHERE status = 'menunggu' AND created_at < ?");
        $pilih->execute([$batas]);
        $idKedaluwarsa = array_map('intval', $pilih->fetchAll(PDO::FETCH_COLUMN));

        $upd = $pdo->prepare(
            "UPDATE booking
                SET status = 'kedaluwarsa', alasan_status = 'Melewati batas waktu verifikasi'
              WHERE status = 'menunggu' AND created_at < ?"
        );
        $upd->execute([$batas]);

        foreach ($idKedaluwarsa as $idB) {
            riwayat_status_catat(
                $pdo,
                $idB,
                'menunggu',
                'kedaluwarsa',
                'admin',
                (int) $admin['id'],
                'Melewati batas waktu verifikasi'
            );
        }

        flash('sukses', $upd->rowCount() . ' booking ditandai kedaluwarsa.');
        redirect('admin/booking.php');
    }

    // -----------------------------------------------------------------------
    // Aksi massal: konfirmasi / tandai selesai / tolak beberapa booking.
    // Aturan tetap sama dengan aksi per baris:
    //   * hanya transisi yang sah (booking_boleh_transisi()),
    //   * konfirmasi wajib dokumen wajib lengkap & tidak ditolak,
    //   * tolak wajib satu alasan,
    //   * selesai hanya untuk tanggal pendakian yang sudah lewat.
    // -----------------------------------------------------------------------
    if (in_array($aksi, ['massal_konfirmasi', 'massal_tolak', 'massal_selesai'], true)) {
        $ids = $_POST['ids'] ?? [];
        $ids = is_array($ids)
            ? array_values(array_unique(array_filter(array_map('intval', $ids))))
            : [];

        $alasan = trim((string) input('alasan_massal', ''));

        if ($ids === []) {
            $errors[] = 'Centang minimal satu booking yang akan diproses.';
        } elseif (count($ids) > 50) {
            $errors[] = 'Maksimal 50 booking sekali proses.';
        } elseif ($aksi === 'massal_tolak' && $alasan === '') {
            $errors[] = 'Alasan penolakan wajib diisi (berlaku untuk semua booking terpilih).';
        } elseif (mb_strlen($alasan) > 255) {
            $errors[] = 'Alasan maksimal 255 karakter.';
        } else {
            $tujuan = match ($aksi) {
                'massal_konfirmasi' => 'dikonfirmasi',
                'massal_tolak'      => 'ditolak',
                default             => 'selesai',
            };

            try {
                $pdo->beginTransaction();

                $in  = implode(',', array_fill(0, count($ids), '?'));
                $sql = "SELECT id, status, jalur_id, tanggal FROM booking WHERE id IN ($in) FOR UPDATE";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($ids);
                $baris = $stmt->fetchAll();

                $diproses = 0;
                $dilewati = 0;

                $upd  = $pdo->prepare(
                    'UPDATE booking
                        SET status = ?, alasan_status = ?, diproses_oleh = ?, diproses_pada = NOW()
                      WHERE id = ?'
                );
                $lock = $pdo->prepare('SELECT id FROM kuota WHERE jalur_id = ? AND tanggal = ? FOR UPDATE');

                foreach ($baris as $b) {
                    $idB = (int) $b['id'];

                    if (!booking_boleh_transisi((string) $b['status'], $tujuan)) {
                        $dilewati++;
                        continue;
                    }

                    if ($tujuan === 'dikonfirmasi' && dokumen_wajib_kurang($pdo, $idB) !== []) {
                        $dilewati++;
                        continue;
                    }

                    if ($tujuan === 'selesai' && (string) $b['tanggal'] > date('Y-m-d')) {
                        $dilewati++;
                        continue;
                    }

                    // Kunci baris kuota terkait agar agregat tetap konsisten.
                    $lock->execute([(int) $b['jalur_id'], (string) $b['tanggal']]);

                    $alasanSimpan = $aksi === 'massal_tolak' ? $alasan : null;
                    $upd->execute([$tujuan, $alasanSimpan, (int) $admin['id'], $idB]);

                    riwayat_status_catat(
                        $pdo,
                        $idB,
                        (string) $b['status'],
                        $tujuan,
                        'admin',
                        (int) $admin['id'],
                        $alasanSimpan
                    );

                    $diproses++;
                }

                $pdo->commit();

                $pesan = $diproses . ' booking diubah ke "' . label_status_booking($tujuan) . '".'
                    . ($dilewati > 0 ? ' ' . $dilewati . ' dilewati karena status/dokumen/tanggal tidak memenuhi.' : '');

                flash($diproses > 0 ? 'sukses' : 'info', $pesan);
                redirect('admin/booking.php?' . http_build_query(array_filter([
                    'status' => (string) input('kembali_status', ''),
                    'gunung' => (string) input('kembali_gunung', ''),
                    'q'      => (string) input('kembali_q', ''),
                    'hal'    => (string) input('kembali_hal', ''),
                ])));
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('[MUNCAK][BOOKING MASSAL] ' . $e->getMessage());
                $errors[] = 'Aksi massal booking gagal diproses. Coba lagi.';
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Filter daftar
// ---------------------------------------------------------------------------
$fStatus = (string) input('status', '', $_GET);
if (!isset(BOOKING_LABEL[$fStatus])) {
    $fStatus = '';
}
$fGunung = (int) input('gunung', '0', $_GET);
$fCari   = (string) input('q', '', $_GET);
if (mb_strlen($fCari) > 60) {
    $fCari = mb_substr($fCari, 0, 60);
}

$daftarGunung = $pdo->query('SELECT id, nama FROM gunung ORDER BY nama ASC')->fetchAll();

$sqlDasar = "FROM booking b
          JOIN jalur j ON j.id = b.jalur_id
          JOIN gunung g ON g.id = j.gunung_id
         WHERE 1 = 1";
$param = [];

if ($fStatus !== '') {
    $sqlDasar .= ' AND b.status = ?';
    $param[] = $fStatus;
}

if ($fGunung > 0) {
    $sqlDasar .= ' AND g.id = ?';
    $param[] = $fGunung;
}

if ($fCari !== '') {
    $sqlDasar .= ' AND (b.kode_booking LIKE ? OR b.nama_pemesan LIKE ? OR b.email_pemesan LIKE ? OR b.telepon_pemesan LIKE ?)';
    $like = '%' . $fCari . '%';
    array_push($param, $like, $like, $like, $like);
}

// Paginasi sederhana (25 baris per halaman) agar daftar tidak berat.
$perHalaman = 25;
$halaman    = max(1, (int) input('hal', '1', $_GET));

$hitung = $pdo->prepare('SELECT COUNT(*) ' . $sqlDasar);
$hitung->execute($param);
$totalBaris   = (int) $hitung->fetchColumn();
$totalHalaman = max(1, (int) ceil($totalBaris / $perHalaman));

if ($halaman > $totalHalaman) {
    $halaman = $totalHalaman;
}

$sql = "SELECT b.*, j.nama AS jalur_nama, g.nama AS gunung_nama, g.id AS gunung_id,
               (SELECT COUNT(*) FROM dokumen d WHERE d.booking_id = b.id) AS jumlah_dokumen,
               (SELECT COUNT(*) FROM dokumen d WHERE d.booking_id = b.id AND d.status = 'menunggu') AS dokumen_menunggu
        " . $sqlDasar . ' ORDER BY b.created_at DESC LIMIT ' . $perHalaman
        . ' OFFSET ' . (($halaman - 1) * $perHalaman);

$stmt = $pdo->prepare($sql);
$stmt->execute($param);
$daftar = $stmt->fetchAll();

// Statistik ringkas per status (tanpa filter).
$rekap = [];
foreach ($pdo->query('SELECT status, COUNT(*) AS jumlah FROM booking GROUP BY status')->fetchAll() as $r) {
    $rekap[(string) $r['status']] = (int) $r['jumlah'];
}

// ---------------------------------------------------------------------------
// Detail
// ---------------------------------------------------------------------------
$detail = null;
$peserta = [];
$dokumen = [];
$riwayat = [];
$pembayaran = null;

if ($detailId > 0) {
    $stmt = $pdo->prepare(
        'SELECT b.*, j.nama AS jalur_nama, g.nama AS gunung_nama, g.slug AS gunung_slug
           FROM booking b
           JOIN jalur j ON j.id = b.jalur_id
           JOIN gunung g ON g.id = j.gunung_id
          WHERE b.id = ? LIMIT 1'
    );
    $stmt->execute([$detailId]);
    $detail = $stmt->fetch() ?: null;

    if ($detail !== null) {
        $stmt = $pdo->prepare('SELECT * FROM peserta WHERE booking_id = ? ORDER BY urutan ASC');
        $stmt->execute([$detailId]);
        $peserta = $stmt->fetchAll();

        $stmt = $pdo->prepare('SELECT d.*, p.nama AS peserta_nama FROM dokumen d LEFT JOIN peserta p ON p.id = d.peserta_id WHERE d.booking_id = ? ORDER BY d.jenis ASC, d.id ASC');
        $stmt->execute([$detailId]);
        $dokumen = $stmt->fetchAll();

        $riwayat    = riwayat_status_ambil($pdo, $detailId);
        $pembayaran = pembayaran_ambil($pdo, $detailId);
    }
}

$page_title = 'Kelola Booking';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1"><?= $detail !== null ? 'Detail Booking' : 'Kelola Booking' ?></h1>
                <p class="text-muted-muncak mb-0 text-md" >
                    <?php if ($detail !== null): ?>
                        <?= e((string) $detail['kode_booking']) ?>
                    <?php else: ?>
                        <?= e((string) count($daftar)) ?> booking ditampilkan &middot;
                        menunggu: <?= e((string) ($rekap['menunggu'] ?? 0)) ?> &middot;
                        dikonfirmasi: <?= e((string) ($rekap['dikonfirmasi'] ?? 0)) ?>
                    <?php endif; ?>
                </p>
            </div>
            <div class="d-flex gap-2">
                <?php if ($detail !== null): ?>
                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('admin/booking.php')) ?>">
                        <i class="ri-arrow-left-line me-1"></i>Daftar booking
                    </a>
                <?php else: ?>
                    <form method="post" action="<?= e(base_url('admin/booking.php')) ?>" class="m-0"
                          data-konfirmasi="Tandai semua booking 'menunggu' yang lebih tua dari <?= (int) BATAS_TUNGGU_JAM ?> jam sebagai kedaluwarsa?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="kedaluwarsa_massal">
                        <button class="btn btn-outline-secondary btn-sm" type="submit">
                            <i class="ri-time-line me-1"></i>Tandai kedaluwarsa
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($errors !== []): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($detail === null): ?>

            <!-- ============================ DAFTAR ============================ -->
            <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(base_url('admin/booking.php')) ?>">
                <div class="col-sm-4 col-lg-3">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select form-select-sm" id="status" name="status">
                        <option value="">Semua status</option>
                        <?php foreach (BOOKING_LABEL as $nilai => $label): ?>
                            <option value="<?= e($nilai) ?>" <?= $fStatus === $nilai ? 'selected' : '' ?>>
                                <?= e($label) ?> (<?= e((string) ($rekap[$nilai] ?? 0)) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-4 col-lg-3">
                    <label class="form-label" for="gunung">Gunung</label>
                    <select class="form-select form-select-sm" id="gunung" name="gunung">
                        <option value="0">Semua gunung</option>
                        <?php foreach ($daftarGunung as $g): ?>
                            <option value="<?= (int) $g['id'] ?>" <?= $fGunung === (int) $g['id'] ? 'selected' : '' ?>>
                                <?= e((string) $g['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-4 col-lg-4">
                    <label class="form-label" for="q">Cari</label>
                    <input class="form-control form-control-sm" id="q" name="q" type="search"
                           placeholder="kode booking, nama, email, telepon" value="<?= e($fCari) ?>">
                </div>
                <div class="col-lg-2 d-grid">
                    <button class="btn btn-sm btn-muncak" type="submit">Terapkan</button>
                </div>
            </form>

            <?php
            $adaBisaMassal = false;
            foreach ($daftar as $bCek) {
                if (in_array((string) $bCek['status'], ['menunggu', 'dikonfirmasi'], true)) {
                    $adaBisaMassal = true;
                    break;
                }
            }
            ?>

            <?php if ($adaBisaMassal): ?>
                <form id="formMassalBooking" method="post" action="<?= e(base_url('admin/booking.php')) ?>"
                      class="d-flex flex-wrap align-items-center gap-2 mb-3" data-massal>
                    <?= csrf_field() ?>
                    <input type="hidden" name="kembali_status" value="<?= e($fStatus) ?>">
                    <input type="hidden" name="kembali_gunung" value="<?= (int) $fGunung ?>">
                    <input type="hidden" name="kembali_q" value="<?= e($fCari) ?>">
                    <input type="hidden" name="kembali_hal" value="<?= (int) $halaman ?>">

                    <button class="btn btn-sm btn-muncak" type="submit" name="aksi" value="massal_konfirmasi">
                        <i class="ri-check-double-line me-1"></i>Konfirmasi terpilih
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" type="submit" name="aksi" value="massal_selesai">
                        <i class="ri-flag-line me-1"></i>Tandai selesai
                    </button>
                    <button class="btn btn-sm btn-outline-danger" type="submit" name="aksi" value="massal_tolak">
                        <i class="ri-close-circle-line me-1"></i>Tolak terpilih
                    </button>

                    <label class="visually-hidden" for="alasan_massal">Alasan penolakan</label>
                    <input class="form-control form-control-sm" id="alasan_massal" name="alasan_massal"
                           type="text" maxlength="255" placeholder="Alasan bila menolak (wajib)"
                           style="max-width:230px">

                    <span class="text-muted-muncak text-sm" data-massal-jumlah>0 dipilih</span>
                    <span class="text-muted-muncak text-xs ms-2">
                        Konfirmasi hanya bila dokumen wajib lengkap; selesai hanya bila tanggal sudah lewat.
                    </span>
                </form>
            <?php endif; ?>

            <div class="card-muncak p-0">
                <div class="table-responsive">
                    <table class="table table-admin align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:36px"><span class="visually-hidden">Pilih</span></th>
                                <th>Kode</th>
                                <th>Pemesan</th>
                                <th>Gunung / Jalur</th>
                                <th>Tanggal</th>
                                <th class="text-end">Peserta</th>
                                <th>Dokumen</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($daftar === []): ?>
                            <tr>
                                <td colspan="9">
                                    <div class="empty-state">
                                        <i class="ri-calendar-check-line"></i>
                                        <p class="empty-state-judul">Belum ada booking</p>
                                        <p class="empty-state-teks">Tidak ada pemesanan yang cocok dengan saringan ini.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftar as $b): ?>
                                <tr>
                                    <td>
                                        <?php if (in_array((string) $b['status'], ['menunggu', 'dikonfirmasi'], true)): ?>
                                            <input class="form-check-input" type="checkbox" name="ids[]"
                                                   value="<?= (int) $b['id'] ?>" form="formMassalBooking"
                                                   aria-label="Pilih booking <?= e((string) $b['kode_booking']) ?>">
                                        <?php endif; ?>
                                    </td>
                                    <td  style="white-space:nowrap" class="text-sm"><?= e((string) $b['kode_booking']) ?></td>
                                    <td>
                                        <span class="d-block text-sm" ><?= e((string) $b['nama_pemesan']) ?></span>
                                        <span class="text-muted-muncak text-2xs" ><?= e((string) $b['telepon_pemesan']) ?></span>
                                    </td>
                                    <td  class="text-sm">
                                        <?= e((string) $b['gunung_nama']) ?><br>
                                        <span class="text-muted-muncak"><?= e((string) $b['jalur_nama']) ?></span>
                                    </td>
                                    <td  style="white-space:nowrap" class="text-sm"><?= e(tanggal_indo((string) $b['tanggal'])) ?></td>
                                    <td class="text-end"><?= e((string) $b['jumlah_peserta']) ?></td>
                                    <td  class="text-xs">
                                        <?= e((string) $b['jumlah_dokumen']) ?>
                                        <?php if ((int) $b['dokumen_menunggu'] > 0): ?>
                                            <span class="badge text-bg-warning ms-1"><?= e((string) $b['dokumen_menunggu']) ?> baru</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= e(badge_status_booking((string) $b['status'])) ?>">
                                            <?= e(label_status_booking((string) $b['status'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a class="btn btn-sm btn-outline-secondary"
                                           href="<?= e(base_url('admin/booking.php?id=' . (int) $b['id'])) ?>">
                                            <i class="ri-arrow-right-s-line"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="daftar-kaki">
                <p class="text-muted-muncak mb-0 text-2xs">
                    Menampilkan <?= e((string) count($daftar)) ?> dari <?= e((string) $totalBaris) ?> booking
                    (halaman <?= e((string) $halaman) ?> dari <?= e((string) $totalHalaman) ?>).
                </p>

                <?php render_paginasi($halaman, $totalHalaman, static function (int $ke) use ($fStatus, $fGunung, $fCari): string {
                    return url_halaman('admin/booking.php', [
                        'status' => $fStatus,
                        'gunung' => $fGunung,
                        'q'      => $fCari,
                    ], $ke);
                }, 'Halaman daftar booking'); ?>
            </div>

        <?php else: ?>

            <!-- ============================ DETAIL ============================ -->
            <div class="row g-4">

                <div class="col-lg-7">
                    <div class="card-muncak">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <span class="label-kecil">Kode booking</span>
                                <div class="kode-booking kode-booking--kecil"><?= e((string) $detail['kode_booking']) ?></div>
                                <span class="text-muted-muncak text-sm" >
                                    Dibuat <?= e(tanggal_indo((string) $detail['created_at'], true)) ?>
                                </span>
                            </div>
                            <span class="badge <?= e(badge_status_booking((string) $detail['status'])) ?> fs-6">
                                <?= e(label_status_booking((string) $detail['status'])) ?>
                            </span>
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <span class="label-kecil">Gunung &amp; jalur</span>
                                <span class="d-block text-md" >
                                    <?= e((string) $detail['gunung_nama']) ?> &mdash; <?= e((string) $detail['jalur_nama']) ?>
                                </span>
                            </div>
                            <div class="col-sm-3">
                                <span class="label-kecil">Tanggal</span>
                                <span class="d-block text-md" ><?= e(tanggal_indo((string) $detail['tanggal'])) ?></span>
                            </div>
                            <div class="col-sm-3">
                                <span class="label-kecil">Peserta</span>
                                <span class="d-block text-md" ><?= e((string) $detail['jumlah_peserta']) ?> orang</span>
                            </div>
                            <div class="col-sm-6">
                                <span class="label-kecil">Pemesan</span>
                                <span class="d-block text-md" ><?= e((string) $detail['nama_pemesan']) ?></span>
                            </div>
                            <div class="col-sm-6">
                                <span class="label-kecil">Kontak</span>
                                <span class="d-block text-md" >
                                    <?= e((string) $detail['email_pemesan']) ?><br><?= e((string) $detail['telepon_pemesan']) ?>
                                </span>
                            </div>
                            <?php if (!empty($detail['alamat_pemesan'])): ?>
                                <div class="col-12">
                                    <span class="label-kecil">Alamat</span>
                                    <span class="d-block text-md" ><?= e((string) $detail['alamat_pemesan']) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($detail['catatan'])): ?>
                                <div class="col-12">
                                    <span class="label-kecil">Catatan pemesan</span>
                                    <span class="d-block text-md" ><?= nl2br(e((string) $detail['catatan'])) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($detail['alasan_status'])): ?>
                                <div class="col-12">
                                    <span class="label-kecil">Alasan status</span>
                                    <span class="d-block text-md" ><?= e((string) $detail['alasan_status']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php $tautanSimaksi = tautan_resmi((string) ($detail['gunung_slug'] ?? '')); ?>
                    <div class="card-muncak mt-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <h2 class="h6 mb-0">SIMAKSI / izin masuk</h2>
                            <?php if (!empty($detail['nomor_simaksi'])): ?>
                                <span class="badge text-bg-success">Tercatat</span>
                            <?php else: ?>
                                <span class="badge text-bg-light border">Belum ada</span>
                            <?php endif; ?>
                        </div>

                        <p class="text-muted-muncak mb-2 text-sm" >
                            MUNCAK tidak menerbitkan izin masuk. Catat nomor SIMAKSI/e-SIMAKSI
                            yang diterbitkan pengelola kawasan, lalu tunjukkan saat verifikasi.
                            <?php if ($tautanSimaksi !== null): ?>
                                <a class="link-aksen admin-link" href="<?= e($tautanSimaksi['url']) ?>"
                                   target="_blank" rel="noopener">
                                    <?= e($tautanSimaksi['label']) ?> <i class="ri-external-link-line"></i>
                                </a>
                            <?php endif; ?>
                        </p>

                        <form method="post" action="<?= e(base_url('admin/booking.php?id=' . (int) $detail['id'])) ?>"
                              class="d-flex gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="simaksi_simpan">
                            <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
                            <input class="form-control form-control-sm" type="text" name="nomor_simaksi"
                                   maxlength="60" placeholder="Nomor SIMAKSI dari pengelola"
                                   aria-label="Nomor SIMAKSI"
                                   value="<?= e((string) ($detail['nomor_simaksi'] ?? '')) ?>">
                            <button class="btn btn-sm btn-muncak" type="submit" aria-label="Simpan nomor SIMAKSI">
                                <i class="ri-save-line"></i>
                            </button>
                        </form>
                    </div>

                    <?php $bisaUbahPeserta = in_array((string) $detail['status'], ['menunggu', 'dikonfirmasi'], true); ?>
                    <div class="card-muncak p-0 mt-4">
                        <div class="p-3 pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <h2 class="h6 mb-0">Peserta (<?= e((string) count($peserta)) ?>)</h2>
                            <span class="text-muted-muncak text-xs" >
                                Jumlah peserta tidak bisa diubah dari halaman ini.
                            </span>
                        </div>

                        <?php if ($bisaUbahPeserta): ?>
                            <form method="post" action="<?= e(base_url('admin/booking.php?id=' . (int) $detail['id'])) ?>" class="m-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="peserta_simpan">
                                <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">

                                <div class="table-responsive">
                                    <table class="table table-admin align-middle mb-0">
                                        <thead>
                                            <tr><th>#</th><th>Nama</th><th>NIK</th><th>JK</th><th>Kontak darurat</th><th>Telepon darurat</th></tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($peserta as $p): ?>
                                            <tr>
                                                <td><?= e((string) $p['urutan']) ?></td>
                                                <td>
                                                    <input class="form-control form-control-sm" type="text"
                                                           name="peserta[<?= (int) $p['id'] ?>][nama]" maxlength="100" required
                                                           aria-label="Nama peserta <?= e((string) $p['urutan']) ?>"
                                                           value="<?= e((string) $p['nama']) ?>">
                                                </td>
                                                <td>
                                                    <input class="form-control form-control-sm" type="text"
                                                           name="peserta[<?= (int) $p['id'] ?>][nik]" maxlength="16"
                                                           pattern="\d{16}" inputmode="numeric" required
                                                           aria-label="NIK peserta <?= e((string) $p['urutan']) ?>"
                                                           value="<?= e((string) $p['nik']) ?>" style="min-width:9rem">
                                                </td>
                                                <td>
                                                    <select class="form-select form-select-sm"
                                                            name="peserta[<?= (int) $p['id'] ?>][jenis_kelamin]"
                                                            aria-label="Jenis kelamin peserta <?= e((string) $p['urutan']) ?>">
                                                        <option value="L" <?= $p['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>L</option>
                                                        <option value="P" <?= $p['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>P</option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input class="form-control form-control-sm" type="text"
                                                           name="peserta[<?= (int) $p['id'] ?>][kontak_darurat_nama]" maxlength="100"
                                                           aria-label="Nama kontak darurat peserta <?= e((string) $p['urutan']) ?>"
                                                           value="<?= e((string) ($p['kontak_darurat_nama'] ?? '')) ?>">
                                                </td>
                                                <td>
                                                    <input class="form-control form-control-sm" type="text"
                                                           name="peserta[<?= (int) $p['id'] ?>][kontak_darurat_telepon]" maxlength="20"
                                                           aria-label="Telepon darurat peserta <?= e((string) $p['urutan']) ?>"
                                                           value="<?= e((string) ($p['kontak_darurat_telepon'] ?? '')) ?>"
                                                           style="min-width:8rem">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="p-3 pt-0">
                                    <button class="btn btn-muncak btn-sm" type="submit">
                                        <i class="ri-save-line me-1"></i>Simpan data peserta
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-admin align-middle mb-0">
                                    <thead>
                                        <tr><th>#</th><th>Nama</th><th>NIK</th><th>JK</th><th>Kontak darurat</th></tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($peserta as $p): ?>
                                        <tr>
                                            <td><?= e((string) $p['urutan']) ?></td>
                                            <td  class="text-sm"><?= e((string) $p['nama']) ?></td>
                                            <td  class="text-xs"><?= e((string) $p['nik']) ?></td>
                                            <td><?= e((string) $p['jenis_kelamin']) ?></td>
                                            <td  class="text-xs">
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
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card-muncak">
                        <h2 class="h6 mb-3">Ubah status</h2>

                        <?php $berikut = booking_status_berikut((string) $detail['status']); ?>

                        <?php if ($berikut === []): ?>
                            <p class="text-muted-muncak mb-0 text-sm" >
                                Status ini final dan tidak dapat diubah lagi.
                            </p>
                        <?php else: ?>
                            <form method="post" action="<?= e(base_url('admin/booking.php?id=' . (int) $detail['id'])) ?>"
                                  data-konfirmasi="Ubah status booking ini?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="status">
                                <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">

                                <div class="mb-3">
                                    <label class="form-label" for="status_baru">Status baru</label>
                                    <select class="form-select form-select-sm" id="status_baru" name="status_baru">
                                        <?php foreach ($berikut as $nilai => $label): ?>
                                            <option value="<?= e($nilai) ?>"><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="alasan_status">Alasan <span class="text-muted-muncak">(wajib bila menolak/membatalkan)</span></label>
                                    <input class="form-control form-control-sm" id="alasan_status" name="alasan_status"
                                           type="text" maxlength="255">
                                </div>

                                <button class="btn btn-muncak w-100 btn-sm" type="submit">
                                    <i class="ri-check-line me-1"></i>Simpan status
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div class="card-muncak mt-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h2 class="h6 mb-0">Dokumen</h2>
                            <a class="link-aksen" style="color:#b4661d" href="<?= e(base_url('admin/dokumen.php')) ?>">
                                Kelola <i class="ri-arrow-right-line"></i>
                            </a>
                        </div>

                        <?php if ($dokumen === []): ?>
                            <p class="text-muted-muncak mb-0 text-sm" >Belum ada dokumen diunggah.</p>
                        <?php else: ?>
                            <ul class="dokumen-admin-list">
                                <?php foreach ($dokumen as $d): ?>
                                    <li>
                                        <div>
                                            <span class="d-block text-sm"  style="font-weight:600">
                                                <?= e(DOKUMEN_JENIS[$d['jenis']] ?? $d['jenis']) ?>
                                            </span>
                                            <span class="text-muted-muncak text-2xs" >
                                                <?= e((string) $d['nama_asli']) ?> &middot;
                                                <?= e(number_format((int) $d['ukuran'] / 1024, 0, ',', '.')) ?> KB
                                                <?php if (!empty($d['peserta_nama'])): ?>
                                                    &middot; <i class="ri-user-line"></i> <?= e((string) $d['peserta_nama']) ?>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="d-flex align-items-center gap-1">
                                            <span class="badge <?= $d['status'] === 'disetujui' ? 'text-bg-success' : ($d['status'] === 'ditolak' ? 'text-bg-danger' : 'text-bg-warning') ?>">
                                                <?= e((string) $d['status']) ?>
                                            </span>
                                            <a class="btn btn-sm btn-outline-secondary"
                                               href="<?= e(base_url('admin/dokumen-unduh.php?id=' . (int) $d['id'])) ?>"
                                               title="Unduh berkas" aria-label="Unduh berkas dokumen">
                                                <i class="ri-download-2-line"></i>
                                            </a>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <div class="card-muncak mt-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h2 class="h6 mb-0">Pembayaran</h2>
                            <a class="link-aksen admin-link" href="<?= e(base_url('admin/pembayaran.php')) ?>">
                                Periksa <i class="ri-arrow-right-line"></i>
                            </a>
                        </div>

                        <?php if ($pembayaran === null): ?>
                            <p class="text-muted-muncak mb-0 text-sm" >
                                Belum ada bukti bayar. Tagihan:
                                <strong><?= e(rupiah(nominal_pembayaran((int) $detail['jumlah_peserta']))) ?></strong>.
                            </p>
                        <?php else: ?>
                            <ul class="list-unstyled mb-0 text-sm" >
                                <li class="mb-2">
                                    <span class="badge <?= e(badge_status_pembayaran((string) $pembayaran['status'])) ?>">
                                        <?= e(label_status_pembayaran((string) $pembayaran['status'])) ?>
                                    </span>
                                </li>
                                <li><span class="text-muted-muncak">Metode:</span>
                                    <?= e(PEMBAYARAN_METODE[$pembayaran['metode']] ?? (string) $pembayaran['metode']) ?></li>
                                <li><span class="text-muted-muncak">Nominal:</span>
                                    <?= e(rupiah((int) $pembayaran['nominal'] > 0 ? (int) $pembayaran['nominal'] : nominal_pembayaran((int) $detail['jumlah_peserta']))) ?></li>
                                <?php if (!empty($pembayaran['nama_pengirim'])): ?>
                                    <li><span class="text-muted-muncak">Pengirim:</span>
                                        <?= e((string) $pembayaran['nama_pengirim']) ?></li>
                                <?php endif; ?>
                                <?php if (!empty($pembayaran['catatan_admin'])): ?>
                                    <li><span class="text-muted-muncak">Catatan:</span>
                                        <?= e((string) $pembayaran['catatan_admin']) ?></li>
                                <?php endif; ?>
                            </ul>

                            <?php if (!empty($pembayaran['bukti_file'])): ?>
                                <a class="btn btn-sm btn-outline-secondary mt-2"
                                   href="<?= e(base_url('admin/pembayaran-unduh.php?id=' . (int) $pembayaran['id'])) ?>">
                                    <i class="ri-download-2-line me-1"></i>Unduh bukti bayar
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php $waPemesan = wa_tautan((string) $detail['telepon_pemesan'], wa_pesan_booking($detail)); ?>
                        <?php if ($waPemesan !== null): ?>
                            <a class="btn btn-sm btn-outline-secondary mt-2" href="<?= e($waPemesan) ?>"
                               target="_blank" rel="noopener">
                                <i class="ri-whatsapp-line me-1"></i>Kabari pemesan
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="card-muncak mt-4">
                        <h2 class="h6 mb-3">Riwayat status</h2>

                        <?php if ($riwayat === []): ?>
                            <p class="text-muted-muncak mb-0 text-sm" >
                                Belum ada riwayat tercatat untuk booking ini.
                            </p>
                        <?php else: ?>
                            <ol class="riwayat-status mb-0">
                                <?php foreach ($riwayat as $r): ?>
                                    <li>
                                        <span class="badge <?= e(badge_status_booking((string) $r['status_ke'])) ?>">
                                            <?= e(label_status_booking((string) $r['status_ke'])) ?>
                                        </span>
                                        <span class="d-block text-muted-muncak text-2xs" >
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
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
