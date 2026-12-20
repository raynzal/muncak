<?php
/**
 * MUNCAK — Konfigurasi aplikasi (terpusat).
 *
 * File ini TIDAK menyimpan kredensial. Kredensial database ada di
 * config/database.php (satu-satunya file konfigurasi database).
 *
 * Portabel: tidak ada absolute path. Semua path diturunkan dari __DIR__.
 */

// ---------------------------------------------------------------------------
// Identitas aplikasi
// ---------------------------------------------------------------------------
define('APP_NAME', 'MUNCAK');
define('APP_TAGLINE', 'Informasi & Pemesanan Pendakian Gunung');

// ---------------------------------------------------------------------------
// Lingkungan
// ---------------------------------------------------------------------------
// true  = tampilkan detail error (HANYA untuk development lokal)
// false = sembunyikan detail error dari pengunjung (untuk hosting)
define('APP_DEBUG', false);

date_default_timezone_set('Asia/Jakarta');

// Matikan tampilan error mentah bila tidak debug (cegah kebocoran path/query).
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// ---------------------------------------------------------------------------
// Path proyek (relatif, tanpa absolute path Windows)
// ---------------------------------------------------------------------------
define('APP_ROOT', dirname(__DIR__));
define('APP_UPLOAD_REL', 'uploads/dokumen-pendaki');   // relatif ke root proyek
define('APP_UPLOAD_DIR', APP_ROOT . '/uploads/dokumen-pendaki');

// ---------------------------------------------------------------------------
// Batas unggahan dokumen
// ---------------------------------------------------------------------------
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 MB
define('UPLOAD_ALLOWED_MIME', [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
]);

// ---------------------------------------------------------------------------
// Aturan booking & kuota
// ---------------------------------------------------------------------------
// Status yang MENAHAN kuota (lihat docs/desain-database-muncak.md §5).
define('BOOKING_AKTIF', ['menunggu', 'dikonfirmasi', 'selesai']);

// Label status untuk tampilan.
define('BOOKING_LABEL', [
    'menunggu'     => 'Menunggu Verifikasi',
    'dikonfirmasi' => 'Dikonfirmasi',
    'selesai'      => 'Selesai',
    'ditolak'      => 'Ditolak',
    'dibatalkan'   => 'Dibatalkan',
    'kedaluwarsa'  => 'Kedaluwarsa',
]);

// Batas waktu verifikasi booking "menunggu" (jam). Tanpa cron: dihitung logis.
define('BATAS_TUNGGU_JAM', 24);

// Batas peserta per booking (pagar validasi server).
// Batas pemesanan yang bisa dibuat orang yang sama
define('BOOKING_MAKS_AKTIF_PER_EMAIL', 2);
define('BOOKING_JEDA_DETIK', 45);

define('MAX_PESERTA_PER_BOOKING', 10);

// ---------------------------------------------------------------------------
// Pembatasan laju request publik per alamat IP
// ---------------------------------------------------------------------------
// Disimpan di storage/rate/ (bukan session) agar menghapus cookie tidak
// mengembalikan jatah. maks = jumlah request, jendela = rentang hitung (detik),
// kunci = lama pemblokiran setelah batas terlampaui (detik).
define('RATE_BOOKING', ['maks' => 8, 'jendela' => 900, 'kunci' => 900]);
define('RATE_CEK_KUOTA', ['maks' => 45, 'jendela' => 600, 'kunci' => 300]);
define('RATE_KONFIRMASI', ['maks' => 15, 'jendela' => 900, 'kunci' => 900]);
define('RATE_UNGGAH', ['maks' => 20, 'jendela' => 900, 'kunci' => 300]);
define('RATE_ULASAN', ['maks' => 8, 'jendela' => 3600, 'kunci' => 900]);
define('RATE_RESET', ['maks' => 10, 'jendela' => 900, 'kunci' => 900]);

// ---------------------------------------------------------------------------
// Dokumen pendaki
// ---------------------------------------------------------------------------
define('DOKUMEN_JENIS', [
    'ktp'          => 'KTP / Identitas',
    'surat_sehat'  => 'Surat Keterangan Sehat',
    'surat_izin'   => 'Surat Izin Orang Tua / Wali',
    'lainnya'      => 'Dokumen Lainnya',
]);

// Jenis yang WAJIB lengkap sebelum booking difinalisasi.
define('DOKUMEN_WAJIB', ['ktp', 'surat_sehat', 'surat_izin']);

// Sesi admin berakhir bila tidak ada aktivitas selama N menit.
define('SESSION_IDLE_MENIT', 120);

// ---------------------------------------------------------------------------
// Akun pendaki (pengguna)
// ---------------------------------------------------------------------------
// Sesi pendaki lebih panjang daripada admin: mereka membuka situs dari ponsel
// di tengah perjalanan dan tidak boleh tiba-tiba keluar.
define('PENGGUNA_IDLE_MENIT', 480);

// Batas percobaan masuk akun pendaki memakai aturan yang sama dengan admin
// (LOGIN_BATAS_* di berkas ini), disimpan per email + IP di storage/login.

// Panjang password minimal akun pendaki.
define('PENGGUNA_PASSWORD_MIN', 8);
define('PENGGUNA_PESANAN_MAKS', 60);      // jumlah pesanan yang dimuat di halaman akun

