# Temuan — admin-jalur

Tabel 69 jalur + form. Data padat dan konsisten dengan admin lain.
Masalah: 4235–6805px scroll, 61–71 aksi di luar viewport (tabel tanpa paginasi/aksi baris ringkas), meluber 60px di 390.

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 4235 | 0 | 61 | 8 | 3 | 8 / 9 |
| 768x1024 | 4906 | 0 | 69 | 8 | 3 | 8 / 9 |
| 390x844 | 6805 | 60 | 71 | 8 | 3 | 7 / 9 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **3 pelanggaran nyata** di 1440px.

## Severity
- P1: bilah admin meluber 60px di 390px (L6) — tombol Keluar terpotong.
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
