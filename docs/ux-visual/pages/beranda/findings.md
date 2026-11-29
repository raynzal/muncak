# Temuan — beranda

Beranda utuh: hero parallax, tiga kartu populer, tips bernomor. Nada visual konsisten dengan token hutan/pasir/oranye.
Masalah: 11 ukuran font berbeda dalam satu halaman (46/26/24/21/18/16/15/14/13/12/10 px), dua di antaranya 10px; kartu populer memakai 12px untuk semua teks sekunder sehingga hierarki populer/beranda lemah. Tautan "Lihat semua" 22px tinggi. Tombol .btn-pill dan .btn-muncak tidak memenuhi kontras (1.0 dan 2.66).

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 1519 | 0 | 0 | 9 | 2 | 10 / 11 |
| 768x1024 | 1847 | 0 | 0 | 9 | 2 | 13 / 11 |
| 390x844 | 2737 | 0 | 0 | 9 | 2 | 9 / 11 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **1 pelanggaran nyata** di 1440px.

## Severity
- P1: teks aksen/foto di bawah 4.5:1 (A1).
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
