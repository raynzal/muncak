<?php
/**
 * MUNCAK — Admin: kelola data gunung.
 * Tambah, ubah, dan aktif/nonaktifkan gunung. Tidak ada penghapusan permanen
 * agar riwayat jalur & booking tetap utuh.
 */

require_once __DIR__ . '/../includes/functions.php';

require_role('superadmin');

$pdo    = db();
$errors = [];
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

// ---------------------------------------------------------------------------
// Aksi POST
// ---------------------------------------------------------------------------
if (is_post()) {
    csrf_require();
    $aksi = (string) input('aksi', '');

    if ($aksi === 'status') {
        $id   = (int) input('id', '0');
        $baru = input('status', '') === 'aktif' ? 'aktif' : 'nonaktif';

        $stmt = $pdo->prepare('UPDATE gunung SET status = ? WHERE id = ?');
        $stmt->execute([$baru, $id]);

        flash('sukses', 'Status gunung diperbarui menjadi "' . $baru . '".');
        redirect('admin/gunung.php');
    }

    if ($aksi === 'simpan') {
        $id            = (int) input('id', '0');
        $nama          = (string) input('nama', '');
        $slug          = slugify((string) (input('slug', '') ?: $nama));
        $kategori      = (string) input('kategori', 'lainnya');
        $provinsi      = (string) input('provinsi', '');
        $lokasi        = (string) input('lokasi', '');
        $ketinggianRaw = (string) input('ketinggian_mdpl', '');
        $ratingRaw     = (string) input('rating', '');
        $ratingJmlRaw  = (string) input('rating_jumlah', '');
        $deskripsi     = (string) input('deskripsi', '');
        $persyaratan   = (string) input('persyaratan', '');
        $status        = input('status', 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
            $errors[] = 'Nama gunung 3–100 karakter.';
        }

        if (!preg_match('/^[a-z0-9-]{3,120}$/', $slug)) {
            $errors[] = 'Slug hanya boleh huruf kecil, angka, dan strip (3–120 karakter).';
        }

        if (!isset(GUNUNG_KATEGORI[$kategori])) {
            $errors[] = 'Kategori tidak dikenal.';
        }

        if (mb_strlen($provinsi) > 100) {
            $errors[] = 'Provinsi maksimal 100 karakter.';
        }

        if (mb_strlen($lokasi) > 150) {
            $errors[] = 'Lokasi maksimal 150 karakter.';
        }

        $ketinggian = null;
        if ($ketinggianRaw !== '') {
            if (!ctype_digit($ketinggianRaw) || (int) $ketinggianRaw < 1 || (int) $ketinggianRaw > 9000) {
                $errors[] = 'Ketinggian harus angka 1–9000 mdpl.';
            } else {
                $ketinggian = (int) $ketinggianRaw;
            }
        }

        $latRaw = (string) input('latitude', '');
        $lonRaw = (string) input('longitude', '');

        $latitude = null;
        if ($latRaw !== '') {
            if (!is_numeric($latRaw) || (float) $latRaw < -90 || (float) $latRaw > 90) {
                $errors[] = 'Lintang harus angka -90 sampai 90.';
            } else {
                $latitude = round((float) $latRaw, 7);
            }
        }

        $longitude = null;
        if ($lonRaw !== '') {
            if (!is_numeric($lonRaw) || (float) $lonRaw < -180 || (float) $lonRaw > 180) {
                $errors[] = 'Bujur harus angka -180 sampai 180.';
            } else {
                $longitude = round((float) $lonRaw, 7);
            }
        }

        $rating = null;
        if ($ratingRaw !== '') {
            if (!is_numeric($ratingRaw) || (float) $ratingRaw < 0 || (float) $ratingRaw > 5) {
                $errors[] = 'Rating harus angka 0–5.';
            } else {
                $rating = round((float) $ratingRaw, 1);
            }
        }

        $ratingJumlah = null;
        if ($ratingJmlRaw !== '') {
            if (!ctype_digit($ratingJmlRaw)) {
                $errors[] = 'Jumlah ulasan harus angka bulat.';
            } else {
                $ratingJumlah = (int) $ratingJmlRaw;
            }
        }

        if (mb_strlen($deskripsi) > 5000 || mb_strlen($persyaratan) > 5000) {
            $errors[] = 'Deskripsi/persyaratan maksimal 5000 karakter.';
        }

        // Slug harus unik.
        if ($errors === []) {
            $cek = $pdo->prepare('SELECT id FROM gunung WHERE slug = ? AND id <> ? LIMIT 1');
            $cek->execute([$slug, $id]);
            if ($cek->fetchColumn()) {
                $errors[] = 'Slug "' . $slug . '" sudah dipakai gunung lain.';
            }
        }

        // Unggah gambar (opsional).
        $gambarBaru = null;
        if ($errors === []) {
            $lama = null;
            if ($id > 0) {
                $stmtLama = $pdo->prepare('SELECT gambar FROM gunung WHERE id = ?');
                $stmtLama->execute([$id]);
                $lama = $stmtLama->fetchColumn() ?: null;
            }

            try {
                $gambarBaru = simpan_gambar_gunung($_FILES['gambar'] ?? null, $lama);
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($errors === []) {
            $data = [
                'nama'          => $nama,
                'slug'          => $slug,
                'kategori'      => $kategori,
                'provinsi'      => $provinsi === '' ? null : $provinsi,
                'lokasi'        => $lokasi === '' ? null : $lokasi,
                'ketinggian'    => $ketinggian,
                'latitude'      => $latitude,
                'longitude'     => $longitude,
                'rating'        => $rating,
                'rating_jumlah' => $ratingJumlah,
                'deskripsi'     => $deskripsi === '' ? null : $deskripsi,
                'persyaratan'   => $persyaratan === '' ? null : $persyaratan,
                'status'        => $status,
            ];

            if ($id > 0) {
                $sql = 'UPDATE gunung SET nama=:nama, slug=:slug, kategori=:kategori, provinsi=:provinsi,
                               lokasi=:lokasi, ketinggian_mdpl=:ketinggian, latitude=:latitude,
                               longitude=:longitude, rating=:rating,
                               rating_jumlah=:rating_jumlah, deskripsi=:deskripsi,
                               persyaratan=:persyaratan, status=:status';
                if ($gambarBaru !== null) {
                    $sql .= ', gambar=:gambar';
                    $data['gambar'] = $gambarBaru;
                }
                $sql .= ' WHERE id=:id';
                $data['id'] = $id;

                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);
                flash('sukses', 'Data gunung diperbarui.');
            } else {
                $data['gambar'] = $gambarBaru;
                $stmt = $pdo->prepare(
                    'INSERT INTO gunung (nama, slug, kategori, provinsi, lokasi, ketinggian_mdpl,
                                         latitude, longitude, rating, rating_jumlah, deskripsi,
                                         persyaratan, gambar, status)
                     VALUES (:nama, :slug, :kategori, :provinsi, :lokasi, :ketinggian,
                             :latitude, :longitude, :rating, :rating_jumlah, :deskripsi,
                             :persyaratan, :gambar, :status)'
                );
                $stmt->execute($data);
                flash('sukses', 'Gunung baru ditambahkan.');
            }

            redirect('admin/gunung.php');
        }
    }
}

