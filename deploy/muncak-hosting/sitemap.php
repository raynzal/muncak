<?php
/**
 * MUNCAK — Sitemap XML sederhana.
 * Dibuat dinamis agar daftar gunung/jalur selalu ikut data terbaru.
 * Daftarkan alamat lengkapnya di Google Search Console setelah deploy.
 */

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');

$pdo = db_soft();

$alamat = static fn (string $path): string => base_url_penuh($path);

$halaman = [
    ['lokasi' => $alamat('index.php'), 'prioritas' => '1.0'],
    ['lokasi' => $alamat('pages/gunung.php'), 'prioritas' => '0.9'],
    ['lokasi' => $alamat('pages/jalur.php'), 'prioritas' => '0.9'],
    ['lokasi' => $alamat('pages/peta.php'), 'prioritas' => '0.7'],
    ['lokasi' => $alamat('pages/cek-kuota.php'), 'prioritas' => '0.8'],
    ['lokasi' => $alamat('pages/booking.php'), 'prioritas' => '0.8'],
    ['lokasi' => $alamat('pages/panduan-booking.php'), 'prioritas' => '0.7'],
    ['lokasi' => $alamat('pages/template-surat-izin.php'), 'prioritas' => '0.5'],
    ['lokasi' => $alamat('pages/keselamatan.php'), 'prioritas' => '0.6'],
    ['lokasi' => $alamat('pages/kredit-foto.php'), 'prioritas' => '0.3'],
];

if ($pdo !== null) {
    try {
        $stmt = $pdo->query("SELECT slug, updated_at FROM gunung WHERE status = 'aktif' ORDER BY nama ASC");
        foreach ($stmt->fetchAll() as $g) {
            $halaman[] = [
                'lokasi'    => $alamat('pages/detail-gunung.php?slug=' . urlencode((string) $g['slug'])),
                'prioritas' => '0.8',
                'diubah'    => (string) $g['updated_at'],
            ];
        }
    } catch (Throwable $e) {
        error_log('[MUNCAK][SITEMAP] ' . $e->getMessage());
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";

foreach ($halaman as $h) {
    echo "  <url>\n";
    echo '    <loc>', htmlspecialchars($h['lokasi'], ENT_XML1 | ENT_QUOTES, 'UTF-8'), "</loc>\n";
    if (!empty($h['diubah'])) {
        $waktu = strtotime((string) $h['diubah']);
        if ($waktu !== false) {
            echo '    <lastmod>', date('c', $waktu), "</lastmod>\n";
        }
    }
    echo '    <priority>', $h['prioritas'], "</priority>\n";
    echo "  </url>\n";
}

echo '</urlset>', "\n";
