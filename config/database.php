<?php
/**
 * MUNCAK — Koneksi database (PDO).
 *
 * Kredensial TIDAK ditulis di sini. Sumber kredensial:
 *   1. config/database.local.php   (development lokal / di-upload ke hosting,
 *                                   file ini tidak di-commit)
 *   2. Variabel lingkungan DB_*    (untuk hosting yang menyediakannya)
 *
 * Semua akses database WAJIB lewat db() dan prepared statement.
 */

require_once __DIR__ . '/app.php';

/**
 * Koneksi PDO tunggal untuk satu request (singleton).
 *
 * @throws RuntimeException|PDOException bila koneksi gagal.
 */
function muncak_db_connect(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = muncak_db_config();

    $host    = (string) ($config['host'] ?? 'localhost');
    $port    = (int) ($config['port'] ?? 3306);
    $name    = (string) ($config['name'] ?? '');
    $user    = (string) ($config['user'] ?? '');
    $pass    = (string) ($config['pass'] ?? '');
    $charset = (string) ($config['charset'] ?? 'utf8mb4');

    if ($name === '') {
        throw new RuntimeException('Konfigurasi database belum lengkap (name kosong).');
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

    return $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ]);
}

/**
 * Koneksi wajib: bila gagal, request dihentikan dengan pesan ramah.
 */
function db(): PDO
{
    try {
        return muncak_db_connect();
    } catch (Throwable $e) {
        error_log('[MUNCAK][DB] ' . $e->getMessage());
        muncak_db_fail('Koneksi database gagal.');
    }
}

/**
 * Koneksi opsional: bila gagal, kembalikan null agar halaman tetap tampil
 * (dipakai halaman publik yang harus tetap terbuka walau database bermasalah).
 */
function db_soft(): ?PDO
{
    try {
        return muncak_db_connect();
    } catch (Throwable $e) {
        error_log('[MUNCAK][DB][soft] ' . $e->getMessage());
        return null;
    }
}

/**
 * Membaca konfigurasi kredensial dari file lokal atau variabel lingkungan.
 *
 * @return array{host:string,port:int,name:string,user:string,pass:string,charset:string}
 */
function muncak_db_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $localFile = __DIR__ . '/database.local.php';

    if (is_file($localFile)) {
        $loaded = require $localFile;
        if (is_array($loaded)) {
            return $config = $loaded + ['port' => 3306, 'charset' => 'utf8mb4'];
        }
    }

    // Fallback: variabel lingkungan (beberapa shared hosting menyediakannya).
    return $config = [
        'host'    => getenv('DB_HOST') ?: 'localhost',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: '',
        'user'    => getenv('DB_USER') ?: '',
        'pass'    => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ];
}

/**
 * Menangani kegagalan koneksi tanpa membocorkan detail ke pengunjung.
 * Tidak pernah mengembalikan (selalu exit).
 */
function muncak_db_fail(string $message): void
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    if (APP_DEBUG) {
        echo '<pre style="padding:1rem;background:#111;color:#f66">[DEBUG] ' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</pre>';
        exit;
    }

    echo '<!doctype html><html lang="id"><meta charset="utf-8">'
       . '<title>Layanan Tidak Tersedia</title>'
       . '<div style="font-family:system-ui;max-width:520px;margin:15vh auto;text-align:center;padding:0 1rem">'
       . '<h1 style="font-size:1.4rem">Layanan sedang tidak tersedia</h1>'
       . '<p style="color:#555">Silakan coba beberapa saat lagi.</p></div>';
    exit;
}
