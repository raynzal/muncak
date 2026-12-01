<?php
/**
 * MUNCAK — Konfigurasi dan koneksi database (PDO).
 *
 * Satu-satunya file yang perlu diedit untuk database. Di hosting, ubah nilai
 * MUNCAK_DB_CONFIG lewat File Manager. Jangan commit file ini setelah memasukkan
 * password hosting.
 */

require_once __DIR__ . '/app.php';

const MUNCAK_DB_CONFIG = [
    'host'    => 'localhost',
    'port'    => 3306,
    'name'    => 'db_muncak',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
];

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
 * Konfigurasi kredensial dari satu file ini.
 *
 * @return array{host:string,port:int,name:string,user:string,pass:string,charset:string}
 */
function muncak_db_config(): array
{
    return MUNCAK_DB_CONFIG;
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
