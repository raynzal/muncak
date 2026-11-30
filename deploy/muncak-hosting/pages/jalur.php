<?php
/**
 * MUNCAK — Daftar jalur pendakian (publik).
 * Menampilkan seluruh jalur dari gunung aktif, dengan saringan per gunung,
 * status jalur, dan pencarian nama jalur/titik awal/gunung.
 */

require_once __DIR__ . '/../includes/functions.php';

$pdo = db_soft();

$filterGunung = (string) input('gunung', '', $_GET);
$filterStatus = (string) input('status', '', $_GET);
$cari         = trim((string) input('q', '', $_GET));

if (!in_array($filterStatus, ['buka', 'tutup'], true)) {
    $filterStatus = '';
}

$daftar  = [];
$gunung  = [];
$ringkas = ['total' => 0, 'buka' => 0, 'tutup' => 0];

if ($pdo !== null) {
    try {
        $gunung = $pdo->query(
            "SELECT slug, nama FROM gunung WHERE status = 'aktif' ORDER BY nama ASC"
        )->fetchAll();

        $where  = ["g.status = 'aktif'"];
        $params = [];

        if ($filterGunung !== '') {
            $where[]          = 'g.slug = ?';
            $params[]         = $filterGunung;
        }

        if ($filterStatus !== '') {
            $where[]  = 'j.status = ?';
            $params[] = $filterStatus;
        }

        if ($cari !== '') {
            $where[]      = '(j.nama LIKE ? OR g.nama LIKE ? OR j.titik_awal LIKE ?)';
            $kataKunci    = '%' . $cari . '%';
            $params[]     = $kataKunci;
            $params[]     = $kataKunci;
            $params[]     = $kataKunci;
        }

        $stmt = $pdo->prepare(
            'SELECT j.id, j.nama, j.titik_awal, j.jarak_km, j.estimasi_jam, j.kesulitan, j.status,
                    g.nama AS gunung_nama, g.slug AS gunung_slug, g.ketinggian_mdpl,
                    (SELECT COUNT(*) FROM kuota k
                      WHERE k.jalur_id = j.id AND k.tanggal >= CURDATE() AND k.status = \'buka\')
                    AS kuota_mendatang
               FROM jalur j
               JOIN gunung g ON g.id = j.gunung_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY g.ketinggian_mdpl IS NULL, g.ketinggian_mdpl DESC, j.nama ASC'
        );
        $stmt->execute($params);
        $daftar = $stmt->fetchAll();

        $ringkas = $pdo->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(j.status = 'buka'), 0)  AS buka,
                    COALESCE(SUM(j.status = 'tutup'), 0) AS tutup
               FROM jalur j
               JOIN gunung g ON g.id = j.gunung_id
              WHERE g.status = 'aktif'"
        )->fetch() ?: $ringkas;
    } catch (Throwable $e) {
        error_log('[MUNCAK][JALUR] ' . $e->getMessage());
    }
}

$labelKesulitan = ['mudah' => 'Mudah', 'sedang' => 'Sedang', 'sulit' => 'Sulit'];

