# Analisis Kekurangan MUNCAK (audit mandiri)

Tanggal audit: setelah Tahap 9 (admin booking/dokumen/laporan) + revisi data & foto.
Metode: pembacaan kode + pemeriksaan statis (grep) + uji HTTP/DB yang sudah dilakukan
sebelumnya. **Belum** termasuk uji penetrasi sungguhan atau pengujian otomatis.

Skor kasar per area (1 = buruk, 5 = baik):

| Area | Skor | Catatan singkat |
|---|---|---|
| Keamanan dasar (XSS, SQLi, CSRF, upload) | 4 | Pola benar; throttle login kini persisten |
| Logika kuota & booking | 4 | Anti over-booking kuat; kedaluwarsa kini tidak menahan kuota |
| Kelengkapan fitur (vs sitemap) | 3 | Peta, info keselamatan, pembatalan belum ada |
| Kualitas kode & pemeliharaan | 3 | Satu file besar, sedikit duplikasi |
| Aksesibilitas & SEO | 3 | aria-label, alt, dimensi gambar ditambahkan; masih tanpa sitemap/robots/OG |
| Performa | 3 | Cache aset aktif + versi berkas; foto 8,3 MB belum dikompres |
| Kesiapan deploy | 3 | Belum ada paket, backup, dan uji di hosting |
| Pengujian otomatis | 1 | Tidak ada test sama sekali |

---

## A. Keamanan

### A1. Percobaan login admin ~~hanya dibatasi per session~~ — SELESAI
Batas percobaan sekarang disimpan di `storage/login/` (nama berkas = hash
`username|IP`): 5 gagal dalam 15 menit → jeda 5 menit, 10 gagal → jeda 30 menit.
Menghapus cookie tidak mengembalikan jatah (sudah diuji). Berkas lama dibersihkan
otomatis tanpa cron. Sisa: belum ada pembersihan manual dari panel admin.

### A2. ~~Tidak ada batas laju pemesanan~~ — SELESAI
`proses/simpan-booking.php` kini membatasi: maksimum 2 pemesanan aktif per email
(`BOOKING_MAKS_AKTIF_PER_EMAIL`) dan jeda 45 detik antar pemesanan
(`BOOKING_JEDA_DETIK`). Sudah diuji: pemesanan ke-2 kena jeda, ke-3 ditolak.

### A3. ~~Booking kedaluwarsa tetap menahan kuota~~ — SELESAI
`kuota_terpakai()` kini memakai `sql_menahan_kuota()`: `menunggu` hanya dihitung
bila `created_at` masih dalam `BATAS_TUNGGU_JAM`. Agregat di beranda, halaman
cek kuota, admin kuota, dan laporan memakai fungsi yang sama. Halaman konfirmasi
menampilkan peringatan dan menolak unggahan untuk booking kedaluwarsa.
Sisa: status di database tetap `menunggu` sampai admin menandainya (tidak ada cron).

### A4. ~~CSV formula injection~~ — SELESAI
`csv_aman()` menambahkan kutip tunggal di depan nilai yang dimulai `=`, `+`, `-`,
`@`, TAB, atau CR; dipakai pada semua kolom ekspor `admin/laporan.php`.

### A5. ~~Role admin belum dipakai~~ — SELESAI
Perubahan data induk dibatasi `require_role('superadmin')` pada
`admin/gunung.php`, `admin/jalur.php`, dan `admin/kuota.php`. Verifikasi
booking/dokumen/pembayaran dan laporan cukup `require_admin()`, sesuai
`AGENTS.md` §6. Kolom `admin.role` juga tampil di dashboard dan halaman akun.

### A6. ~~Belum ada: ganti password, sesi kedaluwarsa~~ — SELESAI (reset lupa password belum)
Tidak ada halaman ubah password; session tidak punya batas waktu diam;
tidak ada paksa logout semua sesi.

### A7. CSP belum ada — RENDAH
Header keamanan sudah ada (`X-Content-Type-Options`, `X-Frame-Options`,
`Referrer-Policy`), tapi belum `Content-Security-Policy`. Perlu hati-hati
karena halaman memakai `style=` inline dan `<script>` inline.

