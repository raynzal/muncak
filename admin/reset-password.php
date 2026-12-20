<?php
/**
 * MUNCAK — Reset password admin lewat tautan sekali pakai.
 *
 * Dibuka tanpa login (justru untuk admin yang tidak bisa masuk). Token berasal
 * dari admin/kelola-admin.php, disimpan sebagai hash SHA-256 di storage/reset/,
 * berlaku 60 menit, dan dihapus setelah dipakai.
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

$token = (string) input('token', '');
$info  = $token !== '' ? admin_reset_cari($token) : null;
$target = null;

if ($info !== null) {
    try {
        $stmt = db()->prepare('SELECT id, username, nama_lengkap, is_active FROM admin WHERE id = ? LIMIT 1');
        $stmt->execute([$info['admin_id']]);
        $target = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        error_log('[MUNCAK][RESET] ' . $e->getMessage());
        $target = null;
    }
}

$valid  = $target !== null && (int) $target['is_active'] === 1;
$errors = [];

if (is_post()) {
    csrf_require();

    $sisaLaju = ratelimit('reset|' . rate_ip(), RATE_RESET);

    if ($sisaLaju > 0) {
        $errors[] = rate_pesan($sisaLaju);
    } elseif (!$valid) {
        $errors[] = 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta superadmin membuat tautan baru.';
    } else {
        $pass1 = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $pass2 = isset($_POST['password_ulang']) && is_string($_POST['password_ulang']) ? $_POST['password_ulang'] : '';

        if (strlen($pass1) < 8) {
            $errors[] = 'Password baru minimal 8 karakter.';
        } elseif ($pass1 !== $pass2) {
            $errors[] = 'Ulangi password belum sama.';
        }

        if ($errors === []) {
            try {
                $upd = db()->prepare('UPDATE admin SET password_hash = ? WHERE id = ?');
                $upd->execute([password_hash($pass1, PASSWORD_DEFAULT), (int) $target['id']]);

                admin_reset_hapus($token);

                flash('sukses', 'Password berhasil diganti. Silakan masuk dengan password baru.');
                redirect('admin/login.php');
            } catch (Throwable $e) {
                error_log('[MUNCAK][RESET] ' . $e->getMessage());
                $errors[] = 'Password gagal disimpan. Coba lagi.';
            }
        }
    }
}

$page_title = 'Reset Password Admin';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section auth-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-9 col-lg-6">

                <div class="auth-card">
                    <div class="auth-head">
                        <h1 class="h4 mb-1">Reset password admin</h1>
                        <?php if ($valid): ?>
                            <p class="text-muted-muncak text-sm mb-0">
                                Akun <strong><?= e((string) $target['nama_lengkap']) ?></strong>
                                (<?= e((string) $target['username']) ?>). Tautan ini berlaku sekali; setelah berhasil
                                dipakai, tautan langsung mati.
                            </p>
                        <?php else: ?>
                            <p class="text-muted-muncak text-sm mb-0">
                                Tautan reset tidak valid, sudah kedaluwarsa, atau sudah pernah dipakai.
                            </p>
                        <?php endif; ?>
                    </div>

                    <?php if ($errors !== []): ?>
                        <div class="alert alert-danger py-2 text-sm" role="alert" aria-live="polite">
                            <?php foreach ($errors as $g): ?>
                                <div><i class="ri-error-warning-line me-1"></i><?= e($g) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($valid): ?>
                        <form method="post" action="<?= e(base_url('admin/reset-password.php')) ?>" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="token" value="<?= e($token) ?>">

                            <div class="mb-3">
                                <label class="form-label" for="password">Password baru</label>
                                <input class="form-control" id="password" name="password" type="password"
                                       minlength="8" autocomplete="new-password" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="password_ulang">Ulangi password baru</label>
                                <input class="form-control" id="password_ulang" name="password_ulang" type="password"
                                       minlength="8" autocomplete="new-password" required>
                            </div>

                            <button class="btn btn-muncak w-100" type="submit">
                                <i class="ri-shield-keyhole-line me-1"></i>Simpan password baru
                            </button>
                        </form>
                    <?php else: ?>
                        <a class="btn btn-muncak w-100" href="<?= e(base_url('admin/login.php')) ?>">
                            <i class="ri-login-box-line me-1"></i>Ke halaman masuk admin
                        </a>
                    <?php endif; ?>
                </div>

                <p class="text-muted-muncak text-xs text-center mt-3 mb-0">
                    <i class="ri-information-line me-1"></i>
                    Tautan reset hanya bisa dibuat oleh superadmin dan berlaku 60 menit.
                </p>

            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
