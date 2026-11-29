# Temuan — admin-dashboard

Ringkasan angka + aksi cepat. Rapi di desktop.
Masalah: di 390px bilah admin meluber 60px (tombol Keluar terpotong, kanan=450 pada viewport 390); label .admin-tag 9.92px kontras 2.66.

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 0 | 0 | 0 | 8 | 1 | 7 / 8 |
| 768x1024 | 121 | 0 | 0 | 8 | 1 | 7 / 8 |
| 390x844 | 476 | 60 | 1 | 8 | 1 | 6 / 8 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **1 pelanggaran nyata** di 1440px.

## Severity
- P1: bilah admin meluber 60px di 390px (L6) — tombol Keluar terpotong.
- P1: teks aksen/foto di bawah 4.5:1 (A1).
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
