<?php
/**
 * MUNCAK — Mitra sewa perlengkapan pendakian (promo, tautan keluar).
 *
 * Satu-satunya tempat mengubah data promo. Tautan hanya berupa <a> biasa:
 * tidak ada API, tidak ada request dari server, tidak ada aset dari domain
 * mitra yang dimuat — jadi situs tetap jalan walau situs mitra sedang mati
 * atau diblokir hosting.
 *
 * Set 'aktif' => false untuk mematikan seluruh promo di semua halaman.
 */

return [
    'aktif'   => true,
    'nama'    => 'Camping Adventure',
    'url'     => 'https://latifah-camping2.infinityfree.me/?i=1',
    'wa'      => 'https://wa.me/6285702851099?text=Halo%20Camping%20Adventure%2C%20saya%20mau%20tanya%20soal%20sewa%20alat%20camping.',
    'tagline' => 'Sewa alat camping, tinggal pilih dan berangkat.',
    'deskripsi' => 'Tidak perlu beli dulu untuk sekali naik. Tenda, carrier, sleeping bag, '
        . 'kompor, sampai sepatu hiking disewa harian — semua alat dicuci dan dicek '
        . 'sebelum diserahkan, bayarnya di tempat saat ambil di posko.',
    'label'   => 'Mitra perlengkapan pendaki',

    // Harga per hari (sudah termasuk pembersihan) — perbarui bila berubah di situs mitra.
    'item' => [
        ['nama' => 'Tenda Dome',    'detail' => '4 orang, double layer, anti hujan & angin', 'harga' => 50000],
        ['nama' => 'Tas Carrier',   'detail' => '60 liter, rangka punggung empuk',           'harga' => 25000],
        ['nama' => 'Sleeping Bag',  'detail' => 'Lapisan polar untuk suhu dingin',            'harga' => 15000],
        ['nama' => 'Kompor Portable','detail' => 'Ringkas, pengapian piezo',                  'harga' => 20000],
        ['nama' => 'Lampu Tenda',   'detail' => 'LED tiga mode cahaya',                       'harga' => 10000],
        ['nama' => 'Sepatu Hiking', 'detail' => 'Sol bergerigi anti slip',                    'harga' => 30000],
    ],

    'langkah' => [
        'Pilih alat di situs mitra, cek tanggal & total biayanya',
        'Isi formulir singkat: tanggal sewa, nama, nomor WhatsApp',
        'Ambil di posko, tunjukkan kode booking, bayar di tempat',
    ],

    'catatan' => 'Harga mulai Rp10.000/hari, sudah termasuk pembersihan alat. '
        . 'Bawa identitas saat pengambilan di posko. Harga dan ketersediaan '
        . 'mengikuti situs Camping Adventure.',
];
