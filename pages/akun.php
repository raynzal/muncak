<?php
/**
 * MUNCAK — Halaman akun pendaki.
 *
 * Tiga tab dalam satu halaman (tanpa JavaScript wajib):
 *   ?tab=pesanan (bawaan) : riwayat pesanan, kelengkapan dokumen, tautkan pesanan
 *   ?tab=profil           : ubah nama/WhatsApp dan ganti password
 *   ?tab=ulasan           : ulasan yang pernah ditulis
 */

require_once __DIR__ . '/../includes/functions.php';

pengguna_require();

$pdo      = db();
$pengguna = pengguna_saat_ini();
$tab      = (string) input('tab', 'pesanan', $_GET);

if (!in_array($tab, ['pesanan', 'profil', 'ulasan'], true)) {
    $tab = 'pesanan';
}

// ---------------------------------------------------------------------------
// Aksi POST
// ---------------------------------------------------------------------------
if (is_post()) {
    csrf_require();

    $aksi = (string) input('aksi', '');

    if ($aksi === 'profil') {
        $nama    = (string) input('nama', '');
        $telepon = (string) input('telepon', '');

        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
            flash('danger', 'Nama lengkap 3–100 karakter.');
        } else {
            $upd = $pdo->prepare('UPDATE pengguna SET nama = ?, telepon = ? WHERE id = ?');
            $upd->execute([$nama, $telepon !== '' ? $telepon : null, $pengguna['id']]);

            $_SESSION['pengguna_nama']    = $nama;
            $_SESSION['pengguna_telepon'] = $telepon;

            flash('sukses', 'Profil diperbarui.');
        }

        redirect('pages/akun.php?tab=profil');
    }

    if ($aksi === 'password') {
        $lama   = isset($_POST['password_lama']) && is_string($_POST['password_lama']) ? $_POST['password_lama'] : '';
        $baru   = isset($_POST['password_baru']) && is_string($_POST['password_baru']) ? $_POST['password_baru'] : '';
        $ulangi = isset($_POST['password_ulang']) && is_string($_POST['password_ulang']) ? $_POST['password_ulang'] : '';

        $stmt = $pdo->prepare('SELECT password_hash FROM pengguna WHERE id = ? LIMIT 1');
        $stmt->execute([$pengguna['id']]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($lama, $hash)) {
            flash('danger', 'Password saat ini tidak cocok.');
        } elseif (strlen($baru) < PENGGUNA_PASSWORD_MIN) {
            flash('danger', 'Password baru minimal ' . PENGGUNA_PASSWORD_MIN . ' karakter.');
        } elseif ($baru !== $ulangi) {
            flash('danger', 'Ulangi password baru belum sama.');
        } else {
            $upd = $pdo->prepare('UPDATE pengguna SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($baru, PASSWORD_DEFAULT), $pengguna['id']]);

            session_secure_rotate();
            flash('sukses', 'Password berhasil diganti.');
        }

        redirect('pages/akun.php?tab=profil');
    }

    if ($aksi === 'tautkan') {
        $hasil = pengguna_tautkan_pesanan($pdo, $pengguna['id'], $pengguna['email'], (string) input('kode', ''));
        flash($hasil['ok'] ? 'sukses' : 'danger', $hasil['pesan']);
        redirect('pages/akun.php');
    }
}

// ---------------------------------------------------------------------------
// Data tampilan
// ---------------------------------------------------------------------------
$ringkasan = pengguna_ringkasan($pdo, $pengguna['id']);
$pesanan   = pengguna_daftar_pesanan($pdo, $pengguna['id']);

// Pemilik pesanan boleh membuka halaman konfirmasi miliknya tanpa mengetik ulang.
foreach ($pesanan as $p) {
    $_SESSION['akses_booking'][(string) $p['kode_booking']] = true;
}

// Semua dokumen milik pesanan di halaman ini, satu query (tanpa N+1).
$dokumenPerPesanan = [];

if ($pesanan !== []) {
    $idPesanan = array_map(static fn (array $r): int => (int) $r['id'], $pesanan);
    $in        = implode(',', array_fill(0, count($idPesanan), '?'));

    try {
        $stmt = $pdo->prepare(
            "SELECT booking_id, jenis, status FROM dokumen WHERE booking_id IN ($in)"
        );
        $stmt->execute($idPesanan);

        foreach ($stmt->fetchAll() as $d) {
            $dokumenPerPesanan[(int) $d['booking_id']][] = [
                'jenis'  => (string) $d['jenis'],
                'status' => (string) $d['status'],
            ];
        }
    } catch (Throwable $e) {
        error_log('[MUNCAK][AKUN][DOKUMEN] ' . $e->getMessage());
    }
}

