# Masalah MUNCAK — klaster terurut

Sumber: `pages/*/findings.md` + `pages/*/audit-*.json` (sesi browser terisolasi `uxvis2`,
19 halaman × 3 viewport). Semua angka di bawah berasal dari `layout-audit.js` /
`geometry-audit.js`, bukan perkiraan.

| # | Klaster | Akar masalah | Halaman / viewport | Bukti | Tingkat |
|---|---|---|---|---|---|
| **C1** | Bilah admin meluber di ponsel | `.admin-bar .navbar` satu baris tanpa wrap; tombol "Keluar" dalam `<form>` tidak mengecil | 8 halaman admin, 390px | `scrollWidth 450` vs `clientWidth 390` (`pageScrollX 60`), `form.m-0` kanan=450 | **P1** |
| **C2** | Teks di atas aksen & foto di bawah 4,5:1 | Token oranye `#e8862e` dipakai sebagai latar tombol (teks putih) dan warna tautan; badge/hero memakai latar transparan di atas foto | hampir semua halaman publik | `.btn-muncak` 2,66 · `.link-aksen` 1,81 · `.admin-tag` 2,66 · `.gunung-badge` 1,1–2,66 di atas foto · 14–15 item per halaman `gunung`/`detail` | **P1** |
| **C3** | Target sentuh jauh di bawah 44px | Tidak ada aturan hit-area minimum; nav footer & tautan inline memakai tinggi teks saja | semua halaman (48× per halaman untuk nav footer), `peta` di 390 | nav footer 60×21, 57×21, 35×21 · `link-aksen` 122×17 · penanda peta 11×11 | **P1** |
| **C4** | Tabel admin tanpa paginasi / aksi ringkas | Tabel penuh + tombol per baris di kolom terakhir | `admin-jalur`, `admin-kuota`, `admin-gunung` | 61–71 tombol di luar viewport, `pageScrollY` 4235–6805 | P2 |
| **C5** | Skala tipografi & spacing liar | Tidak ada token skala; `style="font-size:.85rem"` tersebar di markup | semua halaman | 7–11 ukuran font per halaman; 5–13 nilai padding/gap off-scale; near-dupes (14 vs 16) | P2 |
| **C6** | Keadaan kosong tabel tampak seperti gagal muat | Empty state hanya satu baris `<td>` | `admin-booking`, `admin-dokumen` | `pageScrollY 0`, hanya 1 baris abu di tengah tabel | P3 |

Klaster yang dibawa ke proposal: **C1, C2, C3** (memenuhi `--max-fixes 3`).
C4, C5, dan C6 kemudian **selesai** dikerjakan: paginasi tabel admin, skala
tipografi via kelas util, dan empty state yang menjelaskan keadaan.

## Kriteria penerimaan (terukur)

**C1**
1. `document.documentElement.scrollWidth == clientWidth` di `/admin/dashboard.php`, `/admin/gunung.php`, `/admin/jalur.php`, `/admin/kuota.php`, `/admin/booking.php`, `/admin/dokumen.php`, `/admin/laporan.php`, `/admin/akun.php` pada 390×844 dan 768×1024.
2. Tombol "Keluar" terlihat penuh (`getBoundingClientRect().right ≤ innerWidth`) di semua halaman admin pada 390px.
3. Navigasi admin tetap bisa dijangkau tanpa scroll horizontal pada 390px.

**C2**
1. Setiap teks normal (≤ 18px) di halaman publik punya rasio ≥ 4,5:1 terhadap latar efektifnya; teks tebal ≥ 18,66px atau ≥ 24px biasa ≥ 3:1.
2. `.btn-muncak`, `.btn-pill`, `.link-aksen`, `.admin-tag`, `.gunung-badge`, `.chip.is-active` masing-masing ≥ 4,5:1 (diukur dengan rumus yang sama seperti audit).
3. `lowContrast` pada `gunung`, `detail`, `beranda`, `cek-kuota`, `jalur`, `kredit-foto`, `notfound`, `admin-*` = 0 untuk item yang benar-benar teks (bukan lapisan transparan yang tidak bisa diukur).
4. Foto hero tetap terlihat (bukan ditutup overlay penuh): kecerahan rata-rata area foto berubah < 25%.

**C3**
1. Semua target interaktif punya kotak ≥ 44×44px pada viewport sentuh (≤ 820px) — diukur dari `getBoundingClientRect()`.
2. Pada ≥ 821px, target ≥ 24×24px.
3. Penanda peta bisa diketuk: penanda SVG ≥ 44px pada 390px (atau daftar penanda menjadi target utama dengan tinggi baris ≥ 44px).
4. Tidak ada `overflow-x` baru setelah perubahan (regresi C1 tetap nol).
