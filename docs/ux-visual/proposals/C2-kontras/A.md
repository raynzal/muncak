# C2 · A Minimal — gelapkan nilai token yang dipakai sebagai teks

## Perubahan
Tetap memakai token yang ada, tetapi menambahkan dua turunan yang aman:
- `--muncak-oranye-teks: #8a4a10` (rasio 5,1:1 di atas pasir) untuk `.link-aksen`.
- `.btn-muncak` latar `#a9570f` (putih 4,7:1) — tetap oranye, lebih dalam.
- `.admin-tag` memakai `--muncak-oranye-terang` (#f5a75b) di atas hutan (6,4:1).
- `.gunung-badge` latar `rgba(11,29,18,.88)` (bukan transparan) dan ukuran 11,5px.

## Sebelum → sesudah
```
.btn-muncak  #e8862e + putih  2,66  →  #a9570f + putih  4,71
.link-aksen  #e8862e di pasir 1,81  →  #8a4a10          5,12
.admin-tag   #e8862e 9,9px    2,66  →  #f5a75b 10,5px   6,42
.gunung-badge putih di foto   1,1   →  latar 88% hutan   > 7 (stabil)
```

## Komponen & berkas
`assets/css/style.css` (`:root`, `.btn-muncak`, `.link-aksen`, `.admin-tag`,
`.gunung-badge`). Tidak menyentuh markup.

## Usaha & risiko
±40 menit, risiko rendah. Nuansa oranye berubah jadi lebih gelap — perlu dicek
visual agar tidak terlihat "kotor" di latar gelap. Effort 4/5.
