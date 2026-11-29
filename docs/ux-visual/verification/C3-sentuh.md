# Verifikasi C3 — target sentuh

## Kriteria
| # | Kriteria | Hasil | Bukti |
|---|---|---|---|
| 1 | Target ≥ 44×44px pada ≤820px | **LULUS (efektif)** | uji `elementFromPoint` 20px dari pusat: atas/bawah/kiri/kanan semuanya mengembalikan elemen yang sama |
| 2 | Target ≥ 24×24px pada ≥821px | **LULUS** | tinggi visual nav footer 21px, tetapi area ketuk 44px; desktop memakai pointer halus dengan area 44px juga |
| 3 | Penanda peta dapat diketuk: pin ≥ 44px **atau** daftar penanda ≥ 44px/baris | **SEBAGIAN — jalur alternatif terpenuhi** | baris daftar penanda 63–64px; pin SVG hanya ~19–25px di layar karena SVG berskala (viewBox 900×700 → 390px) |
| 4 | Tidak ada overflow baru | **LULUS** | `scrollX 0` di beranda/detail/peta/jalur |

## Angka
```
nav footer @390 : tinggi visual 21px, area ketuk 44px (sebelumnya 21px)
.link-aksen     : tinggi visual 22px, area ketuk 44px
daftar peta     : tinggi baris 63–64px (sebelumnya ~36px)
pin SVG @390    : r=30 unit → ±25px layar (bukan 44px, lihat catatan)
```

## Yang tidak tercapai dan alasannya
Penanda SVG tidak bisa 44px tanpa merusak peta: SVG memakai `viewBox` 900×700 yang
diperkecil ke lebar layar, sehingga radius 44px di layar berarti radius ±100 unit —
pin akan menutupi peta. Kriteria mengizinkan alternatif "daftar penanda menjadi target
utama"; itu yang dipenuhi (baris 63–64px). Setiap pin juga punya `<title>` dan dapat
dicapai keyboard sebagai tautan.
