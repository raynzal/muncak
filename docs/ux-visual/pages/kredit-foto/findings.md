# Temuan — kredit-foto

Daftar 15 kredit foto dengan tautan berkas. Jujur dan lengkap.
Masalah: tautan "Halaman berkas" 17px tinggi (13 target kecil), kontras 4.32 (sedikit di bawah 4.5 untuk teks normal).

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 956 | 0 | 0 | 13 | 6 | 4 / 8 |
| 768x1024 | 843 | 0 | 0 | 13 | 6 | 3 / 7 |
| 390x844 | 2328 | 0 | 0 | 13 | 6 | 2 / 7 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **6 pelanggaran nyata** di 1440px.

## Severity
- P1: teks aksen/foto di bawah 4.5:1 (A1).
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
