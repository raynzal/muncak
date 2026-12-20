# Deploy MUNCAK ke InfinityFree

Panduan deploy untuk hosting gratis **InfinityFree**. Ditulis berdasarkan batasan
nyata InfinityFree (PHP 8.3, MySQL 8/MariaDB, tanpa cron/SSH/`mail()`), dan
disesuaikan dengan arsitektur MUNCAK (PHP Native + PDO + MySQL, tanpa server 24/7).

---

## 1. Batasan InfinityFree yang memengaruhi MUNCAK

| Fitur InfinityFree | Dampak ke MUNCAK | Sudah diantisipasi? |
|---|---|---|
| PHP 8.3 (versi tidak bisa dipilih di paket gratis) | Kode memakai PHP 8.0+ saja | ✅ |
| MySQL 8.0 / MariaDB 11.4 | Skema memakai InnoDB + utf8mb4 | ✅ |
| **Tanpa cron job** | Kedaluwarsa booking dihitung logis, bukan cron | ✅ `BATAS_TUNGGU_JAM` |
| **Tanpa SSH / CLI** | Seed admin harus jalan lewat browser | ⏳ tahap admin |
| **Tanpa `mail()`** | Konfirmasi booking tampil di halaman, bukan email | ✅ desain |
| **Tanpa MySQL remote** | DB hanya dipakai website itu sendiri | ✅ |
| Web root = `htdocs` | Semua file di dalam `htdocs/`, folder lain dihapus otomatis | ✅ struktur |
| Batas file: PHP/HTML/JS ≤ 1 MB, `.htaccess` ≤ 10 kB, lainnya ≤ 10 MB | Semua file proyek jauh di bawah batas | ✅ |
| Sistem keamanan "hanya browser" (challenge JS) | Jangan mengakses situs lewat skrip/curl/uptime checker | ⚠️ perlu diingat |
| Full support `.htaccess` | Proteksi folder `config/`, `database/`, `uploads/` berjalan | ✅ |
| SSL gratis | Wajib diaktifkan agar cookie session aman | ⏳ langkah 7 |

---

## 2. Yang berbeda dibanding lokal (XAMPP)

| Hal | Lokal | InfinityFree |
|---|---|---|
| Folder web | `C:\xampp\htdocs\muncak` | `htdocs` di akun hosting |
| Host DB | `localhost` | `sqlXXX.infinityfree.com` (dari panel) |
| Nama DB | `db_muncak` | `if0_XXXXXXXX_muncak` |
| User DB | `root` | `if0_XXXXXXXX` |
| Password DB | kosong | dari panel |
| PHP | 8.5 (CLI) | 8.3 |

Tidak ada perubahan kode. **Hanya** `config/database.php` yang diubah.

---

## 3. Langkah deploy

### Langkah 1 — Siapkan akun
1. Daftar di `infinityfree.com` → buat akun hosting.
2. Pilih subdomain gratis (mis. `muncak.wuaze.com`) atau domain sendiri.
3. Catat dari Client Area: **domain**, **FTP host**, **FTP username**, **FTP password**.

### Langkah 2 — Unggah file
1. Control Panel → **File Manager** (atau FTP via FileZilla).
2. Masuk folder **`htdocs`** (bukan root akun).
3. Unggah isi proyek `muncak` sehingga `htdocs/index.php` ada langsung.
   - Jika mengunggah ZIP: unggah, lalu **Extract** di `htdocs`, kemudian hapus ZIP-nya.
   - Pastikan folder ini ikut terunggah: `assets/`, `config/`, `includes/`, `pages/`, `proses/`, `admin/`, `uploads/`, `database/`, `storage/`.
   - Pastikan file tersembunyi ikut: `.htaccess`, `uploads/dokumen-pendaki/.htaccess`, dan `uploads/bukti-bayar/.htaccess`.
   - Folder `docs/`, `tests/`, `scripts/`, dan `deploy/` tidak perlu diunggah.
4. Jangan mengunggah folder `.git` bila ada.

### Langkah 3 — Buat database
1. Control Panel → **MySQL Databases** → buat database, mis. `muncak`.
2. Catat hasilnya:
   - Host: `sqlXXX.infinityfree.com`
   - Nama database: `if0_XXXXXXXX_muncak`
   - User: `if0_XXXXXXXX`
   - Password: (buat saat itu)

