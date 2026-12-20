<?php
/**
 * MUNCAK — Footer halaman publik (ringkas, mengikuti referensi desain).
 */
?>
</main>

<footer class="site-footer"<?= ($layout ?? 'public') === 'public' ? ' data-aos="fade-up"' : '' ?>>
    <div class="container">

        <div class="footer-top">
            <a class="brand-mark" href="<?= e(base_url('index.php')) ?>">
                <span class="brand-icon"><i class="ri-triangle-fill"></i></span>
                <span class="brand-text">
                    <span class="brand-name">MUNCAK</span>
                    <span class="brand-sub">Pendakian Indonesia</span>
                </span>
            </a>

            <nav class="footer-nav" aria-label="Navigasi footer">
                <a href="<?= e(base_url('index.php')) ?>">Beranda</a>
                <a href="<?= e(base_url('pages/gunung.php')) ?>">Gunung</a>
                <a href="<?= e(base_url('pages/jalur.php')) ?>">Jalur</a>
                <a href="<?= e(base_url('pages/peta.php')) ?>">Peta</a>
                <a href="<?= e(base_url('pages/cek-kuota.php')) ?>">Cek Kuota</a>
                <a href="<?= e(base_url('pages/panduan-booking.php')) ?>">Panduan Booking</a>
                <a href="<?= e(base_url('pages/keselamatan.php')) ?>">Keselamatan</a>
                <a href="<?= e(base_url('pages/kredit-foto.php')) ?>">Kredit foto</a>
                <?php $mitraFooter = mitra_camping(); ?>
                <?php if ($mitraFooter !== null): ?>
                    <a href="<?= e((string) $mitraFooter['url']) ?>" target="_blank" rel="noopener noreferrer sponsored">
                        Sewa perlengkapan <i class="ri-arrow-right-up-line" aria-hidden="true"></i>
                    </a>
                <?php endif; ?>
            </nav>
        </div>

        <hr class="footer-rule">

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &middot; <?= e(APP_TAGLINE) ?></span>
            <a href="<?= e(base_url('admin/login.php')) ?>">Masuk Admin</a>
        </div>

    </div>
</footer>

<script src="<?= e(base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<?php if (($layout ?? 'public') === 'public'): ?>
<script src="<?= e(base_url('assets/vendor/aos/aos.js')) ?>"></script>
<script>
    if (typeof AOS !== 'undefined') {
        AOS.init({
            once: true,
            duration: 500,
            easing: 'ease-out-cubic',
            // Pengunjung yang memilih "kurangi gerakan" tidak perlu animasi.
            disable: window.matchMedia('(prefers-reduced-motion: reduce)').matches
        });
    } else {
        document.documentElement.classList.add('aos-tidak-aktif');
    }
</script>
<?php endif; ?>
<script src="<?= e(base_url('assets/js/script.js')) ?>?v=<?= (int) (@filemtime(APP_ROOT . '/assets/js/script.js') ?: 1) ?>"></script>
</body>
</html>
