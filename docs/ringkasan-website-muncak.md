# MUNCAK — Ringkasan Website

Platform informasi wisata alam dan pendakian gunung, sekaligus sistem pemesanan
tiket pendakian. Dibangun dengan PHP Native + MySQL (PDO) + Bootstrap 5.

Skala saat ini: 38 berkas PHP (±8.000 baris), 1.546 baris CSS, 141 baris
JavaScript, 15 gunung, 69 jalur pendakian, 15 foto, dan 42 jadwal kuota.

## 1. Halaman Publik (12 halaman)

1. Beranda — foto gunung dengan efek parallax, statistik langsung dari database,
   tiga gunung paling diminati, tips pendaki sebelum berangkat.
2. Daftar gunung — 15 kartu berfoto, saringan kategori (Gunung Tinggi, Dataran
   Tinggi Dieng, Menengah & Ramah Pemula), dan pencarian.
3. Detail gunung — profil, deskripsi, persyaratan, tautan resmi pengelola,
   daftar jalur, kredit foto, dan tombol memesan.
4. Jalur pendakian — tabel 69 jalur: titik awal, jarak, estimasi waktu, tingkat
   kesulitan, status buka/tutup, dan jumlah kuota mendatang; bisa disaring per
   gunung dan dicari.
5. Peta — sketsa SVG dari koordinat asli 15 gunung, dengan 15 penanda bernomor
   dan daftar penanda; tidak membutuhkan layanan peta eksternal.
6. Cek kuota — pilih jalur dan tanggal, tampil angka kuota, terdaftar, dan sisa;
   ada tabel 14 tanggal mendatang serta tombol "Segarkan" tanpa memuat ulang halaman.
7. Booking — formulir pemesan dan blok peserta berulang (nama, NIK 16 angka,
   jenis kelamin, kontak darurat), dengan ringkasan kuota dan biaya.
8. Panduan booking — enam langkah pemesanan (pilih jalur, cek kuota, isi data,
   simpan kode, unggah dokumen, tunggu verifikasi), tabel dokumen wajib/opsional,
   arti setiap status, dan ringkasan aturan.
9. Konfirmasi — dibuka dengan kode booking + email, menampilkan status, unggah
   KTP dan surat sehat, serta tombol membatalkan pemesanan.
10. Informasi keselamatan — lima bagian: sebelum berangkat, fisik dan perlengkapan,
    air/cuaca/rute, menjaga kawasan, dan keadaan darurat.
11. Kredit foto — atribusi 15 foto: 5 foto Wikimedia Commons berlisensi dan
    10 ilustrasi berlabel jelas.
12. Halaman 404 — halaman galat buatan sendiri dengan empat jalan keluar.

## 2. Alur Pemesanan (inti sistem)

Detail gunung → cek kuota → isi formulir booking → dapat kode MNC-XXXXXXXX →
unggah dokumen → admin memverifikasi → status berubah menjadi dikonfirmasi.

Pengamanan yang sudah tertanam:
- Anti over-booking: transaksi database dengan kunci baris (SELECT ... FOR UPDATE).
- Kuota dihitung dari jumlah peserta booking aktif, bukan penghitung manual,
  sehingga tidak bisa melenceng.
- Batas tunggu 24 jam: pemesanan yang tidak diverifikasi otomatis tidak lagi
  menahan kuota.
- Batas per email: maksimal 2 pemesanan aktif dan jeda 45 detik antar pemesanan.
- Token idempotensi: klik ganda tidak membuat dua pemesanan.
- Dokumen wajib diperiksa server sebelum admin boleh mengonfirmasi.
- Dokumen dapat dilekatkan ke peserta tertentu (KTP per orang).

## 3. Panel Admin (9 halaman)

1. Dashboard — ringkasan jumlah gunung, jalur, kuota, dan booking menunggu.
2. Gunung — tambah/ubah data, unggah foto, koordinat peta, aktif/nonaktif.
3. Jalur — tambah/ubah jalur dan buka/tutup jalur.
4. Kuota — membuka kuota per jalur dan tanggal, memantau terpakai dan sisa.
5. Booking — daftar berpaginasi (25 baris), saringan status/gunung, pencarian,
   detail, perubahan status berjenjang, edit data peserta, tandai kedaluwarsa massal.
6. Dokumen — verifikasi setujui/tolak dengan catatan, unduh berkas secara aman.
7. Laporan — rekap per periode dan ekspor CSV yang aman dari formula injection.
8. Akun saya — mengganti password sendiri.
9. Hak akses dua peran: superadmin untuk data induk, admin untuk verifikasi.

## 4. Keamanan

- PDO prepared statement di seluruh query; output selalu di-escape.
- CSRF token di setiap pengiriman formulir, termasuk logout.
- Password disimpan dengan password_hash; sesi HttpOnly + SameSite + rotasi,
  berakhir otomatis setelah 120 menit tanpa aktivitas.
- Pembatasan percobaan login per akun dan alamat IP: 5 gagal → jeda 5 menit,
  10 gagal → jeda 30 menit; menghapus cookie tidak mengembalikan jatah.
