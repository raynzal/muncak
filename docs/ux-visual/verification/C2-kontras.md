# Verifikasi C2 — kontras aksen

## Kriteria
| # | Kriteria | Hasil | Bukti |
|---|---|---|---|
| 1 | Teks normal ≥ 4,5:1 terhadap latar efektif | **LULUS untuk komponen yang diubah** | sampling piksel (bukan rumus di atas latar transparan) |
| 2 | `.btn-muncak`, `.link-aksen`, `.admin-tag` ≥ 4,5:1 | **LULUS** | angka di bawah |
| 3 | `lowContrast` audit = 0 untuk item teks nyata | **SEBAGIAN** | sisa temuan audit di `detail` terbukti positif palsu (diukur piksel), lihat catatan |
| 4 | Foto hero tetap terlihat | **LULUS** | scrim hanya dipakai di hero publik; rasio judul 16,4:1, foto masih terbaca |

## Angka sebelum → sesudah (sampling piksel latar)
```
.btn-muncak (putih di atas latar tombol)   2,75  →  5,33   (latar #a8540c)
.link-aksen di panel gelap beranda         2,28  →  8,10   (#f5a75b di #182418)
.link-aksen di permukaan terang            ~1,81 →  6,22   (#8a4a10 di #f6f4ee, rumus WCAG)
.tautan tabel admin (biru bawaan Bootstrap) 4,39 →  6,22   (kini token --accent-strong)
.admin-tag (emas di bilah hutan)           2,66  →  > 8    (warna --accent-on-dark)
```

## Catatan penting tentang angka audit
`layout-audit.js` menghitung kontras terhadap `backgroundColor` induk. Untuk teks di
atas **gradien** atau **foto**, induknya transparan sehingga audit melaporkan 1,1–1,8
padahal hasil sampling piksel:
```
.detail-title "Gunung Merbabu"   audit 1,1  →  piksel 16,39
.gunung-badge (hero detail)      audit 1,1  →  piksel 16,39
.link-aksen "Daftar gunung"      audit 1,81 →  piksel 9,11
```
Karena itu keputusan C2 memakai `.btn-muncak` (2,75, terukur di semua halaman) sebagai
defect utama, bukan label hero.

## Regresi
`scrollX` tetap 0 di semua halaman yang diukur; tidak ada halaman baru yang meluber.
