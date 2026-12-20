<div align="center">

<img src="docs/slide-shots/potong-01-beranda.png" alt="MUNCAK — Jelajahi Gunung di Indonesia" width="100%" />

# MUNCAK

**Platform informasi wisata alam dan pemesanan tiket pendakian gunung.**

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)](https://mariadb.org/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![PDO](https://img.shields.io/badge/PDO-Prepared%20Statements-4B5563)](https://www.php.net/manual/en/book.pdo.php)
[![Native PHP](https://img.shields.io/badge/Framework-Native%20PHP-16A34A)](#teknologi)
[![Last commit](https://img.shields.io/github/last-commit/raynzal/muncak)](https://github.com/raynzal/muncak/commits/main)

[Fitur](#fitur) &middot; [Tangkapan layar](#tangkapan-layar) &middot; [Instalasi](#menjalankan-di-lokal) &middot; [Dokumentasi](#dokumentasi)

</div>

---

## Tentang

MUNCAK adalah aplikasi web untuk menjelajahi gunung dan jalur pendakian di Jawa
Tengah, memeriksa sisa kuota harian, serta mengajukan pemesanan tiket pendakian
secara daring. Pengelola gunung mendapat panel admin untuk mengatur data gunung,
jalur, kuota, memverifikasi booking, dan memeriksa dokumen pendaki.

Aplikasi dibangun dengan **PHP Native, MySQL, dan Bootstrap 5** tanpa framework
dan tanpa layanan pihak ketiga. Seluruh fitur inti selesai dalam satu request
PHP biasa sehingga dapat berjalan di XAMPP maupun shared hosting (target:
InfinityFree).

**Data saat ini:** 15 gunung, 69 jalur pendakian, 2.083 jadwal kuota, 18 halaman
publik, dan 19 berkas panel admin.

## Fitur

### Untuk pendaki

- **Informasi gunung** — profil, deskripsi, persyaratan, tautan resmi pengelola,
  dan kredit foto.
- **Jalur pendakian** — titik awal, jarak, estimasi waktu, tingkat kesulitan,
  status buka/tutup, dan kuota mendatang.
- **Peta sketsa** — posisi 15 gunung dari koordinat asli tanpa layanan peta
  eksternal.
- **Cek kuota + kalender** — pilih jalur dan tanggal, lihat kuota, terdaftar, dan
  sisa, plus kalender ketersediaan 30 hari dengan penanda tersedia/hampir
  penuh/penuh/ditutup;
  angka dapat disegarkan tanpa memuat ulang halaman.
- **Pemesanan tiket** — data pemesan dan hingga 10 peserta (NIK, jenis kelamin,
  kontak darurat) dengan token idempotensi.
- **Konfirmasi mandiri** — buka status dengan kode booking + email, unggah KTP,
  surat keterangan sehat, dan surat izin orang tua/wali, lalu batalkan pemesanan
  selama masih menunggu.
- **Template surat izin** — contoh surat izin orang tua/wali yang dapat dicetak
  atau disimpan sebagai PDF.
- **Panduan booking** — enam langkah pemesanan, dokumen wajib, arti status, dan
  ringkasan aturan.
- **Informasi keselamatan** — persiapan, perlengkapan, cuaca, dan tindakan
  darurat.
- **FAQ** — pertanyaan yang sering diajukan (izin masuk, batas verifikasi, dokumen,
  pembatalan, akun, pembayaran, ulasan, tiket QR) di halaman panduan.
- **Mitra sewa perlengkapan** — promo Camping Adventure (tenda, carrier, sleeping
  bag, kompor, lampu, sepatu hiking) di beranda, halaman booking, panduan, detail
  gunung, dan footer. Hanya tautan keluar biasa; datanya diatur di `config/mitra.php`.
- **Akun pendaki** — daftar/masuk dengan email dan password, halaman akun berisi
  riwayat pesanan, checklist dokumen wajib per pesanan (disetujui / diperiksa /
  ditolak / belum diunggah) dengan progres, profil, dan ulasan. Pesanan lama bisa
  ditautkan dengan kode booking + email yang sama.
- **Tiket digital** — satu halaman siap cetak dengan kode QR; hasil pindai dibuka
  di halaman verifikasi publik yang hanya menampilkan data non-pribadi.
- **Ulasan & rating** — hanya pendaki yang sudah menyelesaikan pendakian di gunung
  itu yang bisa mengulas; rating gunung dihitung dari ulasan yang tampil.
- **Mode gelap** — tombol tema di navbar, mengikuti preferensi sistem bila belum
  dipilih, dan tersimpan di perangkat.
- **Notifikasi toast & status memuat** — pesan flash tampil sebagai toast di bawah
  navbar (bisa ditutup, hilang otomatis, `aria-live`), tombol kirim menampilkan
  spinner dan menolak klik ganda, angka kuota menampilkan skeleton saat disegarkan.
- **Booking ramah ponsel** — bar aksi lengket di bawah layar berisi jumlah peserta
  dan tombol Kirim saat halaman booking dibuka di layar kecil.

### Untuk pengelola

- **Dashboard** — ringkasan gunung, jalur, kuota mendatang, dan booking menunggu.
- **Gunung** — tambah/ubah data, unggah foto, koordinat peta, aktif/nonaktif;
  daftar bisa dicari (nama/provinsi/lokasi) dan disaring status.
- **Jalur** — tambah/ubah jalur dan status buka/tutup; daftar bisa dicari dan
  disaring per gunung.
- **Kuota** — buka kuota per jalur dan tanggal, atau isi rentang tanggal sekaligus
  (maks 62 hari, bisa menimpa tanpa menurunkan di bawah peserta terdaftar).
- **Booking** — daftar berpaginasi, saringan, pencarian, aksi massal (konfirmasi,
  tandai selesai, tolak dengan satu alasan — aturannya sama dengan aksi per baris),
  detail, perubahan
  status berjenjang, dan edit data peserta.
- **Dokumen** — verifikasi setujui/tolak dengan catatan, setujui atau tolak banyak
  dokumen sekaligus (satu alasan penolakan); unduhan hanya lewat
  halaman admin.
- **Pembayaran** — periksa bukti transfer/QRIS yang diunggah pendaki, catat
  nominal, terima/tolak dengan catatan.
- **Laporan** — rekap per periode (termasuk pembayaran), grafik tren booking
  14 hari, dan ekspor CSV yang aman dari formula injection.
- **Riwayat status** — catatan setiap perubahan status booking: kapan, oleh siapa,
  dan alasannya, bisa disaring per tanggal/kode/aktor.
- **Akun** — ganti password sendiri; dua peran: `superadmin` dan `admin`.
- **Kelola admin** (khusus `superadmin`) — tambah admin baru, ubah peran,
  aktif/nonaktifkan, dan buat **tautan reset password sekali pakai** (berlaku
  60 menit, disimpan sebagai hash di `storage/reset/`, tanpa email). Superadmin
  terakhir dan akun sendiri tidak bisa dinonaktifkan/diturunkan.
- **Moderasi ulasan** — sembunyikan atau hapus ulasan; rating gunung otomatis
  disesuaikan.
- **Akun pendaki** — cari akun, lihat jumlah pesanan/ulasan, nonaktifkan akun
  (khusus `superadmin`).
- **Penanda tindakan** — angka di menu admin menunjukkan berapa booking,
  pembayaran, dan dokumen yang menunggu.
- **Dashboard** — ringkasan angka dan grafik booking 14 hari terakhir.
- **Pemeliharaan** — di halaman Akun saya, berkas status runtime (percobaan login
  dan pembatasan laju) yang lebih tua dari 7 hari dapat dibersihkan manual.

## Tangkapan layar

| Halaman publik | Panel admin |
| :---: | :---: |
| <img src="docs/slide-shots/potong-03-cek-kuota.png" alt="Cek kuota pendakian dengan kalender ketersediaan 30 hari" width="100%"> | <img src="docs/slide-shots/potong-admin-dashboard.png" alt="Dashboard admin dengan grafik booking 14 hari" width="100%"> |
| <img src="docs/slide-shots/potong-04-jalur.png" alt="Daftar jalur pendakian" width="100%"> | <img src="docs/slide-shots/potong-admin-booking.png" alt="Kelola booking admin dengan aksi massal" width="100%"> |
| <img src="docs/slide-shots/potong-05-peta.png" alt="Peta gunung" width="100%"> | <img src="docs/slide-shots/admin-dokumen.png" alt="Verifikasi dokumen pendaki" width="100%"> |
| <img src="docs/slide-shots/potong-06-akun.png" alt="Halaman akun pendaki dengan checklist dokumen wajib" width="100%"> | <img src="docs/slide-shots/potong-admin-kuota.png" alt="Kelola kuota dengan isi rentang tanggal" width="100%"> |
| <img src="docs/slide-shots/potong-07-tiket.png" alt="Tiket digital dengan kode QR" width="100%"> | <img src="docs/slide-shots/potong-admin-ulasan.png" alt="Moderasi ulasan pendaki" width="100%"> |
| <img src="docs/slide-shots/potong-08-ulasan.png" alt="Ulasan pendaki di halaman gunung" width="100%"> | <img src="docs/slide-shots/potong-admin-laporan.png" alt="Laporan dengan grafik tren booking" width="100%"> |

**Mode gelap** — tombol tema di navbar, mengikuti preferensi sistem bila belum dipilih:

<img src="docs/slide-shots/potong-09-gelap.png" alt="Halaman akun pendaki dalam mode gelap" width="100%">

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Bahasa | PHP 8 (native, tanpa framework) |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Akses data | PDO dengan prepared statements |
| Antarmuka | HTML5, CSS3, Bootstrap 5 |
| Ikon | Remix Icon (dimuat lokal) |
| Interaksi | Vanilla JavaScript |
| Server | Apache (XAMPP) atau shared hosting PHP |

Tidak memakai Node.js, React, Vue, Laravel, Docker, cron job, WebSocket, atau
server yang harus hidup 24/7.

## Keamanan

- Seluruh query memakai PDO prepared statements; output di-escape untuk mencegah XSS.
- CSRF token pada setiap formulir POST, termasuk logout.
- Password disimpan dengan `password_hash()` dan diverifikasi `password_verify()`.
- Sesi HttpOnly + SameSite, rotasi ID, dan berakhir setelah 120 menit tanpa aktivitas.
- Pembatasan percobaan login per username + IP: 5 gagal → jeda 5 menit,
  10 gagal → jeda 30 menit.
- Unggahan divalidasi tipe asli (`finfo`), ukuran, dan nama acak; dokumen pendaki
  tidak dapat diakses publik.
- Folder `config`, `includes`, `database`, `docs`, `uploads`, dan `storage`
  ditolak dari browser melalui `.htaccess`.
- Kredensial database diubah di satu file: `config/database.php`. Jangan
  commit file ini setelah mengisi password hosting.

## Menjalankan di lokal

### Prasyarat

- XAMPP dengan PHP 8 dan MySQL/MariaDB
- Browser modern

### 1. Unduh proyek

```bash
git clone https://github.com/raynzal/muncak.git C:\xampp\htdocs\muncak
```

Atau letakkan folder proyek di `C:\xampp\htdocs\muncak`.

### 2. Nyalakan layanan

Buka **XAMPP Control Panel**, lalu klik **Start** pada **Apache** dan **MySQL**.

### 3. Siapkan database

1. Buka `http://localhost/phpmyadmin`.
2. Buat database `db_muncak` dengan collation `utf8mb4_unicode_ci`.
3. Pilih database tersebut, lalu **Import** `database/schema.sql`.
4. Import `database/seed-gunung-jateng.sql` untuk mengisi data gunung dan jalur.

### 4. Konfigurasi koneksi

Buka `config/database.php` dan ubah nilai `MUNCAK_DB_CONFIG`. Untuk XAMPP
biasanya `host=localhost`, `user=root`, dan `pass` kosong. Untuk hosting,
pakai host/nama/user/password dari panel MySQL dan jangan commit perubahan itu.

### 5. Buat akun admin

1. Buka `http://localhost/muncak/database/seed-admin.php`.
2. Isi username, nama lengkap, dan password minimal 8 karakter.
3. Setelah berhasil, **hapus** `database/seed-admin.php`.

### 6. Buka website

| Area | Alamat |
|---|---|
| Website publik | `http://localhost/muncak/` |
| Login admin | `http://localhost/muncak/admin/login.php` |
| Panduan booking | `http://localhost/muncak/pages/panduan-booking.php` |

## Struktur proyek

```text
muncak/
├── admin/            Panel pengelola (dashboard, gunung, jalur, kuota, booking,
│                     dokumen, laporan, akun)
├── assets/           CSS, JavaScript, gambar, font, Bootstrap, Remix Icon
├── config/           Konfigurasi aplikasi dan database
├── database/         Skema SQL, data awal, pembuat akun admin
├── deploy/           Salinan siap unggah untuk shared hosting
├── docs/             Analisis sistem, desain database, panduan deploy, audit UX
├── includes/         Header, navbar, footer, dan fungsi bersama
├── pages/            Halaman publik
├── proses/           Endpoint pemrosesan formulir
├── storage/          Data runtime (status percobaan login)
├── uploads/          Dokumen pendaki (tidak dapat diakses publik)
├── index.php         Beranda
├── sitemap.php       Sitemap XML dinamis
└── .htaccess         Routing, keamanan, dan cache aset
```

## Alur kerja pengelola

1. **Kuota** — buka tanggal pendakian per jalur. Tanpa langkah ini pengunjung
   tidak dapat memesan.
2. **Booking** — pantau pemesanan masuk dan periksa data peserta.
3. **Dokumen** — setujui atau tolak KTP, surat keterangan sehat, dan surat izin orang tua/wali.
4. **Booking** — ubah status menjadi **Dikonfirmasi** setelah dokumen wajib lengkap.
5. **Laporan** — rekap per periode dan unduh CSV.

Booking berstatus `menunggu` yang lebih tua dari 24 jam tidak lagi menahan kuota,
sehingga verifikasi sebaiknya dilakukan pada hari yang sama.

## Deployment

Panduan lengkap tersedia di [`docs/deploy-infinityfree.md`](docs/deploy-infinityfree.md).
Folder `deploy/muncak-hosting/` berisi salinan berkas yang perlu diunggah ke
`htdocs` hosting.

Hal yang perlu diperhatikan:

- Host database InfinityFree bukan `localhost`; gunakan host dari panel.
- Kredensial diubah langsung di `config/database.php` di server (satu file).
- Hapus `database/seed-admin.php` dan file SQL setelah instalasi.
- Tidak ada `mail()`, cron job, atau proses latar belakang.

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [Ringkasan website](docs/ringkasan-website-muncak.md) | Gambaran fitur, alur, dan cara pakai |
| [Analisis sistem](docs/analisis-sistem-muncak.md) | Kebutuhan, aktor, dan rancangan sistem |
| [Desain database](docs/desain-database-muncak.md) | Skema tabel dan aturan data |
| [Panduan deploy](docs/deploy-infinityfree.md) | Langkah unggah ke InfinityFree |
| [Audit kekurangan](docs/analisis-kekurangan.md) | Temuan audit dan prioritas perbaikan |

## Status dan rencana

- [x] Informasi gunung, jalur, peta, dan keselamatan
- [x] Pengecekan kuota dan pemesanan tiket
- [x] Unggah dan verifikasi dokumen pendaki
- [x] Panel admin, laporan, dan ekspor CSV
- [x] Panduan booking dan halaman 404 kustom
- [x] Pencatatan pembayaran manual (bukti transfer/QRIS + verifikasi admin)
- [x] Notifikasi tanpa API (tautan WhatsApp siap-kirim + panel tindakan)
- [x] Pencatatan nomor SIMAKSI dan tautan pengelola resmi
- [x] Riwayat perubahan status booking
- [x] Pengujian otomatis PHP CLI (`tests/run.php`)

## Catatan

MUNCAK adalah sarana informasi dan pencatatan pemesanan, **bukan penerbit izin
masuk kawasan**. SIMAKSI tetap diajukan ke pengelola taman nasional resmi.
Sebagian foto merupakan ilustrasi; atribusi lengkap ada di halaman
[Kredit foto](pages/kredit-foto.php).

## Lisensi

&copy; 2026 MUNCAK. Seluruh hak cipta dilindungi. Kode dan aset tidak boleh
digunakan ulang tanpa izin pemilik proyek.
