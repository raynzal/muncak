<?php
/**
 * MUNCAK — Fungsi inti bersama.
 *
 * Berisi: bootstrap session aman, escape output (XSS), CSRF, flash message,
 * redirect, helper input, gerbang login admin, dan util tampilan.
 *
 * Semua halaman/proses WAJIB meng-include file ini paling awal.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// ---------------------------------------------------------------------------
// Session
// ---------------------------------------------------------------------------

/**
 * Memulai session dengan konfigurasi cookie yang aman. Idempoten.
 */
function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_PATH,
        'domain'   => '',
        'secure'   => $https,   // aktif otomatis bila hosting memakai HTTPS
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('MUNCAKSESSID');
    session_start();
}

/**
 * Login berhasil: cegah session fixation.
 */
function session_secure_rotate(): void
{
    session_boot();
    session_regenerate_id(true);
}

// ---------------------------------------------------------------------------
// Escape output (XSS)
// ---------------------------------------------------------------------------

/**
 * Escape nilai untuk disisipkan ke HTML.
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------------

/**
 * Mengambil (atau membuat) token CSRF untuk session ini.
 */
function csrf_token(): string
{
    session_boot();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Input hidden siap pakai di dalam <form>.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifikasi token CSRF dari POST (timing-safe).
 */
function csrf_verify(?string $token = null): bool
{
    session_boot();

    $token = $token ?? ($_POST['csrf_token'] ?? '');
    $sesi  = $_SESSION['csrf_token'] ?? '';

    if (!is_string($token) || !is_string($sesi) || $token === '' || $sesi === '') {
        return false;
    }

    return hash_equals($sesi, $token);
}

/**
 * Hentikan request bila token CSRF tidak valid.
 * Memakai 403 karena PHP memetakan kode status non-standar (mis. 419) ke 500.
 */
function csrf_require(): void
{
    if (!csrf_verify()) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        exit('<!doctype html><meta charset="utf-8"><p style="font-family:system-ui;padding:2rem">'
            . 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.</p>');
    }
}

// ---------------------------------------------------------------------------
// Flash message
// ---------------------------------------------------------------------------

/**
 * Simpan pesan flash: flash('sukses', 'Data tersimpan').
 * Ambil pesan: flash() => ['tipe' => 'sukses', 'pesan' => '...'] atau null.
 */
function flash(?string $tipe = null, ?string $pesan = null)
{
    session_boot();

    if ($tipe !== null) {
        $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => (string) $pesan];
        return null;
    }

    $data = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $data;
}

// ---------------------------------------------------------------------------
// Request helper & redirect
// ---------------------------------------------------------------------------

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Ambil input POST/GET sebagai string ter-trim.
 *
 * @param array<string,mixed>|null $sumber default: gabungan $_POST dan $_GET
 */
function input(string $key, ?string $default = null, ?array $sumber = null): ?string
{
    $src = $sumber ?? ($_POST + $_GET);
    if (!isset($src[$key]) || is_array($src[$key])) {
        return $default;
    }

    $val = trim((string) $src[$key]);

    return $val === '' ? $default : $val;
}

/**
 * Redirect internal dengan path relatif proyek.
 * redirect('admin/login.php') => /muncak/admin/login.php
 */
function redirect(string $path, int $code = 302): void
{
    $url = preg_match('~^https?://~i', $path) ? $path : base_url($path);

    if (!headers_sent()) {
        header('Location: ' . $url, true, $code);
    }

    exit;
}

// ---------------------------------------------------------------------------
// Autentikasi admin (gerbang dipakai di setiap halaman admin)
// ---------------------------------------------------------------------------

function is_admin_logged_in(): bool
{
    session_boot();

    if (empty($_SESSION['admin_id'])) {
        return false;
    }

    // Batas sesi diam: tanpa aktivitas selama SESSION_IDLE_MENIT, sesi ditutup.
    $terakhir = (int) ($_SESSION['admin_terakhir'] ?? 0);
    if ($terakhir > 0 && (time() - $terakhir) > SESSION_IDLE_MENIT * 60) {
        unset(
            $_SESSION['admin_id'],
            $_SESSION['admin_username'],
            $_SESSION['admin_nama'],
            $_SESSION['admin_role'],
            $_SESSION['admin_terakhir']
        );

        return false;
    }

    $_SESSION['admin_terakhir'] = time();

    return true;
}