### Langkah 4 — Impor skema dan data awal
1. Control Panel → **phpMyAdmin** → pilih database `if0_XXXXXXXX_muncak`.
2. Tab **Import** → pilih `database/schema.sql` → **Go**.
3. Pastikan muncul 11 tabel: `admin`, `booking`, `booking_status_log`,
   `dokumen`, `gunung`, `jalur`, `kuota`, `pembayaran`, `pengguna`, `peserta`,
   `ulasan`.
4. Tab **Import** lagi → pilih `database/seed-gunung-jateng.sql` → **Go**.
   File ini mengisi **15 gunung, 69 jalur, 2.083 jadwal kuota**, dan path foto.
   Tanpa langkah ini tabel tetap kosong: beranda dan halaman gunung/jalur
   tidak menampilkan apa pun meskipun file foto sudah diunggah.
5. Verifikasi lewat tab **SQL**:

```sql
SELECT COUNT(*) AS gunung FROM gunung;   -- harus 15
SELECT COUNT(*) AS jalur  FROM jalur;    -- harus 69
SELECT COUNT(*) AS kuota  FROM kuota;    -- harus 2083
```

### Langkah 5 — Isi kredensial
1. Buka `htdocs/config/database.php` di File Manager (Edit).
2. Ubah nilai di `MUNCAK_DB_CONFIG`:

```php
const MUNCAK_DB_CONFIG = [
    'host'    => 'sqlXXX.infinityfree.com',   // dari panel, bukan localhost
    'port'    => 3306,
    'name'    => 'if0_XXXXXXXX_muncak',
    'user'    => 'if0_XXXXXXXX',
    'pass'    => 'password-database-mu',
    'charset' => 'utf8mb4',
];
```

3. Simpan. Jangan commit file ini setelah mengisi password hosting; folder
   `config/` sudah ditolak dari browser oleh `.htaccess`.

### Langkah 6 — Buat akun admin
Tanpa SSH, akun admin dibuat lewat browser:

1. Buka `https://domainmu/database/seed-admin.php`.
2. Isi username, nama lengkap, dan password (minimal 8 karakter).
3. Setelah muncul "Akun admin berhasil dibuat", **hapus file
   `database/seed-admin.php`** dari hosting. `.htaccess` bawaan sudah memuat
   pengecualian `RewriteRule ^database/seed-admin\.php$ - [L]` agar skrip ini
   bisa dibuka; pengecualian itu tidak berbahaya dan boleh dibiarkan.

Skrip ini **menolak berjalan** bila tabel `admin` sudah terisi, jadi tidak bisa
menjadi pintu belakang. Password selalu disimpan sebagai hash `password_hash()`.

Setelah dihapus, `https://domainmu/database/seed-admin.php` harus menjadi
**403 Forbidden** (karena folder `database/` diproteksi).

### Langkah 7 — Aktifkan SSL
1. Control Panel → **Free SSL Certificates** → buat sertifikat untuk domain.
2. Tunggu status aktif, lalu akses situs lewat `https://`.
3. Tanpa HTTPS, cookie login admin tidak memakai flag `Secure`.

### Langkah 8 — Uji
Lihat checklist di bagian 5.

---

## 4. Update situs setelah deploy

1. Edit file **lokal** dulu → uji di XAMPP.
2. Unggah **hanya file yang berubah** lewat File Manager/FTP.
3. Untuk perubahan skema database: impor migrasi yang relevan lewat phpMyAdmin
   pada database yang sudah berisi data (jangan menimpa tabel):
   `database/migrasi-fitur-tambahan.sql` (pembayaran, riwayat status, SIMAKSI)
   lalu `database/migrasi-akun-ulasan.sql` (akun pendaki, ulasan, kolom
   `booking.pengguna_id`). Instalasi baru cukup memakai `database/schema.sql`.
4. Jangan menimpa `config/database.php` di hosting dengan versi lokal setelah
   kredensial hosting diisi.

---

## 5. Checklist uji pasca-deploy

- [ ] `https://domain/index.php` tampil, CSS & ikon termuat (bukan tampilan tanpa gaya)
- [ ] `https://domain/config/database.php` → **403 Forbidden**
- [ ] `https://domain/database/schema.sql` → **403 Forbidden**
- [ ] `https://domain/uploads/dokumen-pendaki/` → **403 Forbidden**
- [ ] `https://domain/storage/login/`, `https://domain/storage/rate/`, dan
      `https://domain/storage/reset/` → **403 Forbidden**
