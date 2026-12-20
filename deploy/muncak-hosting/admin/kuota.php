<?php
/**
 * MUNCAK — Admin: kelola kuota harian per jalur.
 *
 * Aturan (lihat docs/desain-database-muncak.md §4.4 & §6):
 *  - Kuota unik per (jalur, tanggal).
 *  - Kuota terpakai dihitung dari agregat booking aktif, tidak disimpan.
 *  - kuota_maks tidak boleh diturunkan di bawah jumlah terpakai.
 */

require_once __DIR__ . '/../includes/functions.php';

require_role('superadmin');

$pdo    = db();
$errors = [];

$filterGunung = isset($_GET['gunung']) ? (int) $_GET['gunung'] : 0;
$editId       = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

$daftarGunung = $pdo->query('SELECT id, nama FROM gunung ORDER BY nama ASC')->fetchAll();
$daftarJalur  = $pdo->query(
    'SELECT j.id, j.nama, j.gunung_id, g.nama AS gunung_nama
       FROM jalur j
       JOIN gunung g ON g.id = j.gunung_id
      ORDER BY g.nama ASC, j.nama ASC'
)->fetchAll();

// ---------------------------------------------------------------------------
// Aksi POST
// ---------------------------------------------------------------------------
if (is_post()) {
    csrf_require();
    $aksi = (string) input('aksi', '');

    if ($aksi === 'status') {
        $id   = (int) input('id', '0');
        $baru = input('status', '') === 'buka' ? 'buka' : 'tutup';

        $stmt = $pdo->prepare('UPDATE kuota SET status = ? WHERE id = ?');
        $stmt->execute([$baru, $id]);

        flash('sukses', 'Status kuota diperbarui menjadi "' . $baru . '".');
        redirect('admin/kuota.php' . ($filterGunung > 0 ? '?gunung=' . $filterGunung : ''));
    }

    if ($aksi === 'simpan') {
        $id        = (int) input('id', '0');
        $jalurId   = (int) input('jalur_id', '0');
        $tanggal   = (string) input('tanggal', '');
        $maksRaw   = (string) input('kuota_maks', '');
        $status    = input('status', 'buka') === 'tutup' ? 'tutup' : 'buka';
        $catatan   = (string) input('catatan', '');

        // Jalur harus ada.
        $cek = $pdo->prepare('SELECT id FROM jalur WHERE id = ? LIMIT 1');
        $cek->execute([$jalurId]);
        if (!$cek->fetchColumn()) {
            $errors[] = 'Pilih jalur yang valid.';
        }

        // Tanggal harus valid dan tidak di masa lalu.
        $dt = DateTime::createFromFormat('Y-m-d', $tanggal);
        if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
            $errors[] = 'Tanggal tidak valid.';
        } elseif ($tanggal < date('Y-m-d')) {
            $errors[] = 'Tanggal kuota tidak boleh di masa lalu.';
        }

        if (!ctype_digit($maksRaw) || (int) $maksRaw < 1 || (int) $maksRaw > 5000) {
            $errors[] = 'Kuota maksimal harus angka 1–5000.';
        }

        if (mb_strlen($catatan) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        $maks = (int) $maksRaw;

        if ($errors === []) {
            try {
                $pdo->beginTransaction();

                if ($id > 0) {
                    // Kunci baris kuota sebelum menghitung & mengubah.
                    $lock = $pdo->prepare('SELECT jalur_id, tanggal FROM kuota WHERE id = ? FOR UPDATE');
                    $lock->execute([$id]);
                    $lama = $lock->fetch();

                    if (!$lama) {
                        $pdo->rollBack();
                        $errors[] = 'Data kuota tidak ditemukan.';
                    } else {
                        $terpakai = kuota_terpakai($pdo, (int) $lama['jalur_id'], (string) $lama['tanggal']);

                        if ($maks < $terpakai) {
                            $pdo->rollBack();
                            $errors[] = 'Kuota maksimal (' . $maks . ') lebih kecil dari jumlah peserta terdaftar (' . $terpakai . ').';
                        } else {
                            $upd = $pdo->prepare(
                                'UPDATE kuota SET jalur_id=:jalur_id, tanggal=:tanggal, kuota_maks=:maks,
                                        status=:status, catatan=:catatan
                                  WHERE id=:id'
                            );
                            $upd->execute([
                                'jalur_id' => $jalurId,
                                'tanggal'  => $tanggal,
                                'maks'     => $maks,
                                'status'   => $status,
                                'catatan'  => $catatan === '' ? null : $catatan,
                                'id'       => $id,
                            ]);
                            $pdo->commit();
                            flash('sukses', 'Kuota diperbarui.');
                            redirect('admin/kuota.php?gunung=' . (int) input('gunung_kembali', '0'));
                        }
                    }
                } else {
                    $ins = $pdo->prepare(
                        'INSERT INTO kuota (jalur_id, tanggal, kuota_maks, status, catatan)
                         VALUES (:jalur_id, :tanggal, :maks, :status, :catatan)'
                    );
                    $ins->execute([
                        'jalur_id' => $jalurId,
                        'tanggal'  => $tanggal,
                        'maks'     => $maks,
                        'status'   => $status,
                        'catatan'  => $catatan === '' ? null : $catatan,
                    ]);
                    $pdo->commit();
                    flash('sukses', 'Kuota baru ditambahkan.');
                    redirect('admin/kuota.php?gunung=' . (int) input('gunung_kembali', '0'));
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($e->getCode() === '23000') {
                    $errors[] = 'Kuota untuk jalur dan tanggal itu sudah ada. Ubah dari daftar.';
                } else {
                    error_log('[MUNCAK][KUOTA] ' . $e->getMessage());
                    $errors[] = 'Kuota gagal disimpan. Coba lagi.';
                }
            }
        }
    }

    // -----------------------------------------------------------------------
    // Isi kuota untuk rentang tanggal sekaligus (maks 62 hari).
    // Tanpa centang "timpa": tanggal yang sudah punya kuota dilewati.
    // Dengan centang "timpa": baris lama diperbarui, tetapi tidak pernah
    // diturunkan di bawah jumlah peserta yang sudah terdaftar.
    // -----------------------------------------------------------------------
    if ($aksi === 'rentang') {
        $jalurId = (int) input('jalur_id', '0');
        $dari    = (string) input('dari', '');
        $sampai  = (string) input('sampai', '');
        $maksRaw = (string) input('kuota_maks_rentang', '');
        $status  = input('status', 'buka') === 'tutup' ? 'tutup' : 'buka';
        $catatan = (string) input('catatan', '');
        $timpa   = input('timpa', '') !== '';

        $cek = $pdo->prepare('SELECT id FROM jalur WHERE id = ? LIMIT 1');
        $cek->execute([$jalurId]);
        if (!$cek->fetchColumn()) {
            $errors[] = 'Pilih jalur yang valid untuk rentang kuota.';
        }

        $dtDari   = DateTimeImmutable::createFromFormat('Y-m-d', $dari);
        $dtSampai = DateTimeImmutable::createFromFormat('Y-m-d', $sampai);

        if (!$dtDari || $dtDari->format('Y-m-d') !== $dari) {
            $errors[] = 'Tanggal mulai tidak valid.';
        } elseif (!$dtSampai || $dtSampai->format('Y-m-d') !== $sampai) {
            $errors[] = 'Tanggal akhir tidak valid.';
        } elseif ($dtSampai < $dtDari) {
            $errors[] = 'Tanggal akhir tidak boleh sebelum tanggal mulai.';
        } elseif ($dtDari->format('Y-m-d') < date('Y-m-d')) {
            $errors[] = 'Rentang kuota tidak boleh dimulai di masa lalu.';
        } elseif ($dtDari->diff($dtSampai)->days > 61) {
            $errors[] = 'Rentang maksimal 62 hari sekali isi.';
        }

        if (!ctype_digit($maksRaw) || (int) $maksRaw < 1 || (int) $maksRaw > 5000) {
            $errors[] = 'Kuota maksimal harus angka 1–5000.';
        }

        if (mb_strlen($catatan) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        $maks = (int) $maksRaw;

        if ($errors === []) {
            try {
                $pdo->beginTransaction();

                // Tanggal yang sudah ada beserta pemakaian kuotanya.
                $sudah = [];
                if ($timpa) {
                    $stmtCek = $pdo->prepare(
                        'SELECT k.tanggal,
                                (SELECT COALESCE(SUM(b.jumlah_peserta), 0)
                                   FROM booking b
                                  WHERE b.jalur_id = k.jalur_id
                                    AND b.tanggal = k.tanggal
                                    AND ' . sql_menahan_kuota('b') . ') AS terpakai
                           FROM kuota k
                          WHERE k.jalur_id = ? AND k.tanggal BETWEEN ? AND ?
                            FOR UPDATE'
                    );
                    $stmtCek->execute([$jalurId, $dari, $sampai]);

                    foreach ($stmtCek->fetchAll() as $r) {
                        if ((int) $r['terpakai'] > $maks) {
                            $errors[] = 'Kuota ' . $maks . ' lebih kecil dari peserta terdaftar ('
                                . (int) $r['terpakai'] . ') pada ' . tanggal_indo((string) $r['tanggal']) . '.';
                        }
                        $sudah[(string) $r['tanggal']] = true;
                    }
                }

                if ($errors !== []) {
                    $pdo->rollBack();
                } else {
                    $ins = $pdo->prepare(
                        'INSERT INTO kuota (jalur_id, tanggal, kuota_maks, status, catatan)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $upd = $pdo->prepare(
                        'UPDATE kuota SET kuota_maks = ?, status = ?, catatan = ?
                          WHERE jalur_id = ? AND tanggal = ?'
                    );

                    $baru = 0;
                    $diperbarui = 0;
                    $dilewati = 0;

                    for ($tgl = $dtDari; $tgl <= $dtSampai; $tgl = $tgl->modify('+1 day')) {
                        $t = $tgl->format('Y-m-d');
                        $cat = $catatan === '' ? null : $catatan;

                        if (isset($sudah[$t])) {
                            $upd->execute([$maks, $status, $cat, $jalurId, $t]);
                            $diperbarui++;
                        } elseif ($timpa) {
                            $ins->execute([$jalurId, $t, $maks, $status, $cat]);
                            $baru++;
                        } else {
                            // Tanpa timpa: tanggal yang sudah ada tidak disentuh.
                            $ada = $pdo->prepare('SELECT id FROM kuota WHERE jalur_id = ? AND tanggal = ? LIMIT 1');
                            $ada->execute([$jalurId, $t]);

                            if ($ada->fetchColumn()) {
                                $dilewati++;
                            } else {
                                $ins->execute([$jalurId, $t, $maks, $status, $cat]);
                                $baru++;
                            }
                        }
                    }

                    $pdo->commit();

                    flash('sukses', 'Kuota rentang disimpan: ' . $baru . ' tanggal baru'
                        . ($diperbarui > 0 ? ', ' . $diperbarui . ' diperbarui' : '')
                        . ($dilewati > 0 ? ', ' . $dilewati . ' dilewati (sudah ada)' : '') . '.');
                    redirect('admin/kuota.php' . ($filterGunung > 0 ? '?gunung=' . $filterGunung : ''));
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('[MUNCAK][KUOTA RENTANG] ' . $e->getMessage());
                $errors[] = 'Kuota rentang gagal disimpan. Coba lagi.';
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Data tampilan
// ---------------------------------------------------------------------------
$edit = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM kuota WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}

$form = [
    'id'         => $edit['id'] ?? 0,
    'jalur_id'   => $edit['jalur_id'] ?? ($daftarJalur[0]['id'] ?? 0),
    'tanggal'    => $edit['tanggal'] ?? date('Y-m-d', strtotime('+1 day')),
    'kuota_maks' => $edit['kuota_maks'] ?? '',
    'status'     => $edit['status'] ?? 'buka',
    'catatan'    => $edit['catatan'] ?? '',
];

if (is_post() && $errors !== [] && input('aksi') === 'simpan') {
    $form = array_merge($form, [
        'id'         => (int) input('id', '0'),
        'jalur_id'   => (int) input('jalur_id', '0'),
        'tanggal'    => (string) input('tanggal', ''),
        'kuota_maks' => (string) input('kuota_maks', ''),
        'status'     => input('status', 'buka') === 'tutup' ? 'tutup' : 'buka',
        'catatan'    => (string) input('catatan', ''),
    ]);
}

$sqlDasar = ' FROM kuota k
                JOIN jalur j ON j.id = k.jalur_id
                JOIN gunung g ON g.id = j.gunung_id
              WHERE 1 = 1';
$param = [];
if ($filterGunung > 0) {
    $sqlDasar .= ' AND g.id = ?';
    $param[] = $filterGunung;
}

$filterStatus = (string) input('status', '', $_GET);
if (!in_array($filterStatus, ['buka', 'tutup', ''], true)) {
    $filterStatus = '';
}
if ($filterStatus !== '') {
    $sqlDasar .= ' AND k.status = ?';
    $param[] = $filterStatus;
}

$perHalaman   = 25;
$halaman      = max(1, (int) input('hal', '1', $_GET));
$hitung       = $pdo->prepare('SELECT COUNT(*) ' . $sqlDasar);
$hitung->execute($param);
$totalBaris   = (int) $hitung->fetchColumn();
$totalHalaman = max(1, (int) ceil($totalBaris / $perHalaman));
$halaman      = min($halaman, $totalHalaman);

$sqlDaftar = 'SELECT k.*, j.nama AS jalur_nama, g.nama AS gunung_nama, g.id AS gunung_id,
                     COALESCE((
                         SELECT SUM(b.jumlah_peserta)
                           FROM booking b
                          WHERE b.jalur_id = k.jalur_id
                            AND b.tanggal = k.tanggal
                            AND ' . sql_menahan_kuota('b') . '
                     ), 0) AS terpakai'
    . $sqlDasar
    . ' ORDER BY k.tanggal ASC, g.nama ASC, j.nama ASC LIMIT ' . $perHalaman
    . ' OFFSET ' . (($halaman - 1) * $perHalaman);

$stmt = $pdo->prepare($sqlDaftar);
$stmt->execute($param);
$daftar = $stmt->fetchAll();

$page_title = 'Kelola Kuota';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Kelola Kuota</h1>
                <p class="text-muted-muncak mb-0 text-md">
                    Kuota ditetapkan per jalur per tanggal. Sisa dihitung otomatis
                    dari booking aktif.
                </p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('admin/dashboard.php')) ?>">
                <i class="ri-arrow-left-line me-1"></i>Dashboard
            </a>
        </div>

        <?php if ($errors !== []): ?>
            <div class="alert alert-danger">
                <strong class="d-block mb-1">Data belum tersimpan:</strong>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row g-4">

            <!-- FORM -->
            <div class="col-xl-5">
                <div class="card-muncak">
                    <h2 class="h5 mb-3"><?= $form['id'] > 0 ? 'Ubah kuota' : 'Tambah kuota' ?></h2>

                    <?php if ($daftarJalur === []): ?>
                        <div class="alert alert-warning mb-0">
                            Belum ada jalur. Tambahkan jalur lebih dulu di menu Jalur.
                        </div>
                    <?php else: ?>
                        <form method="post" action="<?= e(base_url('admin/kuota.php')) ?>" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="simpan">
                            <input type="hidden" name="id" value="<?= e((string) $form['id']) ?>">
                            <input type="hidden" name="gunung_kembali" value="<?= (int) $filterGunung ?>">

                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="jalur_id">Jalur</label>
                                    <select class="form-select" id="jalur_id" name="jalur_id" required>
                                        <?php foreach ($daftarJalur as $j): ?>
                                            <option value="<?= (int) $j['id'] ?>" <?= (int) $form['jalur_id'] === (int) $j['id'] ? 'selected' : '' ?>>
                                                <?= e((string) $j['gunung_nama']) ?> &mdash; <?= e((string) $j['nama']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label" for="tanggal">Tanggal</label>
                                    <input class="form-control" id="tanggal" name="tanggal" type="date"
                                           min="<?= e(date('Y-m-d')) ?>" required
                                           value="<?= e((string) $form['tanggal']) ?>">
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label" for="kuota_maks">Kuota maksimal</label>
                                    <input class="form-control" id="kuota_maks" name="kuota_maks" type="number"
                                           min="1" max="5000" required value="<?= e((string) $form['kuota_maks']) ?>">
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label" for="status">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="buka" <?= $form['status'] === 'buka' ? 'selected' : '' ?>>Buka</option>
                                        <option value="tutup" <?= $form['status'] === 'tutup' ? 'selected' : '' ?>>Tutup</option>
                                    </select>
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label" for="catatan">Catatan</label>
                                    <input class="form-control" id="catatan" name="catatan" type="text" maxlength="255"
                                           placeholder="mis. libur nasional" value="<?= e((string) $form['catatan']) ?>">
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-4">
                                <button class="btn btn-muncak" type="submit">
                                    <i class="ri-check-line me-1"></i>Simpan
                                </button>
                                <?php if ($form['id'] > 0): ?>
                                    <a class="btn btn-outline-secondary" href="<?= e(base_url('admin/kuota.php')) ?>">Batal</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if ($daftarJalur !== []): ?>
                    <div class="card-muncak mt-4">
                        <h2 class="h5 mb-1">Isi kuota rentang tanggal</h2>
                        <p class="text-muted-muncak text-sm mb-3">
                            Tetapkan kuota untuk banyak tanggal sekaligus (maks 62 hari).
                            Tanggal yang sudah punya kuota dilewati, kecuali kamu mencentang "timpa".
                        </p>

                        <form method="post" action="<?= e(base_url('admin/kuota.php')) ?>" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="rentang">

                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="rentang_jalur">Jalur</label>
                                    <select class="form-select" id="rentang_jalur" name="jalur_id" required>
                                        <?php foreach ($daftarJalur as $j): ?>
                                            <option value="<?= (int) $j['id'] ?>">
                                                <?= e((string) $j['gunung_nama']) ?> &mdash; <?= e((string) $j['nama']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label" for="rentang_dari">Dari tanggal</label>
                                    <input class="form-control" id="rentang_dari" name="dari" type="date"
                                           min="<?= e(date('Y-m-d')) ?>" required>
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label" for="rentang_sampai">Sampai tanggal</label>
                                    <input class="form-control" id="rentang_sampai" name="sampai" type="date"
                                           min="<?= e(date('Y-m-d')) ?>" required>
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label" for="kuota_maks_rentang">Kuota maksimal</label>
                                    <input class="form-control" id="kuota_maks_rentang" name="kuota_maks_rentang"
                                           type="number" min="1" max="5000" required>
                                </div>

                                <div class="col-sm-6">
                                    <label class="form-label" for="rentang_status">Status</label>
                                    <select class="form-select" id="rentang_status" name="status">
                                        <option value="buka">Buka</option>
                                        <option value="tutup">Tutup</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label class="form-label" for="rentang_catatan">Catatan <span class="text-muted-muncak">(opsional)</span></label>
                                    <input class="form-control" id="rentang_catatan" name="catatan" type="text" maxlength="255"
                                           placeholder="berlaku untuk semua tanggal di rentang">
                                </div>

                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="timpa" name="timpa" value="1">
                                        <label class="form-check-label text-sm" for="timpa">
                                            Timpa kuota yang sudah ada (tidak bisa menurunkan di bawah peserta terdaftar)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <button class="btn btn-outline-secondary w-100 mt-4" type="submit">
                                <i class="ri-calendar-2-line me-1"></i>Isi kuota rentang
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <!-- DAFTAR -->
            <div class="col-xl-7">
                <form class="filter-bar" method="get" action="<?= e(base_url('admin/kuota.php')) ?>">
                    <label class="visually-hidden" for="gunung">Saring gunung</label>
                    <select class="form-select form-select-sm" id="gunung" name="gunung">
                        <option value="0">Semua gunung</option>
                        <?php foreach ($daftarGunung as $g): ?>
                            <option value="<?= (int) $g['id'] ?>" <?= $filterGunung === (int) $g['id'] ? 'selected' : '' ?>>
                                <?= e((string) $g['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label class="visually-hidden" for="status">Saring status</label>
                    <select class="form-select form-select-sm" id="status" name="status">
                        <option value="">Semua status</option>
                        <option value="buka" <?= $filterStatus === 'buka' ? 'selected' : '' ?>>Buka</option>
                        <option value="tutup" <?= $filterStatus === 'tutup' ? 'selected' : '' ?>>Tutup</option>
                    </select>

                    <button class="btn btn-sm btn-muncak" type="submit">Saring</button>
                    <?php if ($filterGunung > 0 || $filterStatus !== ''): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('admin/kuota.php')) ?>">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="card-muncak p-0">
                    <div class="table-responsive">
                        <table class="table table-admin align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jalur</th>
                                    <th class="text-end">Kuota</th>
                                    <th class="text-end">Terpakai</th>
                                    <th class="text-end">Sisa</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($daftar === []): ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <i class="ri-calendar-event-line"></i>
                                            <p class="empty-state-judul">Belum ada kuota</p>
                                            <p class="empty-state-teks">Tetapkan kuota lewat form di samping atau ubah saringan gunung.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar as $k): ?>
                                    <?php
                                    $terpakai = (int) $k['terpakai'];
                                    $sisa     = (int) $k['kuota_maks'] - $terpakai;
                                    ?>
                                    <tr>
                                        <td style="white-space:nowrap"><?= e(tanggal_indo((string) $k['tanggal'])) ?></td>
                                        <td>
                                            <span class="d-block fw-semibold text-sm"><?= e((string) $k['jalur_nama']) ?></span>
                                            <span class="text-muted-muncak text-2xs"><?= e((string) $k['gunung_nama']) ?></span>
                                        </td>
                                        <td class="text-end"><?= e((string) $k['kuota_maks']) ?></td>
                                        <td class="text-end"><?= e((string) $terpakai) ?></td>
                                        <td class="text-end <?= $sisa <= 0 ? 'text-danger fw-semibold' : '' ?>">
                                            <?= e((string) $sisa) ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= $k['status'] === 'buka' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                                <?= e((string) $k['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="table-aksi">
                                                <a class="btn btn-sm btn-outline-secondary"
                                                   href="<?= e(base_url('admin/kuota.php?edit=' . (int) $k['id'])) ?>"
                                                   title="Ubah kuota" aria-label="Ubah kuota <?= e((string) $k['jalur_nama']) ?> tanggal <?= e(tanggal_indo((string) $k['tanggal'])) ?>">
                                                    <i class="ri-pencil-line"></i>
                                                </a>
                                                <form method="post" action="<?= e(base_url('admin/kuota.php')) ?>" class="m-0">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="aksi" value="status">
                                                    <input type="hidden" name="id" value="<?= e((string) $k['id']) ?>">
                                                    <input type="hidden" name="status" value="<?= $k['status'] === 'buka' ? 'tutup' : 'buka' ?>">
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit"
                                                            title="<?= $k['status'] === 'buka' ? 'Tutup tanggal' : 'Buka tanggal' ?>"
                                                            aria-label="<?= $k['status'] === 'buka' ? 'Tutup tanggal' : 'Buka tanggal' ?>">
                                                        <i class="<?= $k['status'] === 'buka' ? 'ri-lock-line' : 'ri-lock-unlock-line' ?>"></i>
                                                    </button>
                                                </form>
                                            </div>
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
                        Menampilkan <?= e((string) count($daftar)) ?> dari <?= e((string) $totalBaris) ?> jadwal kuota.
                    </p>
                    <?php render_paginasi($halaman, $totalHalaman, static function (int $ke) use ($filterGunung, $filterStatus): string {
                        return url_halaman('admin/kuota.php', ['gunung' => $filterGunung, 'status' => $filterStatus], $ke);
                    }, 'Halaman daftar kuota'); ?>
                </div>
            </div>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
