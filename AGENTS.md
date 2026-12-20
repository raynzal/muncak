# AGENTS.md — Aturan Permanen Proyek MUNCAK

Dokumen ini adalah aturan permanen untuk semua AI coding agent dan kontributor
yang bekerja pada proyek MUNCAK. Aturan ini berlaku untuk seluruh tahap
pengembangan dan tidak boleh dilanggar tanpa persetujuan eksplisit pemilik proyek.

## 1. Tentang Proyek

MUNCAK adalah platform informasi wisata alam dan pendakian gunung.

Rencana fitur (bertahap):
- Informasi gunung
- Informasi jalur pendakian
- Pengecekan kuota
- Pemesanan tiket
- Dokumen pendaki
- Dashboard admin

## 2. Batas Proyek

- Proyek berada di `C:\xampp\htdocs\muncak`.
- Ini adalah proyek BARU.
- DILARANG mengambil, menyalin, mengubah, atau menggunakan file dari proyek lama
  bernama `pendakian`.
- DILARANG mengakses atau mengubah `C:\xampp\htdocs\pendakian`.
- DILARANG membuat website bergantung pada folder di luar proyek.
- DILARANG menggunakan absolute path Windows sebagai ketergantungan website.
- Semua path di dalam kode harus relatif terhadap root proyek.

## 3. Aturan Teknologi

Ikon antarmuka: **Remix Icon** (`assets/vendor/remixicon/`), dimuat lokal
(tanpa CDN). Jangan menambahkan set ikon lain agar tidak terjadi duplikasi.

Teknologi utama yang diizinkan:
- PHP Native
- MySQL atau MariaDB
- PDO
- HTML5
- CSS3
- Bootstrap 5
- Vanilla JavaScript

DILARANG menggunakan:
- Laravel atau framework PHP lain
- Node.js sebagai backend
- Express
- React
- Next.js
- Vue
- Python sebagai backend
- Docker
- Microservices
- WebSocket
- Socket.IO
- Server yang harus hidup 24/7
- Background worker wajib
- Cron job wajib untuk fitur inti

Website harus dapat:
- Dijalankan di XAMPP.
- Dipindahkan ke shared hosting PHP + MySQL.

## 4. Aturan API

- Promo mitra (config/mitra.php) hanya boleh berupa tautan keluar biasa dengan
  rel="noopener noreferrer sponsored"; dilarang memuat aset, gambar, atau API
  dari domain mitra.
- API eksternal bukan kebutuhan utama.
- Jangan menambahkan API pada tahap fondasi.
- Jangan memasang API key.
- Jangan membuat fitur yang bergantung pada server eksternal.
- Fitur utama harus tetap berjalan tanpa API eksternal.
- API hanya boleh dipakai sebagai fitur tambahan, dan hanya setelah
  mempertimbangkan dampak deployment.

## 5. Aturan Database

- Database dirancang pada tahap terpisah setelah kebutuhan sistem ditentukan.
- Jangan membuat database, tabel, atau mengimpor SQL tanpa persetujuan.
- Jangan mengubah MySQL tanpa persetujuan.
- Jangan menulis query sebelum skema ditetapkan.
- `config/database.php` adalah satu-satunya file konfigurasi database.
- Konfigurasi database harus terpusat pada satu file konfigurasi.
- Akses database wajib menggunakan PDO dengan prepared statements.

## 6. Aturan Keamanan

Fondasi keamanan yang wajib dijaga:
- PDO dan prepared statements.
- Session yang aman.
- Validasi input.
- CSRF protection.
- XSS protection (escaping output).
- Password hashing (password_hash / password_verify).
- Pembatasan percobaan login admin disimpan di `storage/login/` (per
  username + IP), bukan di session, agar tidak hilang saat cookie dihapus.
- Booking berstatus `menunggu` yang lebih tua dari `BATAS_TUNGGU_JAM` TIDAK
  dihitung sebagai pemakai kuota; aturan ini ada di `sql_menahan_kuota()` dan
  wajib dipakai di semua agregat kuota.
- Booking hanya boleh dikonfirmasi bila dokumen wajib (`DOKUMEN_WAJIB`) sudah
  diunggah dan tidak berstatus ditolak.
