# Temuan — cek-kuota

Form pilih jalur/tanggal + kartu sisa kuota besar (angka 578), tombol Segarkan, tabel ketersediaan mendatang.
Kekuatan: angka sisa adalah fokus tunggal dan jelas. Masalah: tombol .btn-muncak 2.66 kontras; label "Terdaftar" dan "Sisa" 12px abu di bawah angka besar.

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 527 | 0 | 0 | 8 | 2 | 9 / 9 |
| 768x1024 | 909 | 0 | 0 | 8 | 2 | 9 / 9 |
| 390x844 | 1330 | 0 | 0 | 8 | 2 | 8 / 9 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **2 pelanggaran nyata** di 1440px.

## Severity
- P1: teks aksen/foto di bawah 4.5:1 (A1).
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
