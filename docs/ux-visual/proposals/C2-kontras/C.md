# C2 · C Convention — token aksen semantik (dua peran)

## Perubahan
Memisahkan peran warna seperti sistem desain matang:
```
--accent          #e8862e   dekorasi, ikon besar, garis
--accent-strong   #8a4a10   teks/tautan di atas terang
--accent-fill     #a9570f   latar tombol (teks putih)
--accent-on-dark  #f5a75b   teks di atas hutan
--on-photo-scrim  linear-gradient(180deg, rgba(11,29,18,.35), rgba(11,29,18,.82))
```
Semua komponen memakai token peran, bukan warna mentah. Badge dan judul di atas foto
memakai `--on-photo-scrim` yang dijamin minimal 4,5:1 terhadap teks putih.

## Sebelum → sesudah
Satu token oranye untuk semua peran → empat token dengan peran jelas; audit kontras
bisa diulang per peran tanpa menebak.

## Komponen & berkas
`:root` + seluruh komponen aksen di `assets/css/style.css`; dokumentasi token di
`inventory.md`.

## Usaha & risiko
±1 jam menyentuh banyak selector, risiko regresi visual sedang, tetapi hasilnya
membuat seluruh aplikasi konsisten dan bisa diuji ulang otomatis. Effort 3/5.