- [ ] `https://domain/deploy/` → **403 Forbidden** (folder ini tidak ikut diunggah)
- [ ] Favicon tampil di tab browser (bukan ikon kosong)
- [ ] Halaman gunung & cek kuota terbuka tanpa error
- [ ] Booking uji: kode booking muncul, sisa kuota berkurang 1 kali (bukan 2)
- [ ] Upload dokumen uji (≤ 2 MB) berhasil; file tidak berubah nama asli di publik
- [ ] Login admin berhasil, refresh tetap login
- [ ] Login gagal menampilkan pesan generik (bukan "username tidak ditemukan")
- [ ] Logout hanya lewat tombol Keluar (POST), bukan tautan GET
- [ ] Sebelum dibuat akun: `database/seed-admin.php` terbuka (bukan 403)
- [ ] `database/seed-admin.php` sudah dihapus setelah akun admin dibuat
- [ ] Booking uji bisa dikonfirmasi/ditolak dari Admin > Booking
- [ ] Dokumen bisa disetujui/ditolak dan diunduh lewat Admin > Dokumen (bukan URL langsung)
- [ ] Admin > Laporan menampilkan rekap dan CSV terunduh
- [ ] Halaman admin tanpa login → dialihkan ke `admin/login.php`
- [ ] Koneksi DB gagal diuji: pesan ramah, tanpa detail query/path
- [ ] Daftar akun pendaki di `pages/daftar.php` berhasil, halaman akun menampilkan
      pesanan + checklist dokumen wajib (disetujui/diperiksa/ditolak/belum)
- [ ] Detail gunung: form ulasan muncul hanya untuk akun dengan pesanan selesai;
      ulasan terkirim tampil dan rating gunung ikut berubah
- [ ] Tiket QR terbuka dari halaman konfirmasi; `pages/verifikasi.php?kode=...`
      hanya menampilkan gunung/jalur/tanggal/jumlah/status (tanpa nama, email, telepon)
- [ ] Tombol mode gelap mengubah tema dan pilihannya bertahan setelah refresh
- [ ] Cek kuota menampilkan kalender ketersediaan 30 hari yang bisa diklik
- [ ] Admin > Kuota: "Isi kuota rentang tanggal" menambah banyak baris sekaligus
- [ ] Admin > Booking/Dokumen/Pembayaran: aksi massal (setujui/tolak/konfirmasi)
      bekerja dan menolak bila alasan penolakan kosong
- [ ] Admin > Kelola admin (superadmin): tambah admin, buat tautan reset, lalu
      reset password lewat `admin/reset-password.php?token=...` → tautan mati setelah dipakai
- [ ] Tautan "Sewa perlengkapan" di beranda/footer membuka situs mitra di tab baru

---

## 6. Jika ada masalah

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| "Layanan sedang tidak tersedia" | Kredensial DB salah | Pastikan host `sqlXXX...`, bukan `localhost` |
| `Unknown MySQL server host` | Host DB keliru | Salin ulang dari panel MySQL Databases |
| `Access denied for user` | User/password/prefix salah | User wajib `if0_XXXXXXXX` |
| Halaman putih / HTTP 500 | `.htaccess` memakai direktif yang ditolak | Hapus blok `<IfModule mod_headers.c>` lalu uji lagi |
| CSS tidak termuat | `assets/vendor/` tidak terunggah | Unggah ulang folder `assets/` |
| Login admin gagal / logout sendiri | Situs diakses via `http://` atau domain berbeda (www vs non-www) | Aktifkan SSL, pakai satu bentuk domain |
| "Sesi kedaluwarsa" saat submit | Halaman lama dibuka ulang setelah lama | Muat ulang halaman, submit ulang |
| Upload dokumen gagal | Folder `uploads/dokumen-pendaki/` tidak ada | Buat folder di `htdocs` lewat File Manager |
| Perubahan tidak muncul | Cache browser | Hard refresh (Ctrl+F5) |

---

## 7. Catatan operasional untuk expo

- Akun gratis bisa dinonaktifkan bila dianggap tidak aktif/tidak dipakai. **Jangan
  menunggu hari-H** untuk deploy pertama; unggah dan uji minimal H-3.
