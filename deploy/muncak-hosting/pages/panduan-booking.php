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
                    <ul class="mb-0 text-muted-muncak text-md"  style="line-height:1.8">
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
                    <ul class="mb-0 text-muted-muncak text-md"  style="line-height:1.8">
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
                    <p class="text-muted-muncak mb-2 text-md" >
                        Buka <a href="<?= e(base_url('pages/booking.php')) ?>">Pesan tiket</a> dan lengkapi:
                    </p>
                    <ul class="mb-3 text-muted-muncak text-md"  style="line-height:1.8">
                        <li><strong>Data pemesan:</strong> nama lengkap, nomor telepon/WhatsApp, dan email aktif.
                            Alamat dan catatan bersifat opsional.</li>
                        <li><strong>Data peserta:</strong> nama sesuai identitas, NIK 16 angka, jenis kelamin,
                            nama dan nomor kontak darurat. Maksimal <?= (int) MAX_PESERTA_PER_BOOKING ?> peserta
                            per pemesanan.</li>
                        <li>Email wajib benar: email inilah yang dipakai bersama kode booking untuk membuka
                            status pemesanan. Tidak ada notifikasi email, jadi tulis dengan teliti.</li>
                    </ul>
                    <p class="text-muted-muncak mb-0 text-sm" >
                        <i class="ri-information-line me-1"></i>
                        Satu email dibatasi maksimal <?= (int) BOOKING_MAKS_AKTIF_PER_EMAIL ?> pemesanan aktif,
                        dengan jeda <?= (int) BOOKING_JEDA_DETIK ?> detik antar pengiriman.
                    </p>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h6 text-uppercase text-muted-muncak mb-3" style="letter-spacing:.1em">
                        <span class="langkah-nomor">4</span> Kirim dan simpan kode booking
                    </h2>
                    <ul class="mb-0 text-muted-muncak text-md"  style="line-height:1.8">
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
                    <ul class="mb-3 text-muted-muncak text-md"  style="line-height:1.8">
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
                        <table class="table table-sm align-middle mb-0 text-sm" >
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
                                        <a class="ms-1 text-xs" 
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
                    <p class="text-muted-muncak mb-2 text-md" >
                        Pantau status di halaman konfirmasi. Arti setiap status:
                    </p>
                    <ul class="mb-0 text-muted-muncak text-md"  style="line-height:1.8">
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
                    <p class="text-muted-muncak mb-0 text-md"  style="line-height:1.75">
                        Tidak ada pemulihan otomatis lewat email karena MUNCAK tidak mengirim surel.
                        Hubungi pengelola gunung; admin dapat mencari pemesanan lewat nama, email, atau
                        nomor telepon. Selalu simpan kode dan email di tempat aman sampai pendakian selesai.
                    </p>
                </div>

                <?php $promoVarian = 'ringkas'; require __DIR__ . '/../includes/promo-mitra.php'; ?>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4" id="faq">
                    <h2 class="h6 mb-3"><i class="ri-question-answer-line me-1"></i>Pertanyaan yang sering diajukan</h2>

                    <?php
                    $faq = [
                        [
                            't' => 'Apakah tiket MUNCAK sudah termasuk izin masuk kawasan?',
                            'j' => 'Belum. Tiket adalah bukti pencatatan kuota pendakian. Izin masuk (SIMAKSI) tetap diurus ke pengelola taman nasional resmi. Nomor SIMAKSI bisa dicatat admin dan muncul di tiket.',
                        ],
                        [
                            't' => 'Berapa lama pemesanan menunggu verifikasi?',
                            'j' => 'Maksimal ' . (int) BATAS_TUNGGU_JAM . ' jam. Bila lewat batas itu belum dikonfirmasi, kuota tanggal tersebut otomatis dilepas untuk pendaki lain dan pesanan tidak bisa diunggah dokumen lagi.',
                        ],
                        [
                            't' => 'Dokumen apa saja yang wajib diunggah?',
                            'j' => 'KTP/identitas, surat keterangan sehat, dan surat izin orang tua/wali. Format PDF, JPG, atau PNG, maksimal ' . (int) (UPLOAD_MAX_BYTES / 1024 / 1024) . ' MB per berkas. Template surat izin tersedia di halaman ini.',
                        ],
                        [
                            't' => 'Bagaimana cara membatalkan atau mengubah pesanan?',
                            'j' => 'Pesanan berstatus menunggu bisa dibatalkan sendiri dari halaman konfirmasi (kuota langsung dilepas). Setelah dikonfirmasi, perubahan hanya bisa lewat pengelola — hubungi admin lewat tombol WhatsApp di halaman konfirmasi.',
                        ],
                        [
                            't' => 'Apakah saya harus punya akun?',
                            'j' => 'Tidak wajib. Tanpa akun, pesanan dibuka dengan kode booking + email pemesan. Dengan akun, semua pesanan, dokumen, tiket, dan ulasan terkumpul di satu halaman, dan data pemesan terisi otomatis saat memesan.',
                        ],
                        [
                            't' => 'Apa saja yang dibayarkan dan bagaimana pembayarannya?',
                            'j' => 'Tidak ada pembayaran online di MUNCAK. Bila pengelola menetapkan biaya, nominalnya Rp'
                                . number_format((int) PEMBAYARAN_NOMINAL_PER_ORANG, 0, ',', '.')
                                . ' per orang dan bukti bayar diunggah lalu diperiksa manual oleh admin dalam '
                                . (int) PEMBAYARAN_BATAS_JAM . ' jam. Mengikuti aturan pemberi layanan setempat.',
                        ],
                        [
                            't' => 'Bagaimana cara menulis ulasan gunung?',
                            'j' => 'Ulasan hanya bisa ditulis oleh pendaki yang sudah punya pesanan selesai dikonfirmasi di gunung tersebut. Buka halaman detail gunung, lalu isi rating dan cerita singkat; satu akun boleh mengulas satu kali per gunung.',
                        ],
                        [
                            't' => 'Bagaimana tiket ditunjukkan di basecamp?',
                            'j' => 'Buka halaman tiket dari akun atau dari halaman konfirmasi. Tiket memuat kode QR yang bisa dipindai petugas, atau kode booking yang diketik manual di halaman verifikasi. Halaman cetak juga tersedia.',
                        ],
                    ];
                    ?>

                    <div class="accordion accordion-faq" id="accordionFaq">
                        <?php foreach ($faq as $i => $item): ?>
                            <div class="accordion-item">
                                <h3 class="accordion-header" id="faqKepala<?= $i ?>">
                                    <button class="accordion-button collapsed" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#faqIsi<?= $i ?>"
                                            aria-expanded="false" aria-controls="faqIsi<?= $i ?>">
                                        <?= e($item['t']) ?>
                                    </button>
                                </h3>
                                <div id="faqIsi<?= $i ?>" class="accordion-collapse collapse"
                                     aria-labelledby="faqKepala<?= $i ?>" data-bs-parent="#accordionFaq">
                                    <div class="accordion-body">
                                        <?= e($item['j']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php $waInfo = wa_tautan(KONTAK_WA_ADMIN, 'Halo pengelola MUNCAK, saya ingin bertanya tentang pemesanan.'); ?>
                    <?php if ($waInfo !== null): ?>
                        <p class="text-muted-muncak text-sm mt-3 mb-0">
                            Pertanyaan lain?
                            <a href="<?= e($waInfo) ?>" target="_blank" rel="noopener noreferrer">
                                <i class="ri-whatsapp-line me-1"></i>Hubungi pengelola lewat WhatsApp
                            </a>
                        </p>
                    <?php endif; ?>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                    <h2 class="h6 mb-3"><i class="ri-list-check-2 me-1"></i>Ringkasan aturan</h2>
                    <ul class="mb-4 text-muted-muncak text-md"  style="line-height:1.8">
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
