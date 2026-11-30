<?php
/**
 * MUNCAK — Panduan pemesanan tiket pendakian untuk pengunjung.
 * Isi mengikuti aturan nyata di config/app.php dan proses/simpan-booking.php.
 */

require_once __DIR__ . '/../includes/functions.php';

$page_title = 'Panduan booking pendaki';
$page_desc  = 'Langkah lengkap memesan tiket pendakian di MUNCAK: pilih jalur, cek kuota, isi data peserta, simpan kode booking, unggah dokumen, dan tunggu verifikasi.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="row justify-content-center mb-4">
            <div class="col-lg-8">
                <h1 data-aos="fade-up" class="section-title mb-2">Panduan booking pendaki</h1>
                <p data-aos="fade-up" class="section-lead mb-0">
                    Enam langkah dari memilih jalur sampai pemesanan dikonfirmasi pengelola.
                    Ikuti berurutan agar tidak kehilangan kuota atau kode booking.
                </p>
            </div>
        </div>

        <div class="row g-4 justify-content-center">
            <div class="col-lg-8">

                <div data-aos="fade-up" class="alert alert-warning" role="alert">
                    <strong><i class="ri-error-warning-line me-1"></i>Penting:</strong>
                    pemesanan di MUNCAK adalah pencatatan kuota, <strong>bukan izin masuk kawasan</strong>.
                    SIMAKSI tetap diajukan ke pengelola taman nasional resmi.
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h6 text-uppercase text-muted-muncak mb-3" style="letter-spacing:.1em">
                        <span class="langkah-nomor">1</span> Pilih gunung dan jalur
                    </h2>
                    <ul class="mb-0 text-muted-muncak" style="line-height:1.8;font-size:.94rem">
                        <li>Buka halaman <a href="<?= e(base_url('pages/gunung.php')) ?>">Gunung</a>, lalu buka detail gunung yang dituju.</li>
                        <li>Baca <strong>persyaratan</strong> gunung dan pastikan jalur berstatus <strong>buka</strong>
                            di halaman <a href="<?= e(base_url('pages/jalur.php')) ?>">Jalur</a>.</li>
                        <li>Perhatikan usia minimum, jumlah anggota, dan dokumen tambahan yang diminta
                            (misalnya surat izin orang tua atau instansi).</li>
                    </ul>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h6 text-uppercase text-muted-muncak mb-3" style="letter-spacing:.1em">
                        <span class="langkah-nomor">2</span> Periksa kuota tanggal
                    </h2>
                    <ul class="mb-0 text-muted-muncak" style="line-height:1.8;font-size:.94rem">
                        <li>Buka <a href="<?= e(base_url('pages/cek-kuota.php')) ?>">Cek kuota</a>, pilih jalur dan tanggal pendakian.</li>
                        <li>Halaman menampilkan kuota maksimum, jumlah terpakai, dan sisa untuk tanggal tersebut.</li>
                        <li>Bila tanggal <strong>ditutup</strong> atau kuota <strong>penuh</strong>, pilih tanggal lain.
                            Kuota tetap diperiksa ulang saat formulir dikirim.</li>
                    </ul>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h6 text-uppercase text-muted-muncak mb-3" style="letter-spacing:.1em">
                        <span class="langkah-nomor">3</span> Isi formulir pemesanan
                    </h2>
                    <p class="text-muted-muncak mb-2" style="font-size:.94rem">
                        Buka <a href="<?= e(base_url('pages/booking.php')) ?>">Pesan tiket</a> dan lengkapi:
                    </p>
                    <ul class="mb-3 text-muted-muncak" style="line-height:1.8;font-size:.94rem">
                        <li><strong>Data pemesan:</strong> nama lengkap, nomor telepon/WhatsApp, dan email aktif.
                            Alamat dan catatan bersifat opsional.</li>
                        <li><strong>Data peserta:</strong> nama sesuai identitas, NIK 16 angka, jenis kelamin,
                            nama dan nomor kontak darurat. Maksimal <?= (int) MAX_PESERTA_PER_BOOKING ?> peserta
                            per pemesanan.</li>
                        <li>Email wajib benar: email inilah yang dipakai bersama kode booking untuk membuka
                            status pemesanan. Tidak ada notifikasi email, jadi tulis dengan teliti.</li>
                    </ul>
                    <p class="text-muted-muncak mb-0" style="font-size:.85rem">
                        <i class="ri-information-line me-1"></i>
                        Satu email dibatasi maksimal <?= (int) BOOKING_MAKS_AKTIF_PER_EMAIL ?> pemesanan aktif,
                        dengan jeda <?= (int) BOOKING_JEDA_DETIK ?> detik antar pengiriman.
                    </p>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h6 text-uppercase text-muted-muncak mb-3" style="letter-spacing:.1em">
                        <span class="langkah-nomor">4</span> Kirim dan simpan kode booking
                    </h2>
                    <ul class="mb-0 text-muted-muncak" style="line-height:1.8;font-size:.94rem">
                        <li>Setelah formulir dikirim, sistem menampilkan <strong>kode booking</strong>
                            berformat <code>MNC-XXXXXXXX</code>.</li>
                        <li>Simpan kode tersebut (salin, tangkap layar, atau catat). Kode dan email diperlukan
                            untuk membuka halaman konfirmasi kapan pun.</li>
                        <li>Klik ganda tombol kirim tidak membuat dua pemesanan karena formulir memakai token
                            idempotensi.</li>
                    </ul>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h6 text-uppercase text-muted-muncak mb-3" style="letter-spacing:.1em">
                        <span class="langkah-nomor">5</span> Unggah dokumen pendaki
                    </h2>
                    <ul class="mb-3 text-muted-muncak" style="line-height:1.8;font-size:.94rem">
                        <li>Buka <a href="<?= e(base_url('pages/konfirmasi.php')) ?>">Konfirmasi</a>, masukkan
                            kode booking dan email pemesan.</li>
                        <li>Unggah <strong>KTP</strong>, <strong>surat keterangan sehat</strong>, dan
                            <strong>surat izin orang tua/wali</strong>. Ketiganya wajib sebelum pengelola
                            boleh mengonfirmasi pemesanan.</li>
                        <li>Gunakan
                            <a href="<?= e(base_url('pages/template-surat-izin.php')) ?>" target="_blank" rel="noopener">template surat izin</a>
                            lalu unggah hasilnya. Dokumen lain dapat ditambahkan bila diminta gunung yang dituju.</li>
                        <li>Format PDF, JPG, atau PNG dengan ukuran maksimal <?= (int) (UPLOAD_MAX_BYTES / 1024 / 1024) ?> MB
                            per berkas. Dokumen dapat ditautkan ke peserta tertentu (misalnya KTP per orang)
                            atau berlaku umum untuk semua peserta.</li>
                    </ul>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0" style="font-size:.88rem">
                            <thead>
                                <tr>
                                    <th scope="col">Dokumen</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>KTP / identitas</td>
                                    <td><span class="badge text-bg-danger">Wajib</span></td>
                                </tr>
                                <tr>
                                    <td>Surat keterangan sehat</td>
                                    <td><span class="badge text-bg-danger">Wajib</span></td>
                                </tr>
                                <tr>
                                    <td>Surat izin orang tua / wali
                                        <a class="ms-1" style="font-size:.78rem"
                                           href="<?= e(base_url('pages/template-surat-izin.php')) ?>"
                                           target="_blank" rel="noopener">(template)</a>
                                    </td>
                                    <td><span class="badge text-bg-danger">Wajib</span></td>
                                </tr>
                                <tr>
                                    <td>Dokumen lainnya</td>
                                    <td><span class="badge text-bg-secondary">Opsional</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h6 text-uppercase text-muted-muncak mb-3" style="letter-spacing:.1em">
                        <span class="langkah-nomor">6</span> Tunggu verifikasi pengelola
                    </h2>
                    <p class="text-muted-muncak mb-2" style="font-size:.94rem">
                        Pantau status di halaman konfirmasi. Arti setiap status:
                    </p>
                    <ul class="mb-0 text-muted-muncak" style="line-height:1.8;font-size:.94rem">
                        <li><strong>Menunggu Verifikasi</strong> — pemesanan masuk dan dokumen sedang diperiksa.
                            Selama status ini kamu masih bisa membatalkan sendiri.</li>
                        <li><strong>Dikonfirmasi</strong> — kuota terkunci untukmu. Bawa dokumen asli saat
                            mendaftar di basecamp.</li>
                        <li><strong>Ditolak</strong> — alasan penolakan ditampilkan. Hubungi pengelola untuk
                            tindak lanjut; pemesanan yang ditolak tidak dapat diaktifkan kembali dari website.</li>
                        <li><strong>Kedaluwarsa</strong> — dokumen belum lengkap atau belum diverifikasi dalam
                            <?= (int) BATAS_TUNGGU_JAM ?> jam, sehingga kuota dilepas untuk pendaki lain.
                            Kamu perlu memesan ulang.</li>
                    </ul>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h6 mb-3"><i class="ri-question-line me-1"></i>Kalau kode booking hilang</h2>
                    <p class="text-muted-muncak mb-0" style="font-size:.92rem;line-height:1.75">
                        Tidak ada pemulihan otomatis lewat email karena MUNCAK tidak mengirim surel.
                        Hubungi pengelola gunung; admin dapat mencari pemesanan lewat nama, email, atau
                        nomor telepon. Selalu simpan kode dan email di tempat aman sampai pendakian selesai.
                    </p>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                    <h2 class="h6 mb-3"><i class="ri-list-check-2 me-1"></i>Ringkasan aturan</h2>
                    <ul class="mb-4 text-muted-muncak" style="line-height:1.8;font-size:.92rem">
                        <li>Maksimal <?= (int) MAX_PESERTA_PER_BOOKING ?> peserta per pemesanan.</li>
                        <li>Maksimal <?= (int) BOOKING_MAKS_AKTIF_PER_EMAIL ?> pemesanan aktif per email,
                            jeda <?= (int) BOOKING_JEDA_DETIK ?> detik antar pengiriman.</li>
                        <li>Batas verifikasi <?= (int) BATAS_TUNGGU_JAM ?> jam; lewat dari itu kuota dilepas.</li>
                        <li>Dokumen wajib: KTP, surat keterangan sehat, dan surat izin orang tua/wali,
                            maksimal <?= (int) (UPLOAD_MAX_BYTES / 1024 / 1024) ?> MB per berkas.</li>
                        <li>Belum ada pembayaran online; biaya dan metode pembayaran mengikuti pengelola
                            gunung masing-masing.</li>
                    </ul>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-muncak" href="<?= e(base_url('pages/cek-kuota.php')) ?>">
                            <i class="ri-calendar-check-line me-1"></i>Cek kuota
                        </a>
                        <a class="btn btn-outline-secondary" href="<?= e(base_url('pages/booking.php')) ?>">
                            <i class="ri-file-list-3-line me-1"></i>Mulai pesan tiket
                        </a>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
