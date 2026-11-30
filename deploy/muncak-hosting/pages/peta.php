<?php
/**
 * MUNCAK — Peta sebaran gunung.
 *
 * Peta digambar sebagai SVG dari koordinat di database (bukan menyematkan tile
 * dari layanan peta luar), supaya halaman tetap berjalan tanpa API eksternal
 * dan tetap tampil walau koneksi lambat. Posisi bersifat sketsa.
 */

require_once __DIR__ . '/../includes/functions.php';

$pdo = db_soft();

$daftar = [];
if ($pdo !== null) {
    try {
        $stmt = $pdo->query(
            "SELECT nama, slug, provinsi, ketinggian_mdpl, kategori, latitude, longitude
               FROM gunung
              WHERE status = 'aktif' AND latitude IS NOT NULL AND longitude IS NOT NULL
              ORDER BY latitude DESC, longitude ASC"
        );
        $daftar = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[MUNCAK][PETA] ' . $e->getMessage());
    }
}

// Kotak batas peta: cukup untuk seluruh gunung di Jawa Tengah + sekitarnya.
$latMin = -7.95;
$latMaks = -6.35;
$lonMin = 108.85;
$lonMaks = 111.65;

$lebar = 900;
$tinggi = 700;
$pad   = 56;

/**
 * Ubah koordinat menjadi titik pada kanvas SVG.
 * Sumbu Y dibalik karena lintang selatan makin kecil ke utara.
 */
$keKanvas = static function (float $lat, float $lon) use ($latMin, $latMaks, $lonMin, $lonMaks, $lebar, $tinggi, $pad): array {
    $x = $pad + (($lon - $lonMin) / ($lonMaks - $lonMin)) * ($lebar - 2 * $pad);
    $y = $pad + (($latMaks - $lat) / ($latMaks - $latMin)) * ($tinggi - 2 * $pad);

    return [round($x, 1), round($y, 1)];
};

$titik = [];
foreach ($daftar as $i => $g) {
    [$x, $y] = $keKanvas((float) $g['latitude'], (float) $g['longitude']);
    $titik[] = ['no' => $i + 1, 'x' => $x, 'y' => $y, 'ax' => $x, 'ay' => $y, 'data' => $g];
}

/*
 * Beberapa gunung berdekatan (mis. kluster Dieng) sehingga penandanya saling
 * menutup. Penanda digeser sedikit dengan dorongan sederhana sampai jarak
 * minimum tercapai; posisi asli tetap ditandai titik kecil dan disambung garis.
 */
$jarakMinimum = 36.0;
for ($putaran = 0; $putaran < 250; $putaran++) {
    $adaGeser = false;

    for ($i = 0; $i < count($titik); $i++) {
        for ($j = $i + 1; $j < count($titik); $j++) {
            $dx = $titik[$j]['ax'] - $titik[$i]['ax'];
            $dy = $titik[$j]['ay'] - $titik[$i]['ay'];
            $jarak = sqrt($dx * $dx + $dy * $dy);

            if ($jarak >= $jarakMinimum) {
                continue;
            }

            if ($jarak < 0.01) {
                $dx    = 0.7;
                $dy    = 0.4;
                $jarak = 0.81;
            }

            $dorong = ($jarakMinimum - $jarak) / 2;
            $ux     = $dx / $jarak;
            $uy     = $dy / $jarak;

            $titik[$i]['ax'] -= $ux * $dorong;
            $titik[$i]['ay'] -= $uy * $dorong;
            $titik[$j]['ax'] += $ux * $dorong;
            $titik[$j]['ay'] += $uy * $dorong;
            $adaGeser = true;
        }
    }

    if (!$adaGeser) {
        break;
    }
}

// Jaga penanda tetap di dalam bidang peta.
foreach ($titik as $k => $t) {
    $titik[$k]['ax'] = round(min($lebar - $pad - 18, max($pad + 18, $t['ax'])), 1);
    $titik[$k]['ay'] = round(min($tinggi - $pad - 18, max($pad + 18, $t['ay'])), 1);
}

