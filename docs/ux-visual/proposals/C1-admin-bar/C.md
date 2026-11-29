# C1 · C Convention — bilah tipis + menu tunggal

## Perubahan
Mengikuti pola konsol admin: satu bilah tinggi 56px berisi brand, satu tombol
hamburger (aria-expanded), dan satu menu akun. Semua navigasi (Dashboard, Gunung,
Jalur, Kuota, Booking, Dokumen, Laporan, Akun, Lihat situs, Keluar) pindah ke panel
menu yang sama — di desktop panel itu menjadi dropdown, di ponsel menjadi offcanvas.

## Sebelum → sesudah
```
SEBELUM  [◭ MUNCAK Admin][▤ Dashboard][Kelola ▾][Lihat situs][Keluar]
SESUDAH  [◭ MUNCAK Admin]                                    [☰]
           └─ panel: Dashboard · Gunung · Jalur · Kuota · Booking
                      Dokumen · Laporan · Akun saya · Lihat situs · Keluar
```

## Komponen & berkas
`includes/navbar.php`, `assets/css/style.css`, komponen Bootstrap offcanvas/dropdown.
Satu pola untuk semua halaman admin.

## Usaha & risiko
±2 jam, sentuhan terbesar pada navigasi (semua admin pergi lewat satu menu).
Mengurangi jumlah target di layar (I5) tetapi menambah satu klik untuk berpindah
halaman di desktop. Effort 2/5.
