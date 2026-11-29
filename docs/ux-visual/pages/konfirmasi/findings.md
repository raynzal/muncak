# Temuan — konfirmasi

Halaman cek status: satu form (kode + email) dan keadaan kosong yang jelas. Tidak ada scroll sama sekali (0px) di ketiga viewport.
Masalah: hanya kontras tombol utama 2.66 dan tinggi 19px untuk tautan "Ajukan pemesanan".

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 0 | 0 | 0 | 9 | 1 | 6 / 7 |
| 768x1024 | 0 | 0 | 0 | 9 | 1 | 5 / 7 |
| 390x844 | 0 | 0 | 0 | 9 | 1 | 4 / 7 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **1 pelanggaran nyata** di 1440px.

## Severity
- P1: teks aksen/foto di bawah 4.5:1 (A1).
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
