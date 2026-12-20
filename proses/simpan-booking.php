<?php
/**
 * MUNCAK — Proses simpan booking.
 *
 * Inti alur (lihat docs/desain-database-muncak.md §6):
 *   1. Validasi CSRF + token idempotensi + seluruh input.
 *   2. Transaksi: kunci baris kuota (FOR UPDATE), hitung ulang terpakai.
 *   3. Tolak bila kuota kurang; simpan booking + peserta; buat kode booking.
 *
 * Tidak ada proses latar belakang: semua langkah selesai dalam satu request.
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

if (!is_post()) {
    redirect('pages/booking.php');
}

csrf_require();

$errors = [];
$old    = $_POST;
$penggunaPemesan = pengguna_saat_ini();

/** Batalkan proses dan kembalikan ke formulir. */
function booking_gagal(array $errors, array $old): void
{
    $_SESSION['booking_errors'] = $errors;
    $_SESSION['booking_old']    = $old;
    redirect('pages/booking.php');
}

// ---------------------------------------------------------------------------
// Pembatasan laju per alamat IP (maks 8 kiriman / 15 menit)
// ---------------------------------------------------------------------------
$sisaLaju = ratelimit('booking|' . rate_ip(), RATE_BOOKING);
if ($sisaLaju > 0) {
    booking_gagal([rate_pesan($sisaLaju)], []);
}

// ---------------------------------------------------------------------------
// Token idempotensi (cegah submit ganda)
// ---------------------------------------------------------------------------
$token = (string) input('token_submit', '');

if ($token === '' || $token !== ($_SESSION['booking_token'] ?? '')) {
    // Bisa jadi formulir yang sama dikirim ulang (refresh). Bila token itu sudah
    // pernah menghasilkan booking, arahkan ke hasilnya daripada error.
    if ($token !== '') {
        try {
            $stmt = db()->prepare('SELECT kode_booking FROM booking WHERE token_submit = ? LIMIT 1');
            $stmt->execute([$token]);
            $kodeLama = $stmt->fetchColumn();

            if ($kodeLama) {
                $_SESSION['akses_booking'][(string) $kodeLama] = true;
                flash('info', 'Pemesanan ini sudah tercatat sebelumnya.');
                redirect('pages/konfirmasi.php?kode=' . urlencode((string) $kodeLama));
            }
        } catch (Throwable $e) {
            error_log('[MUNCAK][BOOKING] cek token: ' . $e->getMessage());
        }
    }

    booking_gagal(['Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu isi kembali.'], []);
}

// ---------------------------------------------------------------------------
// Validasi input
// ---------------------------------------------------------------------------
$jalurId  = (int) input('jalur_id', '0');
$tanggal  = (string) input('tanggal', '');
$namaPem  = (string) input('nama_pemesan', '');
$email    = (string) input('email_pemesan', '');
$telepon  = (string) input('telepon_pemesan', '');
$alamat   = (string) input('alamat_pemesan', '');
$catatan  = (string) input('catatan', '');

if ($jalurId <= 0) {
    $errors[] = 'Jalur pendakian wajib dipilih.';
}

$dt = DateTime::createFromFormat('Y-m-d', $tanggal);
if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
    $errors[] = 'Tanggal pendakian tidak valid.';
} elseif ($tanggal < date('Y-m-d')) {
    $errors[] = 'Tanggal pendakian tidak boleh di masa lalu.';
}

if (mb_strlen($namaPem) < 3 || mb_strlen($namaPem) > 100) {
    $errors[] = 'Nama pemesan 3–100 karakter.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
    $errors[] = 'Email pemesan tidak valid.';
}

$teleponBersih = preg_replace('/[^0-9+]/', '', $telepon) ?? '';
if (strlen($teleponBersih) < 8 || strlen($teleponBersih) > 20) {
    $errors[] = 'Nomor telepon 8–20 karakter (angka, +, spasi, atau strip).';
}

if (mb_strlen($alamat) > 255) {
    $errors[] = 'Alamat maksimal 255 karakter.';
}

if (mb_strlen($catatan) > 500) {
    $errors[] = 'Catatan maksimal 500 karakter.';
}

// --- Peserta ---------------------------------------------------------------
$pesertaInput = $_POST['peserta'] ?? [];
$peserta      = [];

