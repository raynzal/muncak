<?php
/**
 * MUNCAK — Contoh konfigurasi database.
 *
 * CARA PAKAI:
 *   1. Salin file ini menjadi: config/database.local.php
 *   2. Isi sesuai server database-mu.
 *   3. Jangan commit database.local.php (sudah ada di .gitignore).
 *
 * ---------------------------------------------------------------------------
 * LOKAL (XAMPP / MariaDB di laptop)
 * ---------------------------------------------------------------------------
 * return [
 *     'host' => 'localhost',
 *     'name' => 'db_muncak',
 *     'user' => 'root',
 *     'pass' => '',
 * ];
 *
 * ---------------------------------------------------------------------------
 * INFINITYFREE (hosting gratis, target deploy)
 * ---------------------------------------------------------------------------
 * Data diambil dari: Control Panel → MySQL Databases.
 *
 * PENTING: host BUKAN "localhost". Pakai host khusus milik akunmu, contoh
 * "sql104.infinityfree.com". Nama database dan user berawalan "if0_xxxxxxx".
 *
 * return [
 *     'host' => 'sql104.infinityfree.com',      // sesuai panel, jangan ditebak
 *     'name' => 'if0_40123456_muncak',
 *     'user' => 'if0_40123456',
 *     'pass' => 'password-dari-panel',
 * ];
 * ---------------------------------------------------------------------------
 */

return [
    'host'    => 'localhost',
    'port'    => 3306,
    'name'    => 'db_muncak',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
];
