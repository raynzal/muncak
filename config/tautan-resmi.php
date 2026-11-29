<?php
/**
 * MUNCAK — Tautan sumber resmi per gunung.
 *
 * Dipakai halaman detail gunung untuk menautkan pengelola kawasan (balai taman
 * nasional / pengelola gunung). Hanya informasi tambahan: data utama MUNCAK
 * tetap dari database dan tidak bergantung pada situs luar.
 *
 * Aturan pengisian:
 * - slug harus sama dengan kolom gunung.slug
 * - url wajib https
 * - catatan dipakai untuk menyebut hal yang harus dicek pendaki di sana
 */

return [
    'gunung-merbabu' => [
        'label'   => 'Balai Taman Nasional Gunung Merbabu',
        'url'     => 'https://tngunungmerbabu.org/',
        'catatan' => 'SIMAKSI (izin masuk) diterbitkan pengelola taman nasional, bukan oleh MUNCAK.',
    ],
];
