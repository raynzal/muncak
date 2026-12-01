# Report UX Visual — MUNCAK

Tanggal: 27 November 2026 · Alat: `agent-browser 0.45.0`, `layout-audit.js`,
`geometry-audit.js`, `look_at_image` (5 panggilan) · Viewport: 1440×900, 768×1024, 390×844.

## Cakupan
19 permukaan diaudit penuh (screenshot 3 viewport + dua audit + interaksi):
11 halaman publik (beranda, gunung, detail, jalur, peta, cek-kuota, booking, konfirmasi,
keselamatan, kredit-foto, 404) dan 8 halaman admin (dashboard, gunung, jalur, kuota,
booking, dokumen, laporan, akun). Autentikasi memakai akun uji `admin`.

**Celah cakupan:** keadaan booking terisi, dokumen terunggah, dan kuota penuh tidak
dibuat karena itu data operasional. Modal/hover/toast tidak ada di aplikasi ini.

## Temuan menurut tingkat
- **P1 (3):** bilah admin meluber di ponsel; kontras tombol/tautan aksen; target sentuh
  < 44px (nav footer, tautan aksi, penanda peta).
- **P2 (2):** tabel admin tanpa paginasi/aksi ringkas (61–71 tombol di luar viewport);
  skala tipografi & spacing tidak terpusat (7–11 ukuran font, 5–13 nilai off-scale per halaman).
- **P3 (1):** keadaan kosong tabel admin tampak seperti gagal muat.
- **Positif palsu yang saya buang:** audit awal melaporkan 15 pelanggaran kontras di
  halaman `gunung` dan 14 di `detail`; sampling piksel membuktikan badge dan judul hero
  justru 16,4:1 (audit salah menghitung latar transparan/gradien). Angka final memakai
  pengukuran piksel.

## Klaster yang diperbaiki
1. **C1 — bilah admin (P1).** Dua baris di <768px, label sekunder jadi ikon ber-`aria-label`.
   Hasil terukur: `pageScrollX` 60 → **0** di 8 halaman admin @390; tombol Keluar
   `right` 450 → **378** dan tinggi **44px**.
2. **C2 — kontras aksen (P1).** Token semantik `--accent`, `--accent-strong`,
   `--accent-fill`, `--accent-on-dark`. Hasil: `.btn-muncak` 2,75 → **5,33**,
   `.link-aksen` panel gelap 2,28 → **8,10**, tautan tabel 4,39 → **6,22**,
   `.admin-tag` 2,66 → **>8**.
3. **C3 — target sentuh (P1).** Area ketuk diperluas lewat pseudo-element pada
   `pointer: coarse`/≤820px. Hasil: nav footer 21px → **44px efektif** (uji
   `elementFromPoint` empat arah), tautan aksi 22px → **44px efektif**, baris daftar
   peta 36px → **63–64px**. Penanda SVG tetap ±25px karena peta berskala — dicatat
   sebagai bagian yang tidak tercapai, dengan daftar penanda sebagai jalur utama.

## Ditunda dan alasannya (sudah dikerjakan pada putaran lanjutan)
- **C4** paginasi/aksi ringkas tabel admin: **selesai** — gunung, jalur, kuota,
  dokumen, booking, dan pembayaran memakai 25 baris/halaman dengan parameter
  `hal` yang mempertahankan saringan; aksi dikelompokkan di `.table-aksi`.
- **C5** skala tipografi/spacing: **selesai** — 122 deklarasi `font-size` inline
  dipetakan ke kelas util `.text-2xs/.text-xs/.text-sm/.text-md/.text-lg`
  (nilai ikon/judul khusus tetap).
- **C6** empty state tabel: **selesai** — `admin/booking`, `admin/dokumen`,
  `admin/gunung`, `admin/jalur`, dan `admin/kuota` memakai `.empty-state`
  dengan ikon, judul, dan petunjuk.

## Daftar "sudah baik"
- `keselamatan` dan `kredit-foto` adalah halaman dengan kontras dan kepadatan paling sehat
  (0 pelanggaran nyata).
- Peta sketsa tanpa tile eksternal; legenda bernomor menghindari label bertumpuk.
- Halaman konfirmasi memuat dalam satu layar (0px scroll di tiga viewport) dan hanya
  punya satu aksi utama.
- Semua halaman publik 200, semua halaman admin 302 tanpa login (gerbang konsisten).

## Yang tidak diverifikasi
Sesi admin 120 menit (butuh menunggu), perilaku Safari/Firefox, keadaan dengan data
booking nyata, dan uji keyboard menyeluruh (hanya urutan fokus dasar).

## Berkas
`inventory.md`, `pages/*/findings.md` (19), `problems.md`,
`proposals/C1-admin-bar|C2-kontras|C3-sentuh/{A,B,C}.md`, `decisions/*.md`,
`verification/*.md` + screenshot sesudah, `run-history.json`.
