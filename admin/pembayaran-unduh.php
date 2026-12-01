<?php
/**
 * MUNCAK — Penyaji berkas bukti pembayaran (khusus admin).
 *
 * Berkas fisik berada di uploads/bukti-bayar/ yang ditolak .htaccess.
 * Skrip ini satu-satunya jalan mengambil berkas, setelah memeriksa sesi admin.
 */

require_once __DIR__ . '/../includes/functions.php';

require_admin();

$id = (int) input('id', '0', $_GET);

if ($id <= 0) {
    http_response_code(400);
    exit('Permintaan tidak valid.');
}

$stmt = db()->prepare(
    'SELECT p.bukti_file, p.bukti_mime, b.kode_booking
       FROM pembayaran p
       JOIN booking b ON b.id = p.booking_id
      WHERE p.id = ?
      LIMIT 1'
);
$stmt->execute([$id]);
$bayar = $stmt->fetch();

if (!$bayar || (string) $bayar['bukti_file'] === '') {
    http_response_code(404);
    exit('Bukti pembayaran tidak ditemukan.');
}

// Cegah path traversal: hanya nama berkas, bukan path.
$namaFile = basename((string) $bayar['bukti_file']);
$path     = pembayaran_dir() . '/' . $namaFile;

if (!is_file($path)) {
    http_response_code(404);
    exit('Berkas tidak tersedia di server.');
}

$mime = (string) $bayar['bukti_mime'];
if (!isset(UPLOAD_ALLOWED_MIME[$mime])) {
    $mime = 'application/octet-stream';
}

$ext      = UPLOAD_ALLOWED_MIME[$mime] ?? 'bin';
$namaUnik = 'BUKTI-' . preg_replace('/[^A-Za-z0-9-]/', '', (string) $bayar['kode_booking']) . '.' . $ext;

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . $namaUnik . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

readfile($path);
exit;
