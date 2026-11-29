# Temuan — jalur

Tabel 69 jalur dengan saringan gunung/status dan pencarian. Informasi lengkap dan bisa dipindai.
Masalah: 4275px scroll di 1440 dan 6058px di 390 untuk satu tabel tanpa paginasi; tombol "Cek kuota" 2.66 kontras. Di 390 tabel bergulir horizontal di dalam .table-responsive (dokumen tetap 390) — tidak rusak, tapi 8 kolom tidak terbaca tanpa geser.

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 4275 | 0 | 0 | 30 | 3 | 8 / 8 |
| 768x1024 | 5772 | 0 | 0 | 8 | 3 | 8 / 8 |
| 390x844 | 6058 | 0 | 0 | 8 | 3 | 7 / 8 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **3 pelanggaran nyata** di 1440px.

## Severity
- P1: teks aksen/foto di bawah 4.5:1 (A1).
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
