<?php
require_once __DIR__ . '/../includes/functions.php';

session_boot();

$gunung   = (string) input('gunung', '');
$jalur    = (string) input('jalur', '');
$tanggal  = (string) input('tanggal', '');
$nama     = (string) input('nama', '');

$tanggalCetak     = tanggal_indo(date('Y-m-d'));
$tanggalPendakian = $tanggal !== '' ? tanggal_indo($tanggal) : '........................';
$isi              = static fn (string $nilai): string => e($nilai !== '' ? $nilai : '........................');

$page_title = 'Template Surat Izin Orang Tua';

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="bukti-pemesanan">
            <div data-aos="fade-up" data-aos-anchor-placement="top-center" class="card-muncak bukti-kartu">
                <header class="bukti-header">
                    <div class="bukti-brand">
                        <span class="bukti-mark"><i class="ri-file-list-3-line"></i></span>
                        <div>
                            <span class="bukti-eyebrow">MUNCAK &middot; DOKUMEN PENDAKI</span>
                            <h1 class="h5 mb-0">Template Surat Izin Orang Tua</h1>
                        </div>
                    </div>
                    <div class="bukti-kode">
                        <span class="label-kecil">Untuk pendaki di bawah 18 tahun</span>
                        <span class="bukti-kode-note">Cetak, lengkapi, tanda tangani, lalu unggah sebagai Surat Izin.</span>
                    </div>
                </header>

                <div class="bukti-aksi no-print">
                    <a class="btn btn-outline-secondary" href="<?= e(base_url('pages/konfirmasi.php')) ?>">
                        <i class="ri-arrow-left-line me-1"></i>Kembali ke konfirmasi
                    </a>
                    <button class="btn btn-muncak" type="button" onclick="window.print()">
                        <i class="ri-printer-line me-1"></i>Cetak / simpan PDF
                    </button>
                </div>

                <section class="bukti-bagian">
                    <div class="surat-template">
                        <div class="surat-kop">
                            <strong>MUNCAK</strong>
                            <span>Contoh surat izin orang tua / wali</span>
                        </div>

                        <p class="surat-tempat">........................, <?= e($tanggalCetak) ?></p>

                        <p>Kepada<br><strong>Yth. Pengelola MUNCAK</strong><br>di Tempat</p>

                        <p class="surat-perihal"><strong>Perihal: Izin mengikuti pendakian</strong></p>

                        <p>Dengan hormat,</p>

                        <p>Yang bertanda tangan di bawah ini:</p>

                        <table class="surat-tabel">
                            <tr>
                                <th>Nama orang tua / wali</th><td>:</td><td>................................</td>
                            </tr>
                            <tr>
                                <th>Hubungan dengan pendaki</th><td>:</td><td>................................</td>
                            </tr>
                            <tr>
                                <th>NIK</th><td>:</td><td>................................</td>
                            </tr>
                            <tr>
                                <th>Nomor telepon</th><td>:</td><td>................................</td>
                            </tr>
                            <tr>
                                <th>Alamat</th><td>:</td><td>................................</td>
                            </tr>
                        </table>

                        <p>dengan ini memberikan izin kepada:</p>

                        <table class="surat-tabel">
                            <tr>
                                <th>Nama pendaki</th><td>:</td><td><?= $isi($nama) ?></td>
                            </tr>
                            <tr>
                                <th>NIK</th><td>:</td><td>................................</td>
                            </tr>
                            <tr>
                                <th>Tempat, tanggal lahir</th><td>:</td><td>................................</td>
                            </tr>
                            <tr>
                                <th>Gunung / jalur</th><td>:</td><td><?= $isi($gunung) ?> / <?= $isi($jalur) ?></td>
                            </tr>
                            <tr>
                                <th>Tanggal pendakian</th><td>:</td><td><?= e($tanggalPendakian) ?></td>
                            </tr>
                        </table>

                        <p>
                            untuk mengikuti kegiatan pendakian di gunung tersebut. Kami menyatakan bahwa
                            data di atas benar dan akan memastikan pendaki mematuhi peraturan pengelola,
                            menjaga keselamatan, serta kembali sesuai jadwal yang ditentukan.
                        </p>

                        <p>Demikian surat izin ini kami buat untuk dipergunakan sebagaimana mestinya.</p>

                        <div class="surat-ttd">
                            <div>
                                <span>........................, <?= e($tanggalCetak) ?></span>
                                <strong>Pendaki</strong>
                            </div>
                            <div>
                                <span>........................, <?= e($tanggalCetak) ?></span>
                                <strong>Orang tua / wali</strong>
                            </div>
                        </div>

                        <p class="surat-tembusan">Tembusan: pengelola pos pendakian setempat.</p>
                    </div>
                </section>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