### A8. Yang sudah benar (jangan dirusak)
- Semua query memakai PDO prepared statement; tidak ada input masuk ke string SQL.
- Semua output teks di-escape `e()`; temuan `<?= $` hanya berisi ekspresi
  kondisional/`(int)`/kelas statis, bukan data pengguna.
- CSRF di setiap POST; logout hanya POST.
- Upload: `finfo` + `getimagesize` + nama acak + folder `.htaccess` deny
  (dibuktikan 403).
- Dokumen hanya bisa diunduh lewat `admin/dokumen-unduh.php` (wajib login).

---

## B. Logika bisnis & data

| # | Kekurangan | Bukti | Dampak |
|---|---|---|---|
| B1 | ~~Admin bisa mengonfirmasi booking meski dokumen wajib belum lengkap~~ **selesai** | `dokumen_wajib_kurang()` dipakai `admin/booking.php` | Konfirmasi ditolak sampai KTP + surat sehat ada |
| B2 | ~~Dokumen tidak terhubung ke peserta~~ **selesai** | pilihan peserta di form unggah + validasi | Dokumen bisa per orang atau umum |
| B3 | ~~Pengunjung tidak bisa membatalkan booking sendiri~~ **selesai** | aksi `batal` di `pages/konfirmasi.php` | Hanya status `menunggu`; kuota dilepas |
| B4 | Tidak ada riwayat perubahan status (audit) | butuh tabel baru | Menunggu persetujuan (ubah skema) |
| B5 | Kode booking yang hilang tidak bisa dipulihkan (tidak ada email) | desain tanpa `mail()` | Pengunjung kehilangan akses |
| B6 | Rating & ketinggian sebagian kosong | Kembang/Pakuwaja `ketinggian_mdpl` NULL; Andong/Muria rating NULL | Kartu tampil tanpa data |
| B11 | Koordinat 15 gunung diisi perkiraan puncak | seed + Admin → Gunung | Perlu dicek ulang bila dipakai navigasi |
| B7 | 10 dari 15 foto adalah ilustrasi AI | `config/kredit-foto.php` | Bisa disalahpahami sebagai foto asli |
| B8 | Status jalur "buka" untuk beberapa jalur belum terverifikasi | mis. Telomoyo Pandean, Awu-awu | Bisa menampilkan jalur yang tak beroperasi |
| B9 | Presisi `DECIMAL(2,1)` membatasi rating ke 0.0–9.9 | `database/schema.sql` | Aman untuk 0–5, tidak fleksibel |
| B10 | ~~Admin tidak bisa mengubah data peserta~~ **selesai** | form peserta di detail booking | Validasi NIK & panjang tetap |

---

## C. Fitur yang belum ada (dibanding sitemap/AGENTS.md)

1. ~~`pages/jalur.php`, `pages/peta.php`, `proses/cek-kuota.php` — **file kosong**
   (0 byte) sisa scaffold.~~ **Sudah diisi**: daftar jalur publik, peta sketsa SVG
   dari koordinat, dan endpoint JSON sisa kuota + tombol "Segarkan".
2. **Halaman Informasi Keselamatan** — sudah ada di `pages/keselamatan.php`.
3. ~~**Peta interaktif/statis** — belum; data `latitude`/`longitude` tidak dipakai.~~
   **Sudah ada**: `pages/peta.php` (SVG, tanpa tile eksternal). Koordinat 15 gunung
   sudah diisi dan bisa diubah di Admin → Gunung.
4. ~~**Halaman 404 kustom**~~ **selesai**: `pages/404.php` + RewriteRule di `.htaccess` (404 terverifikasi). Halaman 500 belum dibuat.
5. ~~**Pembatalan booking oleh pengunjung**~~ **selesai**; **ubah data peserta**
   oleh admin juga sudah ada di detail booking.
6. ~~**Notifikasi/email**~~ diganti tautan `wa.me` siap-kirim + panel
   "Perlu tindakan" di dashboard, tanpa API dan tanpa pengiriman otomatis.
7. **Multi-bahasa** — tidak perlu untuk expo, catat saja.

---

## D. Kualitas kode & pemeliharaan

- **File besar:** `admin/booking.php` (≈500 baris), `pages/booking.php` (350),
  `pages/konfirmasi.php` (350). Sulit dirawat; logika + tampilan menyatu.
