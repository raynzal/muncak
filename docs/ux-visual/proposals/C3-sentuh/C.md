# C3 · C Convention — perluas area sentuh tanpa mengubah tampilan

## Perubahan
Pola standar mobile a11y: pertahankan tinggi visual, perluas area sentuh dengan
`::before` transparan pada `@media (pointer: coarse)`:
```css
.footer-nav a, .link-aksen { position: relative; }
.footer-nav a::before, .link-aksen::before {
  content: ""; position: absolute; inset: -12px -8px; min-height: 44px;
}
```
Penanda peta: `<circle r="14">` tetap, tetapi `<a class="peta-pin">` mendapat
`::before` 44px, dan daftar penanda diberi `min-height:44px` per baris.

## Sebelum → sesudah
```
tinggi visual tautan 21px (tetap)
area sentuh           21px  →  45px (tanpa menggeser tata letak)
```

## Komponen & berkas
`assets/css/style.css` saja (satu blok media query + satu aturan untuk peta).

## Usaha & risiko
±30 menit, risiko sangat rendah (tidak mengubah tata letak). Perlu perhatian pada
tautan yang berdekatan agar area tidak bertumpuk (jarak antar tautan footer > 24px).
Effort 4/5.
