# Temuan — admin-laporan

Periode + ringkasan + tabel rekap + ekspor CSV. Struktur jelas.
Masalah: 4 pelanggaran kontras (2.66 dan 4.26), 11 nilai spacing off-scale (paling banyak di aplikasi), meluber 60px di 390.

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 256 | 0 | 0 | 8 | 4 | 11 / 10 |
| 768x1024 | 427 | 0 | 0 | 8 | 4 | 11 / 10 |
| 390x844 | 838 | 60 | 1 | 8 | 4 | 10 / 10 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **4 pelanggaran nyata** di 1440px.

## Severity
- P1: bilah admin meluber 60px di 390px (L6) — tombol Keluar terpotong.
- P1: teks aksen/foto di bawah 4.5:1 (A1).
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
