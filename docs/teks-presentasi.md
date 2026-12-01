# MUNCAK — Teks Presentasi

Naskah untuk 13 slide di `docs/slides-muncak.pptx`. Estimasi durasi: 9–10 menit
presentasi + 3 menit demo + 5 menit tanya jawab. Kalimat dalam tanda kutip
bisa dibaca apa adanya; bagian **Demo** opsional kalau waktu terbatas.

---

## Slide 1 — Judul

**Tampilkan:** slide judul + foto gunung.

> "Selamat pagi/sore. Hari ini saya akan memperkenalkan MUNCAK, sebuah platform
> informasi wisata alam dan pemesanan pendakian gunung. Singkatnya, MUNCAK
> menyatukan tiga hal yang selama ini terpisah: informasi gunung dan jalur,
> pengecekan kuota, serta proses pemesanan tiket. Aplikasi ini dibangun dengan PHP
> Native dan MySQL, dan bisa dijalankan baik di XAMPP maupun di shared hosting."

**Transisi:** "Kenapa proyek ini perlu dibuat? Saya akan mulai dari masalahnya."

---

## Slide 2 — Latar belakang

**Tampilkan:** empat kotak masalah.

> "Ada empat masalah yang kami lihat. Pertama, informasi gunung, jalur, dan kuota
> tersebar di banyak tempat, jadi pendaki harus membuka beberapa sumber. Kedua,
> kuota biasanya dicek manual, padahal angkanya berubah setiap hari. Ketiga,
> data peserta dan dokumen wajib sering dikirim ulang lewat chat. Keempat,
> pengelola tidak punya alur yang jelas untuk menyetujui atau menolak booking.
> Jadi kebutuhannya bukan sekadar website profil, tetapi sistem yang mengatur
> seluruh alur dari awal sampai verifikasi."

**Transisi:** "Solusinya kami rangkum dalam satu kalimat: satu pintu untuk semua."

---

## Slide 3 — Solusi

**Tampilkan:** tiga kolom: pendaki, pengelola, sistem.

> "MUNCAK menjadi satu pintu bagi tiga pihak. Pendaki bisa mencari gunung dan
> jalur, mengecek kuota harian, memesan tiket, mengunggah dokumen, dan memantau
> status. Pengelola mendapat panel admin untuk mengelola data induk, membuka
> kuota, memverifikasi booking, memeriksa dokumen, dan mengunduh laporan.
> Di sisi sistem, semua data terpusat di MySQL, tidak bergantung layanan
> eksternal, dan tetap aman karena sesi serta CSRF sudah dijaga."

**Transisi:** "Mari kita lihat fitur untuk pendaki lebih dekat."

---

## Slide 4 — Fitur untuk pendaki

**Tampilkan:** dua kolom: jelajahi dan pesan & pantau.

> "Untuk pencarian informasi, tersedia profil 15 gunung beserta kredit foto,
> 69 jalur dengan jarak, estimasi waktu, dan tingkat kesulitan, peta sketsa yang
> dibuat dari koordinat asli, status jalur buka atau tutup, panduan keselamatan,
> serta panduan booking enam langkah.
> Untuk proses pemesanan, pendaki bisa mengecek kuota tanpa memuat ulang halaman,
> mengisi hingga sepuluh peserta dalam satu booking, mendapat kode booking unik
> dengan token idempotensi sehingga klik ganda tidak membuat dua pesanan,
> mengunggah KTP, surat sehat, dan surat izin, lalu mengecek status cukup dengan
> kode booking dan email. Ada juga template surat izin yang bisa dicetak."

**Demo opsional:** buka `http://localhost/muncak/`, lalu tunjukkan menu Gunung,
Jalur, dan halaman Cek Kuota.

**Transisi:** "Di balik halaman publik, ada panel pengelola."

---

## Slide 5 — Panel admin

**Tampilkan:** dua kolom: data induk dan operasional.

> "Panel admin dibagi menjadi dua bagian. Untuk data induk, pengelola bisa
> melihat dashboard ringkasan, menambah atau mengubah gunung, mengunggah foto
> dan koordinat peta, mengatur jalur serta statusnya, dan membuka kuota per jalur
> dan tanggal. Ada dua peran: superadmin untuk data induk, dan admin untuk
> verifikasi.
> Untuk operasional harian, ada daftar booking yang bisa disaring dan dicari,
> perubahan status berjenjang, pengeditan data peserta, persetujuan atau
> penolakan dokumen dengan catatan, unduhan berkas yang hanya bisa lewat admin,
> dan rekap periode dengan ekspor CSV yang aman dari formula injection."

**Transisi:** "Alur ini saya rangkum dalam enam langkah."

---

## Slide 6 — Alur pemesanan

**Tampilkan:** enam langkah berurutan.

