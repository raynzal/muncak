<?php
/**
 * MUNCAK — Pembuat favicon (sekali pakai, bukan bagian dari aplikasi).
 *
 * Menghasilkan penanda gunung sederhana sesuai palet situs:
 * latar hijau tua, gunung oranye, puncak krem.
 *
 * Cara pakai (GD tidak selalu aktif di CLI XAMPP):
 *   C:\xampp\php\php.exe -d extension=php_gd.dll scripts/buat-favicon.php
 *
 * Hasil: assets/icons/favicon.png (64) dan assets/icons/favicon-180.png.
 * Jalankan hanya bila penanda perlu dibuat ulang.
 */

$tujuan = __DIR__ . '/../assets/icons';

if (!extension_loaded('gd')) {
    fwrite(STDERR, "GD belum aktif. Jalankan dengan -d extension=php_gd.dll\n");
    exit(1);
}

if (!is_dir($tujuan) && !mkdir($tujuan, 0755, true) && !is_dir($tujuan)) {
    fwrite(STDERR, "Folder assets/icons tidak dapat dibuat.\n");
    exit(1);
}

/** Gambar penanda pada kanvas persegi berukuran $ukuran. */
function buat_penanda(int $ukuran)
{
    $img = imagecreatetruecolor($ukuran, $ukuran);

    imagealphablending($img, false);
    imagesavealpha($img, true);

    $transparan = imagecolorallocatealpha($img, 0, 0, 0, 127);
    imagefilledrectangle($img, 0, 0, $ukuran, $ukuran, $transparan);
    imagealphablending($img, true);

    // Latar hijau tua dengan sudut membulat (mendekati bentuk ikon aplikasi).
    $hijau = imagecolorallocate($img, 0x0b, 0x1d, 0x12);
    $oranye = imagecolorallocate($img, 0xe8, 0x86, 0x2e);
    $krem = imagecolorallocate($img, 0xf0, 0xea, 0xdc);

    $r = (int) round($ukuran * 0.22);
    $tepi = (int) round($ukuran * 0.04);
    $kiri = $tepi;
    $kanan = $ukuran - $tepi;
    $bawah = $ukuran - $tepi;

    imagefilledrectangle($img, $kiri + $r, $tepi, $kanan - $r, $bawah, $hijau);
    imagefilledrectangle($img, $kiri, $tepi + $r, $kanan, $bawah - $r, $hijau);
    imagefilledarc($img, $kiri + $r, $tepi + $r, $r * 2, $r * 2, 180, 270, $hijau, IMG_ARC_PIE);
    imagefilledarc($img, $kanan - $r, $tepi + $r, $r * 2, $r * 2, 270, 360, $hijau, IMG_ARC_PIE);
    imagefilledarc($img, $kiri + $r, $bawah - $r, $r * 2, $r * 2, 90, 180, $hijau, IMG_ARC_PIE);
    imagefilledarc($img, $kanan - $r, $bawah - $r, $r * 2, $r * 2, 0, 90, $hijau, IMG_ARC_PIE);

    // Gunung utama.
    imagefilledpolygon($img, [
        (int) ($ukuran * 0.10), (int) ($ukuran * 0.80),
        (int) ($ukuran * 0.50), (int) ($ukuran * 0.28),
        (int) ($ukuran * 0.90), (int) ($ukuran * 0.80),
    ], $oranye);

    // Puncak salju.
    imagefilledpolygon($img, [
        (int) ($ukuran * 0.395), (int) ($ukuran * 0.42),
        (int) ($ukuran * 0.50),  (int) ($ukuran * 0.28),
        (int) ($ukuran * 0.605), (int) ($ukuran * 0.42),
        (int) ($ukuran * 0.525), (int) ($ukuran * 0.375),
        (int) ($ukuran * 0.475), (int) ($ukuran * 0.435),
    ], $krem);

    // Gunung kecil di kanan, memakai warna krem yang lebih redup.
    $redup = imagecolorallocate($img, 0xb9, 0x76, 0x3c);
    imagefilledpolygon($img, [
        (int) ($ukuran * 0.56), (int) ($ukuran * 0.80),
        (int) ($ukuran * 0.71), (int) ($ukuran * 0.55),
        (int) ($ukuran * 0.86), (int) ($ukuran * 0.80),
    ], $redup);

    return $img;
}

foreach ([64 => 'favicon.png', 180 => 'favicon-180.png'] as $ukuran => $nama) {
    $img = buat_penanda($ukuran);
    $path = $tujuan . '/' . $nama;

    if (!imagepng($img, $path, 9)) {
        fwrite(STDERR, "Gagal menulis {$path}\n");
        exit(1);
    }

    imagedestroy($img);
    echo "Dibuat: assets/icons/{$nama} ({$ukuran}px)\n";
}
