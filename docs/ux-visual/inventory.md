# UX Visual — Inventory MUNCAK

Aplikasi: MUNCAK (informasi gunung + pemesanan pendakian). PHP Native + Bootstrap 5 lokal.
URL: `http://localhost/muncak/`. Data uji: 15 gunung, 69 jalur, 42 baris kuota (3 jalur Merbabu).

## Sistem desain

| Hal | Nilai |
|---|---|
| Token aksen (baru, C2) | `--accent #e8862e` (dekorasi) · `--accent-strong #8a4a10` (teks di terang) · `--accent-fill #a9570f` (latar tombol) · `--accent-on-dark #f5a75b` (teks di gelap) · `--on-photo-scrim` |
| Token warna (`assets/css/style.css :root`) | `--muncak-hutan #0b1d12`, `--muncak-hutan-2 #12281a`, `--muncak-moss #3d7a5c`, `--muncak-pasir #f6f4ee`, `--muncak-oranye #e8862e`, `--muncak-oranye-terang #f5a75b`, `--muncak-tinta #16211c`, `--muncak-abu #5c6a63` |
| Font | Poppins (body, lokal), Caveat (judul script, hanya beranda), Remix Icon |
| Komponen kelas | `.card-muncak`, `.gunung-card`, `.chip`, `.filter-chips`, `.table-admin`, `.badge`, `.btn-muncak`, `.btn-pill`, `.hero*`, `.kuota-angka`, `.jalur-item`, `.peta-sketsa`, `.auth-card`, `.kode-booking` |
| Framework | Bootstrap 5.3 lokal (`assets/vendor/bootstrap`) — grid, form, modal, dropdown, pagination |
| Aturan yang dipakai | semua warna lewat token/variabel; ikon selalu Remix; tidak ada CSS inline baru kecuali `style=` kecil di markup |
| Tidak ada | enforcement script, storybook, unit test desain |

Catatan: beberapa `style="..."` inline dipakai di markup (mis. `style="font-size:.85rem"`),
jadi skala tipografi tidak sepenuhnya terpusat.

## Halaman & keadaan yang diaudit

Slug dipakai di `pages/<slug>/`.

### Publik
| Slug | URL | Keadaan |
|---|---|---|
| `beranda` | `/index.php` | utuh; hero parallax; daftar populer 3 kartu |
| `gunung` | `/pages/gunung.php` | 15 kartu; keadaan kosong (`?q=zzz`); filter kategori |
| `detail` | `/pages/detail-gunung.php?slug=gunung-merbabu` | 5 jalur, kuota, tautan resmi, kredit foto |
| `jalur` | `/pages/jalur.php` | 69 baris tabel; filter status/gunung; hasil kosong (`?q=zzz`) |
| `peta` | `/pages/peta.php` | 15 penanda SVG + daftar |
| `cek-kuota` | `/pages/cek-kuota.php?jalur=29&tanggal=…` | ada hasil; keadaan awal (tanpa parameter); penuh |
| `booking` | `/pages/booking.php?jalur=29&tanggal=…` | form 1 peserta; tambah peserta (JS); galat validasi |
| `konfirmasi` | `/pages/konfirmasi.php` | form cek status; (dengan kode+email: detail + unggah) |
| `keselamatan` | `/pages/keselamatan.php` | statis |
| `kredit-foto` | `/pages/kredit-foto.php` | 15 entri |
| `notfound` | `/alamat-tidak-ada` | 404 |

### Admin (perlu login; akun uji `admin` / `Muncak#2026`)
| Slug | URL | Keadaan |
|---|---|---|
| `admin-dashboard` | `/admin/dashboard.php` | ringkasan + aksi cepat |
| `admin-gunung` | `/admin/gunung.php` | tabel 15 + form tambah/ubah |
| `admin-jalur` | `/admin/jalur.php` | tabel 69 + form |
| `admin-kuota` | `/admin/kuota.php` | tabel 42 + form |
| `admin-booking` | `/admin/booking.php` | daftar kosong (tidak ada booking), paginasi, filter |
| `admin-dokumen` | `/admin/dokumen.php` | kosong (tidak ada dokumen) |
| `admin-laporan` | `/admin/laporan.php` | periode default, tabel 0 baris |
| `admin-akun` | `/admin/akun.php` | info akun + form ubah password |
| `admin-login` | `/admin/login.php` | tanpa login |

### Keadaan yang tidak bisa direkam sekarang (dan sebabnya)
- **Booking terisi** (detail + dokumen + ubah status): tabel `booking` sengaja kosong; membuat data uji berarti mengubah data operasional. Diuji sebagai alur di laporan, bukan tangkapan layar.
- **Kuota penuh / jalur tutup** memerlukan data uji; hanya keadaan "tersedia" yang direkam.
- **Modal/hover/toast**: tidak ada modal di aplikasi; flash alert hanya muncul setelah POST.

## Viewport
`1440x900` (desktop), `768x1024` (tablet), `390x844` (ponsel) — sesuai default skill.

## Alat
`agent-browser 0.45.0` (via npx), `layout-audit.js`, `geometry-audit.js`, `look_at_image` (hemat, hanya untuk hierarki/kejelasan).