// Garis bantu (grid) tiap 0,5° lintang dan 0,5° bujur.
$grid = ['lat' => [], 'lon' => []];
for ($lat = -6.5; $lat >= -7.9; $lat -= 0.5) {
    [$x, $y] = $keKanvas((float) $lat, $lonMin);
    $grid['lat'][] = ['y' => $y, 'label' => number_format(abs($lat), 1) . '° LS'];
}
for ($lon = 109.0; $lon <= 111.5; $lon += 0.5) {
    [$x, $y] = $keKanvas($latMaks, (float) $lon);
    $grid['lon'][] = ['x' => $x, 'label' => number_format($lon, 1) . '° BT'];
}

$page_title = 'Peta gunung';
$page_desc  = 'Sebaran gunung di MUNCAK pada sketsa peta Jawa Tengah beserta koordinat puncaknya.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="row align-items-end g-3 mb-4">
            <div class="col-lg-8">
                <h1 data-aos="fade-up" class="section-title mb-1">Peta sebaran gunung</h1>
                <p data-aos="fade-up" class="section-lead mb-0">
                    Sketsa posisi <?= e((string) count($titik)) ?> gunung berdasarkan koordinat puncak.
                    Klik penanda atau daftar di samping untuk membuka detail gunung.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a class="btn btn-outline-secondary" href="<?= e(base_url('pages/jalur.php')) ?>">
                    <i class="ri-signpost-line me-1"></i>Lihat daftar jalur
                </a>
            </div>
        </div>

        <?php if ($titik === []): ?>
            <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak text-center py-5">
                <i class="ri-map-2-line fs-3 text-muted-muncak d-block mb-2"></i>
                <p class="mb-1">Belum ada gunung dengan koordinat yang bisa dipetakan.</p>
                <p class="text-muted-muncak mb-3" style="font-size:.9rem">
                    Isi kolom lintang dan bujur di Admin → Gunung untuk menampilkannya di sini.
                </p>
                <a class="btn btn-sm btn-muncak" href="<?= e(base_url('pages/gunung.php')) ?>">Lihat daftar gunung</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <div class="col-lg-8">
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak p-2 p-md-3">
                        <svg class="peta-sketsa" viewBox="0 0 <?= $lebar ?> <?= $tinggi ?>"
                             role="img" aria-labelledby="petaJudul petaKeterangan">
                            <title id="petaJudul">Sketsa sebaran gunung di Jawa Tengah</title>
                            <desc id="petaKeterangan">
                                Peta skematis berisi <?= e((string) count($titik)) ?> penanda gunung
                                dengan nomor yang sama seperti daftar di samping peta.
                            </desc>

                            <rect x="0" y="0" width="<?= $lebar ?>" height="<?= $tinggi ?>" rx="14"
                                  fill="#0b1d12"></rect>

                            <?php foreach ($grid['lat'] as $g): ?>
                                <line x1="<?= $pad ?>" y1="<?= $g['y'] ?>" x2="<?= $lebar - $pad ?>" y2="<?= $g['y'] ?>"
                                      stroke="rgba(232,134,46,.10)" stroke-width="1"></line>
                                <text x="<?= $pad - 10 ?>" y="<?= $g['y'] + 4 ?>" text-anchor="end"
                                      font-size="12" fill="rgba(240,234,220,.45)"><?= e($g['label']) ?></text>
                            <?php endforeach; ?>

                            <?php foreach ($grid['lon'] as $g): ?>
                                <line x1="<?= $g['x'] ?>" y1="<?= $pad ?>" x2="<?= $g['x'] ?>" y2="<?= $tinggi - $pad ?>"
                                      stroke="rgba(232,134,46,.10)" stroke-width="1"></line>
                                <text x="<?= $g['x'] ?>" y="<?= $tinggi - $pad + 20 ?>" text-anchor="middle"
                                      font-size="12" fill="rgba(240,234,220,.45)"><?= e($g['label']) ?></text>
                            <?php endforeach; ?>

                            <text x="<?= $lebar / 2 ?>" y="26" text-anchor="middle"
                                  font-size="13" fill="rgba(240,234,220,.5)">Laut Jawa</text>
                            <text x="<?= $lebar / 2 ?>" y="<?= $tinggi - 12 ?>" text-anchor="middle"
                                  font-size="13" fill="rgba(240,234,220,.5)">Samudra Hindia</text>

                            <?php foreach ($titik as $t): ?>
                                <?php
                                $nama  = (string) $t['data']['nama'];
                                $taut  = base_url('pages/detail-gunung.php?slug=' . urlencode((string) $t['data']['slug']));
                                $judul = $nama . (!empty($t['data']['ketinggian_mdpl'])
                                    ? ' — ' . (int) $t['data']['ketinggian_mdpl'] . ' mdpl'
                                    : '');
                                $bergeser = abs($t['ax'] - $t['x']) > 0.5 || abs($t['ay'] - $t['y']) > 0.5;
                                ?>
                                <?php if ($bergeser): ?>
                                    <line x1="<?= $t['x'] ?>" y1="<?= $t['y'] ?>" x2="<?= $t['ax'] ?>" y2="<?= $t['ay'] ?>"
                                          stroke="rgba(232,134,46,.55)" stroke-width="1.5"></line>
                                    <circle cx="<?= $t['x'] ?>" cy="<?= $t['y'] ?>" r="3"
                                            fill="rgba(232,134,46,.85)"></circle>
                                <?php endif; ?>
                                <a href="<?= e($taut) ?>" class="peta-pin">
                                    <title><?= e($judul) ?></title>
                                    <circle cx="<?= $t['ax'] ?>" cy="<?= $t['ay'] ?>" r="14"
                                            fill="#e8862e" stroke="#0b1d12" stroke-width="3"></circle>
                                    <text x="<?= $t['ax'] ?>" y="<?= $t['ay'] + 4.5 ?>" text-anchor="middle"
                                          font-size="13" font-weight="700" fill="#0b1d12"><?= e((string) $t['no']) ?></text>
                                </a>
                            <?php endforeach; ?>
                        </svg>
                    </div>

                    <p class="text-muted-muncak mt-3 mb-0" style="font-size:.85rem">
                        <i class="ri-information-line me-1"></i>
                        Peta ini sketsa posisi relatif dari koordinat puncak, bukan peta topografi
                        atau navigasi. Untuk pendakian, gunakan peta resmi dan ikuti arahan basecamp.
                    </p>
                </div>

                <div class="col-lg-4">
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak p-0">
                        <div class="p-3 pb-2">
                            <h2 class="h6 mb-0">Daftar penanda</h2>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-admin peta-daftar align-middle mb-0">
                                <tbody>
                                <?php foreach ($titik as $t): ?>
                                    <tr>
                                        <td style="width:44px">
                                            <span class="peta-pin-nomor"><?= e((string) $t['no']) ?></span>
                                        </td>
                                        <td>
                                            <a class="fw-semibold"
                                               href="<?= e(base_url('pages/detail-gunung.php?slug=' . urlencode((string) $t['data']['slug']))) ?>">
                                                <?= e((string) $t['data']['nama']) ?>
                                            </a>
                                            <span class="d-block text-muted-muncak" style="font-size:.8rem">
                                                <?= e((string) ($t['data']['provinsi'] ?: 'Indonesia')) ?>
                                            </span>
                                        </td>
                                        <td class="text-end" style="white-space:nowrap">
                                            <?php if (!empty($t['data']['ketinggian_mdpl'])): ?>
                                                <?= e((string) $t['data']['ketinggian_mdpl']) ?> m
                                            <?php else: ?>
                                                <span class="text-muted-muncak">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
