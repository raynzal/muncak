<?php
/**
 * MUNCAK — Admin: kelola akun admin (khusus superadmin).
 *
 * Fitur:
 *   - tambah akun admin baru (password langsung di-hash),
 *   - aktif/nonaktifkan akun,
 *   - ubah peran admin <-> superadmin,
 *   - buat tautan reset password sekali pakai (tanpa email; tautan disalin
 *     dan dikirim manual oleh superadmin, berlaku 60 menit).
 *
 * Pengaman: tidak bisa menonaktifkan / menurunkan peran akun sendiri, dan
 * selalu minimal satu superadmin aktif yang tersisa.
 */

require_once __DIR__ . '/../includes/functions.php';

require_role('superadmin');

$pdo    = db();
$admin  = current_admin();
$errors = [];

/** Jumlah superadmin aktif selain akun tertentu. */
function jumlah_superadmin_aktif(PDO $pdo, int $kecualiId = 0): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM admin
          WHERE role = 'superadmin' AND is_active = 1 AND id <> ?"
    );
    $stmt->execute([$kecualiId]);

    return (int) $stmt->fetchColumn();
}

if (is_post()) {
    csrf_require();

    $aksi = (string) input('aksi', '');

    // -----------------------------------------------------------------------
    // Tambah admin
    // -----------------------------------------------------------------------
    if ($aksi === 'tambah') {
        $username = (string) input('username', '');
        $nama     = (string) input('nama_lengkap', '');
        $email    = (string) input('email', '');
        $peran    = input('role', 'admin') === 'superadmin' ? 'superadmin' : 'admin';
        $pass1    = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $pass2    = isset($_POST['password_ulang']) && is_string($_POST['password_ulang']) ? $_POST['password_ulang'] : '';

        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            $errors[] = 'Username 3–50 karakter: huruf, angka, titik, garis bawah, atau strip.';
        }

        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
            $errors[] = 'Nama lengkap 3–100 karakter.';
        }

        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120)) {
            $errors[] = 'Email tidak valid.';
        }

        if (strlen($pass1) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        } elseif ($pass1 !== $pass2) {
            $errors[] = 'Ulangi password belum sama.';
        }

        if ($errors === []) {
            try {
                $ins = $pdo->prepare(
                    'INSERT INTO admin (username, nama_lengkap, email, password_hash, role, is_active)
                     VALUES (?, ?, ?, ?, ?, 1)'
                );
                $ins->execute([
                    $username,
                    $nama,
                    $email !== '' ? $email : null,
                    password_hash($pass1, PASSWORD_DEFAULT),
                    $peran,
                ]);

                flash('sukses', 'Akun admin "' . $username . '" ditambahkan.');
                redirect('admin/kelola-admin.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'Username atau email sudah dipakai akun lain.';
                } else {
                    error_log('[MUNCAK][KELOLA ADMIN] ' . $e->getMessage());
                    $errors[] = 'Akun admin gagal ditambahkan.';
                }
            }
        }
    }

    // -----------------------------------------------------------------------
    // Aktif / nonaktifkan
    // -----------------------------------------------------------------------
    if ($aksi === 'status') {
        $id    = (int) input('id', '0');
        $baru  = input('status', '') === 'nonaktif' ? 'nonaktif' : 'aktif';

        $stmt = $pdo->prepare('SELECT id, username, role, is_active FROM admin WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $target = $stmt->fetch();

        if (!$target) {
            $errors[] = 'Akun admin tidak ditemukan.';
        } elseif ((int) $target['id'] === (int) $admin['id']) {
            $errors[] = 'Tidak bisa menonaktifkan akunmu sendiri.';
        } elseif ($baru === 'nonaktif'
            && (string) $target['role'] === 'superadmin'
            && (int) $target['is_active'] === 1
            && jumlah_superadmin_aktif($pdo, (int) $target['id']) === 0) {
            $errors[] = 'Harus tersisa minimal satu superadmin aktif.';
        } else {
            $upd = $pdo->prepare('UPDATE admin SET is_active = ? WHERE id = ?');
            $upd->execute([$baru === 'aktif' ? 1 : 0, $id]);

            flash('sukses', 'Akun "' . $target['username'] . '" kini ' . $baru . '.');
            redirect('admin/kelola-admin.php');
        }
    }

    // -----------------------------------------------------------------------
    // Ubah peran
    // -----------------------------------------------------------------------
    if ($aksi === 'peran') {
        $id    = (int) input('id', '0');
        $peran = input('role', 'admin') === 'superadmin' ? 'superadmin' : 'admin';

        $stmt = $pdo->prepare('SELECT id, username, role, is_active FROM admin WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $target = $stmt->fetch();

        if (!$target) {
            $errors[] = 'Akun admin tidak ditemukan.';
        } elseif ((int) $target['id'] === (int) $admin['id']) {
            $errors[] = 'Peran akunmu sendiri tidak bisa diubah.';
        } elseif ((string) $target['role'] === 'superadmin'
            && $peran === 'admin'
            && (int) $target['is_active'] === 1
            && jumlah_superadmin_aktif($pdo, (int) $target['id']) === 0) {
            $errors[] = 'Harus tersisa minimal satu superadmin aktif.';
        } else {
            $upd = $pdo->prepare('UPDATE admin SET role = ? WHERE id = ?');
            $upd->execute([$peran, $id]);

            flash('sukses', 'Peran "' . $target['username'] . '" kini ' . $peran . '.');
            redirect('admin/kelola-admin.php');
        }
    }

    // -----------------------------------------------------------------------
    // Buat tautan reset password (sekali pakai, 60 menit)
    // -----------------------------------------------------------------------
    if ($aksi === 'reset') {
        $id = (int) input('id', '0');

        $stmt = $pdo->prepare('SELECT id, username, is_active FROM admin WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $target = $stmt->fetch();

        if (!$target) {
            $errors[] = 'Akun admin tidak ditemukan.';
        } elseif ((int) $target['is_active'] !== 1) {
            $errors[] = 'Aktifkan akun dulu sebelum membuat tautan reset password.';
        } else {
            $token = admin_reset_buat((int) $target['id'], 3600);

            $_SESSION['admin_reset_tampil'] = [
                'username' => (string) $target['username'],
                'url'      => base_url_penuh('admin/reset-password.php?token=' . $token),
                'sampai'   => time() + 3600,
            ];

            redirect('admin/kelola-admin.php');
        }
    }
}

// Data daftar admin.
$daftarAdmin = $pdo->query(
    'SELECT id, username, nama_lengkap, email, role, is_active, last_login_at, created_at
       FROM admin ORDER BY role ASC, username ASC'
)->fetchAll();

$tautanReset = $_SESSION['admin_reset_tampil'] ?? null;
unset($_SESSION['admin_reset_tampil']);

$page_title = 'Kelola Akun Admin';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Kelola Akun Admin</h1>
                <p class="text-muted-muncak mb-0 text-md">
                    Tambah admin, atur peran, aktif/nonaktifkan, dan buat tautan reset password.
                    Hanya superadmin yang dapat membuka halaman ini.
                </p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('admin/dashboard.php')) ?>">
                <i class="ri-arrow-left-line me-1"></i>Dashboard
            </a>
        </div>

        <?php if ($tautanReset !== null): ?>
            <div class="card-muncak mb-4 reset-tautan-kartu">
                <h2 class="h6 mb-1"><i class="ri-lock-password-line me-1"></i>Tautan reset untuk <strong><?= e((string) $tautanReset['username']) ?></strong></h2>
                <p class="text-muted-muncak text-sm mb-2">
                    Tautan ini hanya berlaku sekali dan kedaluwarsa dalam 60 menit. Salin dan kirim ke
                    admin tersebut lewat jalur aman — tautan hanya ditampilkan sekali di layar ini.
                </p>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <input class="form-control form-control-sm" type="text" readonly
                           value="<?= e((string) $tautanReset['url']) ?>" id="tautanReset"
                           aria-label="Tautan reset password" style="max-width:560px">
                    <button class="btn btn-sm btn-muncak" type="button" data-salin="tautanReset">
                        <i class="ri-file-copy-line me-1"></i>Salin tautan
                    </button>
                </div>
                <p class="text-muted-muncak text-xs mt-2 mb-0" data-salin-status aria-live="polite"></p>
            </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row g-4">

            <!-- FORM TAMBAH -->
            <div class="col-xl-4">
                <div class="card-muncak">
                    <h2 class="h5 mb-3">Tambah admin</h2>

                    <form method="post" action="<?= e(base_url('admin/kelola-admin.php')) ?>" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="tambah">

                        <div class="mb-3">
                            <label class="form-label" for="username">Username</label>
                            <input class="form-control" id="username" name="username" type="text" maxlength="50"
                                   required autocomplete="off" placeholder="mis. admin2">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="nama_lengkap">Nama lengkap</label>
                            <input class="form-control" id="nama_lengkap" name="nama_lengkap" type="text" maxlength="100" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="email">Email <span class="text-muted-muncak">(opsional)</span></label>
                            <input class="form-control" id="email" name="email" type="email" maxlength="120">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="role">Peran</label>
                            <select class="form-select" id="role" name="role">
                                <option value="admin">Admin</option>
                                <option value="superadmin">Superadmin</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password">Password</label>
                            <input class="form-control" id="password" name="password" type="password"
                                   minlength="8" autocomplete="new-password" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password_ulang">Ulangi password</label>
                            <input class="form-control" id="password_ulang" name="password_ulang" type="password"
                                   minlength="8" autocomplete="new-password" required>
                        </div>

                        <button class="btn btn-muncak w-100" type="submit">
                            <i class="ri-user-add-line me-1"></i>Tambah admin
                        </button>
                    </form>
                </div>
            </div>

            <!-- DAFTAR ADMIN -->
            <div class="col-xl-8">
                <div class="card-muncak p-0">
                    <div class="table-responsive">
                        <table class="table table-admin align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Admin</th>
                                    <th>Peran</th>
                                    <th>Status</th>
                                    <th>Login terakhir</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftarAdmin as $a): ?>
                                    <?php $diri = (int) $a['id'] === (int) $admin['id']; ?>
                                    <tr>
                                        <td>
                                            <span class="d-block fw-semibold text-sm"><?= e((string) $a['nama_lengkap']) ?></span>
                                            <span class="d-block text-muted-muncak text-2xs"><?= e((string) $a['username']) ?><?= !empty($a['email']) ? ' · ' . e((string) $a['email']) : '' ?></span>
                                            <?php if ($diri): ?>
                                                <span class="badge text-bg-light border text-2xs mt-1">akun kamu</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="post" action="<?= e(base_url('admin/kelola-admin.php')) ?>" class="d-inline-flex gap-1 align-items-center m-0">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="aksi" value="peran">
                                                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                                <label class="visually-hidden" for="peran-<?= (int) $a['id'] ?>">Peran <?= e((string) $a['username']) ?></label>
                                                <select class="form-select form-select-sm" id="peran-<?= (int) $a['id'] ?>" name="role"
                                                        <?= $diri ? 'disabled' : '' ?> style="width:auto">
                                                    <option value="admin" <?= $a['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                                    <option value="superadmin" <?= $a['role'] === 'superadmin' ? 'selected' : '' ?>>Superadmin</option>
                                                </select>
                                                <?php if (!$diri): ?>
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit">Simpan</button>
                                                <?php endif; ?>
                                            </form>
                                        </td>
                                        <td>
                                            <span class="badge <?= (int) $a['is_active'] === 1 ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                                <?= (int) $a['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                            </span>
                                        </td>
                                        <td class="text-sm text-nowrap">
                                            <?= !empty($a['last_login_at']) ? e(tanggal_indo((string) $a['last_login_at'], true)) : '-' ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex flex-wrap gap-1 justify-content-end">
                                                <?php if (!$diri): ?>
                                                    <form method="post" action="<?= e(base_url('admin/kelola-admin.php')) ?>" class="m-0"
                                                          data-konfirmasi="<?= (int) $a['is_active'] === 1 ? 'Nonaktifkan akun ini? Admin tidak bisa masuk sampai diaktifkan lagi.' : 'Aktifkan kembali akun ini?' ?>">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="aksi" value="status">
                                                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                                        <input type="hidden" name="status" value="<?= (int) $a['is_active'] === 1 ? 'nonaktif' : 'aktif' ?>">
                                                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                                                            <i class="<?= (int) $a['is_active'] === 1 ? 'ri-user-forbid-line' : 'ri-user-follow-line' ?> me-1"></i>
                                                            <?= (int) $a['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if ((int) $a['is_active'] === 1): ?>
                                                    <form method="post" action="<?= e(base_url('admin/kelola-admin.php')) ?>" class="m-0"
                                                          data-konfirmasi="Buat tautan reset password untuk <?= e((string) $a['username']) ?>? Tautan lama yang belum dipakai tetap berlaku sampai kedaluwarsa.">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="aksi" value="reset">
                                                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                                                            <i class="ri-key-2-line me-1"></i>Buat tautan reset
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <p class="text-muted-muncak text-xs mt-2 mb-0">
                    <i class="ri-information-line me-1"></i>
                    Tautan reset berlaku sekali pakai selama 60 menit. Satu-satunya superadmin aktif tidak bisa
                    diturunkan atau dinonaktifkan, dan peran akun sendiri tidak bisa diubah.
                </p>
            </div>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