if (!is_array($pesertaInput) || $pesertaInput === []) {
    $errors[] = 'Minimal satu peserta harus diisi.';
} else {
    $nomorUrut = 0;

    foreach ($pesertaInput as $p) {
        if (!is_array($p)) {
            continue;
        }

        $nomorUrut++;

        $namaP = trim((string) ($p['nama'] ?? ''));
        $nik   = preg_replace('/\D/', '', (string) ($p['nik'] ?? '')) ?? '';
        $jk    = ($p['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L';
        $kdNama = trim((string) ($p['kontak_darurat_nama'] ?? ''));
        $kdTelp = trim((string) ($p['kontak_darurat_telepon'] ?? ''));

        if (mb_strlen($namaP) < 3 || mb_strlen($namaP) > 100) {
            $errors[] = 'Nama peserta #' . $nomorUrut . ' harus 3–100 karakter.';
        }

        if (strlen($nik) !== 16) {
            $errors[] = 'NIK peserta #' . $nomorUrut . ' harus tepat 16 angka.';
        }

        if (mb_strlen($kdNama) > 100 || mb_strlen($kdTelp) > 20) {
            $errors[] = 'Kontak darurat peserta #' . $nomorUrut . ' terlalu panjang.';
        }

        $peserta[] = [
            'nama'                 => $namaP,
            'nik'                  => $nik,
            'jenis_kelamin'        => $jk,
            'kontak_darurat_nama'  => $kdNama === '' ? null : $kdNama,
            'kontak_darurat_telepon' => $kdTelp === '' ? null : $kdTelp,
            'urutan'               => $nomorUrut,
        ];
    }

    if (count($peserta) > MAX_PESERTA_PER_BOOKING) {
        $errors[] = 'Maksimal ' . MAX_PESERTA_PER_BOOKING . ' peserta per pemesanan.';
    }

    // NIK ganda dalam satu pemesanan.
    $nikTerpakai = [];
    foreach ($peserta as $p) {
        if ($p['nik'] !== '' && isset($nikTerpakai[$p['nik']])) {
            $errors[] = 'NIK ' . $p['nik'] . ' tercantum lebih dari sekali.';
        }
        $nikTerpakai[$p['nik']] = true;
    }
}

if ($errors !== []) {
    booking_gagal($errors, $old);
}

// ---------------------------------------------------------------------------
// Transaksi penyimpanan (anti over-booking)
// ---------------------------------------------------------------------------
$pdo      = db();
$jumlah   = count($peserta);
$kodeBaru = null;

try {
    // 0) Batas pemesanan per email.
    // Tanpa CAPTCHA, ini yang mencegah satu orang menghabiskan kuota tanggal
    // tertentu dengan banyak pemesanan "menunggu".
    $cekAktif = $pdo->prepare(
        "SELECT COUNT(*) FROM booking
          WHERE LOWER(email_pemesan) = LOWER(?)
            AND status IN ('menunggu','dikonfirmasi')
            AND tanggal >= CURDATE()"
    );
    $cekAktif->execute([$email]);

    if ((int) $cekAktif->fetchColumn() >= BOOKING_MAKS_AKTIF_PER_EMAIL) {
        booking_gagal([
            'Email ini sudah memiliki ' . BOOKING_MAKS_AKTIF_PER_EMAIL . ' pemesanan aktif. '
            . 'Selesaikan atau batalkan salah satunya sebelum memesan lagi.',
        ], $old);
    }

    $cekTerakhir = $pdo->prepare(
        'SELECT created_at FROM booking WHERE LOWER(email_pemesan) = LOWER(?) ORDER BY id DESC LIMIT 1'
    );
    $cekTerakhir->execute([$email]);
    $terakhir = $cekTerakhir->fetchColumn();

    if (is_string($terakhir) && $terakhir !== '') {
        $jeda = time() - (int) strtotime($terakhir);
        if ($jeda >= 0 && $jeda < BOOKING_JEDA_DETIK) {
            booking_gagal([
                'Pemesanan dengan email ini baru saja dibuat. Tunggu '
                . (BOOKING_JEDA_DETIK - $jeda) . ' detik sebelum memesan lagi.',
            ], $old);
        }
    }

    $pdo->beginTransaction();

    // 1) Jalur harus masih dibuka.
    $stmt = $pdo->prepare(
        "SELECT j.id, j.nama AS jalur_nama, g.nama AS gunung_nama
           FROM jalur j
           JOIN gunung g ON g.id = j.gunung_id
          WHERE j.id = ? AND j.status = 'buka' AND g.status = 'aktif'
          LIMIT 1"
    );
    $stmt->execute([$jalurId]);
    $jalur = $stmt->fetch();

    if (!$jalur) {
        $pdo->rollBack();
        booking_gagal(['Jalur yang dipilih sedang tidak dibuka.'], $old);
    }

    // 2) Kunci baris kuota untuk (jalur, tanggal) → serialisasi permintaan.
    $stmt = $pdo->prepare('SELECT kuota_maks, status FROM kuota WHERE jalur_id = ? AND tanggal = ? FOR UPDATE');
    $stmt->execute([$jalurId, $tanggal]);
    $kuota = $stmt->fetch();

    if (!$kuota) {
        $pdo->rollBack();
        booking_gagal(['Belum ada kuota yang dibuka untuk jalur dan tanggal tersebut.'], $old);
    }

    if ($kuota['status'] !== 'buka') {
        $pdo->rollBack();
        booking_gagal(['Tanggal tersebut sedang ditutup oleh pengelola.'], $old);
    }

    // 3) Hitung ulang terpakai di dalam transaksi.
    $terpakai = kuota_terpakai($pdo, $jalurId, $tanggal);
    $sisa     = (int) $kuota['kuota_maks'] - $terpakai;

    if ($jumlah > $sisa) {
        $pdo->rollBack();
        booking_gagal([
            'Sisa kuota untuk tanggal ini hanya ' . max(0, $sisa) . ' orang, '
            . 'sedangkan jumlah peserta ' . $jumlah . ' orang.',
        ], $old);
    }

    // 4) Simpan booking.
    $kodeBaru = generate_kode_booking($pdo);

    $ins = $pdo->prepare(
        'INSERT INTO booking (kode_booking, jalur_id, tanggal, jumlah_peserta,
                              nama_pemesan, email_pemesan, telepon_pemesan, alamat_pemesan,
                              catatan, status, token_submit, pengguna_id)
         VALUES (:kode, :jalur_id, :tanggal, :jumlah,
                 :nama, :email, :telepon, :alamat,
                 :catatan, :status, :token, :pengguna)'
    );
    $ins->execute([
        'kode'     => $kodeBaru,
        'jalur_id' => $jalurId,
        'tanggal'  => $tanggal,
        'jumlah'   => $jumlah,
        'nama'     => $namaPem,
        'email'    => $email,
        'telepon'  => $telepon,
        'alamat'   => $alamat === '' ? null : $alamat,
        'catatan'  => $catatan === '' ? null : $catatan,
        'status'   => 'menunggu',
        'token'    => $token,
        // Pesanan otomatis masuk ke akun bila pemesan sedang masuk.
        'pengguna' => ($penggunaPemesan['id'] ?? null),
    ]);

    $bookingId = (int) $pdo->lastInsertId();

    // Riwayat status: baris pertama menandai pemesanan dibuat oleh pemesan.
    riwayat_status_catat($pdo, $bookingId, null, 'menunggu', 'pemesan', null, 'Pemesanan dibuat');

    // 5) Simpan peserta.
    $insPeserta = $pdo->prepare(
        'INSERT INTO peserta (booking_id, nama, nik, jenis_kelamin,
                              kontak_darurat_nama, kontak_darurat_telepon, urutan)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    foreach ($peserta as $p) {
        $insPeserta->execute([
            $bookingId,
            $p['nama'],
            $p['nik'],
            $p['jenis_kelamin'],
            $p['kontak_darurat_nama'],
            $p['kontak_darurat_telepon'],
            $p['urutan'],
        ]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Token submit sudah pernah dipakai → kembalikan hasil pemesanan sebelumnya.
    if ($e->getCode() === '23000') {
        $stmt = $pdo->prepare('SELECT kode_booking FROM booking WHERE token_submit = ? LIMIT 1');
        $stmt->execute([$token]);
        $kodeLama = $stmt->fetchColumn();

        if ($kodeLama) {
            $_SESSION['akses_booking'][(string) $kodeLama] = true;
            unset($_SESSION['booking_token']);
            flash('info', 'Pemesanan ini sudah tercatat sebelumnya.');
            redirect('pages/konfirmasi.php?kode=' . urlencode((string) $kodeLama));
        }

        booking_gagal(['Data peserta bentrok dengan pemesanan lain. Periksa kembali NIK.'], $old);
    }

    error_log('[MUNCAK][BOOKING] ' . $e->getMessage());
    booking_gagal(['Pemesanan gagal disimpan. Silakan coba lagi.'], $old);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('[MUNCAK][BOOKING] ' . $e->getMessage());
    booking_gagal(['Pemesanan gagal disimpan. Silakan coba lagi.'], $old);
}

// ---------------------------------------------------------------------------
// Sukses
// ---------------------------------------------------------------------------
unset($_SESSION['booking_token'], $_SESSION['booking_old'], $_SESSION['booking_errors']);
$_SESSION['akses_booking'][$kodeBaru] = true;

flash('sukses', 'Pemesanan berhasil dikirim dengan kode ' . $kodeBaru . '. Lengkapi dokumen wajib di halaman berikutnya.');
redirect('pages/konfirmasi.php?kode=' . urlencode((string) $kodeBaru) . '&baru=1');
