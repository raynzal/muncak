<?php
/**
 * MUNCAK — Pintu masuk folder admin.
 * Semua akses admin diarahkan ke dashboard; gerbang login ada di dashboard.
 */

require_once __DIR__ . '/../includes/functions.php';

redirect('admin/dashboard.php');