$page_title = 'Jalur pendakian';
$page_desc  = 'Daftar jalur pendakian dari gunung-gunung di MUNCAK: titik awal, jarak, estimasi waktu, dan status jalur.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="row align-items-end g-3 mb-4">
            <div class="col-lg-7">
                <h1 data-aos="fade-up" class="section-title mb-1">Jalur pendakian</h1>
                <p data-aos="fade-up" class="section-lead mb-0">
                    <?php if ($daftar === []): ?>
                        Tidak ada jalur yang cocok dengan saringan ini.
                    <?php else: ?>
                        <?= e((string) count($daftar)) ?> jalur ditampilkan dari
                        <?= e((string) (int) $ringkas['total']) ?> jalur terdaftar
                        (<?= e((string) (int) $ringkas['buka']) ?> buka,
                        <?= e((string) (int) $ringkas['tutup']) ?> tutup).
                    <?php endif; ?>
                </p>
            </div>
            <div class="col-lg-5">
                <form method="get" action="<?= e(base_url('pages/jalur.php')) ?>" class="d-flex gap-2">
                    <?php if ($filterGunung !== ''): ?>
                        <input type="hidden" name="gunung" value="<?= e($filterGunung) ?>">
                    <?php endif; ?>
                    <?php if ($filterStatus !== ''): ?>
                        <input type="hidden" name="status" value="<?= e($filterStatus) ?>">
                    <?php endif; ?>
                    <input class="form-control" type="search" name="q" maxlength="60"
                           placeholder="Cari jalur, titik awal, atau gunung"
                           value="<?= e($cari) ?>" aria-label="Cari jalur pendakian">
                    <button class="btn btn-muncak" type="submit" aria-label="Cari">
                        <i class="ri-search-line"></i>
                    </button>
                </form>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-4">
                <form method="get" action="<?= e(base_url('pages/jalur.php')) ?>">
                    <?php if ($cari !== ''): ?>
                        <input type="hidden" name="q" value="<?= e($cari) ?>">
                    <?php endif; ?>
                    <?php if ($filterStatus !== ''): ?>
                        <input type="hidden" name="status" value="<?= e($filterStatus) ?>">
                    <?php endif; ?>
                    <label class="form-label" for="fGunung">Gunung</label>
                    <select class="form-select" id="fGunung" name="gunung" onchange="this.form.submit()">
                        <option value="">Semua gunung</option>
                        <?php foreach ($gunung as $g): ?>
                            <option value="<?= e((string) $g['slug']) ?>"
                                <?= $filterGunung === (string) $g['slug'] ? 'selected' : '' ?>>
                                <?= e((string) $g['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <noscript>
                        <button class="btn btn-outline-secondary btn-sm mt-2" type="submit">Terapkan</button>
                    </noscript>
                </form>
            </div>
        </div>

        <div data-aos="fade-up" class="filter-chips mb-4">
            <?php
            $tautan = function (array $ubah) use ($filterGunung, $filterStatus, $cari): string {
                $params = ['gunung' => $filterGunung, 'status' => $filterStatus, 'q' => $cari];
                $params = array_merge($params, $ubah);
                $params = array_filter($params, static fn ($v): bool => $v !== '' && $v !== null);
                return base_url('pages/jalur.php' . ($params === [] ? '' : '?' . http_build_query($params)));
            };
            ?>
            <a class="chip <?= $filterStatus === '' ? 'is-active' : '' ?>" href="<?= e($tautan(['status' => ''])) ?>">Semua status</a>
            <a class="chip <?= $filterStatus === 'buka' ? 'is-active' : '' ?>" href="<?= e($tautan(['status' => 'buka'])) ?>">Buka</a>
            <a class="chip <?= $filterStatus === 'tutup' ? 'is-active' : '' ?>" href="<?= e($tautan(['status' => 'tutup'])) ?>">Tutup</a>
        </div>

        <?php if ($daftar === []): ?>
            <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak text-center py-5">
                <i class="ri-signpost-line fs-3 text-muted-muncak d-block mb-2"></i>
                <p class="mb-1">Tidak ada jalur yang cocok dengan saringan ini.</p>
                <p class="text-muted-muncak mb-3" style="font-size:.9rem">
                    Coba ganti gunung, status, atau kata kunci pencarian.
                </p>
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('pages/jalur.php')) ?>">Atur ulang saringan</a>
            </div>
        <?php else: ?>
            <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak p-0">
                <div class="table-responsive">
                    <table class="table table-admin align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Jalur</th>
                                <th>Gunung</th>
                                <th>Titik awal</th>
                                <th class="text-end">Jarak</th>
                                <th class="text-end">Estimasi</th>
                                <th>Kesulitan</th>
                                <th>Status</th>
                                <th class="text-end">Kuota mendatang</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($daftar as $j): ?>
                            <tr>
                                <td class="fw-semibold"><?= e((string) $j['nama']) ?></td>
                                <td>
                                    <a href="<?= e(base_url('pages/detail-gunung.php?slug=' . urlencode((string) $j['gunung_slug']))) ?>">
                                        <?= e((string) $j['gunung_nama']) ?>
                                    </a>
                                    <?php if (!empty($j['ketinggian_mdpl'])): ?>
                                        <span class="text-muted-muncak" style="font-size:.8rem">
                                            <?= e((string) $j['ketinggian_mdpl']) ?> mdpl
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted-muncak" style="font-size:.9rem">
                                    <?= e($j['titik_awal'] !== null && $j['titik_awal'] !== '' ? (string) $j['titik_awal'] : '—') ?>
                                </td>
                                <td class="text-end" style="white-space:nowrap">
                                    <?= $j['jarak_km'] !== null ? e((string) $j['jarak_km']) . ' km' : '—' ?>
                                </td>
                                <td class="text-end" style="white-space:nowrap">
                                    <?= $j['estimasi_jam'] !== null ? e((string) $j['estimasi_jam']) . ' jam' : '—' ?>
                                </td>
                                <td>
                                    <?php if (!empty($j['kesulitan']) && isset($labelKesulitan[$j['kesulitan']])): ?>
                                        <?= e($labelKesulitan[$j['kesulitan']]) ?>
                                    <?php else: ?>
                                        <span class="text-muted-muncak">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $j['status'] === 'buka' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                        <?= $j['status'] === 'buka' ? 'Buka' : 'Tutup' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?= (int) $j['kuota_mendatang'] > 0
                                        ? e((string) (int) $j['kuota_mendatang']) . ' tanggal'
                                        : '<span class="text-muted-muncak">belum ada</span>' ?>
                                </td>
                                <td class="text-end" style="white-space:nowrap">
                                    <?php if ($j['status'] === 'buka' && (int) $j['kuota_mendatang'] > 0): ?>
                                        <a class="btn btn-sm btn-muncak" style="color:#fff"
                                           href="<?= e(base_url('pages/cek-kuota.php?jalur=' . (int) $j['id'])) ?>">
                                            Cek kuota
                                        </a>
                                    <?php else: ?>
                                        <a class="btn btn-sm btn-outline-secondary"
                                           href="<?= e(base_url('pages/detail-gunung.php?slug=' . urlencode((string) $j['gunung_slug']))) ?>">
                                            Detail
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <p class="text-muted-muncak mt-3 mb-0" style="font-size:.85rem">
                <i class="ri-information-line me-1"></i>
                Status jalur mengikuti data pengelola. Konfirmasi ulang kondisi jalur
                ke basecamp sebelum berangkat.
            </p>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
