# C3: target sentuh di bawah 44px

## Problem
Navigasi footer 60×21 / 57×21 / 35×21 px, tautan `.link-aksen` 122×17–22 px, penanda
peta 11×11 px, tautan "detail" 40×20 px. Semua jauh di bawah 44×44 px pada perangkat
sentuh (I4), dan ini berulang di semua halaman (48 kemunculan nav footer per halaman).

## Options considered
| Option | Idea | Weighted score (U / V / E) |
|---|---|---|
| A Minimal | padding sampai 44px | 52 / 44 / 55 |
| B Restructure | tautan aksi jadi tombol blok di ponsel | 54 / 52 / 44 |
| C Convention | perluas area sentuh dengan `::before` (tanpa ubah tata letak) | 57 / 55 / 54 |

## Decision
**C** untuk tautan teks (footer, `.link-aksen`, tautan tabel), dengan graft dari A untuk
peta: baris daftar penanda diberi `min-height: 44px` nyata dan penanda SVG diperbesar
pada layar sempit, karena `::before` tidak memperluas area ketuk elemen SVG secara andal.

## Why this is the best
- Against A: A menambah tinggi halaman di mana-mana (footer +27px, setiap tautan +22px)
  tanpa manfaat visual.
- Against B: B mengubah hierarki (tautan menjadi tombol penuh) dan menambah tinggi kartu
  jalur secara mencolok; itu keputusan desain terpisah, bukan perbaikan aksesibilitas.
- Norms: I4 (Fitts), A2 (nama aksesibel tak berubah), D1 (kepadatan tetap).

## Implementation plan
1. `assets/css/style.css`: blok `@media (pointer: coarse)` berisi aturan `::before`
   untuk `.footer-nav a`, `.link-aksen`, `.table-admin a`, `.admin-user`.
2. `assets/css/style.css`: `.peta-pin` dapat area ketuk 44px lewat `::before` pada
   `pointer: coarse`, dan `.table-admin td .peta-pin-nomor` minimum 44px baris.
3. Tidak ada perubahan markup.

## Test plan
- Ukur `getBoundingClientRect()` dari pseudo-element tidak mungkin; ukur **area ketuk
  efektif** dengan `elementFromPoint` pada 4 titik di tepi (atas/bawah/kiri/kanan)
  berjarak 20px dari pusat tautan — harus mengembalikan elemen yang sama atau anaknya.
- Daftar penanda peta: tinggi baris ≥ 44px pada 390px (terukur).
- `overflow-x` tetap 0 setelah perubahan.
