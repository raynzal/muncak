<?php
/**
 * MUNCAK — Logout admin.
 * Wajib POST + CSRF agar tidak bisa dipicu lewat tautan/gambar dari situs lain.
 */

require_once __DIR__ . '/../includes/functions.php';

session_boot();

if (!is_post()) {
    redirect('admin/dashboard.php');
}

csrf_require();

// Kosongkan data admin di session, lalu rotasi ID session.
unset(
    $_SESSION['admin_id'],
    $_SESSION['admin_username'],
    $_SESSION['admin_nama'],
    $_SESSION['admin_role'],
    $_SESSION['redirect_admin']
);

session_secure_rotate();

flash('info', 'Kamu sudah keluar dari area admin.');
redirect('admin/login.php');
