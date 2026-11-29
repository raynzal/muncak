<?php
/**
 * MUNCAK — Login admin.
 *
 * Keamanan:
 *  - CSRF token wajib pada form.
 *  - Pesan error generik (tidak membocorkan username valid/tidak).
 *  - Password diverifikasi dengan password_verify().
 *  - session_regenerate_id(true) setelah login (cegah session fixation).
 *  - Jeda bertingkat + batas percobaan per session (anti tebak password).
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

// Sudah login? Langsung ke dashboard.
if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}

$error    = null;
$username = '';

if (is_post()) {
    csrf_require();

    $username = (string) input('username', '');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    // Batas percobaan dihitung per username + alamat IP dan disimpan di berkas,
    // supaya menghapus cookie tidak mengembalikan jatah percobaan.
    $kunciPercobaan = mb_strtolower(trim($username)) . '|' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'tanpa-ip');
    $sisaKunci      = login_state_sisa_kunci(login_state_baca($kunciPercobaan));

    if ($sisaKunci > 0) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . (int) ceil($sisaKunci / 60) . ' menit.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = db()->prepare(
                'SELECT id, username, nama_lengkap, role, password_hash, is_active
                   FROM admin
                  WHERE username = :u
                  LIMIT 1'
            );
            $stmt->execute([':u' => $username]);
            $admin = $stmt->fetch();

            $valid = $admin && (int) $admin['is_active'] === 1
                && password_verify($password, (string) $admin['password_hash']);

            if ($valid) {
                // Perbarui hash bila algoritma default berubah.
                if (password_needs_rehash((string) $admin['password_hash'], PASSWORD_DEFAULT)) {
                    $rehash = db()->prepare('UPDATE admin SET password_hash = ? WHERE id = ?');
                    $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int) $admin['id']]);
                }

                session_secure_rotate();

                $_SESSION['admin_id']       = (int) $admin['id'];
                $_SESSION['admin_username'] = (string) $admin['username'];
                $_SESSION['admin_nama']     = (string) $admin['nama_lengkap'];
                $_SESSION['admin_role']     = (string) $admin['role'];
                $_SESSION['admin_terakhir'] = time();
                login_state_reset($kunciPercobaan);

                $upd = db()->prepare('UPDATE admin SET last_login_at = NOW() WHERE id = ?');
                $upd->execute([(int) $admin['id']]);

                // Kembali ke halaman yang tadi diminta, bila ada dan internal.
                $tujuan = $_SESSION['redirect_admin'] ?? null;
                unset($_SESSION['redirect_admin']);

                if (is_string($tujuan) && str_starts_with($tujuan, BASE_PATH)) {
                    redirect(ltrim(substr($tujuan, strlen(BASE_PATH)), '/'));
                }

                redirect('admin/dashboard.php');
            }

            login_state_catat_gagal($kunciPercobaan);

            usleep(400000); // perlambat percobaan otomatis
            $error = 'Username atau password salah.';
        } catch (Throwable $e) {
            error_log('[MUNCAK][LOGIN] ' . $e->getMessage());
            $error = 'Login tidak dapat diproses saat ini. Coba lagi.';
        }
    }
}

$page_title = 'Masuk Admin';
$layout     = 'admin';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="halaman-kosong">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="auth-card">
                    <div class="auth-head">
                        <span class="icon-chip mb-3"><i class="ri-shield-keyhole-line"></i></span>
                        <h1 class="h4 mb-1">Masuk Admin</h1>
                        <p class="text-muted-muncak mb-0">Area pengelolaan MUNCAK.</p>
                    </div>

                    <?php if ($error !== null): ?>
                        <div class="alert alert-danger py-2" role="alert">
                            <i class="ri-error-warning-line me-1"></i><?= e($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(base_url('admin/login.php')) ?>" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label" for="username">Username</label>
                            <input class="form-control" type="text" id="username" name="username"
                                   value="<?= e($username) ?>" autocomplete="username"
                                   required autofocus maxlength="50">
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="password">Password</label>
                            <input class="form-control" type="password" id="password" name="password"
                                   autocomplete="current-password" required>
                        </div>

                        <button class="btn btn-muncak w-100" type="submit">
                            <i class="ri-login-box-line me-1"></i>Masuk
                        </button>
                    </form>
                </div>

                <p class="text-center small text-muted-muncak mt-3 mb-0">
                    Belum ada akun admin? Jalankan pembuat akun sekali pakai.
                </p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
