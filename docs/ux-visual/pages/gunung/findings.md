# Temuan — gunung

Daftar 15 kartu dengan foto, badge kategori, dan footer mdpl/jalur. Saringan kategori + pencarian jelas dan berada di atas.
Masalah: pengukuran komposit menunjukkan badge kategori justru **lolos** (13:1 di atas scrim 82%) — angka “15 pelanggaran” pada audit pertama adalah positif palsu karena latar transparan. Yang nyata: halaman memanjang 5681px di 390px untuk 15 kartu tanpa saringan yang menempel.

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 1747 | 0 | 0 | 8 | 15 | 10 / 8 |
| 768x1024 | 2538 | 0 | 0 | 8 | 15 | 9 / 7 |
| 390x844 | 5681 | 0 | 0 | 8 | 15 | 8 / 7 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **0 pelanggaran nyata** di 1440px.

## Severity
- P1: teks aksen/foto di bawah 4.5:1 (A1).
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