- **Duplikasi:** pola validasi & render status berulang di beberapa file admin.
- **`input()` menggabungkan `$_POST + $_GET`**; pada halaman admin saringan
  sebaiknya eksplisit per sumber agar tidak ada nilai tak terduga.
- **`values()` pada `ON DUPLICATE KEY UPDATE`** deprecated di MySQL 8.0.20+
  (masih jalan, tapi akan berbunyi peringatan).
- **Tanpa `declare(strict_types=1)`** dan tanpa tipe kembalian di beberapa fungsi.
- **Tidak ada lapisan (repository/service)**; semua query tersebar di halaman.
- **`generate_kode_booking()`** memeriksa keunikan di luar loop transaksi lain
  (aman karena ada UNIQUE, tapi pesan galat ke pengguna jadi generik).
- **Tidak ada changelog** versi data (seed diubah berkali-kali).

---

## E. UX & aksesibilitas

1. ~~**Tombol ikon tanpa `aria-label`**~~ SELESAI: aksi tabel admin sudah
   memakai `aria-label` yang menyebut objeknya.
2. ~~**Beberapa `<label>` tidak punya `for`**~~ SELESAI: blok peserta kini
   memakai id unik dan pasangan `for` (JS ikut memperbarui saat klon).
3. ~~**`alt` gambar kurang deskriptif**~~ SELESAI ("Foto Gunung X" di detail,
   kartu daftar memakai alt kosong dekoratif).
4. ~~**Tanpa `width`/`height`** pada `img`~~ SELESAI pada kartu, pratinjau, dan
   kredit foto.
5. **Pesan galat hanya teks**; tidak ada penanda fokus ke field bermasalah.
6. **Form booking panjang di satu halaman**; belum ada indikator progres/step.
7. **Tanpa konfirmasi sebelum menutup form** yang sudah terisi.
8. ~~**Kartu gunung dengan lokasi panjang**~~ SELESAI: tinggi kartu disamakan
   dan lokasi dipotong dua baris.

---

## F. Performa

- **Foto 8,3 MB** total; 3 ilustrasi 700–810 KB dan 1 webp 1,4 MB. Tidak ada
  resizing/kompresi (GD & ImageMagick tidak tersedia di mesin ini).
- **Tanpa header cache** untuk aset statis (`.htaccess` belum mengatur
  `Expires`/`Cache-Control`), jadi setiap muat ulang mengunduh ulang.
- **Beranda menjalankan 4–5 query per kunjungan** (ringkasan + populer) — wajar,
  tapi belum di-cache.
- ~~**Daftar booking dibatasi 200 baris** tanpa paginasi/halaman.~~ SELESAI:
  daftar booking, pembayaran, dokumen, gunung, jalur, dan kuota kini berpaginasi
  (25 baris/halaman, parameter `hal` dipertahankan bersama saringan).
- **Laporan** menghitung agregat dengan subquery per baris kuota; untuk data
  besar bisa lambat (masih aman untuk skala expo).

---

## G. Kesiapan deploy

- **Paket deploy**: `deploy/muncak-hosting/` disalin ulang dari sumber dan
  `database/seed-admin.php` disertakan untuk instalasi pertama (wajib dihapus
  setelah akun admin dibuat). ZIP dibuat ulang saat perlu.
- **Belum ada strategi backup**: tidak ada dokumen cara ekspor DB + folder upload.
- **Belum diuji di InfinityFree sungguhan** — risiko: perbedaan host DB,
  challenge keamanan, batas ukuran file PHP 1 MB (aman), `.htaccess`.
- ~~**`README.md` kosong (0 byte)**~~ SELESAI: README berisi fitur, instalasi,
  keamanan, struktur, dan langkah deploy.
- **`robots.txt` dan `sitemap.php`** sudah ada; halaman konfirmasi/kredit foto
  sebaiknya `noindex` bila masih terbuka.
- **Belum ada `.env`**; konfigurasi database cukup satu file,
  `config/database.php`. Jangan commit setelah mengisi password hosting.

---

## H. Pengujian

- ~~**Tidak ada test otomatis**~~ SELESAI: runner PHP CLI di `tests/run.php`
  (27 kasus fungsi murni, pembatasan laju, dan pemeriksaan statis berkas).
  Tidak memakai PHPUnit/Composer/Node/Docker.
