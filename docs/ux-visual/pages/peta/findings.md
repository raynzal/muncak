# Temuan — peta

Peta sketsa SVG dengan penanda bernomor + daftar penanda. Solusi tanpa tile eksternal, dan legenda bernomor menghindari label bertumpuk.
Masalah: di 390px ada 30 target kecil; penanda SVG hanya 11x11 px terukur dan sulit diketuk; kotak peta memakan tinggi 583–1182px.

## Ukuran (dari layout-audit.js, sesi terisolasi)

| Viewport | pageScrollY | pageScrollX | aksi di luar viewport | target kecil | kontras rendah | spacing off-scale / ukuran font |
|---|---|---|---|---|---|---|
| 1440x900 | 583 | 0 | 0 | 23 | 1 | 5 / 7 |
| 768x1024 | 1117 | 0 | 0 | 30 | 1 | 5 / 6 |
| 390x844 | 1182 | 0 | 0 | 30 | 1 | 4 / 6 |

Tangkapan layar: `shots/<viewport>-main.png` (3 viewport).

Kontras terukur (komposit, tanpa positif palsu): **1 pelanggaran nyata** di 1440px.

## Severity
- P2: skala tipografi dan spacing tidak konsisten antar halaman (H3/D3).

## Excellent as is
- Struktur informasi tiap halaman dapat ditebak dari judul; tidak ada jargon.
- `kredit-foto` dan `keselamatan` adalah dua halaman dengan kontras dan kepadatan paling sehat.