- Unggahan divalidasi tipe berkas sebenarnya (finfo), ukuran, dan nama acak.
- Dokumen pendaki hanya bisa diunduh lewat halaman admin, tidak bisa diakses publik.
- Folder config, includes, database, docs, uploads, dan storage ditolak dari browser.
- Header keamanan dan noindex pada area admin.

## 5. SEO dan Performa

- robots.txt dan sitemap.xml dinamis (23 URL).
- Open Graph dan canonical di setiap halaman publik.
- Aset memakai versi file dan cache 7–30 hari; gambar dimuat bertahap dengan
  ukuran tetap agar tata letak tidak bergeser.
- Animasi menghormati pengaturan "kurangi gerakan" pada perangkat pengunjung.

## 6. Aksesibilitas

- Label aksesibel pada semua tombol ikon dan kolom formulir.
- Teks alternatif deskriptif pada gambar.
- Area sentuh minimal 44px pada perangkat sentuh.
- Kontras teks aksen dinaikkan dari 2,75:1 menjadi di atas 5:1.

## 7. Data dan Konten

- 15 gunung Jawa Tengah: 6 gunung tinggi, 4 kawasan Dieng, 5 menengah/ramah pemula.
- 69 jalur pendakian; 15 gunung semuanya memiliki foto.
- Data Gunung Merbabu mengikuti situs resmi Balai Taman Nasional Gunung Merbabu,
  termasuk kuota 578 (Selo), 164 (Suwanting), dan 118 (Thekelan) pendaki per hari.
- 42 jadwal kuota disiapkan untuk uji coba pemesanan.

## 8. Dokumentasi

- Analisis sistem, desain database, audit kekurangan (P0–P2), dan data resmi Merbabu.
- Panduan deploy InfinityFree.
- Audit UX visual: 19 halaman, 57 tangkapan layar, 3 klaster masalah diperbaiki.

## 9. Yang Belum Ada

- Pembayaran online dan notifikasi email/WhatsApp otomatis.
- Penerbitan SIMAKSI resmi (izin tetap dari pengelola taman nasional).
- Riwayat perubahan status booking (memerlukan tabel baru).
- Paginasi tabel admin dan paket deploy yang sudah diuji di hosting.

## 10. Teknologi

PHP Native 8, MySQL/MariaDB, PDO, Bootstrap 5, Remix Icon, JavaScript vanilla.
Tanpa framework, tanpa Node.js, tanpa cron, tanpa server 24 jam — dapat dijalankan
di XAMPP maupun shared hosting PHP + MySQL.

## 11. Cara Pakai Website

### Untuk pengunjung (pendaki)
1. Buka beranda, lalu pilih menu **Gunung** untuk melihat daftar gunung, atau **Jalur** untuk
   melihat seluruh jalur beserta titik awalnya.
2. Buka halaman detail gunung untuk membaca deskripsi, persyaratan, dan jalur yang tersedia.
3. Klik **Cek kuota**: pilih jalur, tentukan tanggal, lalu lihat sisa kuota. Angka bisa
   disegarkan tanpa memuat ulang halaman.
4. Klik **Pesan** untuk membuka formulir. Isi data pemesan, lalu isi data setiap peserta
   (nama sesuai identitas, NIK 16 angka, jenis kelamin, kontak darurat).
5. Kirim formulir. Sistem memberi **kode booking** berformat MNC-XXXXXXXX. Simpan kode ini
   beserta email yang dipakai, karena keduanya diperlukan untuk membuka status pemesanan.
6. Buka halaman **Konfirmasi**, masukkan kode + email, lalu unggah **KTP** dan
   **surat keterangan sehat** (PDF/JPG/PNG, maksimal 2 MB per berkas).
7. Tunggu verifikasi pengelola. Status akan berubah menjadi dikonfirmasi atau ditolak
   beserta alasannya. Selama masih menunggu, pemesanan bisa dibatalkan sendiri dari
   halaman konfirmasi.

Hal penting: pemesanan di MUNCAK bukan izin masuk kawasan. SIMAKSI tetap harus diajukan
ke pengelola taman nasional (untuk Merbabu melalui tngunungmerbabu.org).

### Untuk pengelola (admin)
1. Masuk melalui halaman **Masuk Admin** (menu di bagian bawah halaman).
2. Buka **Kuota** untuk membuka tanggal pendakian: pilih jalur, tanggal, jumlah kuota,
   lalu simpan dengan status buka. Tanpa langkah ini, pengunjung tidak bisa memesan.
3. Pantau **Booking** untuk melihat pemesanan masuk, membuka detail, memperbaiki data
   peserta, dan mengubah status. Konfirmasi hanya bisa dilakukan setelah KTP dan surat
   sehat masuk.
4. Periksa **Dokumen**: setujui atau tolak setiap berkas, dengan catatan bila ditolak.
5. Buka **Laporan** untuk rekap per periode dan mengunduh CSV untuk arsip.
6. Kelola isi website lewat **Gunung** dan **Jalur** (tambah/ubah, unggah foto, atur
   koordinat peta, buka/tutup jalur).
7. Ganti password sendiri di **Akun saya**.

### Kalau kode booking hilang
Tidak ada pemulihan lewat email karena sistem tidak mengirim surel. Hubungi pengelola;
admin dapat mencari pemesanan lewat nama, email, atau nomor telepon di halaman Booking.
