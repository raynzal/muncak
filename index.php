<?php
/**
 * MUNCAK — Beranda.
 * Gaya mengikuti referensi desain: foto hero hangat, judul script, seksi gelap
 * hijau dengan aksen oranye. Angka statistik diambil dari database (bukan angka
 * karangan); bila database kosong, ditampilkan keadaan kosong yang jujur.
 */

require_once __DIR__ . '/includes/functions.php';

$statistik = ['gunung' => 0, 'jalur' => 0, 'kuota' => 0];
$populer   = [];

$pdo = db_soft();   // beranda tetap tampil walau database bermasalah

if ($pdo !== null) {
    try {
        $statistik['gunung'] = (int) $pdo->query("SELECT COUNT(*) FROM gunung WHERE status = 'aktif'")->fetchColumn();
        $statistik['jalur']  = (int) $pdo->query("SELECT COUNT(*) FROM jalur WHERE status = 'buka'")->fetchColumn();
        $statistik['kuota']  = (int) $pdo->query("SELECT COUNT(*) FROM kuota WHERE tanggal >= CURDATE() AND status = 'buka'")->fetchColumn();

        $stmt = $pdo->query(
            'SELECT g.nama, g.slug, g.provinsi, g.ketinggian_mdpl, g.gambar, g.rating,
                    COALESCE((
                        SELECT SUM(b.jumlah_peserta)
                          FROM booking b
                          JOIN jalur j ON j.id = b.jalur_id
                         WHERE j.gunung_id = g.id
                           AND ' . sql_menahan_kuota('b') . '
                    ), 0) AS pendaki
               FROM gunung g
              WHERE g.status = \'aktif\'
              ORDER BY pendaki DESC, g.nama ASC
              LIMIT 3'
        );
        $populer = $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[MUNCAK][BERANDA] ' . $e->getMessage());
    }
}

$page_title = 'Beranda';
$page_desc  = 'Informasi gunung, jalur pendakian, kuota, dan pemesanan tiket pendakian Indonesia.';
$body_class = 'page-landing';

