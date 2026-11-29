# C1 · A Minimal — bungkus dan kecilkan

## Perubahan
`.admin-bar .navbar .container` diberi `flex-wrap: wrap; row-gap: .35rem`, blok
aksi (`.admin-bar .d-flex.align-items-center`) diberi `flex-wrap: wrap`.
Di bawah 576px label teks tombol ("Dashboard", "Kelola…", "Lihat situs") disembunyikan,
hanya ikon + `aria-label` tersisa, dan "Keluar" menjadi ikon.

## Sebelum → sesudah
```
SEBELUM (390px)                          SESUDAH
[◭ MUNCAK Admin]  [▤ Dashboard][⇄][Keluar]   [◭ MUNCAK Admin]
                     ↑ 60px terpotong        [▤][⇄][⎋]      (baris 2, ikon 44px)
```

## Komponen & berkas
`.admin-bar` (includes/navbar.php), `assets/css/style.css` (media query baru).
Token tidak berubah.

## Usaha & risiko
±30 menit. Risiko: ikon tanpa teks membingungkan bila `aria-label` lupa — sudah ada
di beberapa tombol, perlu dilengkapi. Effort 4/5.
