<?php
/**
 * MUNCAK — Cek sisa kuota (endpoint JSON).
 *
 * Dipakai oleh tombol "Segarkan" di pages/cek-kuota.php. Sifatnya hanya
 * memberi informasi terbaru ke pengunjung; keputusan akhir tetap dihitung
 * ulang di proses/simpan-booking.php dengan kunci baris (SELECT ... FOR UPDATE).
 *
 * Contoh: proses/cek-kuota.php?jalur=12&tanggal=2026-03-14
 */

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

/** Kirim jawaban JSON lalu hentikan skrip. */
function jawab_json(array $data, int $kode = 200): void
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    jawab_json(['ok' => false, 'pesan' => 'Gunakan metode GET.'], 405);
}

$jalurId = (int) input('jalur', '0', $_GET);
$tanggal = (string) input('tanggal', '', $_GET);

if ($jalurId <= 0) {
    jawab_json(['ok' => false, 'pesan' => 'Parameter jalur tidak valid.'], 400);
}

$waktu = DateTime::createFromFormat('Y-m-d', $tanggal);
if (!$waktu instanceof DateTime || $waktu->format('Y-m-d') !== $tanggal) {
    jawab_json(['ok' => false, 'pesan' => 'Format tanggal harus YYYY-MM-DD.'], 400);
}

// Pembatasan laju: endpoint ini dipanggil berkali-kali oleh halaman cek kuota.
$sisaLaju = ratelimit('cek-kuota|' . rate_ip(), RATE_CEK_KUOTA);
if ($sisaLaju > 0) {
    jawab_json(['ok' => false, 'pesan' => rate_pesan($sisaLaju)], 429);
}

$pdo = db_soft();
if ($pdo === null) {
    jawab_json(['ok' => false, 'pesan' => 'Data kuota sedang tidak dapat diakses.'], 503);
}

try {
    $stmt = $pdo->prepare(
        'SELECT k.id, k.tanggal, k.kuota_maks, k.status, k.catatan,
                j.nama AS jalur_nama, g.nama AS gunung_nama, g.slug AS gunung_slug
           FROM kuota k
           JOIN jalur j  ON j.id = k.jalur_id
           JOIN gunung g ON g.id = j.gunung_id
          WHERE k.jalur_id = ? AND k.tanggal = ?
          LIMIT 1'
    );
    $stmt->execute([$jalurId, $tanggal]);
    $baris = $stmt->fetch();

    if (!$baris) {
        jawab_json([
            'ok'      => false,
            'pesan'   => 'Belum ada jadwal kuota untuk jalur dan tanggal tersebut.',
            'tanggal' => $tanggal,
        ], 404);
    }

    $terpakai = kuota_terpakai($pdo, $jalurId, $tanggal);
    $maks     = (int) $baris['kuota_maks'];
    $sisa     = max(0, $maks - $terpakai);
    $dibuka   = $baris['status'] === 'buka';

    jawab_json([
        'ok'         => true,
        'kuota_id'   => (int) $baris['id'],
        'tanggal'    => (string) $baris['tanggal'],
        'gunung'     => (string) $baris['gunung_nama'],
        'gunung_slug' => (string) $baris['gunung_slug'],
        'jalur'      => (string) $baris['jalur_nama'],
        'kuota_maks' => $maks,
        'terpakai'   => $terpakai,
        'sisa'       => $sisa,
        'status'     => $dibuka ? 'buka' : 'tutup',
        'bisa_pesan' => $dibuka && $sisa > 0,
        'catatan'    => (string) ($baris['catatan'] ?? ''),
        'diperiksa'  => date('c'),
    ]);
} catch (Throwable $e) {
    error_log('[MUNCAK][CEK-KUOTA] ' . $e->getMessage());
    jawab_json(['ok' => false, 'pesan' => 'Gagal membaca data kuota.'], 500);
}