$tips = [
    ['icon' => 'ri-search-line',            'judul' => 'Cari informasi jalur',    'teks' => 'Kenali jalur, tingkat kesulitan, dan estimasi waktu sebelum berangkat.'],
    ['icon' => 'ri-tent-line',          'judul' => 'Siapkan kebutuhan',       'teks' => 'Logistik, perlengkapan, dan obat pribadi disiapkan sejak awal.'],
    ['icon' => 'ri-heart-pulse-line',       'judul' => 'Jaga kondisi tubuh',      'teks' => 'Latihan ringan dan istirahat cukup beberapa hari sebelum mendaki.'],
    ['icon' => 'ri-flag-line',              'judul' => 'Berangkat dengan aman',   'teks' => 'Bawa identitas, surat sehat, dan ikuti arahan petugas basecamp.'],
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="hero-parallax" aria-hidden="true"></div>

    <div class="container hero-inner">
        <div class="hero-deco" aria-hidden="true">
            <span class="hero-deco-dot"></span>
            <span class="hero-deco-line"></span>
            <span class="hero-deco-dash"></span>
        </div>

        <h1 data-aos="fade-up" data-aos-duration="3000" class="hero-script">Jelajahi Gunung<br>di Indonesia</h1>
        <p data-aos="fade-up" data-aos-duration="3000" class="hero-lead">
            Jalur, kuota harian, dan pemesanan tiket pendakian dalam satu tempat —
            tanpa perlu antre di basecamp.
        </p>
        <div class="hero-actions">
            <a class="btn-pill" href="<?= e(base_url('pages/gunung.php')) ?>">
                Yuk lihat <i class="ri-arrow-right-line ms-1"></i>
            </a>
        </div>
    </div>

    <a class="hero-scroll" href="#sebaran" data-scroll="#sebaran" aria-label="Gulir ke bawah">
        <i class="ri-arrow-down-s-line"></i>
    </a>
</section>

<section class="mn-section" id="sebaran">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-start">

            <div class="col-lg-5">
                <h2 data-aos="fade-up" class="mn-title">Gunung di Indonesia<br>yang wajib dikunjungi</h2>
                <p data-aos="fade-up" class="mn-lead">
                    Data gunung, jalur, dan kuota dikelola langsung oleh pengelola
                    basecamp melalui panel admin MUNCAK.
                </p>

                <ul class="stat-stack">
                    <li data-aos="fade-up" data-aos-anchor-placement="top-center" class="stat-item">
                        <span class="stat-item-label">Gunung terdaftar</span>
                        <span class="stat-item-value"><?= e((string) $statistik['gunung']) ?></span>
                    </li>
                    <li data-aos="fade-up" data-aos-anchor-placement="top-center" class="stat-item">
                        <span class="stat-item-label">Jalur pendakian dibuka</span>
                        <span class="stat-item-value"><?= e((string) $statistik['jalur']) ?></span>
                    </li>
                    <li data-aos="fade-up" data-aos-anchor-placement="top-center" class="stat-item">
                        <span class="stat-item-label">Tanggal kuota dibuka</span>
                        <span class="stat-item-value"><?= e((string) $statistik['kuota']) ?></span>
                    </li>
                </ul>
            </div>

            <div class="col-lg-7">
                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="popular-card">
                    <div class="popular-head">
                        <div>
                            <h3 class="popular-title">Gunung paling diminati</h3>
                            <p class="popular-sub">Berdasarkan jumlah peserta pendakian yang terdaftar.</p>
                        </div>
                        <a class="link-aksen" href="<?= e(base_url('pages/gunung.php')) ?>">
                            Lihat semua <i class="ri-arrow-right-line"></i>
                        </a>
                    </div>

                    <?php if ($populer === []): ?>
                        <div data-aos="fade-up" class="popular-empty">
                            <i class="ri-triangle-line"></i>
                            <p class="mb-2">Belum ada gunung yang ditambahkan.</p>
                            <a class="link-aksen" href="<?= e(base_url('admin/login.php')) ?>">
                                Tambah dari panel admin <i class="ri-arrow-right-line"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <ul class="popular-list">
                            <?php foreach ($populer as $i => $g): ?>
                                <li data-aos="fade-up" data-aos-anchor-placement="top-center" class="popular-item">
                                    <span class="popular-thumb" aria-hidden="true">
                                        <?php if (!empty($g['gambar'])): ?>
                                            <img src="<?= e(base_url($g['gambar'])) ?>" width="640" height="420"
                                                 alt="Foto <?= e((string) $g['nama']) ?>" loading="lazy" decoding="async">
                                        <?php else: ?>
                                            <i class="ri-triangle-fill"></i>
                                        <?php endif; ?>
                                    </span>
                                    <div class="popular-body">
                                        <span class="popular-name"><?= e($g['nama']) ?></span>
                                        <span class="popular-meta">
                                            <?= e($g['provinsi'] ?: 'Indonesia') ?>
                                            <?php if (!empty($g['ketinggian_mdpl'])): ?>
                                                &middot; <?= e((string) $g['ketinggian_mdpl']) ?> mdpl
                                            <?php endif; ?>
                                            <?php if (!empty($g['rating'])): ?>
                                                &middot; <i class="ri-star-fill" style="color:var(--muncak-oranye)"></i>
                                                <?= e(number_format((float) $g['rating'], 1, ',', '.')) ?>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <span class="popular-count">
                                        <strong><?= e((string) (int) $g['pendaki']) ?></strong> pendaki
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>

<section class="mn-section mn-section--tight">
    <div class="container">
        <div class="mn-head">
            <div>
                <h2 data-aos="fade-up" class="mn-title mn-title--sm">Tips pendaki sebelum berangkat</h2>
                <p data-aos="fade-up" class="mn-lead mb-0">Empat langkah sederhana yang membuat pendakian lebih aman.</p>
            </div>
        </div>

        <div class="tips-grid">
            <?php foreach ($tips as $i => $tip): ?>
                <article data-aos="fade-up" data-aos-anchor-placement="top-center" class="tip-card">
                    <span class="tip-step"><?= e(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                    <span class="tip-icon"><i class="<?= e($tip['icon']) ?>"></i></span>
                    <h3 class="tip-title"><?= e($tip['judul']) ?></h3>
                    <p class="tip-text"><?= e($tip['teks']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="mn-section">
    <div class="container">
        <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="pack-card">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <span class="pack-eyebrow">Siap mendaki?</span>
                    <h2 data-aos="fade-up" class="mn-title mn-title--sm mb-2">Semua yang perlu kamu bawa, sudah jelas di awal</h2>
                    <p data-aos="fade-up" class="mn-lead mb-0">
                        Periksa persyaratan dan kuota sebelum mengisi formulir, agar
                        pendaftaran tidak tertahan di basecamp.
                    </p>
                </div>
                <div class="col-lg-6">
                    <ul class="pack-list">
                        <li><i class="ri-check-line"></i>Identitas pribadi &amp; surat keterangan sehat</li>
                        <li><i class="ri-check-line"></i>Informasi jalur dan estimasi waktu tempuh</li>
                        <li><i class="ri-check-line"></i>Kuota harian per jalur, diperbarui dari data booking</li>
                        <li><i class="ri-check-line"></i>Kode booking untuk memeriksa status pendaftaran</li>
                    </ul>
                    <div class="pack-actions">
                        <a class="btn btn-muncak" href="<?= e(base_url('pages/gunung.php')) ?>">
                            Mulai pendakian <i class="ri-arrow-right-line ms-1"></i>
                        </a>
                        <a class="btn btn-outline-light" href="<?= e(base_url('pages/cek-kuota.php')) ?>">
                            Cek kuota
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
