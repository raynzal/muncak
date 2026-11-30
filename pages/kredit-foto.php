<?php
/**
 * MUNCAK — Kredit foto.
 * Atribusi wajib untuk foto berlisensi Creative Commons.
 */

require_once __DIR__ . '/../includes/functions.php';

$pdo = db_soft();
$daftar = [];
$tanpaFoto = [];

if ($pdo !== null) {
    try {
        $daftar = $pdo->query(
            "SELECT nama, slug, gambar FROM gunung WHERE status = 'aktif' ORDER BY nama ASC"
        )->fetchAll();
    } catch (Throwable $e) {
        error_log('[MUNCAK][KREDIT] ' . $e->getMessage());
    }
}

$page_title = 'Kredit Foto';
$page_desc  = 'Sumber dan lisensi foto gunung yang dipakai di MUNCAK.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="row mb-4">
            <div class="col-lg-8">
                <h1 data-aos="fade-up" class="section-title mb-2">Kredit foto</h1>
                <p data-aos="fade-up" class="section-lead mb-0">
                    Foto gunung di MUNCAK berasal dari dua sumber: foto Wikimedia Commons
                    yang dipakai sesuai lisensinya (dicantumkan penulis, lisensi, dan
                    tautan halaman aslinya), dan ilustrasi buatan sendiri untuk gunung
                    yang belum punya foto layak pakai. Ilustrasi ditandai jelas dan
                    tidak menggambarkan kondisi lapangan terkini.
                </p>
            </div>
        </div>

        <?php if ($daftar === []): ?>
            <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak text-center py-4">
                <p class="mb-0 text-muted-muncak">Belum ada data foto.</p>
            </div>
        <?php else: ?>
            <div class="row g-3 g-lg-4">
                <?php foreach ($daftar as $g): ?>
                    <?php $kredit = kredit_foto((string) $g['slug']); ?>
                    <div class="col-md-6">
                        <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                            <div class="d-flex gap-3 align-items-start">
                                <?php if (!empty($g['gambar'])): ?>
                                    <img data-aos="fade-up" data-aos-anchor-placement="top-center" class="thumb-kredit" src="<?= e(base_url((string) $g['gambar'])) ?>"
                                         alt="Foto <?= e((string) $g['nama']) ?>" loading="lazy">
                                <?php else: ?>
                                    <span data-aos="fade-up" data-aos-anchor-placement="top-center" class="thumb-kredit thumb-kredit--kosong">
                                        <i class="ri-image-line"></i>
                                    </span>
                                <?php endif; ?>

                                <div>
                                    <h2 class="h6 mb-1"><?= e((string) $g['nama']) ?></h2>

                                    <?php if ($kredit !== null): ?>
                                        <p class="text-muted-muncak mb-1" style="font-size:.82rem">
                                            Foto: <?= e($kredit['penulis']) ?>
                                        </p>
                                        <p class="text-muted-muncak mb-2" style="font-size:.78rem">
                                            Lisensi: <?= e($kredit['lisensi']) ?>
                                        </p>
                                        <?php if (!empty($kredit['halaman'])): ?>
                                            <a class="link-aksen" style="font-size:.78rem"
                                               href="<?= e($kredit['halaman']) ?>" target="_blank" rel="noopener nofollow">
                                                Halaman berkas <i class="ri-external-link-line"></i>
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <p class="text-muted-muncak mb-0" style="font-size:.82rem">
                                            Belum ada foto. Unggah lewat panel admin.
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p class="text-muted-muncak mt-4 mb-0" style="font-size:.8rem">
            Foto berlisensi CC BY / CC BY-SA boleh dipakai ulang dengan mencantumkan
            atribusi seperti di atas. Bila kamu mengganti foto lewat panel admin,
            hapus juga baris atribusinya di <code>config/kredit-foto.php</code>.
        </p>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
