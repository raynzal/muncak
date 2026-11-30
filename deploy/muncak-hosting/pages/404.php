<?php
/**
 * MUNCAK — Halaman tidak ditemukan (404).
 * Ditampilkan lewat aturan RewriteRule di .htaccess untuk alamat yang tidak ada.
 */

require_once __DIR__ . '/../includes/functions.php';

http_response_code(404);

$page_title = 'Halaman tidak ditemukan';
$page_desc  = 'Alamat yang dibuka tidak tersedia di MUNCAK.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak text-center py-5">
                    <i class="ri-compass-3-line fs-1 text-muted-muncak d-block mb-3"></i>
                    <p class="text-muted-muncak mb-1" style="letter-spacing:.18em;font-size:.78rem;text-transform:uppercase">
                        Galat 404
                    </p>
                    <h1 data-aos="fade-up" class="section-title h3 mb-3">Alamat ini tidak ada di jalur kami</h1>
                    <p class="text-muted-muncak mb-4">
                        Halaman yang kamu tuju mungkin sudah dipindahkan atau alamatnya salah tulis.
                        Coba mulai dari salah satu tautan di bawah.
                    </p>
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <a class="btn btn-muncak" href="<?= e(base_url('index.php')) ?>">
                            <i class="ri-home-4-line me-1"></i>Beranda
                        </a>
                        <a class="btn btn-outline-secondary" href="<?= e(base_url('pages/gunung.php')) ?>">
                            <i class="ri-triangle-line me-1"></i>Daftar gunung
                        </a>
                        <a class="btn btn-outline-secondary" href="<?= e(base_url('pages/jalur.php')) ?>">
                            <i class="ri-signpost-line me-1"></i>Jalur pendakian
                        </a>
                        <a class="btn btn-outline-secondary" href="<?= e(base_url('pages/cek-kuota.php')) ?>">
                            <i class="ri-calendar-check-line me-1"></i>Cek kuota
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
