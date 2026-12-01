<?php
/**
 * MUNCAK — Pengoptimal gambar gunung (sekali pakai, bukan bagian aplikasi).
 *
 * Menurunkan bobot foto yang dipakai halaman publik tanpa mengubah nama file,
 * sehingga baris database (kolom `gambar`) tetap valid.
 *
 * Aturan: sisi terpanjang dipotong ke MAKS_LEBAR, lalu disimpan ulang sebagai
 * JPEG progresif (kualitas 78) atau WebP (kualitas 78). Berkas hanya ditimpa
 * bila hasilnya benar-benar lebih kecil, jadi menjalankan ulang aman.
 *
 * Cara pakai:
 *   C:\xampp\php\php.exe -d extension=php_gd.dll scripts/optimalkan-gambar.php
 */

const MAKS_LEBAR = 1200;
const KUALITAS    = 78;

if (!extension_loaded('gd')) {
    fwrite(STDERR, "GD belum aktif. Jalankan dengan -d extension=php_gd.dll\n");
    exit(1);
}

$folder = __DIR__ . '/../assets/img';
$daftar = array_merge(
    glob($folder . '/gunung/*') ?: [],
    glob($folder . '/*.jpg') ?: [],
    glob($folder . '/*.webp') ?: []
);

$totalAwal = 0;
$totalAkhir = 0;

foreach ($daftar as $berkas) {
    if (!is_file($berkas)) {
        continue;
    }

    $info = getimagesize($berkas);
    if ($info === false) {
        echo "Lewati (bukan gambar): " . basename($berkas) . "\n";
        continue;
    }

    [$lebar, $tinggi] = $info;
    $ukuranAwal = filesize($berkas);
    $totalAwal += $ukuranAwal;

    $rasio   = $lebar > MAKS_LEBAR ? MAKS_LEBAR / $lebar : 1.0;
    $baru    = [$lebar, $tinggi];
    $sumber  = null;

    switch ($info[2]) {
        case IMAGETYPE_JPEG:
            $sumber = @imagecreatefromjpeg($berkas);
            break;
        case IMAGETYPE_PNG:
            $sumber = @imagecreatefrompng($berkas);
            break;
        case IMAGETYPE_WEBP:
            $sumber = @imagecreatefromwebp($berkas);
            break;
    }

    if (!$sumber) {
        echo "Lewati (gagal dibaca): " . basename($berkas) . "\n";
        $totalAkhir += $ukuranAwal;
        continue;
    }

    $lebarBaru  = max(1, (int) round($lebar * $rasio));
    $tinggiBaru = max(1, (int) round($tinggi * $rasio));

    $kanvas = imagecreatetruecolor($lebarBaru, $tinggiBaru);

    if ($info[2] === IMAGETYPE_PNG) {
        imagealphablending($kanvas, false);
        imagesavealpha($kanvas, true);
    }

    imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebar, $tinggi);
    imagedestroy($sumber);

    $sementara = $berkas . '.opt';

    $ok = match ($info[2]) {
        IMAGETYPE_JPEG => imageinterlace($kanvas, true) && imagejpeg($kanvas, $sementara, KUALITAS),
        IMAGETYPE_PNG  => imagepng($kanvas, $sementara, 8),
        IMAGETYPE_WEBP => imagewebp($kanvas, $sementara, KUALITAS),
        default        => false,
    };

    imagedestroy($kanvas);

    $ukuranBaru = $ok && is_file($sementara) ? filesize($sementara) : $ukuranAwal;

    if ($ok && $ukuranBaru < $ukuranAwal * 0.95) {
        rename($sementara, $berkas);
        printf(
            "%-28s %4dx%-4d %6.0f KB -> %4dx%-4d %6.0f KB\n",
            basename($berkas),
            $lebar,
            $tinggi,
            $ukuranAwal / 1024,
            $lebarBaru,
            $tinggiBaru,
            $ukuranBaru / 1024
        );
        $totalAkhir += $ukuranBaru;
    } else {
        if (is_file($sementara)) {
            unlink($sementara);
        }
        echo str_pad(basename($berkas), 28) . " sudah optimal\n";
        $totalAkhir += $ukuranAwal;
    }
}

printf("\nTotal: %.1f MB -> %.1f MB\n", $totalAwal / 1048576, $totalAkhir / 1048576);
