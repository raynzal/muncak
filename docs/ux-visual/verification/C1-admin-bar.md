# Verifikasi C1 — bilah admin

## Kriteria
| # | Kriteria | Hasil | Bukti |
|---|---|---|---|
| 1 | `scrollWidth == clientWidth` di 8 halaman admin @390 & @768 | **LULUS** | pengukuran: kedelapan halaman melaporkan `scrollX 0` (sebelumnya 60) |
| 2 | Tombol "Keluar" penuh di dalam viewport @390 | **LULUS** | `right 378 ≤ 390`, tinggi 44px (sebelumnya `right 450`) |
| 3 | Navigasi admin terjangkau tanpa scroll horizontal @390 | **LULUS** | dua baris: brand, lalu Menu + Keluar; screenshot `verification/after-admin-390.png` |

Pengukuran per halaman (setelah):
```
dashboard 390: scrollW 390 innerW 390 scrollX 0 keluarKanan 378 tinggi 44
gunung    390: 0 / 378 / 44      jalur 390: 0 / 378 / 44
kuota     390: 0 / 378 / 44      booking 390: 0 / 378 / 44
dokumen   390: 0 / 378 / 44      laporan 390: 0 / 378 / 44
akun      390: 0 / 378 / 44
```

Pemeriksaan visual (look_at_image pada `after-admin-390.png`): bilah tampil dua baris,
brand + badge ADMIN utuh, tombol Menu dan Keluar utuh dengan jarak aman dari tepi.
