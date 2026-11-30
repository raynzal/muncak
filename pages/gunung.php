<?php
/**
 * MUNCAK — Daftar gunung (publik).
 * Filter kategori + pencarian nama. Data hanya gunung berstatus aktif.
 */

require_once __DIR__ . '/../includes/functions.php';

$pdo = db_soft();

$kategori = (string) input('kategori', '', $_GET);
if (!isset(GUNUNG_KATEGORI[$kategori])) {
    $kategori = '';
}

$cari = (string) input('q', '', $_GET);
if (mb_strlen($cari) > 60) {
    $cari = mb_substr($cari, 0, 60);
}

$daftar = [];

if ($pdo !== null) {
    try {
        $sql = "SELECT g.*, COUNT(j.id) AS jumlah_jalur
                  FROM gunung g
                  LEFT JOIN jalur j ON j.gunung_id = g.id AND j.status = 'buka'
                 WHERE g.status = 'aktif'";
        $param = [];

        if ($kategori !== '') {
            $sql .= ' AND g.kategori = ?';
            $param[] = $kategori;
        }

        if ($cari !== '') {
            $sql .= ' AND (g.nama LIKE ? OR g.lokasi LIKE ? OR g.provinsi LIKE ?)';
            $like = '%' . $cari . '%';
            $param[] = $like;
            $param[] = $like;
            $param[] = $like;
        }

        $sql .= ' GROUP BY g.id
                  ORDER BY g.kategori ASC, g.ketinggian_mdpl IS NULL, g.ketinggian_mdpl DESC, g.nama ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($param);
        $daftar = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[MUNCAK][GUNUNG] ' . $e->getMessage());
    }
}

$judulKategori = $kategori !== '' ? GUNUNG_KATEGORI[$kategori] : 'Semua gunung';

$page_title = 'Gunung';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="row align-items-end g-3 mb-4">
            <div class="col-lg-7">
                <h1 data-aos="fade-up" class="section-title mb-1"><?= e($judulKategori) ?></h1>
                <p data-aos="fade-up" class="section-lead mb-0">
                    <?= e((string) count($daftar)) ?> gunung ditemukan.
                    Pilih gunung untuk melihat jalur pendakiannya.
                </p>
            </div>
            <div class="col-lg-5">
                <form method="get" action="<?= e(base_url('pages/gunung.php')) ?>" class="d-flex gap-2">
                    <?php if ($kategori !== ''): ?>
                        <input type="hidden" name="kategori" value="<?= e($kategori) ?>">
                    <?php endif; ?>
                    <input class="form-control" type="search" name="q" maxlength="60"
                           placeholder="Cari gunung atau daerah" value="<?= e($cari) ?>">
                    <button class="btn btn-muncak" type="submit"><i class="ri-search-line"></i></button>
                </form>
            </div>
        </div>

        <div data-aos="fade-up" class="filter-chips mb-4">
            <?php
            $tautanSemua = base_url('pages/gunung.php' . ($cari !== '' ? '?q=' . urlencode($cari) : ''));
            ?>
            <a class="chip <?= $kategori === '' ? 'is-active' : '' ?>" href="<?= e($tautanSemua) ?>">Semua</a>
            <?php foreach (GUNUNG_KATEGORI as $nilai => $label): ?>
                <?php
                $params = ['kategori' => $nilai];
                if ($cari !== '') {
                    $params['q'] = $cari;
                }
                ?>
                <a class="chip <?= $kategori === $nilai ? 'is-active' : '' ?>"
                   href="<?= e(base_url('pages/gunung.php?' . http_build_query($params))) ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($daftar === []): ?>
            <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak text-center py-5">
                <i class="ri-triangle-line fs-3 text-muted-muncak d-block mb-2"></i>
                <p class="mb-1">Tidak ada gunung yang cocok dengan pencarian ini.</p>
                <p class="text-muted-muncak mb-0" style="font-size:.9rem">
                    Coba kata kunci lain atau pilih kategori "Semua".
                </p>
            </div>
        <?php else: ?>
            <div class="row g-3 g-lg-4">
                <?php $palet = [
                    'linear-gradient(135deg,#0f2417 0%,#2f6a48 100%)',
                    'linear-gradient(210deg,#1b3a2e 0%,#4a8f66 100%)',
                    'linear-gradient(160deg,#234034 0%,#6b9c74 100%)',
                    'linear-gradient(300deg,#14291b 0%,#3a7a56 100%)',
                    'linear-gradient(120deg,#1d3320 0%,#7aa06a 100%)',
                    'linear-gradient(240deg,#0d2016 0%,#58806a 100%)',
                ]; ?>
                <?php foreach ($daftar as $g): ?>
                    <?php $mediaStyle = $palet[abs(crc32((string) $g['slug'])) % count($palet)]; ?>
                    <div class="col-sm-6 col-lg-4">
                        <a data-aos="fade-up" data-aos-anchor-placement="top-center" class="gunung-card" href="<?= e(base_url('pages/detail-gunung.php?slug=' . urlencode((string) $g['slug']))) ?>">
                            <span class="gunung-media" style="background-image:<?= e($mediaStyle) ?>">
                                <span class="gunung-badge"><?= e(label_kategori_gunung((string) $g['kategori'])) ?></span>
                                <?php if (!empty($g['gambar'])): ?>
                                    <img src="<?= e(base_url((string) $g['gambar'])) ?>" width="640" height="420"
                                         alt="Foto <?= e((string) $g['nama']) ?>, <?= e($g['lokasi'] ?: ($g['provinsi'] ?: 'Indonesia')) ?>"
                                         loading="lazy" decoding="async">
                                <?php else: ?>
                                    <i class="ri-triangle-fill"></i>
                                <?php endif; ?>
                            </span>

                            <span class="gunung-body">
                                <h2 class="gunung-name"><?= e((string) $g['nama']) ?></h2>
                                <span class="gunung-meta">
                                    <i class="ri-map-pin-line me-1"></i><?= e($g['lokasi'] ?: ($g['provinsi'] ?: 'Indonesia')) ?>
                                </span>

                                <?php if (!empty($g['rating'])): ?>
                                    <span class="gunung-rating">
                                        <i class="ri-star-fill"></i>
                                        <?= e(number_format((float) $g['rating'], 1, ',', '.')) ?>
                                        <?php if (!empty($g['rating_jumlah'])): ?>
                                            <span class="text-muted-muncak">
                                                (<?= e(number_format((int) $g['rating_jumlah'], 0, ',', '.')) ?>)
                                            </span>
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>

                                <span class="gunung-footer">
                                    <span>
                                        <?php if (!empty($g['ketinggian_mdpl'])): ?>
                                            <i class="ri-triangle-line me-1"></i><?= e((string) $g['ketinggian_mdpl']) ?> mdpl
                                        <?php else: ?>
                                            <span class="text-muted-muncak" style="font-size:.78rem">Ketinggian belum diisi</span>
                                        <?php endif; ?>
                                    </span>
                                    <span><?= e((string) $g['jumlah_jalur']) ?> jalur</span>
                                </span>
                            </span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