- Simpan cadangan di laptop: ZIP proyek + ekspor SQL terbaru. Bila akun bermasalah,
  deploy ulang ke akun baru hanya butuh ±15 menit.
- Sistem keamanan InfinityFree memblokir akses non-browser: jangan memakai
  uptime-monitor/curl untuk "menghangatkan" situs, dan jangan mengandalkan situs
  ini sebagai API untuk aplikasi lain.
- Untuk demo di stan: siapkan juga XAMPP di laptop sebagai cadangan bila internet
  bermasalah. Seluruh fitur berjalan lokal tanpa layanan eksternal.

---

## 8. Catatan unggah gambar gunung

Foto gunung diunggah admin ke folder **`assets/img/gunung/`** (dibuat otomatis
oleh aplikasi bila belum ada). Yang perlu diperhatikan saat deploy:

- Pastikan folder `assets/img/` dapat ditulis (umumnya sudah 755 di InfinityFree).
- Batas ukuran gambar: **2 MB** (validasi server), format JPG/PNG/WebP.
- Nama file diacak, sehingga nama asli tidak pernah tampil di URL.
- Mengganti foto akan menghapus file lama di folder yang sama.
- Ikutkan folder `assets/img/gunung/` saat deploy (boleh kosong) agar hak akses
  folder sudah benar sejak awal.

---

## 9. Foto gunung (lisensi & unggahan)

- Foto bawaan berada di `assets/img/gunung/` dan berasal dari **Wikimedia Commons**
  (CC BY, CC BY-SA, CC0, public domain). Atribusi lengkap ada di
  `config/kredit-foto.php` dan tampil di halaman **Kredit foto** (tautan di footer)
  serta keterangan di halaman detail gunung.
- Ikutkan folder `assets/img/gunung/` dan `config/kredit-foto.php` saat deploy.
- Bila mengganti foto lewat panel admin, **hapus baris atribusinya** di
  `config/kredit-foto.php` agar tidak mencantumkan kredit yang salah.
- Gunung tanpa foto akan menampilkan gradien placeholder (bukan gambar rusak).

---

## 10. Persiapan wajib sebelum unggah

Bagian ini merangkum hal yang harus benar agar deploy pertama tidak berakhir
dengan halaman rusak.

**Tidak ada aset dari domain luar.** AOS (animasi scroll) kini disimpan lokal di
`assets/vendor/aos/`, sama seperti Bootstrap dan Remix Icon. Header
`Content-Security-Policy` di `.htaccess` memblokir skrip/gaya dari domain lain,
jadi jangan menambahkan CDN tanpa mengubah header itu.

**Folder yang harus dapat ditulis** (dibuat otomatis bila belum ada, tapi lebih
aman disiapkan):

- `storage/login/` untuk status percobaan login admin & pendaki.
- `storage/rate/` untuk pembatasan laju request publik.
- `storage/reset/` untuk token reset password admin (hanya hash).
- `uploads/dokumen-pendaki/` untuk dokumen pendaki.
- `assets/img/gunung/` untuk foto yang diunggah admin.

Bila folder ini tidak bisa ditulis, login admin tetap jalan tetapi pembatasan
percobaan login dan pembatasan laju tidak tersimpan.

**Paket deploy:** `deploy/muncak-hosting/` adalah salinan siap unggah dan
`deploy/muncak-hosting.zip` adalah versi kompaknya. Keduanya tidak ikut terpakai
saat situs berjalan lokal (diblokir `.htaccess`), dan tidak boleh diunggah ke
hosting. Yang diunggah adalah isi `deploy/muncak-hosting/` ke `htdocs`.

**Membuat ulang paket** setelah mengubah kode:

1. Salin file yang berubah ke `deploy/muncak-hosting/`.
2. Hapus `deploy/muncak-hosting.zip`, lalu buat ulang dari isi folder itu.
3. Pastikan `config/database.php` masih berisi nilai lokal/default, bukan password hosting.

**Sesudah akun admin dibuat:** hapus `database/seed-admin.php` dari hosting.

**Bobot halaman:** foto gunung sudah diperkecil ke maksimal 1200 px
(sekitar 2 MB total). Bila menambah foto baru lewat panel admin, kompres dulu
sebelum diunggah; validator server hanya membatasi 2 MB per berkas, bukan
memperkecil gambar secara otomatis.
