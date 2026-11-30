<?php
/**
 * MUNCAK — Detail gunung (publik).
 * Menampilkan profil gunung dan daftar jalur pendakiannya.
 */

require_once __DIR__ . '/../includes/functions.php';

$pdo  = db_soft();
$slug = (string) input('slug', '', $_GET);

$gunung = null;
$jalur  = [];

if ($pdo !== null && $slug !== '') {
    try {
        $stmt = $pdo->prepare("SELECT * FROM gunung WHERE slug = ? AND status = 'aktif' LIMIT 1");
        $stmt->execute([$slug]);
        $gunung = $stmt->fetch() ?: null;

        if ($gunung !== null) {
            $stmt = $pdo->prepare(
                'SELECT * FROM jalur WHERE gunung_id = ? ORDER BY status ASC, nama ASC'
            );
            $stmt->execute([(int) $gunung['id']]);
            $jalur = $stmt->fetchAll();
        }
    } catch (Throwable $e) {
        error_log('[MUNCAK][DETAIL] ' . $e->getMessage());
    }
}

$kesulitanLabel = [
    'mudah'  => 'Mudah',
    'sedang' => 'Sedang',
    'sulit'  => 'Sulit',
];

if ($gunung === null) {
    $page_title = 'Gunung tidak ditemukan';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <section data-aos="fade-up" class="halaman-kosong">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7 text-center">
                    <h1 data-aos="fade-up" class="section-title mb-2">Gunung tidak ditemukan</h1>
                    <p class="text-muted-muncak mb-4">
                        Data gunung yang kamu cari tidak tersedia atau sudah dinonaktifkan.
                    </p>
                    <a class="btn btn-muncak" href="<?= e(base_url('pages/gunung.php')) ?>">
                        <i class="ri-arrow-left-line me-1"></i>Lihat daftar gunung
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    return;
}

$page_title = (string) $gunung['nama'];
$page_desc  = mb_substr((string) ($gunung['deskripsi'] ?: APP_TAGLINE), 0, 150);
$og_gambar  = $gunung['gambar'] ?? null;   // pratinjau tautan memakai foto gunung

require_once __DIR__ . '/../includes/header.php';
?>