/**
 * Data admin yang sedang login (dari session), atau null.
 *
 * @return array{id:int,username:string,nama_lengkap:string,role:string}|null
 */
function current_admin(): ?array
{
    session_boot();

    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    return [
        'id'          => (int) $_SESSION['admin_id'],
        'username'    => (string) ($_SESSION['admin_username'] ?? ''),
        'nama_lengkap' => (string) ($_SESSION['admin_nama'] ?? ''),
        'role'        => (string) ($_SESSION['admin_role'] ?? 'admin'),
    ];
}

/**
 * Proteksi halaman admin: wajib login. Belum login => lempar ke login.
 */
function require_admin(): void
{
    if (is_admin_logged_in()) {
        return;
    }

    session_boot();
    $_SESSION['redirect_admin'] = $_SERVER['REQUEST_URI'] ?? null;
    redirect('admin/login.php');
}

/** Peran admin yang sedang login (superadmin|admin). */
function admin_peran(): string
{
    $admin = current_admin();

    return $admin['role'] ?? '';
}

/**
 * Proteksi tambahan untuk aksi yang hanya boleh dilakukan superadmin
 * (mis. mengubah data induk gunung, jalur, dan kuota).
 */
function require_role(string $peran): void
{
    require_admin();

    if (admin_peran() === $peran || admin_peran() === 'superadmin') {
        return;
    }

    flash('danger', 'Halaman ini hanya untuk ' . $peran
        . '. Akunmu berperan "' . (admin_peran() ?: 'admin') . '".');
    redirect('admin/dashboard.php');
}

// ---------------------------------------------------------------------------
// Pembatasan percobaan login (disimpan di berkas, bukan di session)
// ---------------------------------------------------------------------------

/** Folder penyimpanan status percobaan login. */
function login_state_dir(): string
{
    $dir = APP_ROOT . '/storage/login';

    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    return $dir;
}

/** Nama berkas status untuk satu kombinasi username+IP. */
function login_state_path(string $kunci): string
{
    return login_state_dir() . '/' . hash('sha256', $kunci) . '.json';
}

/**
 * Baca status percobaan login.
 *
 * @return array{gagal:int[], kunci:int}
 */
function login_state_baca(string $kunci): array
{
    $path = login_state_path($kunci);
    $kosong = ['gagal' => [], 'kunci' => 0];

    if (!is_file($path)) {
        return $kosong;
    }

    $isi = @file_get_contents($path);
    if ($isi === false || $isi === '') {
        return $kosong;
    }

    $data = json_decode($isi, true);
    if (!is_array($data)) {
        return $kosong;
    }

    return [
        'gagal' => array_map('intval', (array) ($data['gagal'] ?? [])),
        'kunci' => (int) ($data['kunci'] ?? 0),
    ];
}

/** Tulis status percobaan login secara atomik. */
function login_state_tulis(string $kunci, array $state): void
{
    $path = login_state_path($kunci);
    $isi  = json_encode([
        'gagal' => array_values($state['gagal']),
        'kunci' => (int) $state['kunci'],
    ], JSON_UNESCAPED_SLASHES);

    if ($isi === false) {
        return;
    }

    $sementara = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($sementara, $isi, LOCK_EX) === false) {
        return;
    }

    @chmod($sementara, 0640);
    if (!@rename($sementara, $path)) {
        @unlink($sementara);
    }

    // Bersihkan berkas lama sesekali (tanpa cron).
    if (random_int(1, 40) === 1) {
        $batas = time() - 7 * 86400;
        foreach ((array) glob(login_state_dir() . '/*.json') as $berkas) {
            if (is_file($berkas) && @filemtime($berkas) < $batas) {
                @unlink($berkas);
            }
        }
    }
}

/** Sisa detik penguncian; 0 berarti boleh mencoba. */
function login_state_sisa_kunci(array $state): int
{
    return max(0, (int) $state['kunci'] - time());
}

/**
 * Catat satu kegagalan login dan tentukan lama penguncian.
 *
 * @return array{gagal:int[], kunci:int}
 */
