<?php
/**
 * MUNCAK — Masuk ke akun pendaki.
 *
 * Keamanan: CSRF, pesan galat generik, password_verify(), rotasi ID sesi,
 * dan batas percobaan per email + IP (storage/login) yang tetap berlaku
 * walau cookie dihapus.
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

if (pengguna_saat_ini() !== null) {
    redirect('pages/akun.php');
}

$galat = [];
$email = '';

if (is_post()) {
    csrf_require();

    $email    = (string) input('email', '');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    $sisaKunci = pengguna_login_terkunci($email);

    if ($sisaKunci > 0) {
        $galat[] = 'Terlalu banyak percobaan. Coba lagi dalam ' . (int) ceil($sisaKunci / 60) . ' menit.';
    } elseif ($email === '' || $password === '') {
        $galat[] = 'Email dan password wajib diisi.';
    } else {
        $hasil = pengguna_masuk_dengan_password(db(), $email, $password);

        if ($hasil['ok']) {
            pengguna_login_reset($email);

            $tujuan = $_SESSION['redirect_pengguna'] ?? null;
            unset($_SESSION['redirect_pengguna']);

            flash('sukses', 'Selamat datang kembali, ' . ($hasil['pengguna']['nama'] ?? 'pendaki') . '.');
            redirect(is_string($tujuan) && $tujuan !== '' ? $tujuan : 'pages/akun.php');
        }

        pengguna_login_catat_gagal($email);
        $galat[] = $hasil['galat'];
    }
}

$page_title = 'Masuk akun pendaki';
$page_desc  = 'Masuk ke akun MUNCAK untuk melihat pesanan, dokumen, tiket, dan menulis ulasan pendakian.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section auth-section">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-center justify-content-center">

            <div class="col-lg-5 d-none d-lg-block">
                <div class="auth-visual">
                    <p class="auth-eyebrow"><i class="ri-compass-3-line me-1"></i>Akun pendaki</p>
                    <h1 class="auth-visual-title">Semua rencana mendakimu, di satu tempat.</h1>
                    <ul class="auth-visual-list">
                        <li><i class="ri-file-list-3-line"></i><span>Riwayat pesanan &amp; status verifikasi</span></li>
                        <li><i class="ri-folder-shield-2-line"></i><span>Kelengkapan dokumen pendaki</span></li>
                        <li><i class="ri-qr-code-line"></i><span>Tiket digital siap ditunjukkan di basecamp</span></li>
                        <li><i class="ri-star-smile-line"></i><span>Ulasan setelah pendakian selesai</span></li>
                    </ul>
                </div>
            </div>

            <div class="col-md-9 col-lg-5">
                <div class="auth-card">
                    <div class="auth-head">
                        <h2 class="h4 mb-1">Masuk</h2>
                        <p class="text-muted-muncak mb-0 text-sm">
                            Belum punya akun?
                            <a href="<?= e(base_url('pages/daftar.php')) ?>">Daftar gratis</a>.
                        </p>
                    </div>

                    <?php if ($galat !== []): ?>
                        <div class="alert alert-danger py-2 text-sm" role="alert" aria-live="polite">
                            <?php foreach ($galat as $g): ?>
                                <div><i class="ri-error-warning-line me-1"></i><?= e($g) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(base_url('pages/masuk.php')) ?>" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label" for="email">Email</label>
                            <input class="form-control" id="email" name="email" type="email"
                                   autocomplete="email" required maxlength="120" value="<?= e($email) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password">Password</label>
                            <div class="input-grup-sandi">
                                <input class="form-control" id="password" name="password" type="password"
                                       autocomplete="current-password" required>
                                <button class="btn btn-outline-secondary" type="button"
                                        data-lirik-sandi="password" aria-label="Tampilkan password">
                                    <i class="ri-eye-line" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <button class="btn btn-muncak w-100" type="submit">
                            <i class="ri-login-box-line me-1"></i>Masuk
                        </button>
                    </form>

                    <p class="text-sm text-muted-muncak mt-3 mb-0">
                        <i class="ri-information-line me-1"></i>
                        Lupa password? Hubungi pengelola lewat
                        <a href="<?= e(base_url('pages/keselamatan.php')) ?>">halaman kontak</a>.
                    </p>

                    <hr class="my-3">

                    <p class="text-sm mb-0">
                        <a href="<?= e(base_url('pages/konfirmasi.php')) ?>">
                            <i class="ri-search-line me-1"></i>Buka pesanan tanpa akun (kode + email)
                        </a>
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
