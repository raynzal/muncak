# C1 · B Restructure — dua baris, aksi dikelompokkan

## Perubahan
Bilah admin dibagi menjadi dua baris tetap: baris 1 identitas (MUNCAK + tag Admin),
baris 2 aksi. Di <768px aksi "Dashboard/Kelola" masuk satu dropdown "Menu" (pakai
dropdown Bootstrap yang sudah ada), dan "Lihat situs" + "Keluar" tetap terlihat di
kanan sebagai dua tombol ikon 44px. Di ≥768px kembali satu baris seperti sekarang.

## Sebelum → sesudah
```
SEBELUM (>768)  [◭ MUNCAK Admin] [▤ Dashboard][Kelola ▾][Lihat situs][Keluar]
SESUDAH (<768)  [◭ MUNCAK Admin]
                [Menu ▾]                      [◉ Lihat situs][⎋ Keluar]
```

## Komponen & berkas
`includes/navbar.php` (header admin), `assets/css/style.css` (`.admin-bar__rows`).
Memanfaatkan dropdown Bootstrap yang sudah dipakai di halaman ini.

## Usaha & risiko
±1 jam. Risiko sedang: markup navbar admin disentuh, harus diuji di 9 halaman admin.
Effort 3/5.
