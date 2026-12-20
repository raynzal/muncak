<?php
/**
 * MUNCAK — Admin: moderasi ulasan pendaki.
 *
 * Admin tidak bisa membuat ulasan, hanya menyembunyikan (mis. isi kasar/spam)
 * atau menghapusnya. Setiap perubahan menyinkronkan rating gunung.
 */

require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pdo    = db();
$errors = [];

if (is_post()) {
    csrf_require();

    $aksi = (string) input('aksi', '');
    $id   = (int) input('id', '0');

    $stmt = $pdo->prepare('SELECT id, gunung_id FROM ulasan WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $baris = $stmt->fetch();

    if ($baris === false) {
        flash('danger', 'Ulasan tidak ditemukan.');
        redirect('admin/ulasan.php');
    }

    $gunungId = (int) $baris['gunung_id'];

    try {
        if ($aksi === 'status') {
            $status = input('status', '') === 'sembunyi' ? 'sembunyi' : 'tampil';
            $upd    = $pdo->prepare('UPDATE ulasan SET status = ? WHERE id = ?');
            $upd->execute([$status, $id]);

            ulasan_sinkron_rating($pdo, $gunungId);
            flash('sukses', 'Ulasan #' . $id . ' kini ' . ($status === 'tampil' ? 'tampil' : 'disembunyikan') . '.');
        } elseif ($aksi === 'hapus') {
            $del = $pdo->prepare('DELETE FROM ulasan WHERE id = ?');
            $del->execute([$id]);

            ulasan_sinkron_rating($pdo, $gunungId);
            flash('sukses', 'Ulasan #' . $id . ' dihapus permanen.');
        }
    } catch (Throwable $e) {
        error_log('[MUNCAK][ADMIN ULASAN] ' . $e->getMessage());
        flash('danger', 'Perubahan gagal disimpan.');
    }

    redirect('admin/ulasan.php?' . http_build_query(array_filter([
        'status' => (string) input('kembali_status', ''),
        'q'      => (string) input('kembali_q', ''),
        'hal'    => (string) input('kembali_hal', ''),
    ])));
}

$fStatus = (string) input('status', '', $_GET);
if (!in_array($fStatus, ['tampil', 'sembunyi', ''], true)) {
    $fStatus = '';
}

$cari = mb_substr(trim((string) input('q', '', $_GET)), 0, 60);

$sqlDasar = ' FROM ulasan u
          JOIN pengguna p ON p.id = u.pengguna_id
          JOIN gunung g   ON g.id = u.gunung_id
     LEFT JOIN booking b ON b.id = u.booking_id
     LEFT JOIN jalur j   ON j.id = b.jalur_id
          WHERE 1 = 1';
$param = [];

if ($fStatus !== '') {
    $sqlDasar .= ' AND u.status = ?';
    $param[] = $fStatus;
}

if ($cari !== '') {
    $sqlDasar .= ' AND (g.nama LIKE ? OR p.nama LIKE ? OR p.email LIKE ?)';
    $like = '%' . $cari . '%';
    array_push($param, $like, $like, $like);
}

$perHalaman   = 20;
$halaman      = max(1, (int) input('hal', '1', $_GET));
$hitungBaris  = $pdo->prepare('SELECT COUNT(*) ' . $sqlDasar);
$hitungBaris->execute($param);
$totalBaris   = (int) $hitungBaris->fetchColumn();
$totalHalaman = max(1, (int) ceil($totalBaris / $perHalaman));
$halaman      = min($halaman, $totalHalaman);

$stmt = $pdo->prepare(
    'SELECT u.*, g.nama AS gunung_nama, g.slug AS gunung_slug,
            p.nama AS penulis, p.email AS email_penulis,
            b.kode_booking, j.nama AS jalur_nama, b.tanggal'
    . $sqlDasar
    . ' ORDER BY u.created_at DESC LIMIT ' . $perHalaman
    . ' OFFSET ' . (($halaman - 1) * $perHalaman)
);
$stmt->execute($param);
$daftar = $stmt->fetchAll();

$hitung = ['tampil' => 0, 'sembunyi' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS jumlah FROM ulasan GROUP BY status')->fetchAll() as $r) {
    $hitung[(string) $r['status']] = (int) $r['jumlah'];
}

$page_title = 'Moderasi Ulasan';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Moderasi Ulasan</h1>
                <p class="text-muted-muncak mb-0 text-md">
                    Tampil: <?= e((string) ($hitung['tampil'] ?? 0)) ?> &middot;
                    Disembunyikan: <?= e((string) ($hitung['sembunyi'] ?? 0)) ?>
                </p>
            </div>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('admin/dashboard.php')) ?>">
                <i class="ri-arrow-left-line me-1"></i>Dashboard
            </a>
        </div>

        <form class="d-flex flex-wrap gap-2 mb-3" method="get" action="<?= e(base_url('admin/ulasan.php')) ?>">
            <label class="visually-hidden" for="q">Cari</label>
            <input class="form-control form-control-sm" id="q" name="q" type="search"
                   value="<?= e($cari) ?>" placeholder="Cari gunung, nama, atau email" style="max-width:260px">

            <label class="visually-hidden" for="status">Status</label>
            <select class="form-select form-select-sm" id="status" name="status" style="max-width:180px">
                <option value="">Semua status</option>
                <option value="tampil" <?= $fStatus === 'tampil' ? 'selected' : '' ?>>Tampil</option>
                <option value="sembunyi" <?= $fStatus === 'sembunyi' ? 'selected' : '' ?>>Disembunyikan</option>
            </select>

            <button class="btn btn-sm btn-muncak" type="submit">Saring</button>
            <?php if ($cari !== '' || $fStatus !== ''): ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('admin/ulasan.php')) ?>">Reset</a>
            <?php endif; ?>
        </form>

        <?php if ($daftar === []): ?>
            <div class="empty-state">
                <span class="icon-kosong"><i class="ri-chat-3-line"></i></span>
                <h2 class="empty-state-judul">Belum ada ulasan</h2>
                <p class="empty-state-teks">Ulasan muncul setelah pendaki menyelesaikan pendakian.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Gunung</th>
                            <th scope="col">Penulis</th>
                            <th scope="col">Rating</th>
                            <th scope="col">Ulasan</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $u): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(base_url('pages/detail-gunung.php?slug=' . urlencode((string) $u['gunung_slug']) . '#ulasan')) ?>"
                                       target="_blank" rel="noopener">
                                        <?= e((string) $u['gunung_nama']) ?>
                                    </a>
                                    <?php if (!empty($u['kode_booking'])): ?>
                                        <span class="d-block text-muted-muncak text-2xs"><?= e((string) $u['kode_booking']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= e((string) $u['penulis']) ?>
                                    <span class="d-block text-muted-muncak text-2xs"><?= e((string) $u['email_penulis']) ?></span>
                                </td>
                                <td><?= bintang_html((int) $u['rating']) ?></td>
                                <td style="max-width:320px">
                                    <span class="text-md"><?= e(mb_strimwidth((string) ($u['komentar'] ?? '-'), 0, 140, '…')) ?></span>
                                </td>
                                <td class="text-nowrap"><?= e(tanggal_indo((string) $u['created_at'])) ?></td>
                                <td>
                                    <span class="badge <?= $u['status'] === 'tampil' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                        <?= e((string) $u['status']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <form method="post" action="<?= e(base_url('admin/ulasan.php')) ?>" class="m-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="status">
                                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $u['status'] === 'tampil' ? 'sembunyi' : 'tampil' ?>">
                                            <input type="hidden" name="kembali_status" value="<?= e($fStatus) ?>">
                                            <input type="hidden" name="kembali_q" value="<?= e($cari) ?>">
                                            <input type="hidden" name="kembali_hal" value="<?= (int) $halaman ?>">
                                            <button class="btn btn-sm btn-outline-secondary" type="submit">
                                                <i class="<?= $u['status'] === 'tampil' ? 'ri-eye-off-line' : 'ri-eye-line' ?> me-1"></i>
                                                <?= $u['status'] === 'tampil' ? 'Sembunyikan' : 'Tampilkan' ?>
                                            </button>
                                        </form>

                                        <form method="post" action="<?= e(base_url('admin/ulasan.php')) ?>" class="m-0"
                                              data-konfirmasi="Hapus ulasan ini permanen?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit"
                                                    aria-label="Hapus ulasan <?= (int) $u['id'] ?>">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php
            render_paginasi(
                $halaman,
                $totalHalaman,
                fn (int $h): string => url_halaman('admin/ulasan.php', [
                    'status' => $fStatus,
                    'q'      => $cari,
                ], $h)
            );
            ?>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