function login_state_catat_gagal(string $kunci): array
{
    $state    = login_state_baca($kunci);
    $sekarang = time();
    $mulai    = $sekarang - (LOGIN_JENDELA_MENIT * 60);

    $gagal = array_values(array_filter(
        $state['gagal'],
        static fn (int $t): bool => $t >= $mulai
    ));
    $gagal[] = $sekarang;

    $kunciSampai = (int) $state['kunci'];

    if (count($gagal) >= LOGIN_BATAS_BERAT) {
        $kunciSampai = $sekarang + (LOGIN_JEDA_PANJANG_MENIT * 60);
    } elseif (count($gagal) >= LOGIN_BATAS_SEDANG) {
        $kunciSampai = $sekarang + (LOGIN_JEDA_PENDEK_MENIT * 60);
    }

    $baru = ['gagal' => $gagal, 'kunci' => $kunciSampai];
    login_state_tulis($kunci, $baru);

    return $baru;
}

/** Hapus status percobaan (dipanggil setelah login berhasil). */
function login_state_reset(string $kunci): void
{
    $path = login_state_path($kunci);
    if (is_file($path)) {
        @unlink($path);
    }
}

// ---------------------------------------------------------------------------
// Booking
// ---------------------------------------------------------------------------

/**
 * Membuat kode booking unik yang belum ada di database.
 * Format: MNC-XXXXXXXX (8 karakter acak, tanpa karakter ambigu).
 */
function generate_kode_booking(PDO $pdo): string
{
    $charset = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    for ($percobaan = 0; $percobaan < 10; $percobaan++) {
        $acak = '';
        for ($i = 0; $i < 8; $i++) {
            $acak .= $charset[random_int(0, strlen($charset) - 1)];
        }

        $kode = 'MNC-' . $acak;
        $stmt = $pdo->prepare('SELECT 1 FROM booking WHERE kode_booking = ? LIMIT 1');
        $stmt->execute([$kode]);

        if (!$stmt->fetchColumn()) {
            return $kode;
        }
    }

    throw new RuntimeException('Gagal membuat kode booking unik.');
}

/**
 * Syarat SQL untuk baris booking yang masih menahan kuota.
 *
 * Booking "menunggu" yang lebih tua dari BATAS_TUNGGU_JAM tidak lagi dihitung:
 * slot tidak boleh terkunci selamanya oleh pemesanan yang tak pernah
 * diverifikasi. Dipakai kuota_terpakai() dan semua agregat lain.
 */
function sql_menahan_kuota(string $alias = ''): string
{
    $p = $alias === '' ? '' : rtrim($alias, '.') . '.';

    return '(' . $p . "status IN ('dikonfirmasi','selesai')"
        . ' OR (' . $p . "status = 'menunggu' AND " . $p
        . 'created_at >= (NOW() - INTERVAL ' . (int) BATAS_TUNGGU_JAM . ' HOUR)))';
}

/**
 * Kuota terpakai untuk satu jalur + tanggal.
 * Sumber kebenaran kuota — lihat docs/desain-database-muncak.md §4.4.
 */
function kuota_terpakai(PDO $pdo, int $jalurId, string $tanggal): int
{
    $sql = 'SELECT COALESCE(SUM(jumlah_peserta), 0)
              FROM booking
             WHERE jalur_id = ? AND tanggal = ? AND ' . sql_menahan_kuota();
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$jalurId, $tanggal]);

    return (int) $stmt->fetchColumn();
}

/**
 * Apakah booking sudah melewati batas waktu verifikasi?
 * Statusnya di database masih "menunggu", tetapi sudah tidak menahan kuota.
 */
function booking_kedaluwarsa(?array $booking): bool
{
    if ($booking === null || ($booking['status'] ?? '') !== 'menunggu') {
        return false;
    }

    $dibuat = strtotime((string) ($booking['created_at'] ?? ''));
    if ($dibuat === false) {
        return false;
    }

    return $dibuat < time() - (BATAS_TUNGGU_JAM * 3600);
}

/**
 * Dokumen wajib yang belum diunggah untuk sebuah booking.
 * Dokumen berstatus "ditolak" tidak dihitung sebagai ada.
 *
 * @return array<string,string> jenis => label
 */
