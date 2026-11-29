<?php
/**
 * MUNCAK — Pembuat akun admin (sekali pakai, lewat browser).
 *
 * Kenapa lewat browser? InfinityFree tidak menyediakan SSH/CLI, jadi pembuatan
 * akun admin harus bisa dilakukan dari halaman web.
 *
 * PENGAMAN:
 *  - Hanya berjalan bila tabel `admin` masih KOSONG.
 *  - Bila sudah ada admin, skrip menolak dan hanya menampilkan peringatan.
 *  - Password di-hash dengan password_hash(); tidak ada password di SQL.
 *
 * SETELAH BERHASIL: HAPUS file ini dari hosting (wajib).
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

$pdo      = db();
$adaAdmin = (int) $pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn();
$selesai  = false;
$error    = null;

if ($adaAdmin > 0) {
    $error = 'Akun admin sudah ada. Skrip ini tidak bisa dipakai lagi — hapus file database/seed-admin.php dari hosting.';
} elseif (is_post()) {
    csrf_require();

    $username = (string) input('username', '');
    $nama     = (string) input('nama_lengkap', '');
    $email    = (string) input('email', '');
    $pass1    = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $pass2    = isset($_POST['password2']) && is_string($_POST['password2']) ? $_POST['password2'] : '';

    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $error = 'Username 3–50 karakter, hanya huruf, angka, titik, garis bawah, atau strip.';
    } elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
        $error = 'Nama lengkap 3–100 karakter.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($pass1) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($pass1 !== $pass2) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO admin (username, nama_lengkap, email, password_hash, role, is_active)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([
                $username,
                $nama,
                $email === '' ? null : $email,
                password_hash($pass1, PASSWORD_DEFAULT),
                'superadmin',
            ]);
            $selesai = true;
        } catch (PDOException $e) {
            error_log('[MUNCAK][SEED] ' . $e->getMessage());
            $error = 'Gagal menyimpan admin. Kemungkinan username/email sudah dipakai.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Akun Admin &middot; MUNCAK</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="<?= e(base_url('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/vendor/remixicon/remixicon.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<section class="halaman-kosong">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">

                <div class="auth-card">
                    <div class="auth-head">
                        <span class="icon-chip mb-3"><i class="ri-user-settings-line"></i></span>
                        <h1 class="h4 mb-1">Buat Akun Admin</h1>
                        <p class="text-muted-muncak mb-0 small">
                            Skrip sekali pakai. Setelah akun dibuat, hapus file ini.
                        </p>
                    </div>

                    <?php if ($selesai): ?>
                        <div class="alert alert-success mb-3">
                            <strong>Akun admin berhasil dibuat.</strong>
                        </div>
                        <ol class="small text-muted-muncak ps-3">
                            <li class="mb-1">Masuk lewat halaman login admin.</li>
                            <li class="mb-1"><strong>Hapus file</strong> <code>database/seed-admin.php</code> dari hosting.</li>
                            <li class="mb-0">Jangan bagikan password ke siapa pun.</li>
                        </ol>
                        <a class="btn btn-muncak w-100 mt-3" href="<?= e(base_url('admin/login.php')) ?>">
                            <i class="ri-login-box-line me-1"></i>Ke Halaman Login
                        </a>

                    <?php else: ?>
                        <?php if ($error !== null): ?>
                            <div class="alert alert-danger py-2" role="alert">
                                <i class="ri-error-warning-line me-1"></i><?= e($error) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($adaAdmin > 0): ?>
                            <a class="btn btn-outline-secondary w-100" href="<?= e(base_url('admin/login.php')) ?>">
                                Ke Halaman Login
                            </a>
                        <?php else: ?>
                            <form method="post" action="<?= e(base_url('database/seed-admin.php')) ?>" novalidate>
                                <?= csrf_field() ?>

                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label class="form-label" for="username">Username</label>
                                        <input class="form-control" id="username" name="username" type="text"
                                               maxlength="50" required value="<?= e(input('username', '')) ?>">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="nama_lengkap">Nama lengkap</label>
                                        <input class="form-control" id="nama_lengkap" name="nama_lengkap" type="text"
                                               maxlength="100" required value="<?= e(input('nama_lengkap', '')) ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="email">Email <span class="text-muted-muncak">(opsional)</span></label>
                                        <input class="form-control" id="email" name="email" type="email"
                                               maxlength="120" value="<?= e(input('email', '')) ?>">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="password">Password</label>
                                        <input class="form-control" id="password" name="password" type="password"
                                               minlength="8" required autocomplete="new-password">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="password2">Ulangi password</label>
                                        <input class="form-control" id="password2" name="password2" type="password"
                                               minlength="8" required autocomplete="new-password">
                                    </div>
                                </div>

                                <p class="small text-muted-muncak mt-3 mb-0">
                                    Minimal 8 karakter. Gunakan password yang tidak dipakai di tempat lain.
                                </p>

                                <button class="btn btn-muncak w-100 mt-3" type="submit">
                                    <i class="ri-shield-check-line me-1"></i>Buat Akun Admin
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</section>
</body>
</html>