$ulasanSaya = $tab === 'ulasan' ? ulasan_milik_pengguna($pdo, $pengguna['id']) : [];

$page_title = 'Akun saya';
$page_desc  = 'Kelola pesanan pendakian, dokumen, tiket, dan ulasan di akun MUNCAK.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section akun-section">
    <div class="container">

        <!-- Kepala akun -->
        <div class="akun-kepala">
            <div class="akun-identitas">
                <span class="akun-avatar" aria-hidden="true">
                    <?= e(mb_strtoupper(mb_substr($pengguna['nama'], 0, 1))) ?>
                </span>
                <div>
                    <p class="akun-sapaan mb-0">Akun pendaki</p>
                    <h1 class="akun-nama mb-0"><?= e($pengguna['nama']) ?></h1>
                    <p class="akun-email mb-0"><i class="ri-mail-line me-1"></i><?= e($pengguna['email']) ?></p>
                </div>
            </div>

            <form method="post" action="<?= e(base_url('pages/keluar.php')) ?>" class="m-0">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-secondary" type="submit">
                    <i class="ri-logout-box-r-line me-1"></i>Keluar
                </button>
            </form>
        </div>

        <!-- Ringkasan -->
        <div class="akun-ringkasan">
            <div class="akun-stat">
                <span class="akun-stat-angka"><?= (int) $ringkasan['total'] ?></span>
                <span class="akun-stat-label">Total pesanan</span>
            </div>
            <div class="akun-stat">
                <span class="akun-stat-angka"><?= (int) $ringkasan['akan_datang'] ?></span>
                <span class="akun-stat-label">Akan datang</span>
            </div>
            <div class="akun-stat">
                <span class="akun-stat-angka"><?= (int) $ringkasan['selesai'] ?></span>
                <span class="akun-stat-label">Selesai</span>
            </div>
            <div class="akun-stat">
                <span class="akun-stat-angka"><?= (int) $ringkasan['ulasan'] ?></span>
                <span class="akun-stat-label">Ulasan</span>
            </div>
        </div>

        <!-- Tab -->
        <nav class="akun-tab" aria-label="Bagian akun">
            <?php
            $tabDaftar = [
                'pesanan' => ['ikon' => 'ri-file-list-3-line', 'label' => 'Pesanan saya'],
                'profil'  => ['ikon' => 'ri-user-settings-line', 'label' => 'Profil &amp; sandi'],
                'ulasan'  => ['ikon' => 'ri-star-smile-line', 'label' => 'Ulasan saya'],
            ];
            foreach ($tabDaftar as $kunci => $info): ?>
                <a class="akun-tab-item <?= $tab === $kunci ? 'aktif' : '' ?>"
                   href="<?= e(base_url('pages/akun.php?tab=' . $kunci)) ?>"
                   <?= $tab === $kunci ? 'aria-current="page"' : '' ?>>
                    <i class="<?= $info['ikon'] ?>" aria-hidden="true"></i>
                    <span><?= $info['label'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($tab === 'pesanan'): ?>

            <?php if ($pesanan === []): ?>
                <div class="empty-state">
                    <span class="icon-kosong"><i class="ri-route-line"></i></span>
                    <h2 class="empty-state-judul">Belum ada pesanan</h2>
                    <p class="empty-state-teks">
                        Mulai dari memilih gunung dan jalur, lalu tentukan tanggal yang masih punya kuota.
                    </p>
                    <a class="btn btn-muncak" href="<?= e(base_url('pages/gunung.php')) ?>">
                        <i class="ri-triangle-line me-1"></i>Lihat daftar gunung
                    </a>
                </div>
            <?php else: ?>
                <div class="pesanan-list">
                    <?php foreach ($pesanan as $p): ?>
                        <?php
                        $kode         = (string) $p['kode_booking'];
                        $dokumenJumlah = (int) $p['jumlah_dokumen'];
                        $dokumenWajib  = count(DOKUMEN_WAJIB);
                        $bisaUlas      = $p['sudah_ulasan'] == 0
                            && in_array((string) $p['status'], ULASAN_STATUS_BOLEH, true)
                            && (string) $p['tanggal'] <= date('Y-m-d');
                        $mendatang     = (string) $p['tanggal'] >= date('Y-m-d');
                        ?>
                        <article class="pesanan-kartu">
                            <div class="pesanan-media">
                                <?php if (!empty($p['gunung_gambar'])): ?>
                                    <img src="<?= e(base_url((string) $p['gunung_gambar'])) ?>" alt="" loading="lazy" width="120" height="120">
                                <?php else: ?>
                                    <span class="pesanan-media-kosong"><i class="ri-image-line"></i></span>
                                <?php endif; ?>
                            </div>

                            <div class="pesanan-isi">
                                <div class="pesanan-atas">
                                    <div>
                                        <h2 class="pesanan-judul mb-0"><?= e((string) $p['gunung_nama']) ?></h2>
                                        <p class="pesanan-jalur mb-0"><i class="ri-signpost-line me-1"></i><?= e((string) $p['jalur_nama']) ?></p>
                                    </div>
                                    <span class="badge <?= e(badge_status_booking((string) $p['status'])) ?>">
                                        <?= e(label_status_booking((string) $p['status'])) ?>
                                    </span>
                                </div>

                                <dl class="pesanan-meta">
                                    <div><dt>Tanggal</dt><dd><?= e(tanggal_indo((string) $p['tanggal'], true)) ?></dd></div>
                                    <div><dt>Peserta</dt><dd><?= (int) $p['jumlah_peserta'] ?> orang</dd></div>
                                    <div><dt>Kode</dt><dd><code><?= e($kode) ?></code></dd></div>
                                    <div><dt>Dokumen</dt><dd><?= $dokumenJumlah ?> berkas</dd></div>
                                </dl>

                                <?php if ($mendatang && in_array((string) $p['status'], ['menunggu', 'dikonfirmasi'], true)): ?>
                                    <?php
                                    $cekDok = dokumen_checklist_wajib($dokumenPerPesanan[(int) $p['id']] ?? []);
                                    $terpenuhi = 0;
                                    foreach ($cekDok as $itemDok) {
                                        if (in_array($itemDok['status'], ['disetujui', 'menunggu'], true)) {
                                            $terpenuhi++;
                                        }
                                    }
                                    $persen = $dokumenWajib > 0
                                        ? (int) round($terpenuhi / $dokumenWajib * 100)
                                        : 0;
                                    $lencana = [
                                        'disetujui' => ['ikon' => 'ri-checkbox-circle-fill', 'teks' => 'Disetujui'],
                                        'menunggu'  => ['ikon' => 'ri-time-line',           'teks' => 'Diperiksa'],
                                        'ditolak'   => ['ikon' => 'ri-close-circle-fill',   'teks' => 'Ditolak'],
                                        'belum'     => ['ikon' => 'ri-circle-line',         'teks' => 'Belum diunggah'],
                                    ];
                                    ?>
                                    <div class="pesanan-progres" role="group" aria-label="Kelengkapan dokumen wajib">
                                        <div class="pesanan-progres-baris">
                                            <span>Kelengkapan dokumen wajib</span>
                                            <strong><?= $terpenuhi ?>/<?= $dokumenWajib ?> &middot; <?= $persen ?>%</strong>
                                        </div>
                                        <div class="pesanan-progres-bar" aria-hidden="true">
                                            <span style="width:<?= $persen ?>%"></span>
                                        </div>
                                        <ul class="dokumen-cek">
                                            <?php foreach ($cekDok as $jenisDok => $itemDok): ?>
                                                <?php $gaya = $lencana[$itemDok['status']] ?? $lencana['belum']; ?>
                                                <li class="dokumen-cek-item dokumen-cek--<?= e($itemDok['status']) ?>">
                                                    <i class="<?= e($gaya['ikon']) ?>" aria-hidden="true"></i>
                                                    <span class="dokumen-cek-label"><?= e($itemDok['label']) ?></span>
                                                    <span class="dokumen-cek-status"><?= e($gaya['teks']) ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>

                                <div class="pesanan-aksi">
                                    <a class="btn btn-sm btn-muncak" href="<?= e(base_url('pages/konfirmasi.php?kode=' . urlencode($kode))) ?>">
                                        <i class="ri-eye-line me-1"></i>Buka pesanan
                                    </a>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(base_url('pages/tiket.php?kode=' . urlencode($kode))) ?>">
                                        <i class="ri-qr-code-line me-1"></i>Tiket
                                    </a>
                                    <?php if ($bisaUlas): ?>
                                        <a class="btn btn-sm btn-outline-secondary"
                                           href="<?= e(base_url('pages/detail-gunung.php?slug=' . urlencode((string) $p['gunung_slug']) . '#ulasan')) ?>">
                                            <i class="ri-star-line me-1"></i>Beri ulasan
                                        </a>
                                    <?php elseif ((int) $p['sudah_ulasan'] > 0): ?>
                                        <span class="pesanan-tanda"><i class="ri-check-line"></i>Sudah diulas</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Tautkan pesanan lama -->
            <div class="akun-kartu mt-4">
                <h2 class="akun-kartu-judul"><i class="ri-link me-1"></i>Punya pesanan lama?</h2>
                <p class="text-muted-muncak text-sm mb-3">
                    Masukkan kode booking yang dibuat sebelum kamu punya akun. Kode harus cocok
                    dengan email <strong><?= e($pengguna['email']) ?></strong>.
                </p>
                <form method="post" action="<?= e(base_url('pages/akun.php')) ?>" class="d-flex flex-wrap gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="tautkan">
                    <label class="visually-hidden" for="kode-taut">Kode booking</label>
                    <input class="form-control" id="kode-taut" name="kode" type="text" maxlength="12"
                           placeholder="Contoh: MNC-XXXXXX" required style="max-width:220px">
                    <button class="btn btn-outline-secondary" type="submit">Tautkan</button>
                </form>
            </div>

        <?php elseif ($tab === 'profil'): ?>

            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="akun-kartu h-100">
                        <h2 class="akun-kartu-judul"><i class="ri-user-line me-1"></i>Data diri</h2>
                        <form method="post" action="<?= e(base_url('pages/akun.php?tab=profil')) ?>" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="profil">

                            <div class="mb-3">
                                <label class="form-label" for="nama">Nama lengkap</label>
                                <input class="form-control" id="nama" name="nama" type="text" maxlength="100"
                                       required value="<?= e($pengguna['nama']) ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="email-tampil">Email</label>
                                <input class="form-control" id="email-tampil" type="email" value="<?= e($pengguna['email']) ?>" disabled>
                                <p class="form-text mb-0">Email dipakai untuk mencocokkan pesanan, jadi tidak bisa diubah sendiri.</p>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="telepon">Nomor WhatsApp</label>
                                <input class="form-control" id="telepon" name="telepon" type="tel" maxlength="20"
                                       value="<?= e((string) ($pengguna['telepon'] ?? '')) ?>">
                            </div>

                            <button class="btn btn-muncak" type="submit">
                                <i class="ri-save-line me-1"></i>Simpan perubahan
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="akun-kartu h-100">
                        <h2 class="akun-kartu-judul"><i class="ri-lock-password-line me-1"></i>Ganti password</h2>
                        <form method="post" action="<?= e(base_url('pages/akun.php?tab=profil')) ?>" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="password">

                            <div class="mb-3">
                                <label class="form-label" for="password_lama">Password saat ini</label>
                                <input class="form-control" id="password_lama" name="password_lama" type="password"
                                       autocomplete="current-password" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="password_baru">Password baru</label>
                                <div class="input-grup-sandi">
                                    <input class="form-control" id="password_baru" name="password_baru" type="password"
                                           autocomplete="new-password" required minlength="<?= (int) PENGGUNA_PASSWORD_MIN ?>"
                                           data-ukur-sandi>
                                    <button class="btn btn-outline-secondary" type="button"
                                            data-lirik-sandi="password_baru" aria-label="Tampilkan password">
                                        <i class="ri-eye-line" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="sandi-kuat mt-2" data-sandi-kuat aria-hidden="true">
                                    <span></span><span></span><span></span>
                                </div>
                                <p class="form-text mb-0" data-sandi-teks>
                                    Minimal <?= (int) PENGGUNA_PASSWORD_MIN ?> karakter.
                                </p>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="password_ulang">Ulangi password baru</label>
                                <input class="form-control" id="password_ulang" name="password_ulang" type="password"
                                       autocomplete="new-password" required>
                            </div>

                            <button class="btn btn-outline-secondary" type="submit">
                                <i class="ri-shield-keyhole-line me-1"></i>Ganti password
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        <?php else: ?>

            <?php if ($ulasanSaya === []): ?>
                <div class="empty-state">
                    <span class="icon-kosong"><i class="ri-star-line"></i></span>
                    <h2 class="empty-state-judul">Belum ada ulasan</h2>
                    <p class="empty-state-teks">
                        Ulasan bisa ditulis setelah pendakian selesai, dan muncul di halaman gunung
                        untuk membantu pendaki lain.
                    </p>
                </div>
            <?php else: ?>
                <div class="ulasan-saya-list">
                    <?php foreach ($ulasanSaya as $u): ?>
                        <article class="akun-kartu">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <h2 class="h6 mb-1">
                                        <a href="<?= e(base_url('pages/detail-gunung.php?slug=' . urlencode((string) $u['gunung_slug']))) ?>">
                                            <?= e((string) $u['gunung_nama']) ?>
                                        </a>
                                    </h2>
                                    <p class="text-muted-muncak text-sm mb-2">
                                        <?= e(tanggal_indo((string) $u['created_at'], true)) ?>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <?= bintang_html((int) $u['rating']) ?>
                                    <?php if ((string) $u['status'] !== 'tampil'): ?>
                                        <span class="badge text-bg-secondary ms-1">disembunyikan pengelola</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if (!empty($u['komentar'])): ?>
                                <p class="mb-0 text-muted-muncak"><?= nl2br(e((string) $u['komentar'])) ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
