<?php
/**
 * MUNCAK — Proses unggah dokumen pendaki.
 *
 * Dokumen disimpan di uploads/dokumen-pendaki/ yang DILINDUNGI .htaccess
 * (tidak dapat diakses langsung). Nama berkas diacak; tipe diperiksa dengan
 * finfo (bukan dari klien), ukuran dibatasi UPLOAD_MAX_BYTES.
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

if (!is_post()) {
    redirect('pages/konfirmasi.php');
}

csrf_require();

$kode  = strtoupper(trim((string) input('kode', '')));
$jenis = (string) input('jenis', '');

/** Kembali ke halaman konfirmasi dengan pesan. */
function unggah_gagal(string $kode, string $pesan): void
{
    flash('danger', $pesan);
    redirect('pages/konfirmasi.php?kode=' . urlencode($kode));
}

// ---------------------------------------------------------------------------
// Otorisasi: hanya pemesan yang sudah membuka pemesanan di sesi ini.
// ---------------------------------------------------------------------------
if ($kode === '' || empty($_SESSION['akses_booking'][$kode])) {
    flash('danger', 'Sesi pemesanan tidak ditemukan. Buka kembali dengan kode booking dan email.');
    redirect('pages/konfirmasi.php');
}

// Pembatasan laju per alamat IP untuk unggahan dokumen.
$sisaLaju = ratelimit('unggah|' . rate_ip(), RATE_UNGGAH);
if ($sisaLaju > 0) {
    unggah_gagal($kode, rate_pesan($sisaLaju));
}

if (!isset(DOKUMEN_JENIS[$jenis])) {
    unggah_gagal($kode, 'Jenis dokumen tidak dikenal.');
}

$pdo = db();

$stmt = $pdo->prepare('SELECT id, status, created_at FROM booking WHERE kode_booking = ? LIMIT 1');
$stmt->execute([$kode]);
$booking = $stmt->fetch();

if (!$booking) {
    unggah_gagal($kode, 'Pemesanan tidak ditemukan.');
}

if (!in_array($booking['status'], ['menunggu', 'dikonfirmasi'], true)) {
    unggah_gagal($kode, 'Pemesanan ini sudah tidak menerima unggahan dokumen.');
}

if (booking_kedaluwarsa($booking)) {
    unggah_gagal($kode, 'Pemesanan melewati batas ' . BATAS_TUNGGU_JAM
        . ' jam sehingga kuotanya sudah dilepas. Hubungi pengelola untuk memesan ulang.');
}

// Dokumen boleh melekat ke satu peserta tertentu, atau berlaku umum (NULL).
$pesertaId = (int) input('peserta_id', '0');
if ($pesertaId > 0) {
    $cekPeserta = $pdo->prepare('SELECT id FROM peserta WHERE id = ? AND booking_id = ? LIMIT 1');
    $cekPeserta->execute([$pesertaId, (int) $booking['id']]);

    if (!$cekPeserta->fetchColumn()) {
        unggah_gagal($kode, 'Peserta yang dipilih tidak termasuk dalam pemesanan ini.');
    }
} else {
    $pesertaId = 0;
}

// ---------------------------------------------------------------------------
// Validasi berkas
// ---------------------------------------------------------------------------
$file = $_FILES['berkas'] ?? null;

if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    unggah_gagal($kode, 'Pilih berkas yang akan diunggah.');
}

if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
    unggah_gagal($kode, 'Berkas gagal diunggah. Coba lagi.');
}

$tmp  = (string) ($file['tmp_name'] ?? '');
$size = (int) ($file['size'] ?? 0);
$asli = (string) ($file['name'] ?? 'dokumen');

if ($tmp === '' || !is_uploaded_file($tmp)) {
    unggah_gagal($kode, 'Berkas tidak valid.');
}

if ($size <= 0 || $size > UPLOAD_MAX_BYTES) {
    unggah_gagal($kode, 'Ukuran berkas maksimal ' . (UPLOAD_MAX_BYTES / 1024 / 1024) . ' MB.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = (string) $finfo->file($tmp);

if (!isset(UPLOAD_ALLOWED_MIME[$mime])) {
    unggah_gagal($kode, 'Format harus PDF, JPG, atau PNG.');
}

// Untuk gambar, pastikan benar-benar gambar yang dapat dibaca.
if (str_starts_with($mime, 'image/') && getimagesize($tmp) === false) {
    unggah_gagal($kode, 'Berkas gambar tidak dapat dibaca.');
}

$ext = UPLOAD_ALLOWED_MIME[$mime];

if (!is_dir(APP_UPLOAD_DIR) && !mkdir(APP_UPLOAD_DIR, 0755, true) && !is_dir(APP_UPLOAD_DIR)) {
    error_log('[MUNCAK][DOKUMEN] folder upload tidak dapat dibuat');
    unggah_gagal($kode, 'Penyimpanan berkas tidak tersedia. Hubungi pengelola.');
}

$namaFile = 'dok-' . bin2hex(random_bytes(16)) . '.' . $ext;
$tujuan   = APP_UPLOAD_DIR . '/' . $namaFile;

if (!move_uploaded_file($tmp, $tujuan)) {
    error_log('[MUNCAK][DOKUMEN] move_uploaded_file gagal');
    unggah_gagal($kode, 'Berkas gagal disimpan. Coba lagi.');
}

// ---------------------------------------------------------------------------
// Simpan metadata (menggantikan dokumen sejenis sebelumnya)
// ---------------------------------------------------------------------------
try {
    $pdo->beginTransaction();

    $pesertaDb = $pesertaId > 0 ? $pesertaId : null;

    $stmt = $pdo->prepare('SELECT id, nama_file FROM dokumen WHERE booking_id = ? AND jenis = ? AND peserta_id <=> ?');
    $stmt->execute([(int) $booking['id'], $jenis, $pesertaDb]);
    $lama = $stmt->fetchAll();

    if ($lama !== []) {
        $hapus = $pdo->prepare('DELETE FROM dokumen WHERE booking_id = ? AND jenis = ? AND peserta_id <=> ?');
        $hapus->execute([(int) $booking['id'], $jenis, $pesertaDb]);
    }

    $ins = $pdo->prepare(
        'INSERT INTO dokumen (booking_id, peserta_id, jenis, nama_asli, nama_file, mime_type, ukuran, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        (int) $booking['id'],
        $pesertaDb,
        $jenis,
        mb_substr($asli, 0, 255),
        $namaFile,
        $mime,
        $size,
        'menunggu',
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    @unlink($tujuan);
    error_log('[MUNCAK][DOKUMEN] ' . $e->getMessage());
    unggah_gagal($kode, 'Dokumen gagal disimpan. Coba lagi.');
}

// Hapus berkas lama setelah data baru tersimpan.
foreach ($lama ?? [] as $l) {
    $path = APP_UPLOAD_DIR . '/' . basename((string) $l['nama_file']);
    if (is_file($path)) {
        @unlink($path);
    }
}

$kurang = dokumen_wajib_kurang($pdo, (int) $booking['id']);

flash('sukses', pesan_unggah_dokumen($jenis, $kurang));
redirect('pages/konfirmasi.php?kode=' . urlencode($kode) . '&unggah=1&jenis=' . urlencode($jenis));
