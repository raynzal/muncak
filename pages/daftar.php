<?php
/**
 * MUNCAK — Daftar akun pendaki.
 *
 * Setelah daftar, pendaki langsung masuk dan diarahkan ke halaman akun.
 * Tanpa verifikasi email (hosting gratis memblokir mail()), jadi email hanya
 * dipakai sebagai identitas pesanan — karena itu pesanan lama tidak pernah
 * ditautkan otomatis, hanya lewat kode booking + email yang cocok.
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

if (pengguna_saat_ini() !== null) {
    redirect('pages/akun.php');
}

$galat = [];
$old   = ['nama' => '', 'email' => '', 'telepon' => ''];

// Batas pendaftaran per IP: cegah pembuatan akun massal.
$RATE_DAFTAR = ['maks' => 6, 'jendela' => 3600, 'kunci' => 1800];

if (is_post()) {
    csrf_require();

    $old = [
        'nama'    => (string) input('nama', ''),
        'email'   => (string) input('email', ''),
        'telepon' => (string) input('telepon', ''),
    ];
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $ulangi   = isset($_POST['password_ulang']) && is_string($_POST['password_ulang']) ? $_POST['password_ulang'] : '';
    $setuju   = input('setuju', '') !== '';

    $pdo = db();
    $sisaLaju = ratelimit('daftar|' . rate_ip(), $RATE_DAFTAR);

    if ($sisaLaju > 0) {
        $galat[] = rate_pesan($sisaLaju);
    } else {
        $galat = pengguna_validasi_daftar($pdo, $old['nama'], $old['email'], $old['telepon'], $password, $ulangi);

        if (!$setuju) {
            $galat[] = 'Centang pernyataan bahwa data yang diisi benar.';
        }
    }

    if ($galat === []) {
        try {
            pengguna_daftar($pdo, $old['nama'], $old['email'], $old['telepon'], $password);
            flash('sukses', 'Akun dibuat. Selamat datang di MUNCAK!');
            redirect('pages/akun.php');
        } catch (Throwable $e) {
            error_log('[MUNCAK][DAFTAR] ' . $e->getMessage());
            $galat[] = 'Pendaftaran gagal diproses. Coba lagi beberapa saat lagi.';
        }
    }
}

$page_title = 'Daftar akun pendaki';
$page_desc  = 'Buat akun MUNCAK gratis untuk menyimpan riwayat pesanan, memantau dokumen, dan mengulas pendakian.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section auth-section">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-center justify-content-center">

            <div class="col-lg-5 d-none d-lg-block">
                <div class="auth-visual">
                    <p class="auth-eyebrow"><i class="ri-user-add-line me-1"></i>Gratis, tanpa biaya</p>
                    <h1 class="auth-visual-title">Satu akun untuk semua pendakian.</h1>
                    <ul class="auth-visual-list">
                        <li><i class="ri-checkbox-circle-line"></i><span>Data pemesan terisi otomatis saat memesan</span></li>
                        <li><i class="ri-checkbox-circle-line"></i><span>Status verifikasi terlihat tanpa cari kode</span></li>
                        <li><i class="ri-checkbox-circle-line"></i><span>Riwayat pendakian tersimpan rapi</span></li>
                    </ul>
                    <p class="auth-visual-note mb-0">
                        Kami hanya menyimpan nama, email, dan nomor WhatsApp untuk keperluan
                        verifikasi pesanan.
                    </p>
                </div>
            </div>

            <div class="col-md-10 col-lg-6">
                <div class="auth-card">
                    <div class="auth-head">
                        <h2 class="h4 mb-1">Buat akun pendaki</h2>
                        <p class="text-muted-muncak mb-0 text-sm">
                            Sudah punya akun? <a href="<?= e(base_url('pages/masuk.php')) ?>">Masuk di sini</a>.
                        </p>
                    </div>

                    <?php if ($galat !== []): ?>
                        <div class="alert alert-danger py-2 text-sm" role="alert" aria-live="polite">
                            <?php foreach ($galat as $g): ?>
                                <div><i class="ri-error-warning-line me-1"></i><?= e($g) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(base_url('pages/daftar.php')) ?>" novalidate data-form-daftar>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label" for="nama">Nama lengkap</label>
                            <input class="form-control" id="nama" name="nama" type="text" maxlength="100"
                                   autocomplete="name" required value="<?= e($old['nama']) ?>">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-7">
                                <label class="form-label" for="email">Email</label>
                                <input class="form-control" id="email" name="email" type="email" maxlength="120"
                                       autocomplete="email" required value="<?= e($old['email']) ?>">
                            </div>
                            <div class="col-sm-5">
                                <label class="form-label" for="telepon">WhatsApp <span class="text-muted-muncak">(opsional)</span></label>
                                <input class="form-control" id="telepon" name="telepon" type="tel" maxlength="20"
                                       autocomplete="tel" value="<?= e($old['telepon']) ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password">Password</label>
                            <div class="input-grup-sandi">
                                <input class="form-control" id="password" name="password" type="password"
                                       autocomplete="new-password" required minlength="<?= (int) PENGGUNA_PASSWORD_MIN ?>"
                                       data-ukur-sandi aria-describedby="sandi-bantu">
                                <button class="btn btn-outline-secondary" type="button"
                                        data-lirik-sandi="password" aria-label="Tampilkan password">
                                    <i class="ri-eye-line" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="sandi-kuat mt-2" data-sandi-kuat aria-hidden="true">
                                <span></span><span></span><span></span>
                            </div>
                            <p class="form-text mb-0" id="sandi-bantu" data-sandi-teks>
                                Minimal <?= (int) PENGGUNA_PASSWORD_MIN ?> karakter. Gabungkan huruf dan angka.
                            </p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password_ulang">Ulangi password</label>
                            <div class="input-grup-sandi">
                                <input class="form-control" id="password_ulang" name="password_ulang" type="password"
                                       autocomplete="new-password" required>
                                <button class="btn btn-outline-secondary" type="button"
                                        data-lirik-sandi="password_ulang" aria-label="Tampilkan password">
                                    <i class="ri-eye-line" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="setuju" name="setuju" value="1" required>
                            <label class="form-check-label text-sm" for="setuju">
                                Data yang saya isi benar dan saya setuju dipakai untuk verifikasi pesanan.
                            </label>
                        </div>

                        <button class="btn btn-muncak w-100" type="submit">
                            <i class="ri-user-add-line me-1"></i>Daftar &amp; masuk
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
