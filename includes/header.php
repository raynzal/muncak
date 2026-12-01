<?php
/**
 * MUNCAK — Header halaman publik.
 *
 * Variabel opsional sebelum include:
 *   $page_title  : judul tab browser
 *   $page_desc   : meta description
 *   $body_class  : kelas tambahan untuk <body>
 */

require_once __DIR__ . '/functions.php';

session_boot();

$page_title = $page_title ?? APP_NAME;
$page_desc  = $page_desc ?? APP_TAGLINE;
$layout     = $layout ?? 'public';                 // 'public' | 'admin'
$body_class = $body_class ?? ($layout === 'admin' ? 'admin-area' : '');

// Pratinjau tautan (Open Graph). Halaman boleh mengisi $og_gambar sendiri.
$og_gambar  = $og_gambar ?? null;
$og_gambar  = is_string($og_gambar) && $og_gambar !== '' ? base_url($og_gambar) : base_url('assets/img/hero-gunung.jpg');
$alamatKini  = str_replace('\\', '/', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$alamatPenuh = base_url_penuh($alamatKini);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> &middot; <?= e(APP_NAME) ?></title>
    <meta name="description" content="<?= e($page_desc) ?>">

    <?php if ($layout === 'public'): ?>
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="<?= e(APP_NAME) ?>">
        <meta property="og:title" content="<?= e($page_title) ?> &middot; <?= e(APP_NAME) ?>">
        <meta property="og:description" content="<?= e($page_desc) ?>">
        <meta property="og:url" content="<?= e($alamatPenuh) ?>">
        <meta property="og:image" content="<?= e($og_gambar) ?>">
        <meta name="twitter:card" content="summary_large_image">
        <link rel="canonical" href="<?= e($alamatPenuh) ?>">
    <?php else: ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <?php if ($layout === 'public'): ?>
        <link rel="stylesheet" href="<?= e(base_url('assets/vendor/aos/aos.css')) ?>">
        <link rel="icon" type="image/png" href="<?= e(base_url('assets/icons/favicon.png')) ?>">
        <link rel="apple-touch-icon" href="<?= e(base_url('assets/icons/favicon-180.png')) ?>">
        <noscript><style>[data-aos]{opacity:1!important;transform:none!important}</style></noscript>
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(base_url('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/vendor/remixicon/remixicon.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= (int) (@filemtime(APP_ROOT . '/assets/css/style.css') ?: 1) ?>">
</head>
<body class="<?= e($body_class) ?>">
<?php require __DIR__ . '/navbar.php'; ?>

<main id="konten">
<?php
$flash = flash();
if ($flash !== null):
    $tipe = in_array($flash['tipe'], ['sukses', 'danger', 'warning', 'info'], true)
        ? $flash['tipe']
        : 'info';
    ?>
    <div class="container mt-3">
        <div class="alert alert-<?= e($tipe) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['pesan']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
<?php endif; ?>
