<?php
/**
 * MUNCAK — Informasi keselamatan pendakian.
 * Materi umum dan jujur: bukan pengganti arahan petugas/basecamp.
 */

require_once __DIR__ . '/../includes/functions.php';

$page_title = 'Informasi keselamatan';
$page_desc  = 'Hal yang perlu disiapkan dan diperhatikan sebelum mendaki: perizinan, kondisi fisik, air, cuaca, sampah, dan tindakan saat keadaan darurat.';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">

        <div class="row justify-content-center mb-4">
            <div class="col-lg-8">
                <h1 data-aos="fade-up" class="section-title mb-2">Informasi keselamatan</h1>
                <p data-aos="fade-up" class="section-lead mb-0">
                    Halaman ini berisi hal umum yang sering terlewat. Arahan resmi dari pengelola
                    gunung dan petugas basecamp selalu lebih tinggi daripada panduan ini.
                </p>
            </div>
        </div>

        <div class="row g-4 justify-content-center">
            <div class="col-lg-8">

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h5 mb-3"><i class="ri-file-shield-2-line me-1"></i>Sebelum berangkat</h2>
                    <ul class="mb-0 text-muted-muncak" style="line-height:1.8;font-size:.94rem">
                        <li>Pastikan <strong>izin masuk (SIMAKSI)</strong> untuk gunung yang kamu tuju sudah
                            diterbitkan pengelola resmi, bukan hanya bukti pemesanan di platform mana pun.</li>
                        <li>Cek status jalur (buka/tutup) dan kuota tanggal pendakian pada halaman
                            <a href="<?= e(base_url('pages/jalur.php')) ?>">Jalur</a> atau
                            <a href="<?= e(base_url('pages/cek-kuota.php')) ?>">Cek kuota</a>.</li>
                        <li>Bawa identitas asli (KTP), surat keterangan sehat, dan surat izin orang tua/wali
                            bila pendaki masih di bawah umur.</li>
                        <li>Titipkan rencana pendakian (jalur, jumlah peserta, perkiraan turun) kepada
                            keluarga atau teman di rumah.</li>
                    </ul>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h5 mb-3"><i class="ri-heart-pulse-line me-1"></i>Fisik dan perlengkapan</h2>
                    <ul class="mb-0 text-muted-muncak" style="line-height:1.8;font-size:.94rem">
                        <li>Latihan ringan 1–2 minggu sebelum naik; tidur cukup pada hari keberangkatan.</li>
                        <li>Jaket pelindung angin/hujan, lampu kepala, jas hujan, dan alas kaki bersol kuat.</li>
                        <li>Obat pribadi (maag, alergi, asma) disiapkan dalam tas yang mudah dijangkau.</li>
                        <li>Untuk gunung 3.000+ mdpl, waspadai gejala hipotermia dan sesak: turun bila
                            kondisi memburuk, jangan memaksakan puncak.</li>
                    </ul>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h5 mb-3"><i class="ri-water-flash-line me-1"></i>Air, cuaca, dan rute</h2>
                    <ul class="mb-0 text-muted-muncak" style="line-height:1.8;font-size:.94rem">
                        <li>Tidak semua jalur punya sumber air. Bawa air sesuai kebutuhan kelompok dan
                            catat pos terakhir yang masih ada mata air.</li>
                        <li>Cuaca pegunungan cepat berubah. Hindari start sore dan hindari puncak saat
                            badai atau kabut tebal.</li>
                        <li>Ikuti jalur yang ditandai. Jika tersesat: berhenti, jangan memecah kelompok,
                            dan hubungi petugas dengan informasi pos terakhir yang kamu ingat.</li>
                    </ul>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak mb-4">
                    <h2 class="h5 mb-3"><i class="ri-leaf-line me-1"></i>Jaga kawasan</h2>
                    <ul class="mb-0 text-muted-muncak" style="line-height:1.8;font-size:.94rem">
                        <li>Bawa turun seluruh sampah, termasuk puntung dan tisu.</li>
                        <li>Jangan menyalakan api di luar area yang diizinkan pengelola.</li>
                        <li>Tidak memetik tanaman, tidak memberi makan satwa, tidak membawa pulang apa pun
                            dari kawasan taman nasional.</li>
                    </ul>
                </div>

                <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak">
                    <h2 class="h5 mb-3"><i class="ri-alarm-warning-line me-1"></i>Keadaan darurat</h2>
                    <ul class="text-muted-muncak mb-3" style="line-height:1.8;font-size:.94rem">
                        <li>Hubungi nomor darurat nasional <strong>112</strong> atau kantor pengelola
                            taman nasional setempat (nomor berbeda per gunung).</li>
                        <li>Untuk kecelakaan di jalur, informasikan lokasi (pos), jumlah korban, dan
                            jenis cedera sejelas mungkin.</li>
                        <li>Jika pemesanan bermasalah (kode hilang, dokumen gagal unggah), hubungi
                            pengelola lewat kontak yang tercantum di basecamp.</li>
                    </ul>
                    <p class="text-muted-muncak mb-0" style="font-size:.82rem">
                        <i class="ri-information-line me-1"></i>
                        MUNCAK hanya menyediakan informasi dan pencatatan pemesanan. MUNCAK bukan
                        penerbit izin masuk kawasan dan tidak menggantikan peran pengelola gunung.
                    </p>
                </div>

            </div>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