// ---------------------------------------------------------------------------
// Data untuk tampilan
// ---------------------------------------------------------------------------
$edit = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM gunung WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}

$form = [
    'id'            => $edit['id'] ?? 0,
    'nama'          => $edit['nama'] ?? '',
    'slug'          => $edit['slug'] ?? '',
    'kategori'      => $edit['kategori'] ?? 'lainnya',
    'provinsi'      => $edit['provinsi'] ?? '',
    'lokasi'        => $edit['lokasi'] ?? '',
    'ketinggian_mdpl' => $edit['ketinggian_mdpl'] ?? '',
    'latitude'      => $edit['latitude'] ?? '',
    'longitude'     => $edit['longitude'] ?? '',
    'rating'        => $edit['rating'] ?? '',
    'rating_jumlah' => $edit['rating_jumlah'] ?? '',
    'deskripsi'     => $edit['deskripsi'] ?? '',
    'persyaratan'   => $edit['persyaratan'] ?? '',
    'status'        => $edit['status'] ?? 'aktif',
    'gambar'        => $edit['gambar'] ?? null,
];

// Isi ulang form dengan kiriman terakhir bila validasi gagal.
if (is_post() && $errors !== [] && input('aksi') === 'simpan') {
    $form = array_merge($form, [
        'id'            => (int) input('id', '0'),
        'nama'          => (string) input('nama', ''),
        'slug'          => (string) input('slug', ''),
        'kategori'      => (string) input('kategori', 'lainnya'),
        'provinsi'      => (string) input('provinsi', ''),
        'lokasi'        => (string) input('lokasi', ''),
        'ketinggian_mdpl' => (string) input('ketinggian_mdpl', ''),
        'latitude'      => (string) input('latitude', ''),
        'longitude'     => (string) input('longitude', ''),
        'rating'        => (string) input('rating', ''),
        'rating_jumlah' => (string) input('rating_jumlah', ''),
        'deskripsi'     => (string) input('deskripsi', ''),
        'persyaratan'   => (string) input('persyaratan', ''),
        'status'        => input('status', 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif',
    ]);
}

// Saringan daftar: pencarian nama/provinsi dan status.
$fCari   = mb_substr(trim((string) input('q', '', $_GET)), 0, 60);
$fStatus = (string) input('status', '', $_GET);
if (!in_array($fStatus, ['aktif', 'nonaktif', ''], true)) {
    $fStatus = '';
}

$sqlDasar = ' FROM gunung g WHERE 1 = 1';
$param    = [];

if ($fCari !== '') {
    $sqlDasar .= ' AND (g.nama LIKE ? OR g.provinsi LIKE ? OR g.lokasi LIKE ?)';
    $like = '%' . $fCari . '%';
    array_push($param, $like, $like, $like);
}

if ($fStatus !== '') {
    $sqlDasar .= ' AND g.status = ?';
    $param[] = $fStatus;
}

$perHalaman   = 25;
$halaman      = max(1, (int) input('hal', '1', $_GET));
$hitungBaris  = $pdo->prepare('SELECT COUNT(*) ' . $sqlDasar);
$hitungBaris->execute($param);
$totalBaris   = (int) $hitungBaris->fetchColumn();
$totalHalaman = max(1, (int) ceil($totalBaris / $perHalaman));
$halaman      = min($halaman, $totalHalaman);

$stmt = $pdo->prepare(
    'SELECT g.*, (SELECT COUNT(*) FROM jalur j WHERE j.gunung_id = g.id) AS jumlah_jalur'
    . $sqlDasar
    . ' ORDER BY g.ketinggian_mdpl IS NULL, g.ketinggian_mdpl DESC, g.nama ASC'
    . ' LIMIT ' . $perHalaman . ' OFFSET ' . (($halaman - 1) * $perHalaman)
);
$stmt->execute($param);
$daftar = $stmt->fetchAll();

$page_title = 'Kelola Gunung';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Kelola Gunung</h1>
                <p class="text-muted-muncak mb-0 text-md">
                    <?= e((string) $totalBaris) ?> gunung terdaftar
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
                    <h2 class="h5 mb-3"><?= $form['id'] > 0 ? 'Ubah gunung' : 'Tambah gunung' ?></h2>

                    <form method="post" action="<?= e(base_url('admin/gunung.php')) ?>" enctype="multipart/form-data" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="simpan">
                        <input type="hidden" name="id" value="<?= e((string) $form['id']) ?>">

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="nama">Nama gunung</label>
                                <input class="form-control" id="nama" name="nama" type="text" maxlength="100"
                                       required value="<?= e((string) $form['nama']) ?>">
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label" for="slug">Slug URL</label>
                                <input class="form-control" id="slug" name="slug" type="text" maxlength="120"
                                       value="<?= e((string) $form['slug']) ?>" placeholder="otomatis dari nama">
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label" for="kategori">Kategori</label>
                                <select class="form-select" id="kategori" name="kategori">
                                    <?php foreach (GUNUNG_KATEGORI as $nilai => $label): ?>
                                        <option value="<?= e($nilai) ?>" <?= $form['kategori'] === $nilai ? 'selected' : '' ?>>
                                            <?= e($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label" for="provinsi">Provinsi</label>
                                <input class="form-control" id="provinsi" name="provinsi" type="text" maxlength="100"
                                       value="<?= e((string) $form['provinsi']) ?>">
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label" for="lokasi">Kabupaten/Kota</label>
                                <input class="form-control" id="lokasi" name="lokasi" type="text" maxlength="150"
                                       value="<?= e((string) $form['lokasi']) ?>">
                            </div>

                            <div class="col-sm-4">
                                <label class="form-label" for="ketinggian_mdpl">Ketinggian (mdpl)</label>
                                <input class="form-control" id="ketinggian_mdpl" name="ketinggian_mdpl" type="number"
                                       min="1" max="9000" value="<?= e((string) $form['ketinggian_mdpl']) ?>">
                            </div>

                            <div class="col-sm-4">
                                <label class="form-label" for="latitude">Lintang (latitude)</label>
                                <input class="form-control" id="latitude" name="latitude" type="number"
                                       min="-90" max="90" step="0.0000001" placeholder="mis. -7.4550"
                                       value="<?= e((string) $form['latitude']) ?>">
                                <div class="form-text">Dipakai halaman Peta. Pakai titik, bukan koma.</div>
                            </div>

                            <div class="col-sm-4">
                                <label class="form-label" for="longitude">Bujur (longitude)</label>
                                <input class="form-control" id="longitude" name="longitude" type="number"
                                       min="-180" max="180" step="0.0000001" placeholder="mis. 110.4400"
                                       value="<?= e((string) $form['longitude']) ?>">
                            </div>

                            <div class="col-sm-4">
                                <label class="form-label" for="rating">Rating (0–5)</label>
                                <input class="form-control" id="rating" name="rating" type="number"
                                       min="0" max="5" step="0.1" value="<?= e((string) $form['rating']) ?>">
                            </div>

                            <div class="col-sm-4">
                                <label class="form-label" for="rating_jumlah">Jumlah ulasan</label>
                                <input class="form-control" id="rating_jumlah" name="rating_jumlah" type="number"
                                       min="0" step="1" value="<?= e((string) $form['rating_jumlah']) ?>">
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="deskripsi">Deskripsi</label>
                                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" maxlength="5000"><?= e((string) $form['deskripsi']) ?></textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="persyaratan">Persyaratan pendakian</label>
                                <textarea class="form-control" id="persyaratan" name="persyaratan" rows="3" maxlength="5000"><?= e((string) $form['persyaratan']) ?></textarea>
                            </div>

                            <div class="col-sm-7">
                                <label class="form-label" for="gambar">Foto gunung <span class="text-muted-muncak">(JPG/PNG/WebP, maks 2 MB)</span></label>
                                <input class="form-control" id="gambar" name="gambar" type="file"
                                       accept="image/jpeg,image/png,image/webp">
                            </div>

                            <div class="col-sm-5">
                                <label class="form-label" for="status">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="aktif" <?= $form['status'] === 'aktif' ? 'selected' : '' ?>>Aktif (tampil)</option>
                                    <option value="nonaktif" <?= $form['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                                </select>
                            </div>

                            <?php if (!empty($form['gambar'])): ?>
                                <div class="col-12">
                                    <span class="form-label d-block">Foto saat ini</span>
                                    <img class="preview-gambar" src="<?= e(base_url((string) $form['gambar'])) ?>"
                                         width="640" height="420" alt="Pratinjau foto <?= e((string) $form['nama']) ?>">
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button class="btn btn-muncak" type="submit">
                                <i class="ri-check-line me-1"></i>Simpan
                            </button>
                            <?php if ($form['id'] > 0): ?>
                                <a class="btn btn-outline-secondary" href="<?= e(base_url('admin/gunung.php')) ?>">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- DAFTAR -->
            <div class="col-xl-7">
                <form class="filter-bar" method="get" action="<?= e(base_url('admin/gunung.php')) ?>">
                    <label class="visually-hidden" for="q">Cari gunung</label>
                    <input class="form-control form-control-sm filter-bar-cari" id="q" name="q" type="search"
                           value="<?= e($fCari) ?>" placeholder="Cari nama, provinsi, lokasi">

                    <label class="visually-hidden" for="status">Status</label>
                    <select class="form-select form-select-sm" id="status" name="status">
                        <option value="">Semua status</option>
                        <option value="aktif" <?= $fStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $fStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>

                    <button class="btn btn-sm btn-muncak" type="submit">Saring</button>
                    <?php if ($fCari !== '' || $fStatus !== ''): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('admin/gunung.php')) ?>">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="card-muncak p-0">
                    <div class="table-responsive">
                        <table class="table table-admin align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Gunung</th>
                                    <th>Kategori</th>
                                    <th class="text-end">Jalur</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($daftar === []): ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="empty-state">
                                            <i class="ri-landscape-line"></i>
                                            <p class="empty-state-judul">
                                                <?= ($fCari !== '' || $fStatus !== '') ? 'Tidak ada gunung yang cocok' : 'Belum ada gunung' ?>
                                            </p>
                                            <p class="empty-state-teks">
                                                <?= ($fCari !== '' || $fStatus !== '') ? 'Ubah kata kunci atau saringan status.' : 'Tambahkan gunung lewat form di samping.' ?>
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($daftar as $g): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if (!empty($g['gambar'])): ?>
                                                    <img class="thumb-xs" src="<?= e(base_url((string) $g['gambar'])) ?>" width="40" height="40"
                                                         alt="Foto <?= e((string) $g['nama']) ?>" loading="lazy" decoding="async">
                                                <?php else: ?>
                                                    <span class="thumb-xs thumb-xs--kosong"><i class="ri-triangle-fill"></i></span>
                                                <?php endif; ?>
                                                <div>
                                                    <span class="d-block fw-semibold"><?= e((string) $g['nama']) ?></span>
                                                    <span class="text-muted-muncak text-xs">
                                                        <?= e($g['lokasi'] ?: '-') ?>
                                                        <?php if (!empty($g['ketinggian_mdpl'])): ?>
                                                            &middot; <?= e((string) $g['ketinggian_mdpl']) ?> mdpl
                                                        <?php endif; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-xs"><?= e(label_kategori_gunung((string) $g['kategori'])) ?></td>
                                        <td class="text-end"><?= e((string) $g['jumlah_jalur']) ?></td>
                                        <td>
                                            <span class="badge <?= $g['status'] === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                                <?= e((string) $g['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="table-aksi">
                                                <a class="btn btn-sm btn-outline-secondary"
                                                   href="<?= e(base_url('admin/gunung.php?edit=' . (int) $g['id'])) ?>"
                                                   title="Ubah gunung" aria-label="Ubah gunung <?= e((string) $g['nama']) ?>">
                                                    <i class="ri-pencil-line"></i>
                                                </a>
                                                <form method="post" action="<?= e(base_url('admin/gunung.php')) ?>" class="m-0">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="aksi" value="status">
                                                    <input type="hidden" name="id" value="<?= e((string) $g['id']) ?>">
                                                    <input type="hidden" name="status" value="<?= $g['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit"
                                                            title="<?= $g['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>"
                                                            aria-label="<?= $g['status'] === 'aktif' ? 'Nonaktifkan gunung' : 'Aktifkan gunung' ?>">
                                                        <i class="<?= $g['status'] === 'aktif' ? 'ri-eye-off-line' : 'ri-eye-line' ?>"></i>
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
                        Menampilkan <?= e((string) count($daftar)) ?> dari <?= e((string) $totalBaris) ?> gunung.
                    </p>
                    <?php render_paginasi($halaman, $totalHalaman, static function (int $ke) use ($fCari, $fStatus): string {
                        return url_halaman('admin/gunung.php', ['q' => $fCari, 'status' => $fStatus], $ke);
                    }, 'Halaman daftar gunung'); ?>
                </div>
            </div>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
