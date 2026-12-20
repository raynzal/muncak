<?php
/**
 * MUNCAK — Akun pendaki (pengguna).
 *
 * Terpisah dari admin: tabel `pengguna`, sesi sendiri, dan hak akses yang
 * hanya menyentuh pesanan miliknya sendiri. Dimuat otomatis oleh
 * includes/functions.php.
 *
 * Aturan penting:
 *   * Password selalu password_hash()/password_verify().
 *   * Klaim pesanan lama hanya boleh lewat kode booking + email yang sama,
 *     tidak pernah otomatis dari email saja (email tidak diverifikasi).
 *   * Semua query memakai PDO prepared statement.
 */

// ---------------------------------------------------------------------------
// Sesi pengguna
// ---------------------------------------------------------------------------

/**
 * Data pendaki yang sedang masuk, atau null.
 *
 * @return array{id:int,nama:string,email:string,telepon:?string}|null
 */
function pengguna_saat_ini(): ?array
{
    session_boot();

    if (empty($_SESSION['pengguna_id'])) {
        return null;
    }

    $terakhir = (int) ($_SESSION['pengguna_terakhir'] ?? 0);
    if ($terakhir > 0 && (time() - $terakhir) > PENGGUNA_IDLE_MENIT * 60) {
        pengguna_keluar();

        return null;
    }

    $_SESSION['pengguna_terakhir'] = time();

    return [
        'id'      => (int) $_SESSION['pengguna_id'],
        'nama'    => (string) ($_SESSION['pengguna_nama'] ?? ''),
        'email'   => (string) ($_SESSION['pengguna_email'] ?? ''),
        'telepon' => isset($_SESSION['pengguna_telepon']) && $_SESSION['pengguna_telepon'] !== ''
            ? (string) $_SESSION['pengguna_telepon']
            : null,
    ];
}

/**
 * Tandai pendaki sebagai masuk (dipanggil setelah kredensial terbukti).
 *
 * @param array{id:int|string,nama:string,email:string,telepon:?string} $pengguna
 */
function pengguna_masuk(array $pengguna): void
{
    session_boot();
    session_secure_rotate();          // cegah session fixation

    $_SESSION['pengguna_id']        = (int) $pengguna['id'];
    $_SESSION['pengguna_nama']      = (string) $pengguna['nama'];
    $_SESSION['pengguna_email']     = (string) $pengguna['email'];
    $_SESSION['pengguna_telepon']   = (string) ($pengguna['telepon'] ?? '');
    $_SESSION['pengguna_terakhir']  = time();
}

/** Keluar dari akun pendaki (data admin yang mungkin ada tetap utuh). */
function pengguna_keluar(): void
{
    session_boot();

    unset(
        $_SESSION['pengguna_id'],
        $_SESSION['pengguna_nama'],
        $_SESSION['pengguna_email'],
        $_SESSION['pengguna_telepon'],
        $_SESSION['pengguna_terakhir']
    );
}

/** Gerbang halaman akun: belum masuk => ke halaman masuk, lalu kembali. */
function pengguna_require(): void
{
    if (pengguna_saat_ini() !== null) {
        return;
    }

    session_boot();
    $_SESSION['redirect_pengguna'] = $_SERVER['REQUEST_URI'] ?? null;
    flash('info', 'Masuk ke akunmu dulu untuk membuka halaman itu.');
    redirect('pages/masuk.php');
}

// ---------------------------------------------------------------------------
// Pencarian & validasi
// ---------------------------------------------------------------------------

/** Ambil satu baris pengguna berdasarkan email (tanpa membedakan huruf besar). */
function pengguna_cari_email(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM pengguna WHERE LOWER(email) = LOWER(?) LIMIT 1');
    $stmt->execute([trim($email)]);

    $row = $stmt->fetch();

    return $row === false ? null : $row;
}

/** Email sudah dipakai akun lain? ($kecualiId untuk mode ubah profil) */
function pengguna_email_terpakai(PDO $pdo, string $email, int $kecualiId = 0): bool
{
    $stmt = $pdo->prepare('SELECT id FROM pengguna WHERE LOWER(email) = LOWER(?) AND id <> ? LIMIT 1');
    $stmt->execute([trim($email), $kecualiId]);

    return (bool) $stmt->fetchColumn();
}

/**
 * Validasi data pendaftaran. Mengembalikan daftar pesan kesalahan.
 *
 * @return string[]
 */