// ---------------------------------------------------------------------------
// Ulasan & rating
// ---------------------------------------------------------------------------
// Hanya pendaki dengan pesanan berstatus selesai/dikonfirmasi (tanggal sudah
// lewat) pada gunung itu yang boleh mengulas.
define('ULASAN_STATUS_BOLEH', ['selesai', 'dikonfirmasi']);
define('ULASAN_MAKS_KARAKTER', 600);
define('ULASAN_MIN_KARAKTER', 10);
define('ULASAN_TAMPIL_MAKS', 8);

// ---------------------------------------------------------------------------
// Pembayaran (manual, tanpa payment gateway)
// ---------------------------------------------------------------------------
// Hosting gratis memblokir webhook (request mesin ke mesin) dan aturan proyek
// melarang API key di frontend, jadi pembayaran dicatat sebagai bukti bayar
// yang diperiksa admin — bukan konfirmasi otomatis dari gateway.
define('PEMBAYARAN_AKTIF', true);

// Nominal per peserta (Rupiah). 0 = belum ditetapkan pengelola; halaman publik
// menampilkan "nominal ditetapkan pengelola" dan tidak menebak harga.
define('PEMBAYARAN_NOMINAL_PER_ORANG', 30000);

// Batas waktu membayar setelah booking dibuat (jam).
define('PEMBAYARAN_BATAS_JAM', 12);

define('PEMBAYARAN_METODE', [
    'transfer_bank' => 'Transfer bank',
    'qris'          => 'QRIS',
    'e_wallet'      => 'E-wallet (GoPay/OVO/Dana)',
    'tunai'         => 'Tunai di basecamp',
]);

// WAJIB diubah sebelum dipakai pendaki. Nilai yang masih berawalan "ISI-"
// dianggap belum diatur, sehingga instruksi pembayaran disembunyikan dan
// formulir unggah bukti tidak ditampilkan.
define('PEMBAYARAN_REKENING', [
    [
        'bank'      => 'Transfer Bank',
        'nomor'     => '9876543456789',
        'atas_nama' => 'Zall',
    ],
]);

// Label untuk pembayaran QRIS (mis. "QRIS basecamp — minta gambar ke petugas").
define('PEMBAYARAN_QRIS_LABEL', '');

// Nomor WhatsApp pengelola untuk pendaki bertanya (format 08xx / 62xx).
// Kosong = tautan WhatsApp disembunyikan. Tidak ada API: hanya tautan wa.me.
define('KONTAK_WA_ADMIN', '');

define('RATE_PEMBAYARAN', ['maks' => 10, 'jendela' => 900, 'kunci' => 600]);

// ---------------------------------------------------------------------------
// Batas percobaan login admin
// ---------------------------------------------------------------------------
// Dihitung per kombinasi username + alamat IP dan disimpan di berkas
// (storage/login), bukan di session, supaya menghapus cookie tidak
// mengembalikan jatah percobaan.
define('LOGIN_JENDELA_MENIT', 15);         // rentang hitung kegagalan
// Belum dipakai langsung: nilai ini dokumentasi ambang, dipakai di fungsi.
define('LOGIN_BATAS_SEDANG', 5);           // gagal → jeda pendek
define('LOGIN_BATAS_BERAT', 10);           // gagal → jeda panjang
define('LOGIN_JEDA_PENDEK_MENIT', 5);
define('LOGIN_JEDA_PANJANG_MENIT', 30);

// ---------------------------------------------------------------------------
// Kategori gunung
// ---------------------------------------------------------------------------
define('GUNUNG_KATEGORI', [
    'gunung_tinggi' => 'Gunung Tinggi (3.000+ mdpl)',
    'dieng'         => 'Dataran Tinggi Dieng',
    'ramah_pemula'  => 'Menengah & Ramah Pemula',
    'lainnya'       => 'Lainnya',
]);

// ---------------------------------------------------------------------------
// Base URL otomatis (portabel: /muncak/ di XAMPP, / di hosting)
// ---------------------------------------------------------------------------

/**
 * Menghitung base path aplikasi relatif terhadap document root.
 * Bekerja di subfolder (XAMPP /muncak) maupun root domain (hosting).
 */
function muncak_base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $root    = str_replace('\\', '/', realpath(APP_ROOT) ?: APP_ROOT);
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== ''
        ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT'])
        : '';

    if ($docRoot !== '' && str_starts_with($root, $docRoot)) {
        $sub  = substr($root, strlen($docRoot));
        $base = rtrim($sub, '/') . '/';
        // Normalisasi: selalu diawali dan diakhiri "/"
        $base = '/' . ltrim($base, '/');
    } else {
        $base = '/';
    }

    return $base;
}

define('BASE_PATH', muncak_base_path());

/**
 * URL absolut-path untuk aset/halaman di dalam proyek.
 * Contoh: base_url('pages/gunung.php') => /muncak/pages/gunung.php
 */
function base_url(string $path = ''): string
{
    return BASE_PATH . ltrim($path, '/');
}

/**
 * Alamat lengkap (dengan skema + host) untuk keperluan canonical, Open Graph,
 * dan sitemap. Host diambil dari permintaan yang sedang berjalan.
 */
function base_url_penuh(string $path = ''): string
{
    $https = $_SERVER['HTTPS'] ?? '';
    $skema = ($https !== '' && strtolower((string) $https) !== 'off') ? 'https' : 'http';
    $host  = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

    $relatif = ltrim($path, '/');
    $sudahAdaBase = rtrim(BASE_PATH, '/') !== ''
        && str_starts_with('/' . $relatif, rtrim(BASE_PATH, '/') . '/');

    return $skema . '://' . $host
        . ($sudahAdaBase ? '/' . $relatif : base_url($relatif));
}