> "Alurnya begini: pendaki memilih gunung, jalur, dan tanggal; lalu mengecek sisa
> kuota; mengisi data pemesan dan peserta; setelah formulir dikirim, sistem
> langsung menampilkan kode booking berformat MNC diikuti delapan karakter;
> pendaki membuka halaman konfirmasi untuk mengunggah dokumen wajib; akhirnya
> admin memverifikasi dan status berubah menjadi dikonfirmasi.
> Yang perlu ditekankan: kode booking dan email harus disimpan, karena keduanya
> adalah kunci untuk membuka status. Selama masih menunggu, pemesanan bisa
> dibatalkan sendiri dari halaman konfirmasi."

**Transisi:** "Berikut tampilan yang dihasilkan."

---

## Slide 7 — Tampilan publik

**Tampilkan:** tiga tangkapan layar: beranda, cek kuota, peta.

> "Ini beranda MUNCAK. Ada foto gunung dengan efek parallax, statistik yang
> diambil langsung dari database, tiga gunung paling diminati, dan tips sebelum
> berangkat. Di halaman cek kuota, pendaki memilih jalur dan tanggal, lalu
> melihat kuota, jumlah terdaftar, dan sisa. Ada juga tabel empat belas hari
> ke depan dan tombol segarkan yang bekerja tanpa memuat ulang halaman.
> Terakhir, peta menampilkan posisi gunung dari koordinat asli memakai SVG, jadi
> tidak memerlukan layanan peta eksternal atau API key."

**Demo opsional:** tunjukkan tombol **Segarkan** di halaman cek kuota, lalu
klik satu gunung di peta untuk membuka detailnya.

**Transisi:** "Sedangkan ini tampilan untuk pengelola."

---

## Slide 8 — Panel admin

**Tampilkan:** tiga tangkapan layar: dashboard, booking, dokumen.

> "Dashboard admin merangkum jumlah gunung, jalur, kuota mendatang, dan booking
> yang menunggu verifikasi. Di halaman Booking, pengelola bisa menyaring
> pemesanan, membuka detail peserta, dan mengubah status. Di halaman Dokumen,
> setiap berkas bisa disetujui atau ditolak, lengkap dengan catatan bila ditolak.
> Admin tidak bisa mengonfirmasi booking sebelum dokumen wajib terunggah dan
> disetujui — aturan ini dipaksa oleh sistem, bukan hanya oleh tombol."

**Demo opsional:** buka `http://localhost/muncak/admin/login.php`, tunjukkan
dashboard dan satu data booking beserta status dokumennya.

**Transisi:** "Semua halaman ini berjalan di atas arsitektur yang sederhana."

---

## Slide 9 — Arsitektur & teknologi

**Tampilkan:** diagram browser → PHP + PDO → MySQL → halaman/CSV.

> "Arsitekturnya linear: browser pendaki atau admin mengirim request ke PHP
> Native, PHP mengakses MySQL lewat PDO dengan prepared statements, lalu hasilnya
> dikembalikan sebagai halaman HTML atau file CSV. Teknologinya sengaja dipilih
> yang tersedia di hosting murah: PHP 8 tanpa framework, MySQL atau MariaDB,
> Bootstrap 5 dan Remix Icon yang dimuat lokal, serta JavaScript vanilla.
> Tidak ada Node.js, React, Docker, cron, WebSocket, mail, atau API eksternal.
> Semua fitur inti selesai dalam satu request PHP biasa, sehingga aplikasi bisa
> dipindahkan dari XAMPP ke shared hosting tanpa mengubah arsitektur."

**Transisi:** "Karena sistem mengelola data pendaki, kontrol keamanan menjadi bagian penting."

---

## Slide 10 — Keamanan & aturan bisnis

**Tampilkan:** dua kolom.

> "Di sisi keamanan, seluruh query memakai prepared statements dan output
> di-escape untuk mencegah XSS. Setiap formulir POST, termasuk logout, memiliki
> token CSRF. Password disimpan dengan password_hash, sesi memakai HttpOnly dan
> SameSite serta berakhir setelah 120 menit tanpa aktivitas. Percobaan login
> dibatasi per username dan alamat IP: lima kali gagal menghasilkan jeda lima
> menit, sepuluh kali gagal jeda tiga puluh menit — dan karena datanya disimpan
> di file, menghapus cookie tidak mengulang jatah. Upload divalidasi berdasarkan
> tipe berkas asli dan ukuran, serta disimpan dengan nama acak.
> Di sisi aturan bisnis, booking menunggu yang lebih tua dari 24 jam tidak lagi
> menahan kuota. Konfirmasi hanya boleh dilakukan bila KTP, surat sehat, dan
> surat izin sudah lengkap. Pemesanan dibatasi maksimal dua yang aktif per email
> dengan jeda 45 detik, dan ekspor CSV diamankan dari formula injection."

**Transisi:** "Dengan aturan tersebut, berikut kondisi data yang kami siapkan."

---

## Slide 11 — Kondisi basis data