function pengguna_validasi_daftar(PDO $pdo, string $nama, string $email, string $telepon, string $password, string $ulangi): array
{
    $galat = [];

    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
        $galat[] = 'Nama lengkap 3–100 karakter.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
        $galat[] = 'Alamat email tidak valid.';
    } elseif (pengguna_email_terpakai($pdo, $email)) {
        $galat[] = 'Email ini sudah terdaftar. Coba masuk saja.';
    }

    $teleponBersih = preg_replace('/[^0-9+]/', '', $telepon) ?? '';
    if ($telepon !== '' && (strlen($teleponBersih) < 8 || strlen($teleponBersih) > 20)) {
        $galat[] = 'Nomor WhatsApp 8–20 karakter (angka, +, spasi, atau strip).';
    }

    if (strlen($password) < PENGGUNA_PASSWORD_MIN) {
        $galat[] = 'Password minimal ' . PENGGUNA_PASSWORD_MIN . ' karakter.';
    }

    if ($password !== $ulangi) {
        $galat[] = 'Ulangi password belum sama.';
    }

    return $galat;
}

/**
 * Buat akun pendaki baru, lalu masukkan langsung.
 *
 * @return array{ok:bool,galat:string[],id:int}
 */
function pengguna_daftar(PDO $pdo, string $nama, string $email, string $telepon, string $password): array
{
    $nama  = trim($nama);
    $email = strtolower(trim($email));

    $stmt = $pdo->prepare(
        'INSERT INTO pengguna (nama, email, telepon, password_hash, status)
         VALUES (?, ?, ?, ?, \'aktif\')'
    );
    $stmt->execute([
        $nama,
        $email,
        $telepon !== '' ? trim($telepon) : null,
        password_hash($password, PASSWORD_DEFAULT),
    ]);

    $id = (int) $pdo->lastInsertId();

    pengguna_masuk([
        'id'      => $id,
        'nama'    => $nama,
        'email'   => $email,
        'telepon' => $telepon,
    ]);

    return ['ok' => true, 'galat' => [], 'id' => $id];
}

/**
 * Verifikasi email + password untuk masuk.
 *
 * @return array{ok:bool,pengguna:?array,galat:string}
 */
function pengguna_masuk_dengan_password(PDO $pdo, string $email, string $password): array
{
    $email = strtolower(trim($email));
    $baris = pengguna_cari_email($pdo, $email);

    // Pesan sengaja sama untuk email tidak dikenal dan password salah.
    $pesan = 'Email atau password tidak cocok.';

    if ($baris === null) {
        // Tetap jalankan hash palsu agar waktu balasan tidak membocorkan
        // apakah email terdaftar atau tidak.
        password_verify($password, '$2y$10$usesomesillystringforsaltxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');

        return ['ok' => false, 'pengguna' => null, 'galat' => $pesan];
    }

    if (($baris['status'] ?? 'aktif') !== 'aktif') {
        return ['ok' => false, 'pengguna' => null, 'galat' => 'Akun ini sedang dinonaktifkan. Hubungi pengelola.'];
    }

    if (!password_verify($password, (string) $baris['password_hash'])) {
        return ['ok' => false, 'pengguna' => null, 'galat' => $pesan];
    }

    // password_hash lama (algoritma berubah antar versi PHP) ikut dimutakhirkan.
    if (password_needs_rehash((string) $baris['password_hash'], PASSWORD_DEFAULT)) {
        $upd = $pdo->prepare('UPDATE pengguna SET password_hash = ? WHERE id = ?');
        $upd->execute([password_hash($password, PASSWORD_DEFAULT), (int) $baris['id']]);
    }

    $upd = $pdo->prepare('UPDATE pengguna SET last_login_at = NOW() WHERE id = ?');
    $upd->execute([(int) $baris['id']]);

    pengguna_masuk($baris);

    return ['ok' => true, 'pengguna' => $baris, 'galat' => ''];
}

/**
 * Batas percobaan masuk akun pendaki: PENGGUNA_LOGIN_MAKS gagal dalam
 * PENGGUNA_LOGIN_JENDELA detik. Memakai penyimpanan berkas yang sama dengan
 * login admin (storage/login), jadi tetap berlaku walau cookie dihapus.
 *
 * @return int sisa detik penguncian; 0 = boleh mencoba
 */
function pengguna_login_terkunci(string $email): int
{
    $kunci = 'pengguna|' . strtolower(trim($email)) . '|' . rate_ip();

    return login_state_sisa_kunci(login_state_baca($kunci));
}

/** Catat satu percobaan masuk yang gagal. */
function pengguna_login_catat_gagal(string $email): void
{
    $kunci = 'pengguna|' . strtolower(trim($email)) . '|' . rate_ip();
    login_state_catat_gagal($kunci);
}

/** Reset percobaan gagal setelah berhasil masuk. */
function pengguna_login_reset(string $email): void
{
    $kunci = 'pengguna|' . strtolower(trim($email)) . '|' . rate_ip();
    login_state_reset($kunci);
}

// ---------------------------------------------------------------------------
// Data pesanan milik pendaki
// ---------------------------------------------------------------------------

/**
 * Daftar pesanan milik akun, terbaru lebih dulu.
 *
 * @return array<int,array<string,mixed>>
 */
function pengguna_daftar_pesanan(PDO $pdo, int $penggunaId, int $maks = PENGGUNA_PESANAN_MAKS): array
{
    $stmt = $pdo->prepare(
        'SELECT b.id, b.kode_booking, b.tanggal, b.jumlah_peserta, b.status,
                b.nama_pemesan, b.created_at, b.nomor_simaksi,
                j.nama AS jalur_nama, j.id AS jalur_id,
                g.nama AS gunung_nama, g.slug AS gunung_slug, g.gambar AS gunung_gambar,
                p.status AS pembayaran_status,
                (SELECT COUNT(*) FROM dokumen d WHERE d.booking_id = b.id) AS jumlah_dokumen,
                (SELECT COUNT(*) FROM ulasan u WHERE u.booking_id = b.id) AS sudah_ulasan
           FROM booking b
           JOIN jalur j  ON j.id = b.jalur_id
           JOIN gunung g ON g.id = j.gunung_id
      LEFT JOIN pembayaran p ON p.booking_id = b.id
          WHERE b.pengguna_id = ?
          ORDER BY b.tanggal DESC, b.id DESC
          LIMIT ' . max(1, $maks)
    );
    $stmt->execute([$penggunaId]);

    return $stmt->fetchAll();
}

/** Ringkasan kecil untuk kepala halaman akun. */
function pengguna_ringkasan(PDO $pdo, int $penggunaId): array
{
    $stmt = $pdo->prepare(
        'SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN b.tanggal >= CURDATE() AND b.status IN (\'menunggu\',\'dikonfirmasi\') THEN 1 ELSE 0 END) AS akan_datang,
            SUM(CASE WHEN b.status = \'selesai\' THEN 1 ELSE 0 END) AS selesai
           FROM booking b
          WHERE b.pengguna_id = ?'
    );
    $stmt->execute([$penggunaId]);
    $row = $stmt->fetch() ?: [];

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM ulasan WHERE pengguna_id = ?');
    $stmt->execute([$penggunaId]);

    return [
        'total'      => (int) ($row['total'] ?? 0),
        'akan_datang' => (int) ($row['akan_datang'] ?? 0),
        'selesai'    => (int) ($row['selesai'] ?? 0),
        'ulasan'     => (int) $stmt->fetchColumn(),
    ];
}

/**
 * Hubungkan pesanan lama (belum bertuan) ke akun ini.
 *
 * Syarat: kode booking benar DAN email pemesan sama dengan email akun.
 * Kode booking saja tidak cukup, email saja juga tidak — keduanya harus cocok.
 *
 * @return array{ok:bool,pesan:string}
 */
function pengguna_tautkan_pesanan(PDO $pdo, int $penggunaId, string $email, string $kode): array
{
    $kode = strtoupper(trim($kode));

    if ($kode === '') {
        return ['ok' => false, 'pesan' => 'Masukkan kode booking dulu.'];
    }

    $stmt = $pdo->prepare(
        'SELECT id, pengguna_id FROM booking
          WHERE kode_booking = ? AND LOWER(email_pemesan) = LOWER(?) LIMIT 1'
    );
    $stmt->execute([$kode, $email]);
    $baris = $stmt->fetch();

    if ($baris === false) {
        return ['ok' => false, 'pesan' => 'Kode booking tidak cocok dengan email akun ini.'];
    }

    if ((int) ($baris['pengguna_id'] ?? 0) === $penggunaId) {
        return ['ok' => true, 'pesan' => 'Pesanan itu memang sudah ada di akunmu.'];
    }

    if ((int) ($baris['pengguna_id'] ?? 0) > 0) {
        return ['ok' => false, 'pesan' => 'Pesanan ini sudah terhubung ke akun lain.'];
    }

    $upd = $pdo->prepare('UPDATE booking SET pengguna_id = ? WHERE id = ? AND pengguna_id IS NULL');
    $upd->execute([$penggunaId, (int) $baris['id']]);

    return $upd->rowCount() > 0
        ? ['ok' => true, 'pesan' => 'Pesanan berhasil ditambahkan ke akunmu.']
        : ['ok' => false, 'pesan' => 'Pesanan gagal ditautkan. Coba lagi.'];
}