<section class="detail-hero">
    <div class="container">
        <a class="link-aksen d-inline-block mb-3" href="<?= e(base_url('pages/gunung.php')) ?>">
            <i class="ri-arrow-left-line me-1"></i>Daftar gunung
        </a>

        <span class="gunung-badge position-static d-inline-block mb-2">
            <?= e(label_kategori_gunung((string) $gunung['kategori'])) ?>
        </span>

        <h1 data-aos="fade-up" data-aos-duration="3000" class="detail-title"><?= e((string) $gunung['nama']) ?></h1>

        <div data-aos="fade-up" class="detail-meta">
            <span><i class="ri-map-pin-line me-1"></i><?= e($gunung['lokasi'] ?: '-') ?><?= $gunung['provinsi'] ? ', ' . e((string) $gunung['provinsi']) : '' ?></span>
            <?php if (!empty($gunung['ketinggian_mdpl'])): ?>
                <span><i class="ri-triangle-line me-1"></i><?= e((string) $gunung['ketinggian_mdpl']) ?> mdpl</span>
            <?php endif; ?>
            <?php if (!empty($gunung['rating'])): ?>
                <span>
                    <i class="ri-star-fill me-1" style="color:var(--muncak-oranye-terang)"></i>
                    <?= e(number_format((float) $gunung['rating'], 1, ',', '.')) ?>
                    <?php if (!empty($gunung['rating_jumlah'])): ?>
                        (<?= e(number_format((int) $gunung['rating_jumlah'], 0, ',', '.')) ?> ulasan)
                    <?php endif; ?>
                </span>
            <?php endif; ?>
            <span><i class="ri-signpost-line me-1"></i><?= e((string) count($jalur)) ?> jalur</span>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4 g-lg-5">

            <div class="col-lg-7">
                <h2 data-aos="fade-up" class="section-title h4 mb-2">Tentang <?= e((string) $gunung['nama']) ?></h2>
                <p class="text-muted-muncak" style="line-height:1.75">
                    <?= nl2br(e((string) ($gunung['deskripsi'] ?: 'Deskripsi belum tersedia.'))) ?>
                </p>

                <?php if (!empty($gunung['persyaratan'])): ?>
                    <h2 data-aos="fade-up" class="section-title h5 mt-4 mb-2">Persyaratan pendakian</h2>
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                        <p class="mb-0 text-muted-muncak" style="line-height:1.7;font-size:.92rem">
                            <?= nl2br(e((string) $gunung['persyaratan'])) ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php $resmi = tautan_resmi((string) $gunung['slug']); ?>
                <?php if ($resmi !== null): ?>
                    <div data-aos="fade-up" class="alert alert-light border mt-4 mb-0" style="font-size:.88rem">
                        <i class="ri-government-line me-1"></i>
                        Informasi dan izin resmi:
                        <a href="<?= e($resmi['url']) ?>" target="_blank" rel="noopener noreferrer nofollow">
                            <?= e($resmi['label']) ?>
                        </a>
                        <?php if ($resmi['catatan'] !== ''): ?>
                            <span class="d-block text-muted-muncak mt-1" style="font-size:.82rem">
                                <?= e($resmi['catatan']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-5">
                <?php if (!empty($gunung['gambar'])): ?>
                    <figure class="mb-3">
                        <img class="w-100" style="border-radius:1rem;object-fit:cover;max-height:260px"
                             src="<?= e(base_url((string) $gunung['gambar'])) ?>"
                             width="1200" height="800" decoding="async"
                             alt="Foto <?= e((string) $gunung['nama']) ?>, <?= e($gunung['provinsi'] ?: 'Indonesia') ?>">
                        <?php $kredit = kredit_foto((string) $gunung['slug']); ?>
                        <?php if ($kredit !== null): ?>
                            <figcaption class="text-muted-muncak mt-1" style="font-size:.72rem">
                                Foto: <?= e($kredit['penulis']) ?>
                                <?php if (!empty($kredit['halaman'])): ?>
                                    / Wikimedia Commons,
                                    <a href="<?= e($kredit['halaman']) ?>" target="_blank" rel="noopener nofollow"><?= e($kredit['lisensi']) ?></a>
                                <?php else: ?>
                                    &middot; <?= e($kredit['lisensi']) ?>
                                <?php endif; ?>
                            </figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endif; ?>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                    <h2 class="h6 mb-2">Sebelum mendaki</h2>
                    <ul class="mb-0 ps-3 text-muted-muncak" style="font-size:.9rem;line-height:1.7">
                        <li>Periksa sisa kuota pada tanggal yang dipilih.</li>
                        <li>Siapkan identitas dan surat keterangan sehat.</li>
                        <li>Ikuti arahan petugas basecamp.</li>
                    </ul>
                    <a class="btn btn-muncak w-100 mt-3" href="<?= e(base_url('pages/cek-kuota.php')) ?>">
                        <i class="ri-calendar-check-line me-1"></i>Cek kuota
                    </a>
                </div>
            </div>

        </div>

        <hr class="my-5" style="border-color:var(--muncak-pasir-tua)">

        <h2 data-aos="fade-up" class="section-title h4 mb-3">Jalur pendakian</h2>

        <?php if ($jalur === []): ?>
            <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak text-center py-4">
                <p class="mb-0 text-muted-muncak">Jalur untuk gunung ini belum ditambahkan.</p>
            </div>
        <?php else: ?>
            <ul class="jalur-list">
                <?php foreach ($jalur as $j): ?>
                    <li data-aos="fade-up" data-aos-anchor-placement="top-center" class="jalur-item <?= $j['status'] === 'tutup' ? 'is-tutup' : '' ?>">
                        <div class="jalur-item-head">
                            <span class="jalur-item-name"><?= e((string) $j['nama']) ?></span>
                            <span class="d-flex flex-wrap gap-2 align-items-center" style="font-size:.78rem">
                                <?php if (!empty($j['titik_awal'])): ?>
                                    <span class="badge text-bg-light border">
                                        <i class="ri-map-pin-line me-1"></i><?= e((string) $j['titik_awal']) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($j['jarak_km'])): ?>
                                    <span class="badge text-bg-light border"><?= e((string) $j['jarak_km']) ?> km</span>
                                <?php endif; ?>
                                <?php if (!empty($j['estimasi_jam'])): ?>
                                    <span class="badge text-bg-light border">± <?= e((string) $j['estimasi_jam']) ?> jam</span>
                                <?php endif; ?>
                                <?php if (!empty($j['kesulitan'])): ?>
                                    <span class="badge text-bg-light border"><?= e($kesulitanLabel[$j['kesulitan']] ?? '-') ?></span>
                                <?php endif; ?>
                                <span class="badge <?= $j['status'] === 'buka' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                    <?= e((string) $j['status']) ?>
                                </span>
                            </span>
                        </div>
                        <?php if (!empty($j['deskripsi'])): ?>
                            <p class="jalur-item-desc"><?= e((string) $j['deskripsi']) ?></p>
                        <?php endif; ?>
                        <?php if ($j['status'] === 'buka'): ?>
                            <a class="link-aksen d-inline-block mt-2"
                               href="<?= e(base_url('pages/booking.php?jalur=' . (int) $j['id'])) ?>">
                                Pesan lewat jalur ini <i class="ri-arrow-right-line"></i>
                            </a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