- Pemesanan publik dibatasi per email: maksimum `BOOKING_MAKS_AKTIF_PER_EMAIL`
  pemesanan aktif dan jeda `BOOKING_JEDA_DETIK` detik antar pengiriman.
- Sesi admin berakhir setelah `SESSION_IDLE_MENIT` menit tanpa aktivitas.
- Perubahan data induk (gunung, jalur, kuota) hanya untuk peran `superadmin`
  lewat `require_role('superadmin')`; verifikasi booking/dokumen boleh `admin`.
- Akun pendaki (`pengguna`) terpisah dari `admin`: sesi sendiri, password
  `password_hash()`, gerbang `pengguna_require()`, dan batas percobaan masuk per
  email + IP di `storage/login/`.
- Pesanan lama hanya boleh ditautkan ke akun lewat kode booking + email yang
  sama (email tidak diverifikasi, jangan pernah menautkan dari email saja).
- Ulasan wajib berasal dari pesanan milik akun itu pada gunung tersebut dengan
  status `selesai`/`dikonfirmasi` dan tanggal sudah lewat; rating gunung
  dihitung ulang lewat `ulasan_sinkron_rating()`.
- Halaman `pages/verifikasi.php` (tujuan QR tiket) tidak boleh menampilkan nama,
  email, atau nomor telepon.
- Menonaktifkan akun pendaki hanya untuk `superadmin`.
- Kelola akun admin (`admin/kelola-admin.php`) hanya untuk `superadmin`;
  akun sendiri tidak bisa dinonaktifkan/diturunkan perannya dan harus selalu
  tersisa minimal satu superadmin aktif.
- Reset password admin memakai token sekali pakai 60 menit: hanya hash SHA-256
  token yang disimpan di `storage/reset/`, tautan hanya ditampilkan sekali ke
  superadmin, dan token langsung dihapus setelah dipakai.
- Aksi massal booking wajib memakai aturan yang sama dengan aksi per baris:
  `booking_boleh_transisi()`, dokumen wajib lengkap untuk konfirmasi, alasan
  wajib untuk penolakan, dan `selesai` hanya untuk tanggal yang sudah lewat.
- Penolakan massal (dokumen/pembayaran) wajib satu alasan penolakan dan hanya
  memproses baris berstatus `menunggu` (maks 100 baris sekali aksi).
- Pembersihan berkas status lama di `storage/` dilakukan manual dari
  `admin/akun.php` lewat `state_runtime_bersihkan()` — tanpa cron.
- Ekspor CSV wajib melewati `csv_aman()` agar isi sel tidak menjadi formula.
- Alamat yang tidak ada ditangani `pages/404.php` lewat RewriteRule di `.htaccess`
  (jangan menambah ErrorDocument ber-path absolut: tidak portabel).
- File upload yang aman (validasi tipe, ukuran, nama, lokasi).
- Proteksi halaman admin.
- Proteksi dokumen pendaki (tidak dapat diakses publik langsung).
- Jangan memasukkan secret key atau password ke kode frontend.
- Jangan commit secret atau kredensial ke repository.

## 7. Aturan Kerja AI Coding Agent

1. Periksa file sebelum mengubahnya.
2. Jangan menghapus file tanpa persetujuan.
3. Jangan menimpa kode yang sudah berfungsi.
4. Jangan membuat file duplikat.
5. Jangan mengubah database tanpa persetujuan.
6. Jangan menambahkan teknologi baru tanpa memeriksa kompatibilitas hosting.
7. Jangan menambahkan dependency yang tidak diperlukan.
8. Utamakan solusi sederhana.
9. Utamakan solusi PHP Native.
10. Pastikan solusi dapat dijalankan di XAMPP.
11. Pastikan solusi dapat di-deploy ke shared hosting.
12. Jika ada fitur yang berpotensi membutuhkan server 24/7, hentikan dan
    jelaskan terlebih dahulu.
13. Jika ada API yang berpotensi menimbulkan kendala deployment, jangan langsung
    menggunakannya.
14. Jangan mengerjakan tahap berikutnya tanpa instruksi.

## 8. Alur Tahapan

- Kerjakan hanya tahap yang diminta.
- Berhenti setelah tahap selesai dan tunggu instruksi berikutnya.
- Jangan melanjutkan ke tahap berikutnya secara otomatis.
- Jangan menulis implementasi fitur sebelum tahapnya diminta.
- Jangan membuat database atau koneksi database sebelum tahapnya diminta.
- Jangan memasang package, dependency, atau framework tanpa persetujuan.

