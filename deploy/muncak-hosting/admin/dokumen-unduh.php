<?php
/**
 * MUNCAK — Penyaji berkas dokumen pendaki (khusus admin).
 *
 * Berkas fisik berada di uploads/dokumen-pendaki/ yang ditolak .htaccess.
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
    'SELECT d.nama_file, d.nama_asli, d.mime_type, d.jenis, b.kode_booking
       FROM dokumen d
       JOIN booking b ON b.id = d.booking_id
      WHERE d.id = ?
      LIMIT 1'
);
$stmt->execute([$id]);
$dok = $stmt->fetch();

if (!$dok) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

// Cegah path traversal: hanya nama berkas, bukan path.
$namaFile = basename((string) $dok['nama_file']);
$path     = APP_UPLOAD_DIR . '/' . $namaFile;

if (!is_file($path)) {
    http_response_code(404);
    exit('Berkas tidak tersedia di server.');
}

$mime = (string) $dok['mime_type'];
if (!isset(UPLOAD_ALLOWED_MIME[$mime])) {
    $mime = 'application/octet-stream';
}

$ext      = UPLOAD_ALLOWED_MIME[$mime] ?? 'bin';
$namaUnik = 'DOK-' . preg_replace('/[^A-Za-z0-9-]/', '', (string) $dok['kode_booking'])
    . '-' . preg_replace('/[^a-z_]/', '', (string) $dok['jenis'])
    . '.' . $ext;

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . $namaUnik . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

readfile($path);
exit;
