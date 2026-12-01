<?php
/**
 * MUNCAK — Proses unggah bukti pembayaran.
 *
 * Mengikuti pola proses/upload-dokumen.php:
 *   - hanya pemesan yang sudah membuka booking di sesi ini,
 *   - CSRF wajib, pembatasan laju per IP,
 *   - tipe berkas diperiksa finfo (bukan dari klien),
 *   - berkas disimpan acak di uploads/bukti-bayar/ yang ditolak .htaccess.
 *
 * Tidak ada payment gateway: status pembayaran berubah setelah admin
 * memeriksa bukti ini di admin/pembayaran.php.
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

if (!is_post()) {
    redirect('pages/konfirmasi.php');
}

csrf_require();

$kode = strtoupper(trim((string) input('kode', '')));

/** Kembali ke halaman konfirmasi dengan pesan. */
function bayar_gagal(string $kode, string $pesan): void
{
    flash('danger', $pesan);
    redirect($kode === ''
        ? 'pages/konfirmasi.php'
        : 'pages/konfirmasi.php?kode=' . urlencode($kode));
}

if ($kode === '' || empty($_SESSION['akses_booking'][$kode])) {
    flash('danger', 'Sesi pemesanan tidak ditemukan. Buka kembali dengan kode booking dan email.');
    redirect('pages/konfirmasi.php');
}

if (!pembayaran_siap()) {
    bayar_gagal($kode, 'Pembayaran belum dibuka oleh pengelola.');
}

$sisaLaju = ratelimit('bayar|' . rate_ip(), RATE_PEMBAYARAN);
if ($sisaLaju > 0) {
    bayar_gagal($kode, rate_pesan($sisaLaju));
}

$metode = (string) input('metode', 'transfer_bank');
if (!isset(PEMBAYARAN_METODE[$metode])) {
    bayar_gagal($kode, 'Metode pembayaran tidak dikenal.');
}

$namaPengirim = trim((string) input('nama_pengirim', ''));
if (mb_strlen($namaPengirim) > 100) {
    bayar_gagal($kode, 'Nama pengirim maksimal 100 karakter.');
}

$pdo = db();

$stmt = $pdo->prepare('SELECT id, status, jumlah_peserta, created_at FROM booking WHERE kode_booking = ? LIMIT 1');
$stmt->execute([$kode]);
$booking = $stmt->fetch();

if (!$booking) {
    bayar_gagal($kode, 'Pemesanan tidak ditemukan.');
}

if (!in_array((string) $booking['status'], ['menunggu', 'dikonfirmasi'], true)) {
    bayar_gagal($kode, 'Pemesanan ini sudah tidak menerima pembayaran.');
}

// ---------------------------------------------------------------------------
// Validasi berkas
// ---------------------------------------------------------------------------
$file = $_FILES['bukti'] ?? null;

if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    bayar_gagal($kode, 'Pilih berkas bukti pembayaran yang akan diunggah.');
}

if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
    bayar_gagal($kode, 'Berkas gagal diunggah. Coba lagi.');
}

$tmp  = (string) ($file['tmp_name'] ?? '');
$size = (int) ($file['size'] ?? 0);

if ($tmp === '' || !is_uploaded_file($tmp)) {
    bayar_gagal($kode, 'Berkas tidak valid.');
}

if ($size <= 0 || $size > UPLOAD_MAX_BYTES) {
    bayar_gagal($kode, 'Ukuran berkas maksimal ' . (UPLOAD_MAX_BYTES / 1024 / 1024) . ' MB.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = (string) $finfo->file($tmp);

if (!isset(UPLOAD_ALLOWED_MIME[$mime])) {
    bayar_gagal($kode, 'Format bukti harus PDF, JPG, atau PNG.');
}

if (str_starts_with($mime, 'image/') && getimagesize($tmp) === false) {
    bayar_gagal($kode, 'Berkas gambar tidak dapat dibaca.');
}

$dir = pembayaran_dir();

if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
    error_log('[MUNCAK][BAYAR] folder bukti tidak dapat dibuat');
    bayar_gagal($kode, 'Penyimpanan berkas tidak tersedia. Hubungi pengelola.');
}

$namaFile = 'bayar-' . bin2hex(random_bytes(16)) . '.' . UPLOAD_ALLOWED_MIME[$mime];
$tujuan   = $dir . '/' . $namaFile;

if (!move_uploaded_file($tmp, $tujuan)) {
    error_log('[MUNCAK][BAYAR] move_uploaded_file gagal');
    bayar_gagal($kode, 'Berkas gagal disimpan. Coba lagi.');
}

// ---------------------------------------------------------------------------
// Simpan / perbarui catatan pembayaran (satu baris per booking)
// ---------------------------------------------------------------------------
$nominal = nominal_pembayaran((int) $booking['jumlah_peserta']);

try {
    $stmt = $pdo->prepare('SELECT id, bukti_file, status FROM pembayaran WHERE booking_id = ? LIMIT 1');
    $stmt->execute([(int) $booking['id']]);
    $lama = $stmt->fetch() ?: null;

    if ($lama !== null) {
        $upd = $pdo->prepare(
            "UPDATE pembayaran
                SET metode = :metode, nama_pengirim = :pengirim,
                    bukti_file = :berkas, bukti_mime = :mime, bukti_ukuran = :ukuran,
                    nominal = COALESCE(NULLIF(:nominal, 0), nominal),
                    status = 'menunggu', catatan_admin = NULL,
                    diperiksa_oleh = NULL, diperiksa_pada = NULL
              WHERE id = :id"
        );
        $upd->execute([
            'metode'   => $metode,
            'pengirim' => $namaPengirim === '' ? null : $namaPengirim,
            'berkas'  => $namaFile,
            'mime'     => $mime,
            'ukuran'   => $size,
            'nominal'  => (int) ($nominal ?? 0),
            'id'       => (int) $lama['id'],
        ]);
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO pembayaran (booking_id, metode, nominal, nama_pengirim,
                                     bukti_file, bukti_mime, bukti_ukuran, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            (int) $booking['id'],
            $metode,
            (int) ($nominal ?? 0),
            $namaPengirim === '' ? null : $namaPengirim,
            $namaFile,
            $mime,
            $size,
            'menunggu',
        ]);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    @unlink($tujuan);
    error_log('[MUNCAK][BAYAR] ' . $e->getMessage());
    bayar_gagal($kode, 'Bukti pembayaran gagal disimpan. Coba lagi.');
}

// Hapus berkas lama setelah baris baru tersimpan.
if (($lama['bukti_file'] ?? '') !== '' && ($lama['bukti_file'] ?? null) !== null) {
    $path = $dir . '/' . basename((string) $lama['bukti_file']);
    if (is_file($path)) {
        @unlink($path);
    }
}

flash('sukses', 'Bukti pembayaran diterima dan menunggu pemeriksaan pengelola.');
redirect('pages/konfirmasi.php?kode=' . urlencode($kode) . '&bayar=1');