## 9. Target Deployment (InfinityFree)

Hosting tujuan: **InfinityFree** (shared hosting gratis, PHP 8.3 + MySQL).

Batasan yang WAJIB dipatuhi saat menulis kode:

- Tanpa cron job, tanpa SSH/CLI, tanpa Git di server.
- Tanpa `mail()` (hosting gratis memblokirnya). Konfirmasi booking ditampilkan
  di halaman, bukan dikirim lewat email.
- Tanpa MySQL remote; database hanya dipakai oleh website itu sendiri.
- Tanpa Node.js, Python, WebSocket, atau proses latar belakang.
- Web root hosting adalah `htdocs`; struktur folder di bagian 10 dipakai apa
  adanya di dalam `htdocs`.
- Host database BUKAN `localhost` (mis. `sqlXXX.infinityfree.com`); kredensial
  hanya ada di `config/database.php` dan diedit langsung di hosting.
- Batas file hosting: PHP/HTML/JS ≤ 1 MB, `.htaccess` ≤ 10 kB, file lain ≤ 10 MB.
- SSL wajib aktif; flag cookie `Secure` mengikuti deteksi HTTPS.
- Situs hanya diakses lewat browser (sistem keamanan InfinityFree memblokir
  akses non-browser). Jangan membuat fitur yang butuh request mesin.
- Semua fitur inti selesai dalam satu request PHP biasa: tanpa antrean, tanpa
  worker, tanpa scheduler.
- Skrip sekali-pakai (mis. pembuat akun admin) harus dapat dijalankan lewat
  browser dan dihapus setelah dipakai.

Detail langkah deploy: `docs/deploy-infinityfree.md`.

## 10. Struktur Folder

```
muncak/
├── AGENTS.md
├── index.php
├── .htaccess
├── robots.txt
├── sitemap.php
├── README.md
├── config/
│   └── database.php
├── includes/
│   ├── header.php
│   ├── navbar.php
│   ├── footer.php
│   ├── promo-mitra.php    (partial promo mitra sewa perlengkapan)
│   ├── functions.php
│   ├── pengguna.php       (akun pendaki: sesi, daftar, masuk, pesanan)
│   └── ulasan.php         (ulasan & rating gunung)
├── pages/
│   ├── gunung.php
│   ├── detail-gunung.php
│   ├── jalur.php
│   ├── booking.php
│   ├── cek-kuota.php
│   ├── konfirmasi.php
│   ├── masuk.php          (masuk akun pendaki)
│   ├── daftar.php         (daftar akun pendaki)
│   ├── keluar.php         (keluar akun, POST saja)
│   ├── akun.php           (pesanan, profil, ulasan)
│   ├── tiket.php          (tiket digital + QR)
│   ├── verifikasi.php     (verifikasi tiket publik, tanpa data pribadi)
│   ├── keselamatan.php
│   ├── kredit-foto.php
│   ├── 404.php
│   └── peta.php
├── proses/
│   ├── simpan-booking.php
│   ├── cek-kuota.php
│   └── upload-dokumen.php
├── admin/
│   ├── index.php
│   ├── login.php
│   ├── dashboard.php
│   ├── gunung.php
│   ├── jalur.php
│   ├── kuota.php
│   ├── booking.php
│   ├── dokumen.php
│   ├── laporan.php
│   ├── pembayaran.php
│   ├── ulasan.php         (moderasi ulasan)
│   ├── pengguna.php       (akun pendaki)
│   ├── log.php            (riwayat status booking)
│   ├── kelola-admin.php   (kelola akun admin — superadmin)
│   ├── reset-password.php (reset password admin via token sekali pakai)
│   └── akun.php
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── script.js
│   ├── img/
│   ├── icons/
│   ├── fonts/
│   └── vendor/            (bootstrap, remixicon, aos, qrcode — semua lokal)
├── uploads/
│   └── dokumen-pendaki/
├── storage/
│   ├── .htaccess
│   ├── login/            (status percobaan login admin/pendaki — data runtime)
│   ├── rate/             (pembatasan laju request publik — data runtime)
│   └── reset/            (token reset password admin — hash, data runtime)
├── database/
└── docs/
```
