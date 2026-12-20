<?php
/**
 * MUNCAK — Admin: akun saya.
 * Mengubah password sendiri. Password lama wajib diverifikasi ulang.
 */

require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pdo    = db();
$admin  = current_admin();
$errors = [];

if (is_post()) {
    csrf_require();

    // Bersihkan berkas status runtime lama (throttle login & rate limit).
    if (input('aksi') === 'bersihkan_state') {
        $bersih = state_runtime_bersihkan();

        flash('sukses', 'Berkas status lama dibersihkan: '
            . $bersih['login'] . ' berkas login, ' . $bersih['rate'] . ' berkas laju. '
            . 'Sisa: ' . $bersih['tersisa_login'] . ' login, ' . $bersih['tersisa_rate'] . ' laju.');
        redirect('admin/akun.php');
    }

    $lama   = isset($_POST['password_lama']) && is_string($_POST['password_lama']) ? $_POST['password_lama'] : '';
    $baru   = isset($_POST['password_baru']) && is_string($_POST['password_baru']) ? $_POST['password_baru'] : '';
    $ulangi = isset($_POST['password_ulangi']) && is_string($_POST['password_ulangi']) ? $_POST['password_ulangi'] : '';

    if ($lama === '' || $baru === '' || $ulangi === '') {
        $errors[] = 'Semua kolom password wajib diisi.';
    }

    if (mb_strlen($baru) < 8) {
        $errors[] = 'Password baru minimal 8 karakter.';
    }

    if ($baru !== $ulangi) {
        $errors[] = 'Ulangi password baru tidak sama.';
    }

    if ($errors === []) {
        $stmt = $pdo->prepare('SELECT password_hash FROM admin WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $admin['id']]);
        $hash = (string) ($stmt->fetchColumn() ?: '');

        if ($hash === '' || !password_verify($lama, $hash)) {
            $errors[] = 'Password lama tidak sesuai.';
        } elseif (password_verify($baru, $hash)) {
            $errors[] = 'Password baru harus berbeda dari password lama.';
        } else {
            $upd = $pdo->prepare('UPDATE admin SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($baru, PASSWORD_DEFAULT), (int) $admin['id']]);

            flash('sukses', 'Password diperbarui. Gunakan password baru saat login berikutnya.');
            redirect('admin/akun.php');
        }
    }
}

// Status berkas runtime (untuk kartu pemeliharaan).
$stateRuntime = ['login' => 0, 'rate' => 0, 'ukuran' => 0];

foreach ([login_state_dir(), rate_dir()] as $dirRuntime) {
    foreach ((array) glob($dirRuntime . '/*.json') as $berkasRuntime) {
        if (!is_file($berkasRuntime)) {
            continue;
        }
        $stateRuntime['ukuran'] += (int) filesize($berkasRuntime);
        $stateRuntime[basename($dirRuntime) === 'login' ? 'login' : 'rate']++;
    }
}

// Informasi akun (bukan hash).
$stmt = $pdo->prepare('SELECT username, nama_lengkap, email, role, is_active, last_login_at, created_at
                         FROM admin WHERE id = ? LIMIT 1');
$stmt->execute([(int) $admin['id']]);
$akun = $stmt->fetch() ?: [];

$page_title = 'Akun saya';
$layout     = 'admin';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h1 class="section-title mb-1">Akun saya</h1>
                <p class="mb-0 text-muted-muncak" >
                    Ubah password dan lihat informasi akun yang sedang dipakai.
                </p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(base_url('admin/dashboard.php')) ?>">
                <i class="ri-arrow-left-line me-1"></i>Kembali ke dashboard
            </a>
        </div>

        <?php if ($errors !== []): ?>
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $pesan): ?>
                        <li><?= e($pesan) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card-muncak h-100">
                    <h2 class="h6 mb-3">Informasi akun</h2>
                    <dl class="row mb-0 text-md" >
                        <dt class="col-5 text-muted-muncak">Username</dt>
                        <dd class="col-7"><?= e((string) ($akun['username'] ?? $admin['username'])) ?></dd>

                        <dt class="col-5 text-muted-muncak">Nama</dt>
                        <dd class="col-7"><?= e((string) ($akun['nama_lengkap'] ?? $admin['nama_lengkap'])) ?></dd>

                        <dt class="col-5 text-muted-muncak">Email</dt>
                        <dd class="col-7"><?= e((string) ($akun['email'] ?? '-')) ?></dd>

                        <dt class="col-5 text-muted-muncak">Peran</dt>
                        <dd class="col-7">
                            <span class="badge text-bg-light border">
                                <i class="ri-shield-user-line me-1"></i><?= e((string) ($akun['role'] ?? $admin['role'])) ?>
                            </span>
                        </dd>

                        <dt class="col-5 text-muted-muncak">Login terakhir</dt>
                        <dd class="col-7">
                            <?= !empty($akun['last_login_at'])
                                ? e(date('d/m/Y H:i', strtotime((string) $akun['last_login_at'])))
                                : 'belum tercatat' ?>
                        </dd>

                        <dt class="col-5 text-muted-muncak">Sesi berakhir</dt>
                        <dd class="col-7">
                            otomatis setelah <?= e((string) SESSION_IDLE_MENIT) ?> menit tanpa aktivitas
                        </dd>
                    </dl>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card-muncak">
                    <h2 class="h6 mb-1">Ubah password</h2>
                    <p class="text-muted-muncak mb-3 text-sm" >
                        Minimal 8 karakter. Sebaiknya bukan kata yang mudah ditebak.
                    </p>

                    <form method="post" action="<?= e(base_url('admin/akun.php')) ?>" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label" for="password_lama">Password lama</label>
                            <input class="form-control" id="password_lama" name="password_lama" type="password"
                                   autocomplete="current-password" required>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="password_baru">Password baru</label>
                                <input class="form-control" id="password_baru" name="password_baru" type="password"
                                       minlength="8" autocomplete="new-password" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="password_ulangi">Ulangi password baru</label>
                                <input class="form-control" id="password_ulangi" name="password_ulangi" type="password"
                                       minlength="8" autocomplete="new-password" required>
                            </div>
                        </div>

                        <button class="btn btn-muncak mt-4" type="submit">
                            <i class="ri-lock-password-line me-1"></i>Simpan password baru
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-4">
            <div class="col-lg-8">
                <div class="card-muncak">
                    <h2 class="h6 mb-1"><i class="ri-broom-line me-1"></i>Pemeliharaan berkas status</h2>
                    <p class="text-muted-muncak text-sm mb-3">
                        Status percobaan login dan pembatasan laju disimpan sebagai berkas di
                        <code>storage/</code>. Berkas yang lebih tua dari 7 hari sudah tidak
                        berlaku dan aman dihapus.
                    </p>

                    <p class="text-sm mb-3">
                        Saat ini: <strong><?= (int) $stateRuntime['login'] ?></strong> berkas login,
                        <strong><?= (int) $stateRuntime['rate'] ?></strong> berkas laju,
                        total <strong><?= e(number_format((int) $stateRuntime['ukuran'] / 1024, 1, ',', '.')) ?> KB</strong>.
                    </p>

                    <form method="post" action="<?= e(base_url('admin/akun.php')) ?>"
                          data-konfirmasi="Hapus berkas status yang lebih tua dari 7 hari?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="bersihkan_state">
                        <button class="btn btn-outline-secondary btn-sm" type="submit">
                            <i class="ri-delete-bin-6-line me-1"></i>Bersihkan berkas lama
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
