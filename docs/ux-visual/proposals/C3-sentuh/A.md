# C3 · A Minimal — padding pada tautan navigasi & tautan aksi

## Perubahan
Tautan di footer diberi `display:inline-flex; align-items:center; min-height:44px;
padding:.4rem .25rem` pada `@media (max-width:820px)`; `.link-aksen` diberi
`min-height:44px; padding-block:.6rem`. Daftar penanda peta: tinggi baris ≥ 44px.

## Sebelum → sesudah
```
tautan footer  60×21  →  60×44
link-aksen    122×17  →  122×44 (kolom bertambah tinggi ±27px)
```

## Komponen & berkas
`assets/css/style.css` (`.footer-nav a`, `.link-aksen`, `.table-admin td a`).

## Usaha & risiko
±25 menit, risiko rendah. Menambah tinggi halaman (footer +27px, daftar jalur
bertambah saat banyak tautan). Effort 5/5.
