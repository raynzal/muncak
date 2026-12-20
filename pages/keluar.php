<?php
/**
 * MUNCAK — Keluar dari akun pendaki.
 *
 * Hanya menerima POST + token CSRF agar tidak bisa dipicu lewat tautan/gambar
 * di halaman lain (logout-CSRF).
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

if (!is_post() || !csrf_verify()) {
    redirect('pages/akun.php');
}

pengguna_keluar();
flash('info', 'Kamu sudah keluar dari akun.');

redirect('index.php');
