<?php
/**
 * MUNCAK — Admin: daftar akun pendaki.
 *
 * Admin biasa dapat melihat dan mencari akun; menonaktifkan atau
 * mengaktifkan kembali akun hanya boleh superadmin (setara data induk).
 */

require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pdo    = db();
$errors = [];
$adalahSuper = admin_peran() === 'superadmin';

if (is_post()) {
    csrf_require();

    $aksi = (string) input('aksi', '');
    $id   = (int) input('id', '0');

    if ($aksi === 'status') {
        if (!$adalahSuper) {
            flash('danger', 'Hanya superadmin yang boleh mengubah status akun.');
            redirect('admin/pengguna.php');
        }

        $status = input('status', '') === 'nonaktif' ? 'nonaktif' : 'aktif';

        $stmt = $pdo->prepare('UPDATE pengguna SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);

        flash('sukses', 'Akun #' . $id . ' kini berstatus "' . $status . '".');
        redirect('admin/pengguna.php?' . http_build_query(array_filter([
            'q'   => (string) input('kembali_q', ''),
            'hal' => (string) input('kembali_hal', ''),
        ])));
    }
}

$cari = mb_substr(trim((string) input('q', '', $_GET)), 0, 60);

$sqlDasar = ' FROM pengguna p WHERE 1 = 1';
$param    = [];

if ($cari !== '') {
    $sqlDasar .= ' AND (p.nama LIKE ? OR p.email LIKE ? OR p.telepon LIKE ?)';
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
    'SELECT p.*,
            (SELECT COUNT(*) FROM booking b WHERE b.pengguna_id = p.id) AS jumlah_pesanan,
            (SELECT COUNT(*) FROM ulasan u WHERE u.pengguna_id = p.id) AS jumlah_ulasan,
            (SELECT MAX(b2.tanggal) FROM booking b2 WHERE b2.pengguna_id = p.id) AS terakhir_daki'
    . $sqlDasar
    . ' ORDER BY p.created_at DESC LIMIT ' . $perHalaman
    . ' OFFSET ' . (($halaman - 1) * $perHalaman)
);
$stmt->execute($param);
$daftar = $stmt->fetchAll();

$ringkas = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) AS aktif,
            SUM(CASE WHEN status = 'nonaktif' THEN 1 ELSE 0 END) AS nonaktif
       FROM pengguna"
)->fetch() ?: ['total' => 0, 'aktif' => 0, 'nonaktif' => 0];

$page_title = 'Akun Pendaki';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Akun Pendaki</h1>
                <p class="text-muted-muncak mb-0 text-md">
                    Total: <?= (int) $ringkas['total'] ?> &middot;
                    Aktif: <?= (int) $ringkas['aktif'] ?> &middot;
                    Nonaktif: <?= (int) $ringkas['nonaktif'] ?>
                </p>
            </div>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('admin/dashboard.php')) ?>">
                <i class="ri-arrow-left-line me-1"></i>Dashboard
            </a>
        </div>

        <form class="d-flex flex-wrap gap-2 mb-3" method="get" action="<?= e(base_url('admin/pengguna.php')) ?>">
            <label class="visually-hidden" for="q">Cari akun</label>
            <input class="form-control form-control-sm" id="q" name="q" type="search"
                   value="<?= e($cari) ?>" placeholder="Cari nama, email, atau WhatsApp" style="max-width:280px">
            <button class="btn btn-sm btn-muncak" type="submit">Cari</button>
            <?php if ($cari !== ''): ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('admin/pengguna.php')) ?>">Reset</a>
            <?php endif; ?>
        </form>

        <?php if ($daftar === []): ?>
            <div class="empty-state">
                <span class="icon-kosong"><i class="ri-group-line"></i></span>
                <h2 class="empty-state-judul">Belum ada akun pendaki</h2>
                <p class="empty-state-teks">Akun dibuat sendiri oleh pendaki lewat halaman Daftar.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">Kontak</th>
                            <th scope="col">Pesanan</th>
                            <th scope="col">Ulasan</th>
                            <th scope="col">Terakhir mendaki</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $p): ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) $p['nama']) ?></strong>
                                    <span class="d-block text-muted-muncak text-2xs">
                                        Daftar <?= e(tanggal_indo((string) $p['created_at'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= e((string) $p['email']) ?>
                                    <?php if (!empty($p['telepon'])): ?>
                                        <span class="d-block text-muted-muncak text-2xs"><?= e((string) $p['telepon']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= e(base_url('admin/booking.php?q=' . urlencode((string) $p['email']))) ?>">
                                        <?= (int) $p['jumlah_pesanan'] ?> pesanan
                                    </a>
                                </td>
                                <td><?= (int) $p['jumlah_ulasan'] ?></td>
                                <td class="text-nowrap">
                                    <?= !empty($p['terakhir_daki']) ? e(tanggal_indo((string) $p['terakhir_daki'])) : '-' ?>
                                </td>
                                <td>
                                    <span class="badge <?= $p['status'] === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                        <?= e((string) $p['status']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if ($adalahSuper): ?>
                                        <form method="post" action="<?= e(base_url('admin/pengguna.php')) ?>" class="m-0 d-inline"
                                              data-konfirmasi="<?= $p['status'] === 'aktif' ? 'Nonaktifkan akun ini? Pendaki tidak bisa masuk.' : 'Aktifkan kembali akun ini?' ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="status">
                                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $p['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                                            <input type="hidden" name="kembali_q" value="<?= e($cari) ?>">
                                            <input type="hidden" name="kembali_hal" value="<?= (int) $halaman ?>">
                                            <button class="btn btn-sm btn-outline-secondary" type="submit">
                                                <i class="<?= $p['status'] === 'aktif' ? 'ri-user-forbid-line' : 'ri-user-follow-line' ?> me-1"></i>
                                                <?= $p['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted-muncak text-2xs">khusus superadmin</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php render_paginasi($halaman, $totalHalaman, fn (int $h): string => url_halaman('admin/pengguna.php', ['q' => $cari], $h)); ?>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
