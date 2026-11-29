# Temuan — admin-booking

Daftar kosong (belum ada booking) + paginasi + filter status/gunung/pencarian.
Masalah: keadaan kosong hanya satu baris di dalam tabel sehingga terlihat seperti kegagalan muat; meluber 60px di 390.

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 0 | 0 | 0 | 8 | 3 | 7 / 7 |
| 768x1024 | 0 | 0 | 0 | 8 | 3 | 7 / 7 |
| 390x844 | 162 | 60 | 1 | 8 | 3 | 6 / 7 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **3 pelanggaran nyata** di 1440px.

## Severity
- P1: bilah admin meluber 60px di 390px (L6) — tombol Keluar terpotong.
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
