<?php
/**
 * MUNCAK — Partial promo mitra sewa perlengkapan pendakian.
 *
 * Set $promoVarian sebelum include:
 *   'lebar'  -> blok besar untuk beranda
 *   'ringkas'-> kartu kecil untuk halaman booking / panduan / detail gunung
 *
 * Semua tautan keluar memakai rel="noopener noreferrer sponsored".
 * Tidak ada gambar/aset dari situs mitra yang dimuat (hanya ikon Remix lokal).
 */

$mitra = mitra_camping();

if ($mitra === null) {
    return;
}

$promoVarian = $promoVarian ?? 'ringkas';
$promoJudul  = 'mitra-judul-' . substr(md5((string) $mitra['url']), 0, 6);
$promoWa     = !empty($mitra['wa']) && str_starts_with((string) $mitra['wa'], 'https://') ? (string) $mitra['wa'] : '';

// Harga termurah dari daftar item (untuk teks "mulai Rp ...").
$promoHarga = array_filter(array_map(
    static fn (array $it): int => (int) ($it['harga'] ?? 0),
    (array) ($mitra['item'] ?? [])
));
$promoMulai = $promoHarga !== [] ? min($promoHarga) : 0;
?>

<?php if ($promoVarian === 'lebar'): ?>

    <section class="section promo-mitra promo-mitra--lebar" aria-labelledby="<?= e($promoJudul) ?>">
        <div class="container">
            <div data-aos="fade-up" class="promo-mitra-kartu">

                <div class="row g-4 g-lg-5 align-items-center">

                    <div class="col-lg-6">
                        <p class="promo-mitra-label">
                            <i class="ri-store-2-line me-1" aria-hidden="true"></i>
                            <?= e((string) ($mitra['label'] ?? 'Mitra pendaki')) ?>
                        </p>

                        <h2 id="<?= e($promoJudul) ?>" class="promo-mitra-judul">
                            Belum punya tenda, carrier, atau sleeping bag?
                        </h2>

                        <p class="promo-mitra-teks">
                            <?= e((string) ($mitra['deskripsi'] ?? $mitra['tagline'])) ?>
                        </p>

                        <ol class="promo-mitra-langkah">
                            <?php foreach ((array) ($mitra['langkah'] ?? []) as $langkah): ?>
                                <li><?= e((string) $langkah) ?></li>
                            <?php endforeach; ?>
                        </ol>

                        <div class="promo-mitra-aksi">
                            <a class="btn btn-muncak" href="<?= e((string) $mitra['url']) ?>"
                               target="_blank" rel="noopener noreferrer sponsored">
                                Lihat alat &amp; sewa sekarang <i class="ri-arrow-right-up-line ms-1" aria-hidden="true"></i>
                            </a>
                            <?php if ($promoWa !== ''): ?>
                                <a class="btn btn-outline-light" href="<?= e($promoWa) ?>"
                                   target="_blank" rel="noopener noreferrer sponsored">
                                    <i class="ri-whatsapp-line me-1" aria-hidden="true"></i>Tanya via WhatsApp
                                </a>
                            <?php endif; ?>
                        </div>

                        <p class="promo-mitra-catatan"><?= e((string) ($mitra['catatan'] ?? '')) ?></p>
                    </div>

                    <div class="col-lg-6">
                        <ul class="promo-mitra-daftar">
                            <?php foreach ((array) ($mitra['item'] ?? []) as $item): ?>
                                <li class="promo-mitra-item">
                                    <span class="promo-mitra-item-ikon" aria-hidden="true"><i class="ri-check-line"></i></span>
                                    <span class="promo-mitra-item-isi">
                                        <strong><?= e((string) $item['nama']) ?></strong>
                                        <span><?= e((string) $item['detail']) ?></span>
                                    </span>
                                    <span class="promo-mitra-harga">
                                        <?= e(rupiah((int) $item['harga'])) ?><small>/hari</small>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                </div>
            </div>
        </div>
    </section>

<?php else: ?>

    <aside class="card-muncak promo-mitra promo-mitra--ringkas" aria-label="Promo sewa perlengkapan pendakian">
        <div class="promo-mitra-ringkas-ikon" aria-hidden="true"><i class="ri-tent-line"></i></div>

        <div class="promo-mitra-ringkas-isi">
            <h2 class="promo-mitra-ringkas-judul">Belum punya perlengkapan lengkap?</h2>
            <p class="promo-mitra-ringkas-teks">
                Tenda, carrier, sleeping bag, kompor, lampu, sampai sepatu hiking bisa
                disewa di <strong><?= e((string) $mitra['nama']) ?></strong>
                <?php if ($promoMulai > 0): ?>— mulai <?= e(rupiah($promoMulai)) ?>/hari, <?php endif; ?>
                ambil dan bayar di posko.
            </p>
            <div class="promo-mitra-ringkas-aksi">
                <a class="btn btn-sm btn-muncak" href="<?= e((string) $mitra['url']) ?>"
                   target="_blank" rel="noopener noreferrer sponsored">
                    Sewa perlengkapan <i class="ri-arrow-right-up-line ms-1" aria-hidden="true"></i>
                </a>
                <?php if ($promoWa !== ''): ?>
                    <a class="link-aksen promo-mitra-wa" href="<?= e($promoWa) ?>"
                       target="_blank" rel="noopener noreferrer sponsored">
                        <i class="ri-whatsapp-line me-1" aria-hidden="true"></i>Tanya lewat WhatsApp
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </aside>

<?php endif; ?>
