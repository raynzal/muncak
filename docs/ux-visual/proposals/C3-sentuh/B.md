# C3 · B Restructure — tautan aksi menjadi tombol penuh di ponsel

## Perubahan
Di ≤576px, tautan "Pesan lewat jalur ini" dan "Daftar gunung" berubah menjadi
tombol blok (`btn btn-muncak w-100`, 44px). Navigasi footer berubah menjadi dua
kolom kartu target. Penanda peta pada 390px memakai ukuran 44px termasuk angka.

## Sebelum → sesudah
```
SEBELUM  › Pesan lewat jalur ini      (teks 22px)
SESUDAH  ┌───────────────────────────┐
         │  Pesan lewat jalur ini →  │  44px, penuh lebar
         └───────────────────────────┘
```

## Komponen & berkas
`pages/detail-gunung.php`, `pages/404.php`, `pages/peta.php`, `assets/css/style.css`.

## Usaha & risiko
±1 jam. Menambah tinggi kartu jalur; mengubah komposisi yang sudah ada. Effort 3/5.