- **Uji beban/race** untuk kuota hanya diuji sekuensial, belum paralel nyata.
- **Uji responsif** baru 1–2 lebar layar (1440 px) + satu cek 800 px.
- **Uji aksesibilitas** (kontras, keyboard, screen reader) belum.
- **Uji lintas browser** belum (hanya Chromium/Edge headless).

---

## Prioritas perbaikan yang saya sarankan

**P0 — sebelum deploy (wajib)** — 1–3 SELESAI
1. ~~A3: jangan biarkan `menunggu` kedaluwarsa menahan kuota.~~ SELESAI
2. ~~A1: batasi percobaan login per akun (bukan per session).~~ SELESAI
3. ~~B1: tolak konfirmasi bila dokumen wajib belum lengkap.~~ SELESAI
4. G: ~~paket deploy + langkah hapus file dev~~ selesai (uji di hosting belum).
5. ~~Hapus/isi 3 file kosong; isi `README.md`~~ SELESAI.

**P1 — sebelum expo (penting)**
6. ~~A2: batas booking aktif per email~~ SELESAI.
7. ~~A4: sanitasi CSV~~ SELESAI.
8. ~~B3: pembatalan booking oleh pengunjung~~ SELESAI.
9. ~~C4: halaman 404~~ SELESAI (500 belum).
10. E1–E4: ~~aria-label, `width/height`, `alt` deskriptif, label berpasangan~~ SELESAI.
11. F: ~~header cache aset~~ selesai (`Expires` + `Cache-Control` + `?v=filemtime`). Kompresi foto sudah (2,0 MB).

**P2 — setelah expo**
12. ~~A5: pemakaian role, A6: ubah password & batas sesi~~ SELESAI.
13. ~~B2/B4/B10: dokumen per peserta, riwayat status, edit peserta~~ SELESAI.
14. ~~Peta, informasi keselamatan, paginasi, test otomatis~~ SELESAI.

---

## Putaran perbaikan pra-deploy (khusus InfinityFree)

Perbaikan yang dikerjakan setelah audit di atas, dengan tujuan situs siap
diunggah ke hosting gratis:

1. **Aset tanpa CDN.** AOS dipindahkan ke `assets/vendor/aos/` (sebelumnya
   `unpkg.com`). Header `Content-Security-Policy` ditambahkan di `.htaccess`
   sehingga skrip/gaya dari domain lain diblokir. Sisa tautan luar hanya
   atribusi Wikimedia di halaman kredit foto, dan itu tautan biasa, bukan aset.
2. **`deploy/` tidak lagi dapat diakses publik.** Diblokir lewat
   `RewriteRule ^deploy(/|$) - [F,L]` di root dan `deploy/.htaccess`; folder
   salinan juga masuk `.gitignore`.
3. **Pembatasan laju per IP** untuk request publik yang sebelumnya terbuka:
   booking (8 / 15 menit), cek kuota (45 / 10 menit), pencarian kode booking
   (15 / 15 menit), unggah dokumen (20 / 15 menit). Status disimpan di
   `storage/rate/`, bukan session.
4. **Bobot aset.** Foto gunung diperkecil ke maksimal 1200 px dan disimpan
   ulang: 8,6 MB menjadi 2,0 MB. `assets/img/Landingpage.png` (992 KB, tidak
   pernah dipakai di kode) dihapus. Alat bantu: `scripts/optimalkan-gambar.php`.
5. **Favicon** dibuat lokal di `assets/icons/` (`scripts/buat-favicon.php`),
   sehingga browser tidak lagi meminta `/favicon.ico` yang 404.
6. **Fokus keyboard pada peta.** `.peta-pin:focus` tidak lagi menghapus
   indikator fokus tanpa pengganti: pin mendapat cincin luar.
7. **Atribut gambar** pada daftar kredit foto kini memuat `width`/`height` dan
   `decoding="async"` untuk mencegah pergeseran tata letak.

Sisa yang belum dikerjakan (bukan penghalang deploy): pemecahan
`includes/functions.php` yang masih besar dan reset password admin lewat email
(tidak mungkin tanpa `mail()` di InfinityFree). Test otomatis sudah ada di
`tests/run.php`.