function dokumen_wajib_kurang(PDO $pdo, int $bookingId): array
{
    $stmt = $pdo->prepare(
        "SELECT jenis, COUNT(*) AS jumlah
           FROM dokumen
          WHERE booking_id = ? AND status <> 'ditolak'
          GROUP BY jenis"
    );
    $stmt->execute([$bookingId]);

    $ada = [];
    foreach ($stmt->fetchAll() as $baris) {
        $ada[(string) $baris['jenis']] = (int) $baris['jumlah'];
    }

    $kurang = [];
    foreach (DOKUMEN_WAJIB as $jenis) {
        if (($ada[$jenis] ?? 0) === 0) {
            $kurang[$jenis] = DOKUMEN_JENIS[$jenis] ?? $jenis;
        }
    }

    return $kurang;
}

/**
 * Pesan feedback setelah unggah dokumen, lengkap dengan sisa dokumen wajib.
 *
 * @param array<string,string> $kurang jenis => label dokumen yang masih kurang
 */
function pesan_unggah_dokumen(string $jenis, array $kurang): string
{
    $awal = match ($jenis) {
        'ktp'         => 'KTP / identitas berhasil diunggah',
        'surat_sehat' => 'Surat keterangan sehat berhasil diunggah',
        'surat_izin'  => 'Surat izin orang tua berhasil diunggah',
        default       => (DOKUMEN_JENIS[$jenis] ?? 'Dokumen') . ' berhasil diunggah',
    };

    $pesan = $awal . ' dan sedang diperiksa pengelola.';

    if ($kurang === []) {
        return $pesan . ' Semua dokumen wajib sudah lengkap.';
    }

    return $pesan . ' Masih perlu: ' . implode(', ', array_values($kurang)) . '.';
}

// ---------------------------------------------------------------------------
// Tampilan
// ---------------------------------------------------------------------------

/**
 * Format tanggal ke bahasa Indonesia: 26 Nov 2026
 */
function tanggal_indo(?string $tanggal, bool $denganHari = false): string
{
    if ($tanggal === null || $tanggal === '' || $tanggal === '0000-00-00') {
        return '-';
    }

    $ts = strtotime($tanggal);
    if ($ts === false) {
        return '-';
    }

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    $hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    $hasil = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);

    if ($denganHari) {
        $hasil = $hari[(int) date('w', $ts)] . ', ' . $hasil;
    }

    return $hasil;
}

/**
 * Label status booking yang ramah dibaca.
 */
function label_status_booking(?string $status): string
{
    return BOOKING_LABEL[$status ?? ''] ?? ($status ?: '-');
}

/**
 * Kelas warna Bootstrap untuk badge status booking.
 */
function badge_status_booking(?string $status): string
{
    return match ($status) {
        'menunggu'     => 'text-bg-warning',
        'dikonfirmasi' => 'text-bg-success',
        'selesai'      => 'text-bg-secondary',
        'ditolak'      => 'text-bg-danger',
        'dibatalkan'   => 'text-bg-dark',
        'kedaluwarsa'  => 'text-bg-light border',
        default        => 'text-bg-secondary',
    };
}

/**
 * Label status dokumen untuk tampilan.
 */
function badge_label_dokumen(?string $status): string
{
    return match ($status) {
        'disetujui' => 'disetujui',
        'ditolak'   => 'ditolak',
        default     => 'menunggu verifikasi',
    };
}

/**
 * Data kredit foto gunung (penulis & lisensi) berdasarkan slug.
 *
 * @return array{file:string,penulis:string,lisensi:string,halaman:string}|null
 */
function kredit_foto(string $slug): ?array
{
    static $data = null;

    if ($data === null) {
        $berkas = APP_ROOT . '/config/kredit-foto.php';
        $data   = is_file($berkas) ? (require $berkas) : [];
    }

    return $data[$slug] ?? null;
}

/**
 * Tautan sumber resmi (balai taman nasional / pengelola) untuk sebuah gunung.
 *
 * @return array{label:string,url:string,catatan:string}|null
 */
function tautan_resmi(string $slug): ?array
{
    static $data = null;

    if ($data === null) {
        $berkas = APP_ROOT . '/config/tautan-resmi.php';
        $data   = is_file($berkas) ? (require $berkas) : [];
    }

    $baris = $data[$slug] ?? null;
    if (!is_array($baris) || empty($baris['url']) || !str_starts_with((string) $baris['url'], 'https://')) {
        return null;
    }

    return [
        'label'   => (string) ($baris['label'] ?? 'Situs resmi'),
        'url'     => (string) $baris['url'],
        'catatan' => (string) ($baris['catatan'] ?? ''),
    ];
}

