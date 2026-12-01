<?php
/**
 * MUNCAK — Runner pengujian otomatis (PHP CLI, tanpa dependency).
 *
 * Tidak memakai PHPUnit, Node, atau Docker agar tetap bisa dijalankan di
 * XAMPP biasa dan tidak menambah beban hosting:
 *
 *   php tests/run.php
 *
 * Exit code 0 = semua lolos, 1 = ada yang gagal. Runner ini TIDAK diunggah
 * ke hosting: hanya alat pengembangan.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Pengujian hanya boleh dijalankan dari CLI.');
}

require_once __DIR__ . '/../includes/functions.php';

/** @var array<int,array{nama:string,gagal:string|null}> $hasil */
$hasil  = [];
$gagal  = 0;

/**
 * Menjalankan satu kasus uji.
 *
 * @param callable():void $uji
 */
function uji(string $nama, callable $uji): void
{
    global $hasil, $gagal;

    $pesan = null;

    try {
        $uji();
    } catch (Throwable $e) {
        $pesan = $e->getMessage();
        $gagal++;
    }

    $hasil[] = ['nama' => $nama, 'gagal' => $pesan];
}

/** Gagal bila kondisi tidak benar. */
function pastikan(bool $kondisi, string $pesan = ''): void
{
    if (!$kondisi) {
        throw new RuntimeException($pesan);
    }
}

/** Gagal bila dua nilai tidak identik (===). */
function pastikan_sama(mixed $harapan, mixed $dapat, string $pesan = ''): void
{
    if ($harapan !== $dapat) {
        throw new RuntimeException(
            ($pesan !== '' ? $pesan . ' — ' : '')
            . 'harapan ' . var_export($harapan, true)
            . ', dapat ' . var_export($dapat, true)
        );
    }
}

/** Gagal bila substring tidak ditemukan. */
function pastikan_mengandung(string $jarum, string $jerami, string $pesan = ''): void
{
    if (!str_contains($jerami, $jarum)) {
        throw new RuntimeException(
            ($pesan !== '' ? $pesan . ' — ' : '') . 'tidak memuat "' . $jarum . '"'
        );
    }
}

/**
 * Berkas PHP mentah (untuk pemeriksaan statis).
 *
 * @return array<string,string> path relatif => isi
 */
function berkas_php(string $folder): array
{
    $hasil = [];
    $akar  = dirname(__DIR__) . '/' . $folder;

    foreach (glob($akar . '/*.php') ?: [] as $berkas) {
        $hasil[$folder . '/' . basename($berkas)] = (string) file_get_contents($berkas);
    }

    return $hasil;
}

require __DIR__ . '/kasus.php';

// ---------------------------------------------------------------------------
// Laporan
// ---------------------------------------------------------------------------
$lebar = 0;
foreach ($hasil as $h) {
    $lebar = max($lebar, strlen($h['nama']));
}

echo "\nMUNCAK — pengujian otomatis\n";
echo str_repeat('=', 60), "\n";

foreach ($hasil as $h) {
    $tanda = $h['gagal'] === null ? 'OK  ' : 'GAGAL';
    printf("%s  %-{$lebar}s\n", $tanda, $h['nama']);

    if ($h['gagal'] !== null) {
        echo '       -> ', $h['gagal'], "\n";
    }
}

$total = count($hasil);
echo str_repeat('-', 60), "\n";
printf("Lolos: %d dari %d\n", $total - $gagal, $total);

if ($gagal > 0) {
    echo "Ada $gagal pengujian gagal.\n\n";
    exit(1);
}

echo "Semua pengujian lolos.\n\n";
exit(0);
