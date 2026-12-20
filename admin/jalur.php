<?php
/**
 * MUNCAK — Admin: kelola jalur pendakian per gunung.
 */

require_once __DIR__ . '/../includes/functions.php';

require_role('superadmin');

$pdo    = db();
$errors = [];

$filterGunung = isset($_GET['gunung']) ? (int) $_GET['gunung'] : 0;
$editId       = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

$kesulitanLabel = [
    ''       => 'Belum ditentukan',
    'mudah'  => 'Mudah',
    'sedang' => 'Sedang',
    'sulit'  => 'Sulit',
];

// ---------------------------------------------------------------------------
// Aksi POST
// ---------------------------------------------------------------------------
if (is_post()) {
    csrf_require();
    $aksi = (string) input('aksi', '');

    if ($aksi === 'status') {
        $id    = (int) input('id', '0');
        $baru  = input('status', '') === 'buka' ? 'buka' : 'tutup';

        $stmt = $pdo->prepare('UPDATE jalur SET status = ? WHERE id = ?');
        $stmt->execute([$baru, $id]);

        flash('sukses', 'Status jalur diperbarui menjadi "' . $baru . '".');
        redirect('admin/jalur.php' . ($filterGunung > 0 ? '?gunung=' . $filterGunung : ''));
    }

    if ($aksi === 'simpan') {
        $id        = (int) input('id', '0');
        $gunungId  = (int) input('gunung_id', '0');
        $nama      = (string) input('nama', '');
        $titikAwal = (string) input('titik_awal', '');
        $jarakRaw  = (string) input('jarak_km', '');
        $jamRaw    = (string) input('estimasi_jam', '');
        $kesulitan = (string) input('kesulitan', '');
        $deskripsi = (string) input('deskripsi', '');
        $status    = input('status', 'buka') === 'tutup' ? 'tutup' : 'buka';

        // Gunung harus ada.
        $cekGunung = $pdo->prepare('SELECT id FROM gunung WHERE id = ? LIMIT 1');
        $cekGunung->execute([$gunungId]);
        if (!$cekGunung->fetchColumn()) {
            $errors[] = 'Pilih gunung yang valid.';
        }

        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
            $errors[] = 'Nama jalur 3–100 karakter.';
        }

        if (mb_strlen($titikAwal) > 150) {
            $errors[] = 'Titik awal maksimal 150 karakter.';
        }

        $jarak = null;
        if ($jarakRaw !== '') {
            if (!is_numeric($jarakRaw) || (float) $jarakRaw <= 0 || (float) $jarakRaw > 100) {
                $errors[] = 'Jarak harus angka 0,1–100 km.';
            } else {
                $jarak = round((float) $jarakRaw, 2);
            }
        }

        $jam = null;
        if ($jamRaw !== '') {
            if (!is_numeric($jamRaw) || (float) $jamRaw <= 0 || (float) $jamRaw > 72) {
                $errors[] = 'Estimasi jam harus angka 0,1–72 jam.';
            } else {
                $jam = round((float) $jamRaw, 1);
            }
        }

        if ($kesulitan !== '' && !in_array($kesulitan, ['mudah', 'sedang', 'sulit'], true)) {
            $errors[] = 'Tingkat kesulitan tidak dikenal.';
        }

        if (mb_strlen($deskripsi) > 5000) {
            $errors[] = 'Deskripsi maksimal 5000 karakter.';
        }

        if ($errors === []) {
            $data = [
                'gunung_id'    => $gunungId,
                'nama'         => $nama,
                'titik_awal'   => $titikAwal === '' ? null : $titikAwal,
                'jarak_km'     => $jarak,
                'estimasi_jam' => $jam,
                'kesulitan'    => $kesulitan === '' ? null : $kesulitan,
                'deskripsi'    => $deskripsi === '' ? null : $deskripsi,
                'status'       => $status,
            ];

            try {
                if ($id > 0) {
                    $data['id'] = $id;
                    $stmt = $pdo->prepare(
                        'UPDATE jalur SET gunung_id=:gunung_id, nama=:nama, titik_awal=:titik_awal,
                                jarak_km=:jarak_km, estimasi_jam=:estimasi_jam, kesulitan=:kesulitan,
                                deskripsi=:deskripsi, status=:status
                          WHERE id=:id'
                    );
                    $stmt->execute($data);
                    flash('sukses', 'Data jalur diperbarui.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO jalur (gunung_id, nama, titik_awal, jarak_km, estimasi_jam, kesulitan, deskripsi, status)
                         VALUES (:gunung_id, :nama, :titik_awal, :jarak_km, :estimasi_jam, :kesulitan, :deskripsi, :status)'
                    );
                    $stmt->execute($data);
                    flash('sukses', 'Jalur baru ditambahkan.');
                }

                redirect('admin/jalur.php?gunung=' . $gunungId);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'Nama jalur itu sudah ada pada gunung tersebut.';
                } else {
                    error_log('[MUNCAK][JALUR] ' . $e->getMessage());
                    $errors[] = 'Jalur gagal disimpan. Coba lagi.';
                }
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Data tampilan
// ---------------------------------------------------------------------------
$daftarGunung = $pdo->query(
    'SELECT id, nama FROM gunung ORDER BY ketinggian_mdpl IS NULL, ketinggian_mdpl DESC, nama ASC'
)->fetchAll();

$edit = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM jalur WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}

$form = [
    'id'           => $edit['id'] ?? 0,
    'gunung_id'    => $edit['gunung_id'] ?? ($filterGunung > 0 ? $filterGunung : ($daftarGunung[0]['id'] ?? 0)),
    'nama'         => $edit['nama'] ?? '',
    'titik_awal'   => $edit['titik_awal'] ?? '',
    'jarak_km'     => $edit['jarak_km'] ?? '',
    'estimasi_jam' => $edit['estimasi_jam'] ?? '',
    'kesulitan'    => $edit['kesulitan'] ?? '',
    'deskripsi'    => $edit['deskripsi'] ?? '',
    'status'       => $edit['status'] ?? 'buka',
];

if (is_post() && $errors !== [] && input('aksi') === 'simpan') {
    $form = array_merge($form, [
        'id'           => (int) input('id', '0'),
        'gunung_id'    => (int) input('gunung_id', '0'),
        'nama'         => (string) input('nama', ''),
        'titik_awal'   => (string) input('titik_awal', ''),
        'jarak_km'     => (string) input('jarak_km', ''),
        'estimasi_jam' => (string) input('estimasi_jam', ''),
        'kesulitan'    => (string) input('kesulitan', ''),
        'deskripsi'    => (string) input('deskripsi', ''),
        'status'       => input('status', 'buka') === 'tutup' ? 'tutup' : 'buka',
    ]);
}

$sqlDasar = ' FROM jalur j JOIN gunung g ON g.id = j.gunung_id WHERE 1 = 1';
$param    = [];
if ($filterGunung > 0) {
    $sqlDasar .= ' AND j.gunung_id = ?';
    $param[] = $filterGunung;
}

$filterCari = mb_substr(trim((string) input('q', '', $_GET)), 0, 60);
if ($filterCari !== '') {
    $sqlDasar .= ' AND (j.nama LIKE ? OR j.titik_awal LIKE ? OR g.nama LIKE ?)';
    $like = '%' . $filterCari . '%';
    array_push($param, $like, $like, $like);
}

$perHalaman   = 25;
$halaman      = max(1, (int) input('hal', '1', $_GET));
$hitung       = $pdo->prepare('SELECT COUNT(*) ' . $sqlDasar);
$hitung->execute($param);
$totalBaris   = (int) $hitung->fetchColumn();
$totalHalaman = max(1, (int) ceil($totalBaris / $perHalaman));
$halaman      = min($halaman, $totalHalaman);

$stmt = $pdo->prepare(
    'SELECT j.*, g.nama AS gunung_nama ' . $sqlDasar
    . ' ORDER BY g.nama ASC, j.nama ASC LIMIT ' . $perHalaman
    . ' OFFSET ' . (($halaman - 1) * $perHalaman)
);
$stmt->execute($param);
$daftar = $stmt->fetchAll();

$page_title = 'Kelola Jalur';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Kelola Jalur</h1>
                <p class="text-muted-muncak mb-0 text-md">
                    <?= e((string) $totalBaris) ?> jalur terdaftar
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
                    <h2 class="h5 mb-3"><?= $form['id'] > 0 ? 'Ubah jalur' : 'Tambah jalur' ?></h2>

                    <form method="post" action="<?= e(base_url('admin/jalur.php')) ?>" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="simpan">
                        <input type="hidden" name="id" value="<?= e((string) $form['id']) ?>">

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="gunung_id">Gunung</label>
                                <select class="form-select" id="gunung_id" name="gunung_id" required>
                                    <?php if ($daftarGunung === []): ?>
                                        <option value="">(belum ada gunung)</option>
                                    <?php endif; ?>
                                    <?php foreach ($daftarGunung as $g): ?>
                                        <option value="<?= (int) $g['id'] ?>" <?= (int) $form['gunung_id'] === (int) $g['id'] ? 'selected' : '' ?>>
                                            <?= e((string) $g['nama']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="nama">Nama jalur</label>
                                <input class="form-control" id="nama" name="nama" type="text" maxlength="100"
                                       required placeholder="mis. Jalur Bambangan" value="<?= e((string) $form['nama']) ?>">
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="titik_awal">Titik awal / basecamp</label>
                                <input class="form-control" id="titik_awal" name="titik_awal" type="text" maxlength="150"
                                       placeholder="mis. Purbalingga" value="<?= e((string) $form['titik_awal']) ?>">
                            </div>

                            <div class="col-sm-4">
                                <label class="form-label" for="jarak_km">Jarak (km)</label>
                                <input class="form-control" id="jarak_km" name="jarak_km" type="number"
                                       min="0.1" max="100" step="0.01" value="<?= e((string) $form['jarak_km']) ?>">
                            </div>

                            <div class="col-sm-4">
                                <label class="form-label" for="estimasi_jam">Estimasi (jam)</label>
                                <input class="form-control" id="estimasi_jam" name="estimasi_jam" type="number"
                                       min="0.1" max="72" step="0.1" value="<?= e((string) $form['estimasi_jam']) ?>">
                            </div>

                            <div class="col-sm-4">
                                <label class="form-label" for="kesulitan">Kesulitan</label>
                                <select class="form-select" id="kesulitan" name="kesulitan">
                                    <?php foreach ($kesulitanLabel as $nilai => $label): ?>
                                        <option value="<?= e($nilai) ?>" <?= (string) $form['kesulitan'] === (string) $nilai ? 'selected' : '' ?>>
                                            <?= e($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="deskripsi">Deskripsi jalur</label>
                                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" maxlength="5000"><?= e((string) $form['deskripsi']) ?></textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="status">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="buka" <?= $form['status'] === 'buka' ? 'selected' : '' ?>>Buka</option>
                                    <option value="tutup" <?= $form['status'] === 'tutup' ? 'selected' : '' ?>>Tutup</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button class="btn btn-muncak" type="submit">
                                <i class="ri-check-line me-1"></i>Simpan
                            </button>
                            <?php if ($form['id'] > 0): ?>
                                <a class="btn btn-outline-secondary" href="<?= e(base_url('admin/jalur.php')) ?>">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- DAFTAR -->
            <div class="col-xl-7">
                <form class="filter-bar" method="get" action="<?= e(base_url('admin/jalur.php')) ?>">
                    <label class="visually-hidden" for="q">Cari jalur</label>
                    <input class="form-control form-control-sm filter-bar-cari" id="q" name="q" type="search"
                           value="<?= e($filterCari) ?>" placeholder="Cari jalur, titik awal, gunung">

                    <label class="visually-hidden" for="gunung">Saring gunung</label>
                    <select class="form-select form-select-sm" id="gunung" name="gunung">
                        <option value="0">Semua gunung</option>
                        <?php foreach ($daftarGunung as $g): ?>
                            <option value="<?= (int) $g['id'] ?>" <?= $filterGunung === (int) $g['id'] ? 'selected' : '' ?>>
                                <?= e((string) $g['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button class="btn btn-sm btn-muncak" type="submit">Saring</button>
                    <?php if ($filterCari !== '' || $filterGunung > 0): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('admin/jalur.php')) ?>">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="card-muncak p-0">
                    <div class="table-responsive">
                        <table class="table table-admin align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Jalur</th>
                                    <th>Gunung</th>
                                    <th>Kesulitan</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($daftar === []): ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <i class="ri-route-line"></i>
                                            <p class="empty-state-judul">Belum ada jalur</p>
                                            <p class="empty-state-teks">Tambahkan jalur lewat form di samping atau ubah saringan gunung.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar as $j): ?>
                                    <tr>
                                        <td>
                                            <span class="d-block fw-semibold"><?= e((string) $j['nama']) ?></span>
                                            <span class="text-muted-muncak text-xs">
                                                <?= e($j['titik_awal'] ?: '-') ?>
                                                <?php if (!empty($j['jarak_km'])): ?>
                                                    &middot; <?= e((string) $j['jarak_km']) ?> km
                                                <?php endif; ?>
                                            </span>
                                        </td>
                                        <td class="text-sm"><?= e((string) $j['gunung_nama']) ?></td>
                                        <td class="text-sm">
                                            <?= e($kesulitanLabel[(string) $j['kesulitan']] ?? '-') ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= $j['status'] === 'buka' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                                <?= e((string) $j['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="table-aksi">
                                                <a class="btn btn-sm btn-outline-secondary"
                                                   href="<?= e(base_url('admin/jalur.php?edit=' . (int) $j['id'])) ?>"
                                                   title="Ubah jalur" aria-label="Ubah jalur <?= e((string) $j['nama']) ?>">
                                                    <i class="ri-pencil-line"></i>
                                                </a>
                                                <form method="post" action="<?= e(base_url('admin/jalur.php')) ?>" class="m-0">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="aksi" value="status">
                                                    <input type="hidden" name="id" value="<?= e((string) $j['id']) ?>">
                                                    <input type="hidden" name="status" value="<?= $j['status'] === 'buka' ? 'tutup' : 'buka' ?>">
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit"
                                                            title="<?= $j['status'] === 'buka' ? 'Tutup jalur' : 'Buka jalur' ?>"
                                                            aria-label="<?= $j['status'] === 'buka' ? 'Tutup jalur' : 'Buka jalur' ?>">
                                                        <i class="<?= $j['status'] === 'buka' ? 'ri-lock-line' : 'ri-lock-unlock-line' ?>"></i>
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
                        Menampilkan <?= e((string) count($daftar)) ?> dari <?= e((string) $totalBaris) ?> jalur.
                    </p>
                    <?php render_paginasi($halaman, $totalHalaman, static function (int $ke) use ($filterGunung, $filterCari): string {
                        return url_halaman('admin/jalur.php', ['gunung' => $filterGunung, 'q' => $filterCari], $ke);
                    }, 'Halaman daftar jalur'); ?>
                </div>
            </div>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
