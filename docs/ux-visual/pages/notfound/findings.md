# Temuan — notfound

Halaman 404 dengan empat jalan keluar. Jelas dan ringkas, 0–49px scroll.
Masalah: kontras tombol "Beranda" 2.66; tidak ada pencarian, padahal alamat salah ketik sering terjadi.

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 0 | 0 | 0 | 8 | 1 | 5 / 6 |
| 768x1024 | 0 | 0 | 0 | 8 | 1 | 5 / 6 |
| 390x844 | 49 | 0 | 0 | 8 | 1 | 4 / 6 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **1 pelanggaran nyata** di 1440px.

## Severity
- P1: teks aksen/foto di bawah 4.5:1 (A1).
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
