# C2: teks aksen dan teks di atas foto di bawah 4,5:1

## Problem
Satu token oranye `#e8862e` dipakai untuk tiga peran berbeda: latar tombol (teks putih
2,66:1), warna tautan di atas kertas (1,81:1), dan label kecil di bar gelap (2,66:1).
Teks putih di foto hero detail tidak punya scrim (1,1:1). Terukur: 13 pelanggaran di
`detail`, 1 di `beranda`, 2 di `cek-kuota`, 3–4 di halaman admin.

## Options considered
| Option | Idea | Weighted score (U / V / E) |
|---|---|---|
| A Minimal | gelapkan token yang ada (#8a4a10, #a9570f) | 55 / 50 / 52 |
| B Restructure | badge keluar dari foto, pita scrim di hero | 40 / 38 / 34 |
| C Convention | token aksen semantik: accent, accent-strong, accent-fill, accent-on-dark, scrim | 58 / 55 / 50 |

## Decision
**C** dengan nilai konkret dari A dan satu elemen dari B: scrim hero dibuat nyata
(`--on-photo-scrim` 42%→72%→92%) alih-alih hanya memindahkan badge.

Nilai terverifikasi (rumus WCAG yang sama dengan audit):
```
--accent            #e8862e  dekorasi saja
--accent-strong     #8a4a10  teks di atas pasir        6,22:1
--accent-fill       #a9570f  latar tombol, teks putih  5,18:1
--accent-on-dark    #f5a75b  teks di atas hutan        8,81:1
--on-photo-scrim    72% hutan di titik tergelap        8,17:1
```

## Why this is the best
- Against A: sama-sama lolos, tetapi A menyisakan satu token dengan dua peran sehingga
  kesalahan yang sama bisa terulang saat menambah komponen baru.
- Against B: B menyentuh komposisi kartu yang sudah disetujui pemilik dan tetap tidak
  memperbaiki tombol/tautan; ia gagal kriteria 1 tanpa menambah scrim terpisah.
- Norms: A1 (kontras), H4 (warna dengan maksud), H5 (konsistensi), H2 (bobot sesuai peran).

## Implementation plan
1. `assets/css/style.css :root`: tambah 4 token aksen + scrim; dokumentasikan di
   `docs/ux-visual/inventory.md`.
2. Ganti pemakaian: `.btn-muncak` → `--accent-fill`; `.link-aksen` → `--accent-strong`;
   `.admin-tag` → `--accent-on-dark` dengan latar `rgba(245,167,91,.14)`;
   `.detail-hero` → lapisan `--on-photo-scrim`; `.chip.is-active` tetap (sudah 12:1).
3. Hapus `style="color:#b4661d"` inline di `pages/detail-gunung.php`.

## Test plan
- `kontras2.js` (komposit + alpha) harus melaporkan 0 untuk setiap halaman.
- Ukur ulang rasio token dengan fungsi WCAG; simpan angkanya di verification.
- Screenshot detail & beranda: teks hero tetap terbaca, foto tidak hilang.
