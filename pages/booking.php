<?php
/**
 * MUNCAK — Form pemesanan tiket pendakian (publik).
 *
 * Satu halaman, tiga bagian: jalur & tanggal, data pemesan, data peserta.
 * Pemeriksaan kuota yang mengikat dilakukan di proses/simpan-booking.php
 * (di dalam transaksi), bukan di halaman ini.
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

$pdo = db_soft();

$errors = $_SESSION['booking_errors'] ?? [];
$old    = $_SESSION['booking_old'] ?? [];
unset($_SESSION['booking_errors'], $_SESSION['booking_old']);

$jalurId = (int) ($old['jalur_id'] ?? input('jalur', '0', $_GET));
$tanggal = (string) ($old['tanggal'] ?? input('tanggal', '', $_GET));

// Token idempotensi: satu token per form yang ditampilkan.
if (empty($_SESSION['booking_token'])) {
    $_SESSION['booking_token'] = bin2hex(random_bytes(32));
}

$daftarJalur = [];
$jalur       = null;
$sisa        = null;

if ($pdo !== null) {
    try {
        $daftarJalur = $pdo->query(
            "SELECT j.id, j.nama, j.titik_awal, g.nama AS gunung_nama, g.slug AS gunung_slug
               FROM jalur j
               JOIN gunung g ON g.id = j.gunung_id
              WHERE g.status = 'aktif' AND j.status = 'buka'
              ORDER BY g.nama ASC, j.nama ASC"
        )->fetchAll();

        if ($jalurId > 0) {
            $stmt = $pdo->prepare(
                "SELECT j.id, j.nama, j.titik_awal, j.estimasi_jam, j.jarak_km,
                        g.nama AS gunung_nama, g.slug AS gunung_slug, g.persyaratan
                   FROM jalur j
                   JOIN gunung g ON g.id = j.gunung_id
                  WHERE j.id = ? AND j.status = 'buka' AND g.status = 'aktif'
                  LIMIT 1"
            );
            $stmt->execute([$jalurId]);
            $jalur = $stmt->fetch() ?: null;

            if ($jalur !== null && $tanggal !== '') {
                $stmt = $pdo->prepare('SELECT kuota_maks, status FROM kuota WHERE jalur_id = ? AND tanggal = ? LIMIT 1');
                $stmt->execute([$jalurId, $tanggal]);
                $k = $stmt->fetch();

                if ($k) {
                    $terpakai = kuota_terpakai($pdo, $jalurId, $tanggal);
                    $sisa = [
                        'maks'     => (int) $k['kuota_maks'],
                        'terpakai' => $terpakai,
                        'sisa'     => max(0, (int) $k['kuota_maks'] - $terpakai),
                        'status'   => (string) $k['status'],
                    ];
                }
            }
        }
    } catch (Throwable $e) {
        error_log('[MUNCAK][BOOKING] ' . $e->getMessage());
    }
}

// Peserta: isi ulang dari kiriman sebelumnya, atau satu baris kosong.
$pesertaAwal = $old['peserta'] ?? null;
if (!is_array($pesertaAwal) || $pesertaAwal === []) {
    $pesertaAwal = [[
        'nama' => '', 'nik' => '', 'jenis_kelamin' => 'L',
        'kontak_darurat_nama' => '', 'kontak_darurat_telepon' => '',
    ]];
}

$bisaPesan = $sisa === null || ($sisa['status'] === 'buka' && $sisa['sisa'] > 0);

// Akun pendaki: data pemesan diisi otomatis agar tidak mengetik ulang.
$penggunaBooking = pengguna_saat_ini();
$isiPemesan = [
    'nama'    => (string) ($old['nama_pemesan'] ?? ($penggunaBooking['nama'] ?? '')),
    'telepon' => (string) ($old['telepon_pemesan'] ?? ($penggunaBooking['telepon'] ?? '')),
    'email'   => (string) ($old['email_pemesan'] ?? ($penggunaBooking['email'] ?? '')),
];

$page_title  = 'Pesan Tiket Pendakian';
$page_desc   = 'Ajukan pemesanan tiket pendakian: pilih jalur, tanggal, dan isi data peserta.';
$body_class  = 'page-booking';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="row mb-4">
            <div class="col-lg-8">
                <h1 data-aos="fade-up" class="section-title mb-1">Pesan tiket pendakian</h1>
                <p data-aos="fade-up" class="section-lead mb-2">
                    Isi data pemesan dan seluruh peserta. Kuota diperiksa ulang saat
                    formulir dikirim, sehingga tidak terjadi pemesanan melebihi kuota.
                </p>
                <a class="small" href="<?= e(base_url('pages/panduan-booking.php')) ?>">
                    <i class="ri-book-open-line me-1"></i>Baca panduan booking pendaki
                </a>

                <?php if ($penggunaBooking !== null): ?>
                    <div class="alert alert-light border py-2 text-sm mt-3 mb-0 d-inline-flex flex-wrap align-items-center gap-2">
                        <i class="ri-user-smile-line" aria-hidden="true"></i>
                        <span>Memesan sebagai <strong><?= e($penggunaBooking['nama']) ?></strong> — data pemesan terisi otomatis.</span>
                        <a href="<?= e(base_url('pages/akun.php')) ?>">Akun saya</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($sisa !== null && !$bisaPesan): ?>
            <div data-aos="fade-up" class="alert alert-warning">
                <i class="ri-error-warning-line me-1"></i>
                <?= $sisa['status'] === 'tutup'
                    ? 'Tanggal ini sedang ditutup oleh pengelola. Pilih tanggal lain.'
                    : 'Kuota untuk tanggal ini sudah penuh. Pilih tanggal lain.' ?>
            </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div data-aos="fade-up" class="alert alert-danger">
                <strong class="d-block mb-1">Pemesanan belum dapat diproses:</strong>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e((string) $err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(base_url('proses/simpan-booking.php')) ?>" id="formBooking" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token_submit" value="<?= e((string) $_SESSION['booking_token']) ?>">

            <div class="row g-4">

                <!-- KIRI: jalur, pemesan, catatan -->
                <div class="col-lg-7">

                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                        <h2 class="h6 text-uppercase text-muted-muncak mb-3" style="letter-spacing:.1em">
                            <span class="langkah-nomor">1</span> Jalur &amp; tanggal
                        </h2>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="jalur_id">Jalur pendakian</label>
                                <select class="form-select" id="jalur_id" name="jalur_id" required>
                                    <option value="0">Pilih jalur</option>
                                    <?php foreach ($daftarJalur as $j): ?>
                                        <option value="<?= (int) $j['id'] ?>" <?= $jalurId === (int) $j['id'] ? 'selected' : '' ?>>
                                            <?= e((string) $j['gunung_nama']) ?> &mdash; <?= e((string) $j['nama']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label" for="tanggal">Tanggal pendakian</label>
                                <input class="form-control" id="tanggal" name="tanggal" type="date"
                                       min="<?= e(date('Y-m-d')) ?>" required value="<?= e($tanggal) ?>">
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label" for="tampil-kuota">Sisa kuota</label>
                                <div class="form-control-plaintext" id="tampil-kuota" style="min-height:2.6rem">
                                    <?php if ($sisa !== null): ?>
                                        <span class="badge <?= $sisa['status'] === 'buka' && $sisa['sisa'] > 0 ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                            <?= e((string) $sisa['sisa']) ?> dari <?= e((string) $sisa['maks']) ?> tersedia
                                        </span>
                                        <a class="small ms-1" href="<?= e(base_url('pages/cek-kuota.php?gunung=' . ($jalur['gunung_slug'] ?? '') . '&jalur=' . $jalurId . '&tanggal=' . urlencode($tanggal))) ?>">
                                            detail
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted-muncak small">Pilih jalur &amp; tanggal untuk melihat kuota.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($jalur !== null && !empty($jalur['persyaratan'])): ?>
                            <div data-aos="fade-up" class="alert alert-warning mt-3 mb-0 py-2 text-sm" >
                                <strong>Persyaratan <?= e((string) $jalur['gunung_nama']) ?>:</strong>
                                <?= nl2br(e((string) $jalur['persyaratan'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                        <h2 class="h6 text-uppercase text-muted-muncak mb-3" style="letter-spacing:.1em">
                            <span class="langkah-nomor">2</span> Data pemesan
                        </h2>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label" for="nama_pemesan">Nama lengkap</label>
                                <input class="form-control" id="nama_pemesan" name="nama_pemesan" type="text"
                                       maxlength="100" required value="<?= e($isiPemesan['nama']) ?>">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="telepon_pemesan">Nomor telepon/WhatsApp</label>
                                <input class="form-control" id="telepon_pemesan" name="telepon_pemesan" type="tel"
                                       maxlength="20" required value="<?= e($isiPemesan['telepon']) ?>">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="email_pemesan">Email</label>
                                <input class="form-control" id="email_pemesan" name="email_pemesan" type="email"
                                       maxlength="120" required value="<?= e($isiPemesan['email']) ?>"
                                       <?= $penggunaBooking !== null ? 'readonly' : '' ?>>
                                <div class="form-text">Dipakai bersama kode booking untuk membuka status pesanan.</div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="alamat_pemesan">Alamat <span class="text-muted-muncak">(opsional)</span></label>
                                <input class="form-control" id="alamat_pemesan" name="alamat_pemesan" type="text"
                                       maxlength="255" value="<?= e((string) ($old['alamat_pemesan'] ?? '')) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="catatan">Catatan <span class="text-muted-muncak">(opsional)</span></label>
                                <textarea class="form-control" id="catatan" name="catatan" rows="2" maxlength="500"><?= e((string) ($old['catatan'] ?? '')) ?></textarea>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- KANAN: peserta -->
                <div class="col-lg-5">
                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h6 text-uppercase text-muted-muncak mb-0" style="letter-spacing:.1em">
                                <span class="langkah-nomor">3</span> Data peserta
                            </h2>
                            <span class="badge text-bg-light border" id="hitungPeserta">
                                <?= count($pesertaAwal) ?> orang
                            </span>
                        </div>

                        <div id="daftarPeserta">
                            <?php foreach ($pesertaAwal as $i => $p): ?>
                                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="peserta-kartu" data-peserta>
                                    <div class="peserta-kepala">
                                        <span class="peserta-nomor">Peserta <?= (int) $i + 1 ?></span>
                                    </div>

                                    <div class="mb-2">
                                        <label class="form-label" for="peserta-<?= $i ?>-nama">Nama sesuai identitas</label>
                                        <input class="form-control form-control-sm" type="text"
                                               id="peserta-<?= $i ?>-nama"
                                               name="peserta[<?= $i ?>][nama]" maxlength="100" required
                                               aria-label="Nama peserta <?= (int) $i + 1 ?> sesuai identitas"
                                               value="<?= e((string) ($p['nama'] ?? '')) ?>">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label" for="peserta-<?= $i ?>-nik">NIK (16 angka)</label>
                                        <input class="form-control form-control-sm" type="text"
                                               id="peserta-<?= $i ?>-nik"
                                               name="peserta[<?= $i ?>][nik]" pattern="\d{16}" maxlength="16" required
                                               aria-label="NIK peserta <?= (int) $i + 1 ?>"
                                               inputmode="numeric" value="<?= e((string) ($p['nik'] ?? '')) ?>">
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-5">
                                            <label class="form-label" for="peserta-<?= $i ?>-gender">Gender</label>
                                            <select class="form-select form-select-sm" id="peserta-<?= $i ?>-gender" name="peserta[<?= $i ?>][jenis_kelamin]" aria-label="Jenis kelamin peserta <?= (int) $i + 1 ?>">
                                                <option value="L" <?= ($p['jenis_kelamin'] ?? 'L') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                                <option value="P" <?= ($p['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
                                            </select>
                                        </div>
                                        <div class="col-7">
                                            <label class="form-label" for="peserta-<?= $i ?>-kontak">Kontak darurat</label>
                                            <input class="form-control form-control-sm" type="text"
                                                   id="peserta-<?= $i ?>-kontak"
                                                   name="peserta[<?= $i ?>][kontak_darurat_telepon]" maxlength="20"
                                                   aria-label="Nomor kontak darurat peserta <?= (int) $i + 1 ?>"
                                                   value="<?= e((string) ($p['kontak_darurat_telepon'] ?? '')) ?>">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="form-label" for="peserta-<?= $i ?>-kontak-nama">Nama kontak darurat</label>
                                        <input class="form-control form-control-sm" type="text"
                                               id="peserta-<?= $i ?>-kontak-nama"
                                               name="peserta[<?= $i ?>][kontak_darurat_nama]" maxlength="100"
                                               aria-label="Nama kontak darurat peserta <?= (int) $i + 1 ?>"
                                               value="<?= e((string) ($p['kontak_darurat_nama'] ?? '')) ?>">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <button class="btn btn-outline-secondary btn-sm w-100 mt-2" type="button" id="tambahPeserta"
                                data-maks="<?= (int) MAX_PESERTA_PER_BOOKING ?>">
                            <i class="ri-add-line me-1"></i>Tambah peserta
                        </button>
                        <p class="text-muted-muncak mt-2 mb-0 text-xs" >
                            Maksimal <?= (int) MAX_PESERTA_PER_BOOKING ?> peserta per pemesanan.
                        </p>
                    </div>

                    <?php $promoVarian = 'ringkas'; require __DIR__ . '/../includes/promo-mitra.php'; ?>

                    <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                        <p class="text-muted-muncak mb-2 text-sm"  style="line-height:1.65">
                            Setelah dikirim, kamu akan menerima <strong>kode booking</strong> untuk
                            mengunggah dokumen dan memeriksa status pemesanan.
                        </p>
                        <p class="text-muted-muncak mb-3 text-xs"  style="line-height:1.65">
                            Siapkan KTP, surat keterangan sehat, dan surat izin orang tua/wali.
                            <a href="<?= e(base_url('pages/template-surat-izin.php')) ?>" target="_blank" rel="noopener">
                                Template surat izin
                            </a>
                            tersedia untuk dicetak.
                        </p>
                        <button class="btn btn-muncak w-100" type="submit"<?= $bisaPesan ? '' : ' disabled' ?>>
                            <i class="ri-send-plane-line me-1"></i>Kirim pemesanan
                        </button>
                        <?php if (!$bisaPesan): ?>
                            <p class="text-muted-muncak mt-2 mb-0 text-xs" >
                                Tombol dinonaktifkan sampai ada tanggal dengan kuota tersedia.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- Bar aksi lengket khusus layar kecil (lihat CSS .bar-aksi-lengket) -->
            <div class="bar-aksi-lengket">
                <div class="bar-aksi-info">
                    <span class="bar-aksi-judul"><strong id="hitungPesertaLengket">1 orang</strong> &middot; kuota dicek ulang</span>
                    <span class="bar-aksi-sub">Lengkapi data lalu kirim</span>
                </div>
                <button class="btn btn-muncak" type="submit"<?= $bisaPesan ? '' : ' disabled' ?>>
                    <i class="ri-send-plane-line me-1"></i>Kirim
                </button>
            </div>
        </form>
    </div>
</section>

<script>
(function () {
    var wadah = document.getElementById('daftarPeserta');
    var tombol = document.getElementById('tambahPeserta');
    var hitung = document.getElementById('hitungPeserta');
    var maks = parseInt(tombol.getAttribute('data-maks'), 10) || 10;

    var hitungLengket = document.getElementById('hitungPesertaLengket');

    function perbarui() {
        var kartu = wadah.querySelectorAll('[data-peserta]');
        hitung.textContent = kartu.length + ' orang';

        if (hitungLengket) {
            hitungLengket.textContent = kartu.length + ' orang';
        }

        kartu.forEach(function (el, i) {
            var nomor = el.querySelector('.peserta-nomor');
            if (nomor) {
                nomor.textContent = 'Peserta ' + (i + 1);
            }
            el.querySelectorAll('[name]').forEach(function (input) {
                input.name = input.name.replace(/peserta\[\d+\]/, 'peserta[' + i + ']');
                if (input.id) {
                    input.id = input.id.replace(/^peserta-\d+-/, 'peserta-' + i + '-');
                }
            });
            el.querySelectorAll('label[for]').forEach(function (label) {
                label.htmlFor = label.htmlFor.replace(/^peserta-\d+-/, 'peserta-' + i + '-');
            });
        });

        tombol.disabled = kartu.length >= maks;
    }

    tombol.addEventListener('click', function () {
        var kartu = wadah.querySelectorAll('[data-peserta]');
        if (kartu.length >= maks) {
            return;
        }

        var klon = kartu[0].cloneNode(true);
        klon.querySelectorAll('input').forEach(function (i) {
            i.value = '';
        });
        klon.querySelectorAll('select').forEach(function (s) {
            s.selectedIndex = 0;
        });
        wadah.appendChild(klon);
        perbarui();
    });

    perbarui();
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
