<?php
/**
 * MUNCAK — Admin: verifikasi dokumen pendaki.
 * Berkas TIDAK dapat diakses langsung; unduhan lewat admin/dokumen-unduh.php.
 */

require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pdo    = db();
$admin  = current_admin();
$errors = [];

if (is_post()) {
    csrf_require();
    $aksi = (string) input('aksi', '');

    if ($aksi === 'verifikasi') {
        $id      = (int) input('id', '0');
        $status  = (string) input('status_dokumen', '');
        $catatan = (string) input('catatan_admin', '');

        if (!in_array($status, ['disetujui', 'ditolak'], true)) {
            $errors[] = 'Status dokumen tidak dikenal.';
        }

        if (mb_strlen($catatan) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        if ($status === 'ditolak' && $catatan === '') {
            $errors[] = 'Alasan wajib diisi bila menolak dokumen.';
        }

        if ($errors === []) {
            $stmt = $pdo->prepare('SELECT id FROM dokumen WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);

            if (!$stmt->fetchColumn()) {
                $errors[] = 'Dokumen tidak ditemukan.';
            } else {
                $upd = $pdo->prepare(
                    'UPDATE dokumen SET status = :status, catatan_admin = :catatan WHERE id = :id'
                );
                $upd->execute([
                    'status'  => $status,
                    'catatan' => $catatan === '' ? null : $catatan,
                    'id'      => $id,
                ]);

                flash('sukses', 'Dokumen #' . $id . ' ditandai "' . $status . '".');
                redirect('admin/dokumen.php' . (input('kembali', '') !== '' ? '?' . input('kembali', '') : ''));
            }
        }
    }

    // Setujui banyak dokumen sekaligus (hanya yang masih menunggu).
    if ($aksi === 'massal_setujui' || $aksi === 'massal_tolak') {
        $ids    = $_POST['ids'] ?? [];
        $ids    = is_array($ids)
            ? array_values(array_unique(array_filter(array_map('intval', $ids))))
            : [];
        $tolak  = $aksi === 'massal_tolak';
        $alasan = trim((string) input('alasan_massal', ''));

        if ($ids === []) {
            $errors[] = 'Centang minimal satu dokumen yang akan '
                . ($tolak ? 'ditolak.' : 'disetujui.');
        } elseif (count($ids) > 100) {
            $errors[] = 'Maksimal 100 dokumen sekali proses.';
        } elseif ($tolak && $alasan === '') {
            $errors[] = 'Alasan penolakan wajib diisi (berlaku untuk semua dokumen terpilih).';
        } elseif (mb_strlen($alasan) > 255) {
            $errors[] = 'Alasan penolakan maksimal 255 karakter.';
        } else {
            try {
                $in = implode(',', array_fill(0, count($ids), '?'));

                if ($tolak) {
                    $sql = "UPDATE dokumen
                               SET status = 'ditolak', catatan_admin = ?
                             WHERE id IN ($in) AND status = 'menunggu'";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(array_merge([$alasan], $ids));
                    $jumlah = $stmt->rowCount();
                    $pesan  = $jumlah . ' dokumen ditolak sekaligus.';
                } else {
                    $sql = "UPDATE dokumen
                               SET status = 'disetujui', catatan_admin = NULL
                             WHERE id IN ($in) AND status = 'menunggu'";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($ids);
                    $jumlah = $stmt->rowCount();
                    $pesan  = $jumlah . ' dokumen disetujui sekaligus.';
                }

                flash($jumlah > 0 ? 'sukses' : 'info', $jumlah > 0
                    ? $pesan
                    : 'Tidak ada dokumen menunggu yang cocok dengan pilihanmu.');
                redirect('admin/dokumen.php' . ($fStatus !== '' ? '?status=' . urlencode($fStatus) : ''));
            } catch (Throwable $e) {
                error_log('[MUNCAK][DOKUMEN MASSAL] ' . $e->getMessage());
                $errors[] = 'Aksi massal dokumen gagal diproses. Coba lagi.';
            }
        }
    }
}

$fStatus = (string) input('status', 'menunggu', $_GET);
if (!in_array($fStatus, ['menunggu', 'disetujui', 'ditolak', ''], true)) {
    $fStatus = 'menunggu';
}

$sqlDasar = ' FROM dokumen d
          JOIN booking b ON b.id = d.booking_id
          JOIN jalur j ON j.id = b.jalur_id
          JOIN gunung g ON g.id = j.gunung_id
     LEFT JOIN peserta p ON p.id = d.peserta_id';
$param = [];

if ($fStatus !== '') {
    $sqlDasar .= ' WHERE d.status = ?';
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
    'SELECT d.*, b.kode_booking, b.nama_pemesan, b.id AS booking_id,
            j.nama AS jalur_nama, g.nama AS gunung_nama, p.nama AS peserta_nama'
    . $sqlDasar
    . ' ORDER BY d.created_at DESC LIMIT ' . $perHalaman
    . ' OFFSET ' . (($halaman - 1) * $perHalaman)
);
$stmt->execute($param);
$daftar = $stmt->fetchAll();

$hitung = [];
foreach ($pdo->query('SELECT status, COUNT(*) AS jumlah FROM dokumen GROUP BY status')->fetchAll() as $r) {
    $hitung[(string) $r['status']] = (int) $r['jumlah'];
}

$page_title = 'Kelola Dokumen';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Kelola Dokumen</h1>
                <p class="text-muted-muncak mb-0 text-md">
                    Menunggu: <?= e((string) ($hitung['menunggu'] ?? 0)) ?> &middot;
                    Disetujui: <?= e((string) ($hitung['disetujui'] ?? 0)) ?> &middot;
                    Ditolak: <?= e((string) ($hitung['ditolak'] ?? 0)) ?>
                </p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('admin/dashboard.php')) ?>">
                <i class="ri-arrow-left-line me-1"></i>Dashboard
            </a>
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

        <div class="filter-chips mb-3">
            <?php
            $tab = [
                'menunggu'  => 'Menunggu',
                'disetujui' => 'Disetujui',
                'ditolak'   => 'Ditolak',
                ''          => 'Semua',
            ];
            foreach ($tab as $nilai => $label):
                ?>
                <a class="chip <?= $fStatus === $nilai ? 'is-active' : '' ?>"
                   href="<?= e(base_url('admin/dokumen.php' . ($nilai === '' ? '' : '?status=' . $nilai))) ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php
        $adaBisaMassal = false;
        foreach ($daftar as $dCek) {
            if ((string) $dCek['status'] === 'menunggu') {
                $adaBisaMassal = true;
                break;
            }
        }
        ?>

        <?php if ($adaBisaMassal): ?>
            <form id="formMassalDok" method="post" action="<?= e(base_url('admin/dokumen.php')) ?>"
                  class="d-flex flex-wrap align-items-center gap-2 mb-3" data-massal>
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-muncak" type="submit" name="aksi" value="massal_setujui">
                    <i class="ri-check-double-line me-1"></i>Setujui terpilih
                </button>
                <button class="btn btn-sm btn-outline-danger" type="submit" name="aksi" value="massal_tolak">
                    <i class="ri-close-circle-line me-1"></i>Tolak terpilih
                </button>
                <label class="visually-hidden" for="alasan_massal">Alasan penolakan</label>
                <input class="form-control form-control-sm" id="alasan_massal" name="alasan_massal"
                       type="text" maxlength="255" placeholder="Alasan bila menolak (wajib)"
                       style="max-width:240px">
                <span class="text-muted-muncak text-sm" data-massal-jumlah>0 dipilih</span>
                <span class="text-muted-muncak text-xs ms-2">
                    Hanya dokumen berstatus menunggu yang diproses.
                </span>
            </form>
        <?php endif; ?>

        <div class="card-muncak p-0">
            <div class="table-responsive">
                <table class="table table-admin align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:36px"><span class="visually-hidden">Pilih</span></th>
                            <th>Berkas</th>
                            <th>Booking</th>
                            <th>Gunung / Jalur</th>
                            <th class="text-end">Ukuran</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($daftar === []): ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <i class="ri-file-shield-2-line"></i>
                                    <p class="empty-state-judul">Tidak ada dokumen</p>
                                    <p class="empty-state-teks">Belum ada dokumen pada saringan ini. Coba tab lain.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftar as $d): ?>
                            <tr>
                                <td>
                                    <?php if ((string) $d['status'] === 'menunggu'): ?>
                                        <input class="form-check-input" type="checkbox" name="ids[]"
                                               value="<?= (int) $d['id'] ?>" form="formMassalDok"
                                               aria-label="Pilih dokumen <?= e((string) $d['nama_asli']) ?>">
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="d-block fw-semibold text-sm">
                                        <?= e(DOKUMEN_JENIS[$d['jenis']] ?? (string) $d['jenis']) ?>
                                    </span>
                                    <span class="text-muted-muncak text-2xs">
                                        <?= e((string) $d['nama_asli']) ?>
                                    </span>
                                    <?php if (!empty($d['peserta_nama'])): ?>
                                        <span class="d-block text-muted-muncak text-2xs">
                                            <i class="ri-user-line me-1"></i><?= e((string) $d['peserta_nama']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-sm">
                                    <a href="<?= e(base_url('admin/booking.php?id=' . (int) $d['booking_id'])) ?>">
                                        <?= e((string) $d['kode_booking']) ?>
                                    </a>
                                    <br><span class="text-muted-muncak"><?= e((string) $d['nama_pemesan']) ?></span>
                                </td>
                                <td class="text-sm">
                                    <?= e((string) $d['gunung_nama']) ?><br>
                                    <span class="text-muted-muncak"><?= e((string) $d['jalur_nama']) ?></span>
                                </td>
                                <td class="text-end text-sm">
                                    <?= e(number_format((int) $d['ukuran'] / 1024, 0, ',', '.')) ?> KB
                                </td>
                                <td>
                                    <span class="badge <?= $d['status'] === 'disetujui' ? 'text-bg-success' : ($d['status'] === 'ditolak' ? 'text-bg-danger' : 'text-bg-warning') ?>">
                                        <?= e((string) $d['status']) ?>
                                    </span>
                                    <?php if (!empty($d['catatan_admin'])): ?>
                                        <span class="d-block text-muted-muncak text-2xs">
                                            <?= e((string) $d['catatan_admin']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                            <div class="table-aksi">
                                                <a class="btn btn-sm btn-outline-secondary"
                                                   href="<?= e(base_url('admin/dokumen-unduh.php?id=' . (int) $d['id'])) ?>"
                                                   title="Unduh" aria-label="Unduh berkas <?= e(DOKUMEN_JENIS[$d['jenis']] ?? (string) $d['jenis']) ?>">
                                                    <i class="ri-download-2-line"></i>
                                                </a>

                                        <form method="post" action="<?= e(base_url('admin/dokumen.php')) ?>" class="m-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="verifikasi">
                                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                            <input type="hidden" name="status_dokumen" value="disetujui">
                                            <input type="hidden" name="kembali" value="status=<?= e($fStatus) ?>">
                                            <button class="btn btn-sm btn-outline-success" type="submit" title="Setujui" aria-label="Setujui dokumen">
                                                <i class="ri-check-line"></i>
                                            </button>
                                        </form>

                                        <form method="post" action="<?= e(base_url('admin/dokumen.php')) ?>" class="m-0 d-flex gap-1">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="verifikasi">
                                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                            <input type="hidden" name="status_dokumen" value="ditolak">
                                            <input type="hidden" name="kembali" value="status=<?= e($fStatus) ?>">
                                            <input class="form-control form-control-sm" name="catatan_admin"
                                                   type="text" maxlength="255" placeholder="alasan tolak"
                                                   aria-label="Alasan menolak dokumen" style="min-width:9rem">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="Tolak" aria-label="Tolak dokumen">
                                                <i class="ri-close-line"></i>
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
                Menampilkan <?= e((string) count($daftar)) ?> dari <?= e((string) $totalBaris) ?> dokumen.
                Berkas hanya dapat diunduh lewat panel ini.
            </p>
            <?php render_paginasi($halaman, $totalHalaman, static function (int $ke) use ($fStatus): string {
                return url_halaman('admin/dokumen.php', ['status' => $fStatus], $ke);
            }, 'Halaman daftar dokumen'); ?>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