**Tampilkan:** angka 15, 69, 2.083, 7 dan status booking.

> "Saat ini basis data berisi 15 gunung, 69 jalur pendakian, 2.083 jadwal kuota,
> dan tujuh tabel: admin, gunung, jalur, kuota, booking, peserta, dan dokumen.
> Status booking terdiri dari menunggu verifikasi, dikonfirmasi, selesai, ditolak,
> dibatalkan, dan kedaluwarsa. Untuk Merbabu, kuota mengikuti data resmi pengelola:
> Selo 578, Suwanting 164, dan Thekelan 118 pendaki per hari. Jalur lain memakai
> kuota default 30, dengan sebagian jadwal dalam status tutup."

**Catatan presenter:** angka di slide ini adalah data seed; sebutkan sebagai
"data awal untuk uji coba", bukan data produksi.

**Transisi:** "Terakhir, saya sampaikan bagaimana aplikasi ini dipasang di hosting."

---

## Slide 12 — Deployment InfinityFree

**Tampilkan:** langkah unggah dan checklist.

> "Untuk deployment, targetnya InfinityFree. Langkahnya: buat akun dan subdomain,
> unggah isi folder deploy ke htdocs, buat database MySQL dari panel, import
> schema.sql lalu seed gunung, isi koneksi di config/database.php dengan host
> database dari panel, buat akun admin lewat skrip sekali pakai lalu hapus skrip
> itu, dan aktifkan SSL gratis. Karena SSL aktif, cookie memakai flag Secure.
> Sebelum dinyatakan selesai, kami memeriksa CSS dan ikon termuat, folder sensitif
> mengembalikan 403, satu booking uji mengurangi kuota, upload dokumen berhasil,
> login admin tetap bertahan setelah refresh, laporan dan CSV berfungsi, serta
> skrip pembuat admin sudah dihapus."

**Transisi:** "Itu ringkasan seluruh sistem. Terima kasih."

---

## Slide 13 — Terima kasih / Q&A

> "MUNCAK siap dijalankan di XAMPP maupun shared hosting PHP dan MySQL. Saya
> sudah menyampaikan masalahnya, solusinya, fitur untuk pendaki dan pengelola,
> alur pemesanan, arsitektur, keamanan, data awal, dan langkah deployment.
> Terima kasih atas perhatiannya. Silakan ada pertanyaan."

---

## Persiapan demo 3 menit

1. Pastikan Apache + MySQL di XAMPP sudah **Start**, dan database `db_muncak`
   sudah di-import dari `database/schema.sql` serta `database/seed-gunung-jateng.sql`.
2. Buka `http://localhost/muncak/` — tunjukkan hero dan statistik.
3. Buka **Gunung → salah satu detail** — tunjukkan profil, persyaratan, jalur,
   dan tautan resmi.
4. Buka **Cek Kuota** — pilih jalur dan tanggal, lalu klik **Segarkan**.
5. Buka **Booking** — tunjukkan formulir pemesan dan blok peserta, tetapi tidak
   perlu menyimpan data uji jika tidak ingin mengubah kuota.
6. Buka `admin/login.php` — tunjukkan dashboard, lalu logout.
7. Tutup dengan mengingatkan: **MUNCAK bukan penerbit SIMAKSI**.

## Calon pertanyaan dan jawaban singkat

**"Apakah ini izin masuk kawasan?"**
Bukan. MUNCAK hanya informasi dan pencatatan pemesanan. SIMAKSI tetap diajukan
ke pengelola taman nasional resmi.

**"Kenapa tidak pakai Laravel atau framework lain?"**
Karena target hosting shared tanpa akses CLI/Composer. PHP Native lebih sederhana,
mudah dipindahkan, dan tidak menambah dependency.

**"Bagaimana kuota tidak overbooking?"**
Saat menyimpan booking, baris kuota dikunci dengan transaksi dan `SELECT ...
FOR UPDATE`. Jumlah terpakai dihitung dari booking aktif, bukan penghitung manual.
Booking menunggu yang lewat 24 jam tidak dihitung.

**"Kenapa tidak ada notifikasi email?"**
Hosting gratis memblokir `mail()`. Status sengaja ditampilkan di halaman konfirmasi
memakai kode booking dan email.

**"Bagaimana kalau kode booking hilang?"**
Tidak ada pemulihan otomatis lewat email. Pengelola dapat mencari pemesanan lewat
nama, email, atau telepon di halaman Booking admin.

**"Apakah bisa dipakai gunung atau jalur lain?"**
Bisa. Data gunung, jalur, dan kuota dikelola dari panel admin, sehingga sistem
tidak dikunci ke satu gunung.

**"Apa yang belum ada?"**
Pembayaran online, notifikasi otomatis, integrasi SIMAKSI resmi, riwayat perubahan
status booking, dan pengujian otomatis. Semua itu sengaja tidak dimasukkan agar
sesuai batasan hosting dan tahap pengerjaan.