/**
 * Netralkan satu sel CSV agar tidak dieksekusi sebagai formula oleh Excel.
 * Karakter pembuka =, +, -, @, TAB, dan CR diberi awalan kutip tunggal.
 */
function csv_aman($nilai): string
{
    $teks = (string) $nilai;

    if ($teks !== '' && in_array($teks[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $teks;
    }

    return $teks;
}

/**
 * Transisi status booking yang diizinkan admin.
 */
function booking_boleh_transisi(string $dari, string $ke): bool
{
    $transisi = [
        'menunggu'     => ['dikonfirmasi', 'ditolak', 'dibatalkan', 'kedaluwarsa'],
        'dikonfirmasi' => ['selesai', 'dibatalkan'],
        'selesai'      => [],
        'ditolak'      => [],
        'dibatalkan'   => [],
        'kedaluwarsa'  => [],
    ];

    return in_array($ke, $transisi[$dari] ?? [], true);
}

/**
 * Daftar status tujuan yang mungkin untuk sebuah status saat ini.
 *
 * @return array<string,string> [status => label]
 */
function booking_status_berikut(string $dari): array
{
    $hasil = [];

    foreach (array_keys(BOOKING_LABEL) as $status) {
        if (booking_boleh_transisi($dari, $status)) {
            $hasil[$status] = BOOKING_LABEL[$status];
        }
    }

    return $hasil;
}

/**
 * Label kategori gunung yang ramah dibaca.
 */
function label_kategori_gunung(?string $kategori): string
{
    return GUNUNG_KATEGORI[$kategori ?? ''] ?? 'Lainnya';
}

/**
 * Mengubah teks menjadi slug URL: "Gunung Prau" => "gunung-prau".
 */
function slugify(string $teks): string
{
    $slug = strtolower(trim($teks));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';

    return trim($slug, '-');
}

// ---------------------------------------------------------------------------
// Unggah gambar (data master)
// ---------------------------------------------------------------------------

/** Folder gambar gunung, relatif terhadap root proyek. */
const GAMBAR_GUNUNG_REL = 'assets/img/gunung';

/**
 * Menyimpan gambar yang diunggah lewat form.
 *
 * @param array{name?:string,type?:string,tmp_name?:string,error?:int,size?:int}|null $file
 * @param string|null $lamaRel path relatif gambar lama yang akan diganti
 * @return string|null path relatif gambar tersimpan, atau null bila tidak ada unggahan
 *
 * @throws RuntimeException bila berkas tidak lolos validasi
 */
function simpan_gambar_gunung(?array $file, ?string $lamaRel = null): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gambar gagal diunggah. Coba lagi.');
    }

    $tmp  = (string) ($file['tmp_name'] ?? '');
    $size = (int) ($file['size'] ?? 0);

    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('Berkas gambar tidak valid.');
    }

    if ($size <= 0 || $size > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('Ukuran gambar maksimal ' . (UPLOAD_MAX_BYTES / 1024 / 1024) . ' MB.');
    }

    $izin = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($tmp);

    if (!isset($izin[$mime])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WebP.');
    }

    if (getimagesize($tmp) === false) {
        throw new RuntimeException('Berkas bukan gambar yang dapat dibaca.');
    }

    $dir = APP_ROOT . '/' . GAMBAR_GUNUNG_REL;

    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder gambar tidak dapat dibuat di server.');
    }

    $nama = bin2hex(random_bytes(12)) . '.' . $izin[$mime];

    if (!move_uploaded_file($tmp, $dir . '/' . $nama)) {
        throw new RuntimeException('Gambar gagal disimpan di server.');
    }

    if ($lamaRel !== null) {
        hapus_gambar_gunung($lamaRel);
    }

    return GAMBAR_GUNUNG_REL . '/' . $nama;
}

/**
 * Menghapus gambar gunung lama. Hanya berkas di dalam folder gambar gunung.
 */
function hapus_gambar_gunung(?string $rel): void
{
    if ($rel === null || $rel === '') {
        return;
    }

    $rel = ltrim(str_replace('\\', '/', $rel), '/');

    if (!str_starts_with($rel, GAMBAR_GUNUNG_REL . '/')) {
        return; // jangan sentuh berkas di luar folder gambar gunung
    }

    if (str_contains($rel, '..')) {
        return;
    }

    $path = APP_ROOT . '/' . $rel;

    if (is_file($path)) {
        @unlink($path);
    }
}
