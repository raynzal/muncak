<?php
/**
 * MUNCAK — Ulasan & rating gunung.
 *
 * Aturan: satu ulasan per pendaki per gunung, dan hanya boleh dibuat oleh
 * pemilik pesanan pada gunung itu yang sudah selesai/dikonfirmasi serta
 * tanggalnya sudah lewat. Semua data ditampilkan lewat e().
 *
 * Dimuat otomatis oleh includes/functions.php.
 */

/**
 * Pesanan yang memberi hak mengulas gunung tertentu, atau null.
 *
 * @return array{id:int,tanggal:string,jalur_nama:string}|null
 */
function ulasan_booking_layak(PDO $pdo, int $penggunaId, int $gunungId): ?array
{
    $status = ULASAN_STATUS_BOLEH;
    $in     = implode(',', array_fill(0, count($status), '?'));

    $sql = 'SELECT b.id, b.tanggal, j.nama AS jalur_nama
              FROM booking b
              JOIN jalur j ON j.id = b.jalur_id
         LEFT JOIN ulasan u ON u.booking_id = b.id
             WHERE b.pengguna_id = ?
               AND j.gunung_id = ?
               AND b.status IN (' . $in . ')
               AND b.tanggal <= CURDATE()
               AND u.id IS NULL
          ORDER BY b.tanggal DESC
             LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$penggunaId, $gunungId], $status));
    $row = $stmt->fetch();

    return $row === false ? null : $row;
}

/**
 * Simpan ulasan baru untuk satu gunung.
 *
 * @return array{ok:bool,galat:string}
 */
function ulasan_simpan(PDO $pdo, int $penggunaId, int $gunungId, int $rating, string $komentar): array
{
    $booking = ulasan_booking_layak($pdo, $penggunaId, $gunungId);

    if ($booking === null) {
        return ['ok' => false, 'galat' => 'Ulasan hanya untuk pendaki yang sudah menyelesaikan pendakian di gunung ini.'];
    }

    if ($rating < 1 || $rating > 5) {
        return ['ok' => false, 'galat' => 'Pilih rating 1 sampai 5 bintang.'];
    }

    $komentar = trim(preg_replace('/\s+/u', ' ', $komentar) ?? '');

    if ($komentar !== '' && mb_strlen($komentar) < ULASAN_MIN_KARAKTER) {
        return ['ok' => false, 'galat' => 'Ulasan minimal ' . ULASAN_MIN_KARAKTER . ' karakter (atau kosongkan saja).'];
    }

    if (mb_strlen($komentar) > ULASAN_MAKS_KARAKTER) {
        return ['ok' => false, 'galat' => 'Ulasan maksimal ' . ULASAN_MAKS_KARAKTER . ' karakter.'];
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO ulasan (gunung_id, pengguna_id, booking_id, rating, komentar, status)
             VALUES (?, ?, ?, ?, ?, \'tampil\')'
        );
        $stmt->execute([
            $gunungId,
            $penggunaId,
            (int) $booking['id'],
            $rating,
            $komentar !== '' ? $komentar : null,
        ]);
    } catch (PDOException $e) {
        // UQ (pengguna, gunung) atau (booking) sudah terisi.
        error_log('[MUNCAK][ULASAN] ' . $e->getMessage());

        return ['ok' => false, 'galat' => 'Kamu sudah pernah mengulas gunung ini.'];
    }

    ulasan_sinkron_rating($pdo, $gunungId);

    return ['ok' => true, 'galat' => ''];
}

/**
 * Ulasan yang tampil di halaman publik.
 *
 * @return array<int,array<string,mixed>>
 */
function ulasan_daftar(PDO $pdo, int $gunungId, int $maks = ULASAN_TAMPIL_MAKS): array
{
    $stmt = $pdo->prepare(
        'SELECT u.id, u.rating, u.komentar, u.created_at, p.nama AS penulis,
                j.nama AS jalur_nama, b.tanggal AS tanggal_daki
           FROM ulasan u
           JOIN pengguna p ON p.id = u.pengguna_id
      LEFT JOIN booking b  ON b.id = u.booking_id
      LEFT JOIN jalur j    ON j.id = b.jalur_id
          WHERE u.gunung_id = ? AND u.status = \'tampil\'
          ORDER BY u.created_at DESC
          LIMIT ' . max(1, $maks)
    );
    $stmt->execute([$gunungId]);

    return $stmt->fetchAll();
}

/**
 * Ringkasan rating gunung (jumlah + rata-rata) dari ulasan yang tampil.
 *
 * @return array{jumlah:int,rata:float,sebaran:array<int,int>}
 */
function ulasan_ringkasan(PDO $pdo, int $gunungId): array
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS jumlah, COALESCE(AVG(rating), 0) AS rata
           FROM ulasan WHERE gunung_id = ? AND status = \'tampil\''
    );
    $stmt->execute([$gunungId]);
    $row = $stmt->fetch() ?: ['jumlah' => 0, 'rata' => 0];

    $stmt = $pdo->prepare(
        'SELECT rating, COUNT(*) AS n FROM ulasan
          WHERE gunung_id = ? AND status = \'tampil\' GROUP BY rating'
    );
    $stmt->execute([$gunungId]);

    $sebaran = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    foreach ($stmt->fetchAll() as $r) {
        $sebaran[(int) $r['rating']] = (int) $r['n'];
    }

    return [
        'jumlah'  => (int) $row['jumlah'],
        'rata'    => round((float) $row['rata'], 1),
        'sebaran' => $sebaran,
    ];
}

/**
 * Selaraskan kolom gunung.rating & gunung.rating_jumlah dengan tabel ulasan.
 * Dipanggil setiap kali ulasan dibuat/diubah/dihapus admin.
 */
function ulasan_sinkron_rating(PDO $pdo, int $gunungId): void
{
    $ringkas = ulasan_ringkasan($pdo, $gunungId);

    $stmt = $pdo->prepare('UPDATE gunung SET rating = ?, rating_jumlah = ? WHERE id = ?');
    $stmt->execute([
        $ringkas['jumlah'] > 0 ? $ringkas['rata'] : null,
        $ringkas['jumlah'],
        $gunungId,
    ]);
}

/**
 * Ulasan milik satu akun (dipakai di halaman akun).
 *
 * @return array<int,array<string,mixed>>
 */
function ulasan_milik_pengguna(PDO $pdo, int $penggunaId): array
{
    $stmt = $pdo->prepare(
        'SELECT u.id, u.rating, u.komentar, u.status, u.created_at,
                g.nama AS gunung_nama, g.slug AS gunung_slug
           FROM ulasan u
           JOIN gunung g ON g.id = u.gunung_id
          WHERE u.pengguna_id = ?
          ORDER BY u.created_at DESC'
    );
    $stmt->execute([$penggunaId]);

    return $stmt->fetchAll();
}

/**
 * Bintang sebagai ikon Remix (tanpa emoji, agar konsisten dengan UI lain).
 */
function bintang_html(int|float $rating, string $kelas = ''): string
{
    $penuh = (int) floor($rating);
    $html  = '<span class="bintang ' . e($kelas) . '" aria-label="' . e((string) $rating) . ' dari 5">';

    for ($i = 1; $i <= 5; $i++) {
        $ikon = $i <= $penuh ? 'ri-star-fill' : 'ri-star-line';
        $html .= '<i class="' . $ikon . '" aria-hidden="true"></i>';
    }

    return $html . '</span>';
}
