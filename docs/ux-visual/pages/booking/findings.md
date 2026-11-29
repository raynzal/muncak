# Temuan — booking

Form pemesan + blok peserta berulang, ringkasan di samping. Ringkasan biaya/kuota jelas.
Masalah: 1 tombol utama (Kirim pemesanan) kontras 2.66; tautan "detail" 40x20px; di 390 halaman 1863px — masih wajar untuk form panjang, tapi tombol kirim berada jauh di bawah tanpa ringkasan melekat.

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 479 | 0 | 1 | 9 | 1 | 7 / 6 |
| 768x1024 | 1080 | 0 | 1 | 9 | 1 | 7 / 6 |
| 390x844 | 1863 | 0 | 1 | 9 | 1 | 6 / 6 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **1 pelanggaran nyata** di 1440px.

## Severity
- P1: teks aksen/foto di bawah 4.5:1 (A1).
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
