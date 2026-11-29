# Analisis Sistem MUNCAK

> Dokumen ini adalah **analisis sistem**, bukan spesifikasi final dan bukan kode.
> Tidak ada database, tabel, query, atau implementasi yang dibuat pada tahap ini.
> Entitas dan relasi di sini masih **kandidat** dan akan difinalkan pada tahap
> desain database terpisah.
>
> Status: Task 02 — Analisis Sistem
> Teknologi acuan: PHP Native, MySQL/MariaDB, PDO, HTML5, CSS3, Bootstrap 5,
> Vanilla JavaScript. Target: XAMPP dan shared hosting PHP + MySQL.

---

## 0. Ringkasan Eksekutif

MUNCAK adalah platform informasi wisata alam dan pendakian gunung dengan dua
bagian terpisah:

1. **Situs pengunjung** — informasi gunung, jalur, persyaratan, kuota, serta
   alur pemesanan (booking) yang menghasilkan kode dan bukti booking.
2. **Admin panel** — pengelolaan master data (gunung, jalur, kuota), pemrosesan
   booking, verifikasi dokumen, dan laporan.

Prinsip desain yang dipilih:

- **Sederhana dan dapat di-deploy di shared hosting.** Semua proses berjalan
  pada request PHP biasa + MySQL. Tidak ada background worker, WebSocket, atau
  cron wajib.
- **Kuota dihitung secara transaksional** di database, bukan hanya di browser,
  untuk mencegah over-booking.
- **Dokumen pendaki tidak dapat diakses publik langsung**, disajikan melalui
  skrip PHP yang memeriksa hak akses.
- **Semua data sensitif (kredensial DB, password) tidak pernah masuk ke frontend.**
- **API eksternal bersifat opsional**, fitur inti tetap berjalan tanpanya.

---

## A. Ringkasan Sistem MUNCAK

| Aspek | Keputusan analisis |
|---|---|
| Jenis aplikasi | Website informasi + pemesanan (server-rendered PHP) |
| Dua area | Publik (pengunjung) dan Admin (login) |
| Model data inti | Gunung → Jalur → Kuota per tanggal → Booking → Peserta → Dokumen |
| Sumber kebenaran kuota | Database (transaksi), bukan angka di halaman |
| Autentikasi | Admin: session + password hash. Pengunjung: kode booking + kontak (tanpa akun wajib) |
| Pembayaran | **Di luar cakupan awal** (booking → verifikasi admin), agar tidak butuh gateway eksternal |
| Notifikasi | Ditampilkan di halaman (flash message); email/WA bersifat opsional, bukan inti |

**Keputusan penting:** pada tahap awal pengunjung **tidak wajib membuat akun**.
Status dan bukti booking diakses memakai **kode booking + email/nomor telepon**
yang dipakai saat memesan. Ini menyederhanakan sistem dan menghindari kebutuhan
verifikasi email/OTP. Akun pengunjung dapat dipertimbangkan belakangan.

---

## B. Target Pengguna

1. **Pengunjung / calon pendaki**
   - Mencari gunung dan jalur, membaca persyaratan, mengecek kuota.
   - Melakukan booking untuk diri sendiri dan kelompok.
   - Mengunggah dokumen, memantau status, mengunduh bukti booking.

2. **Pemesan (ketua rombongan)**
   - Mengisi data pemesan dan data seluruh peserta.
   - Bertanggung jawab atas kelengkapan dokumen.

3. **Admin / pengelola**
   - Mengelola gunung, jalur, dan kuota.
   - Memverifikasi booking dan dokumen.
   - Mengubah status booking dan melihat laporan.

4. **Petugas verifikasi (opsional, peran admin)**
   - Hanya memeriksa dokumen dan mengubah status booking.
   - Dapat diwujudkan sebagai kolom peran (`role`) pada admin, bukan sistem
     izin kompleks.

---

## C. Analisis Fitur Website Pengunjung

Untuk setiap halaman dijelaskan: tujuan, informasi, fitur, input, data database,
hubungan antarhalaman, dan kondisi bila data belum tersedia.

### C.1 Beranda (`index.php`)
- **Tujuan:** memperkenalkan MUNCAK dan mengarahkan ke daftar gunung.
- **Informasi:** hero/jumbotron, ringkasan platform, gunung unggulan/populer,
  langkah singkat "cara booking", tautan cek kuota, info keselamatan singkat.
- **Fitur:** pencarian cepat gunung, kartu gunung unggulan, CTA "Lihat Gunung"
  dan "Cek Kuota".
- **Input pengguna:** kata kunci pencarian (opsional, diteruskan ke daftar gunung).
- **Data DB:** daftar gunung aktif (subset), jumlah gunung, mungkin gambar.
- **Hubungan:** → daftar gunung, detail gunung, cek kuota, peta, info keselamatan.
- **Bila data kosong:** tampilkan pesan "Belum ada data gunung" dan CTA ke admin
  tidak ditampilkan ke publik; halaman tetap tampil tanpa error.
- **Aset:** `assets/img/Landingpage.png` sudah tersedia dan dapat dipakai sebagai
  visual beranda pada tahap implementasi (tidak diubah pada tahap ini).

### C.2 Daftar Gunung (`pages/gunung.php`)
- **Tujuan:** menampilkan seluruh gunung yang dapat didaki.
- **Informasi:** kartu gunung (nama, lokasi/provinsi, ketinggian, ringkasan,
  status buka/tutup, thumbnail).
- **Fitur:** daftar, pencarian nama, filter provinsi/status, paginasi sederhana.
- **Input:** kata kunci, filter, nomor halaman (query string GET).
- **Data DB:** gunung (nama, slug, lokasi, ketinggian, status, gambar), jumlah
  jalur per gunung (opsional).
- **Hubungan:** → detail gunung.
- **Bila data kosong:** empty state "Data gunung belum tersedia".
- **Catatan:** hanya gunung berstatus aktif/tampil yang ditampilkan ke publik.

### C.3 Detail Gunung (`pages/detail-gunung.php`)
- **Tujuan:** memberi informasi lengkap satu gunung dan jalur-jalurnya.
- **Informasi:** deskripsi, ketinggian, lokasi, status, foto, daftar jalur,
  persyaratan umum, tautan peta.
- **Fitur:** tab/accordion jalur, tombol "Cek Kuota" dan "Booking" per jalur,
  tautan peta.
- **Input:** parameter `slug`/`id` gunung (GET).
- **Data DB:** gunung, jalur terkait, persyaratan (dapat berupa teks pada gunung
  atau tabel terpisah — lihat bagian I).
- **Hubungan:** ← daftar gunung; → jalur, cek kuota, booking, peta.
- **Bila data kosong:** jika gunung tidak ditemukan/tidak aktif → halaman 404
  ramah; jika tidak punya jalur → tampilkan "Belum ada jalur terdaftar" dan
  nonaktifkan tombol booking.
- **Validasi:** parameter wajib ada dan valid; hindari menampilkan data gunung
  nonaktif ke publik.

### C.4 Informasi Jalur (`pages/jalur.php`)
- **Tujuan:** menjelaskan satu jalur pendakian secara rinci.
- **Informasi:** nama jalur, gunung induk, deskripsi, tingkat kesulitan,
  estimasi waktu, titik start, fasilitas, status buka/tutup, kuota harian default.
- **Fitur:** detail jalur, tombol cek kuota/booking, tautan kembali ke gunung.
- **Input:** parameter jalur (GET).
- **Data DB:** jalur + gunung induk + kuota default.
- **Hubungan:** ← detail gunung; → cek kuota, booking.
- **Bila data kosong:** 404 ramah; jika jalur ditutup → tampilkan status jelas
  dan nonaktifkan booking.

### C.5 Informasi & Cek Kuota (`pages/cek-kuota.php`)
- **Tujuan:** memeriksa ketersediaan kuota per gunung/jalur/tanggal sebelum
  booking.
- **Informasi:** pemilih gunung, jalur, tanggal; sisa kuota; status jalur.
- **Fitur:** filter bertingkat (gunung → jalur), tampil sisa kuota, indikator
  "tersedia/penuh/ditutup", tombol lanjut booking.
- **Input:** gunung, jalur, tanggal (GET atau POST ke `proses/cek-kuota.php`).
- **Data DB:** jalur, kuota per tanggal, jumlah peserta aktif terpakai.
- **Hubungan:** ← detail gunung/jalur; → booking.
- **Bila data kosong:** jika kuota tanggal itu belum didefinisikan → tampilkan
  "Kuota belum dibuka untuk tanggal ini" (bukan dianggap 0 atau tak terbatas).
- **Catatan:** hasil cek bersifat **indikatif**; keputusan final tetap dilakukan
  ulang secara transaksional saat menyimpan booking.

### C.6 Form Booking (`pages/booking.php`)
- **Tujuan:** mengumpulkan data pemesan dan jumlah peserta.
- **Informasi:** ringkasan pilihan (gunung/jalur/tanggal), sisa kuota saat ini,
  form data pemesan (nama, email, telepon, alamat), jumlah peserta.
- **Fitur:** ringkasan pilihan, validasi sisi klien (pelengkap), batas jumlah
  peserta terhadap sisa kuota, tombol lanjut ke data peserta.
- **Input:** data pemesan, jumlah peserta.
- **Data DB:** jalur, kuota, sisa kuota.
- **Hubungan:** ← cek kuota/detail; → data peserta, upload dokumen, konfirmasi.
- **Bila data kosong:** jika jalur/tanggal tidak valid atau kuota habis →
  arahkan kembali ke cek kuota dengan pesan.
- **Validasi:** email format, telepon format wajar, jumlah peserta ≥ 1 dan
  ≤ sisa kuota (divalidasi ulang di server saat simpan).

### C.7 Data Peserta Pendakian (`pages/booking.php` — langkah lanjutan)
- **Tujuan:** mengisi identitas seluruh peserta.
- **Informasi:** daftar form peserta sebanyak jumlah peserta.
- **Fitur:** form dinamis (JavaScript vanilla) menambah/menghapus baris peserta
  sesuai jumlah; validasi field wajib.
- **Input:** per peserta: nama, NIK/identitas, jenis kelamin, usia/tanggal lahir,
  kontak darurat (kandidat), alamat (opsional).
- **Data DB:** akan disimpan ke entitas peserta (kandidat).
- **Hubungan:** bagian dari alur booking; → upload dokumen/konfirmasi.
- **Bila data kosong:** form wajib terisi sebelum lanjut; error ditampilkan per
  field.
- **Catatan:** data peserta adalah data pribadi → perlakukan sebagai data sensitif
  (lihat K).

### C.8 Upload Dokumen (`pages/booking.php` langkah dokumen atau
`proses/upload-dokumen.php`)
- **Tujuan:** mengunggah dokumen wajib (mis. KTP, surat sehat).
- **Informasi:** daftar dokumen yang diwajibkan, status unggah per peserta.
- **Fitur:** unggah per jenis dokumen, pratinjau nama file, hapus/ganti sebelum
  finalisasi.
- **Input:** berkas (JPG/PNG/PDF), jenis dokumen, peserta terkait.
- **Data DB:** konfigurasi dokumen wajib (kandidat), metadata dokumen terunggah.
- **Hubungan:** bagian alur booking; diverifikasi admin di `admin/dokumen.php`.
- **Bila data kosong:** jika tidak ada dokumen wajib → langkah dilewati; jika
  wajib tapi belum diunggah → blokir finalisasi.
- **Validasi:** tipe MIME nyata, ukuran maksimum, nama file diacak, lokasi aman.

### C.9 Konfirmasi Booking (`pages/konfirmasi.php`)
- **Tujuan:** menampilkan ringkasan sebelum/sesudah disimpan dan kode booking.
- **Informasi:** kode booking, gunung/jalur/tanggal, jumlah peserta, data pemesan,
  status awal, instruksi lanjutan.
- **Fitur:** tampil kode booking, tombol cetak/unduh bukti, tautan cek status.
- **Input:** kode booking (hasil proses simpan).
- **Data DB:** booking + relasi.
- **Hubungan:** ← proses simpan booking; → bukti booking/cek status.
- **Bila data kosong:** jika kode tidak valid → pesan "Booking tidak ditemukan".

### C.10 Bukti Booking / Cek Status
- **Tujuan:** menampilkan bukti dan status booking terkini.
- **Informasi:** data booking, status (menunggu/dikonfirmasi/ditolak/dibatalkan/
  selesai/kedaluwarsa), daftar peserta, status dokumen.
- **Fitur:** pencarian berdasarkan kode booking + email/telepon; cetak bukti.
- **Input:** kode booking dan salah satu kontak pemesan.
- **Data DB:** booking, peserta, dokumen (status verifikasi).
- **Hubungan:** ← konfirmasi; berdiri sendiri sebagai halaman cek status.
- **Bila data kosong:** kode tidak cocok → pesan generik tanpa membocorkan data.

### C.11 Peta Pendakian (`pages/peta.php`)
- **Tujuan:** menampilkan lokasi gunung dan titik jalur di peta.
- **Informasi:** peta dengan penanda gunung/jalur, koordinat.
- **Fitur:** peta interaktif **opsional**; minimal menampilkan koordinat dan
  tautan ke peta eksternal.
- **Input:** pilihan gunung (opsional).
- **Data DB:** koordinat pada gunung/jalur (kandidat kolom latitude/longitude).
- **Hubungan:** ← detail gunung; navigasi utama.
- **Bila data kosong:** jika koordinat belum ada → tampilkan "Lokasi belum
  tersedia" atau peta statis.
- **Catatan deployment:** lihat bagian H — peta interaktif memakai tile eksternal
  sehingga **opsional**, dengan fallback statis.

### C.12 Informasi Keselamatan Pendakian
- **Tujuan:** memberikan panduan keselamatan dan persiapan.
- **Informasi:** perlengkapan wajib, etika pendakian, prosedur darurat, kontak
  bantuan.
- **Fitur:** halaman statis/konten terkelola sederhana; tautan ke persyaratan.
- **Input:** tidak ada.
- **Data DB:** dapat berupa konten statis di awal; kelak opsional tabel konten.
- **Hubungan:** ditautkan dari beranda/detail gunung.
- **Bila data kosong:** konten statis bawaan sehingga selalu tersedia.

**Fitur yang sengaja TIDAK dibuat pada tahap awal** (agar tidak terlalu
kompleks): akun pengunjung, pembayaran online, chat, notifikasi real-time,
ulasan/rating, dan integrasi media sosial.

---

## D. Analisis Admin Panel

Prinsip: semua aksi admin bersifat **request–response biasa**, tanpa proses
latar belakang. Setiap halaman admin dilindungi gate login + CSRF + validasi.

### D.1 Login Admin (`admin/login.php`)
- **Fungsi:** autentikasi admin.
- **Data:** tabel admin (username/email unik, password_hash, role, status aktif).
- **Tindakan:** verifikasi kredensial, buat session, regenerasi session ID.
- **Validasi:** field wajib, batasi percobaan (throttle berbasis session/IP
  sederhana tanpa cron), pesan error generik.
- **Risiko:** brute force, session fixation, kebocoran kredensial → mitigasi di K.

### D.2 Dashboard (`admin/dashboard.php`)
- **Fungsi:** ringkasan kondisi sistem.
- **Data:** jumlah gunung/jalur, booking per status, booking hari ini, dokumen
  menunggu verifikasi, kuota hampir penuh.
- **Tindakan:** navigasi cepat ke modul.
- **Validasi:** hanya data agregat; tidak menerima input berbahaya.
- **Risiko:** query agregat berat → batasi rentang waktu.

### D.3 CRUD Data Gunung (`admin/gunung.php`)
- **Fungsi:** tambah/ubah/hapus/nonaktifkan gunung.
- **Data:** nama, slug unik, deskripsi, ketinggian, provinsi/lokasi, koordinat,
  status, gambar.
- **Tindakan:** create/update/delete (soft: nonaktifkan bila sudah direferensikan).
- **Validasi:** nama & slug unik, angka ketinggian valid, ukuran/tipe gambar,
  slug aman.
- **Risiko:** XSS pada deskripsi, penghapusan data yang masih dipakai jalur →
  gunakan proteksi foreign key / nonaktifkan.

### D.4 CRUD Data Jalur (`admin/jalur.php`)
- **Fungsi:** kelola jalur per gunung.
- **Data:** gunung_id, nama, deskripsi, tingkat kesulitan, estimasi durasi, titik
  start, koordinat, status buka/tutup, kuota default.
- **Tindakan:** create/update/delete/nonaktifkan; buka/tutup jalur.
- **Validasi:** gunung induk harus ada, status valid, angka wajar.
- **Risiko:** menghapus jalur yang punya booking → larang/soft delete.

### D.5 Manajemen Kuota (`admin/kuota.php`)
- **Fungsi:** menetapkan kuota per jalur per tanggal, membuka/menutup tanggal.
- **Data:** jalur_id, tanggal, kuota_maks, status.
- **Tindakan:** buat/ubah kuota, tutup tanggal, lihat sisa.
- **Validasi:** tanggal valid & tidak lampau untuk pembukaan baru, kuota_maks ≥
  jumlah peserta aktif (tidak boleh menurunkan di bawah terpakai), unik per
  (jalur, tanggal).
- **Risiko:** penurunan kuota di bawah terpakai → tolak dengan pesan; perubahan
  bersamaan → transaksi.

### D.6 Manajemen Booking (`admin/booking.php`)
- **Fungsi:** melihat, memfilter, memproses booking.
- **Data:** booking + pemesan + jalur + tanggal + jumlah + status.
- **Tindakan:** filter status/tanggal, buka detail, ubah status, batalkan.
- **Validasi:** transisi status yang sah saja; alasan wajib saat menolak.
- **Risiko:** IDOR (akses booking lain) → hanya admin; ubah status harus lewat
  transaksi agar kuota konsisten.

### D.7 Manajemen Peserta (`admin/booking.php` detail / modul peserta)
- **Fungsi:** melihat & memperbaiki data peserta dalam booking.
- **Data:** peserta per booking.
- **Tindakan:** lihat, koreksi data, hapus peserta (dengan aturan kuota).
- **Validasi:** jumlah peserta tidak melebihi kuota; field wajib.
- **Risiko:** manipulasi jumlah peserta mengubah kuota → validasi ulang & transaksi.

### D.8 Manajemen Dokumen (`admin/dokumen.php`)
- **Fungsi:** memeriksa & memverifikasi dokumen pendaki.
- **Data:** metadata dokumen, status verifikasi, tautan unduh aman.
- **Tindakan:** lihat, setujui/tolak (dengan catatan), unduh via skrip aman.
- **Validasi:** hanya file yang terdaftar; path tidak dapat dimanipulasi.
- **Risiko:** akses file langsung, path traversal → lihat K.

### D.9 Pengubahan Status Booking
- **Fungsi:** mengelola siklus status booking.
- **Status kandidat:** `menunggu`, `dikonfirmasi`, `ditolak`, `dibatalkan`,
  `selesai`, `kedaluwarsa`.
- **Tindakan:** transisi status dengan aturan; pencatatan waktu perubahan.
- **Validasi:** transisi sah (mis. `menunggu → dikonfirmasi/ditolak`,
  `dikonfirmasi → selesai/dibatalkan`), alasan untuk penolakan/pembatalan.
- **Risiko:** status tidak konsisten dengan kuota → lakukan dalam transaksi.

### D.10 Laporan (`admin/laporan.php`)
- **Fungsi:** rekap booking, peserta, okupansi kuota, dokumen.
- **Data:** agregat per periode/gunung/jalur/status.
- **Tindakan:** filter periode, tampilkan tabel, ekspor CSV (opsional, murni PHP).
- **Validasi:** parameter tanggal valid; batasi rentang.
- **Risiko:** query berat → indeks & batas periode.

### D.11 Logout (`admin/logout.php` atau aksi di `admin/index.php`)
- **Fungsi:** mengakhiri session.
- **Tindakan:** hapus data session, regenerasi ID, redirect ke login.
- **Risiko:** session tidak terhapus → pastikan destroy menyeluruh.

**Tidak dibuat:** manajemen pengguna kompleks, audit log lanjutan, penjadwal
otomatis, notifikasi push.

---

## E. Alur Booking (End-to-End)

### E.1 Alur utama (happy path)

1. Pengunjung membuka **daftar gunung** dan memilih gunung.
2. Membaca **detail gunung**.
3. Memilih **jalur**.
4. Memilih **tanggal pendakian**.
5. Sistem **memeriksa kuota** (indikatif di halaman).
6. Mengisi **data pemesan**.
7. Mengisi **data seluruh peserta**.
8. Mengunggah **dokumen wajib** (jika ada).
9. Sistem **memvalidasi seluruh data** di server.
10. Sistem **memeriksa kuota kembali** secara transaksional.
11. Sistem **menyimpan booking** (dalam satu transaksi).
12. Sistem **menghasilkan kode booking** unik.
13. Sistem menampilkan **konfirmasi**.
14. Admin **memeriksa booking**.
15. Admin **memproses status** (konfirmasi/tolak).

### E.2 Kondisi khusus dan penanganan

| Kondisi | Penanganan |
|---|---|
| Kuota penuh | Hentikan di langkah cek/simpan; tampilkan sisa kuota & saran tanggal lain. |
| Tanggal tidak tersedia | Kuota tanggal tidak ada/ditutup → tampilkan "tanggal belum dibuka/ditutup". |
| Jalur ditutup | Nonaktifkan tombol booking; blokir juga di server. |
| Data tidak lengkap | Validasi server per field; kembalikan form dengan nilai terisi + pesan error. |
| Dokumen belum diunggah | Blokir finalisasi bila dokumen wajib; simpan progres sementara (opsional). |
| Booking gagal disimpan | Transaksi rollback; tampilkan pesan; tidak ada kode booking. |
| Form dikirim berulang | **Token submit sekali pakai** + cek booking identik; idempoten. |
| Booking melebihi kuota | Ditolak transaksi; sisa kuota diperiksa ulang dengan lock. |

### E.3 Pencegahan booking melebihi kuota (ringkas)

- **Sumber kebenaran di database**, bukan di browser.
- Simpan booking dalam **transaksi**; kunci baris kuota (`SELECT ... FOR UPDATE`)
  atau hitung terpakai dari booking aktif di dalam transaksi yang sama.
- Validasi `jumlah_peserta + terpakai ≤ kuota_maks` **di dalam** transaksi.
- **Unique constraint** pada kode booking dan kunci idempotensi submit.
- Status yang **membebaskan kuota** dihitung ulang saat transisi status.
- Rincian lengkap di bagian F.

---

## F. Alur Kuota

### F.1 Dimensi kuota

Kuota ditentukan oleh kombinasi:

- **Gunung** (konteks), **Jalur** (satuan operasional), **Tanggal** (harian).
- Karena jalur sudah milik satu gunung, kunci efektif adalah **(jalur, tanggal)**.

### F.2 Status booking yang memengaruhi kuota

| Status | Menahan kuota? | Alasan |
|---|---|---|
| `menunggu` | **Ya** | Kursi dipesan, menunggu verifikasi. |
| `dikonfirmasi` | **Ya** | Kursi pasti terpakai. |
| `selesai` | **Ya** (riwayat) | Tetap tercatat; tidak menambah sisa. |
| `ditolak` | Tidak | Dibatalkan sistem/admin. |
| `dibatalkan` | Tidak | Dibatalkan pemesan/admin. |
| `kedaluwarsa` | Tidak | Melewati batas waktu pembayaran/verifikasi. |

Prinsip: **kuota terpakai = jumlah peserta pada booking berstatus aktif**
(`menunggu`, `dikonfirmasi`, `selesai`). Status non-aktif **melepaskan** kursi.

### F.3 Model perhitungan: pilih satu pendekatan

**Opsi A — Hitung agregat (disarankan untuk kesederhanaan).**
`terpakai = SUM(jumlah_peserta) dari booking aktif untuk (jalur, tanggal)`.
Sisa = `kuota_maks − terpakai`. Tidak ada kolom penghitung yang bisa melenceng.

**Opsi B — Kolom penghitung (`terpakai`).**
Lebih cepat dibaca, tetapi rawan **double counting**/drift bila ada bug.

**Keputusan analisis:** gunakan **Opsi A** sebagai dasar kebenaran, dihitung di
dalam transaksi dengan penguncian baris kuota untuk serialisasi. Bila kelak
perlu optimasi, kolom penghitung boleh ditambahkan sebagai cache yang selalu
diturunkan dari Opsi A.

### F.4 Mencegah masalah kuota

| Risiko | Solusi |
|---|---|
| Kuota negatif | Validasi `jumlah ≤ sisa` di dalam transaksi; rollback bila gagal. |
| Booking melebihi kuota | Cek ulang di server saat simpan, bukan hanya saat tampil. |
| Dua pemesanan bersamaan | `SELECT ... FOR UPDATE` pada baris kuota (InnoDB) + transaksi; request diserialkan. |
| Booking batal tetap mengurangi | Status non-aktif dikecualikan dari `SUM` → otomatis melepas kursi. |
| Kuota dikurangi dua kali | Tidak ada pengurangan manual ganda; kuota diturunkan dari agregat, atau transisi status idempoten. |
| Submit ganda | Token idempotensi + unique kode booking. |
| Admin menurunkan kuota di bawah terpakai | Tolak: `kuota_maks ≥ terpakai`. |

**Kelayakan PHP Native + MySQL:** seluruhnya bisa dengan PDO transaction, InnoDB,
dan indeks. **Tidak butuh background server.**

---

## G. Alur Dokumen

1. Admin menentukan **jenis dokumen wajib** (kandidat: tabel konfigurasi atau
   kolom/teks pada gunung) — mis. KTP, surat sehat.
2. Saat booking, pengunjung melihat daftar dokumen wajib.
3. Unggah per dokumen (per peserta atau per booking sesuai aturan).
4. Server memvalidasi tipe nyata (finfo), ukuran, dan memberi **nama acak**.
5. File disimpan di `uploads/dokumen-pendaki/` yang **dilindungi** (lihat K),
   atau di luar webroot bila hosting memungkinkan.
6. Metadata disimpan di database (booking/peserta, jenis, path, status).
7. Finalisasi booking mensyaratkan dokumen wajib lengkap.
8. Admin memverifikasi: **disetujui/ditolak** + catatan.
9. Pengunjung melihat status dokumen pada halaman cek status.
10. Akses file hanya melalui skrip PHP yang memeriksa hak akses; unduhan langsung
    diblokir.

**Tanpa server latar belakang:** semua langkah adalah request biasa. Pembersihan
file yatim dapat dilakukan saat admin membuka modul (bukan cron wajib).

---

## H. Sitemap

### H.1 Navigasi pengunjung (publik)

```
Beranda (index.php)
├── Gunung (pages/gunung.php)
│   └── Detail Gunung (pages/detail-gunung.php)
│       ├── Jalur (pages/jalur.php)
│       ├── Cek Kuota (pages/cek-kuota.php)
│       ├── Booking (pages/booking.php)
│       │   ├── Data Peserta
│       │   ├── Upload Dokumen
│       │   └── Konfirmasi (pages/konfirmasi.php)
│       └── Peta (pages/peta.php)
├── Cek Kuota (pages/cek-kuota.php)
├── Cek Status / Bukti Booking
├── Peta Pendakian (pages/peta.php)
└── Informasi Keselamatan
```

### H.2 Navigasi admin (wajib login)

```
Login (admin/login.php)  [publik, satu-satunya]
└── Dashboard (admin/dashboard.php)  [login]
    ├── Gunung (admin/gunung.php)
    ├── Jalur (admin/jalur.php)
    ├── Kuota (admin/kuota.php)
    ├── Booking (admin/booking.php)
    │   └── Detail & Peserta
    ├── Dokumen (admin/dokumen.php)
    ├── Laporan (admin/laporan.php)
    └── Logout
```

### H.3 Aturan akses

| Area | Akses |
|---|---|
| Beranda, gunung, detail, jalur, cek kuota, booking, konfirmasi, peta, keselamatan | Publik |
| Cek status/bukti booking | Publik + verifikasi kode & kontak |
| `proses/*` (simpan booking, upload) | Publik terbatas (CSRF + validasi) |
| `admin/*` kecuali login | **Wajib login** |
| `uploads/dokumen-pendaki/*` | **Tidak boleh akses langsung**; lewat skrip ber-otorisasi |

---

## I. Kandidat Entitas Database (belum final)

Ini **kandidat**, bukan skema final. Keputusan tabel dibuat di tahap desain DB.

### I.1 Analisis per kandidat

**1) Admin** — perlu tabel terpisah.
- Perlu karena kredensial & peran berbeda dari data publik. PK, `username`/`email`
  unik, `password_hash`, `role`, `status_aktif`, timestamps.

**2) Gunung** — perlu tabel terpisah.
- Entitas mandiri yang direferensikan jalur & ditampilkan publik. `slug` unik.

**3) Jalur Pendakian** — perlu tabel terpisah.
- Banyak jalur per gunung (relasi 1–N), punya atribut sendiri. FK `gunung_id`.

**4) Kuota** — perlu tabel terpisah.
- Kuota bersifat **per jalur per tanggal** (kombinasi unik). Tidak bisa hanya
  kolom di jalur karena berubah tiap tanggal. Unique `(jalur_id, tanggal)`.

**5) Booking** — perlu tabel terpisah.
- Inti transaksi; menyimpan kode unik, jalur, tanggal, jumlah peserta, status,
  waktu. FK `jalur_id`. `kode_booking` unik.

**6) Pemesan** — **kandidat digabung ke booking** (kolom) pada tahap awal.
- Satu booking punya satu pemesan; data pemesan (nama, email, telepon, alamat)
  dapat menjadi kolom di booking. Tabel terpisah baru bernilai bila pemesan
  dipakai ulang lintas booking (mis. akun pelanggan) — belum diperlukan.

**7) Peserta Pendakian** — perlu tabel terpisah.
- Satu booking banyak peserta (1–N), tiap peserta punya identitas sendiri.
  FK `booking_id`.

**8) Dokumen** — perlu tabel terpisah.
- Satu booking/peserta bisa punya beberapa dokumen; metadata & status verifikasi.
  FK ke booking (dan/atau peserta), jenis dokumen.

**9) Status Booking** — **kandidat berupa kolom ENUM/string pada booking**, bukan
tabel lookup, karena daftar status kecil dan stabil. Tabel lookup baru bila status
perlu atribut tambahan. Perubahan status dapat dicatat di kolom waktu atau tabel
riwayat (opsional, lihat I.3).

**10) Jenis Dokumen Wajib** (kandidat tambahan) — tabel kecil atau konfigurasi.
- Bila aturan dokumen berbeda per gunung/jalur, tabel lebih tepat; bila seragam,
  cukup konstanta aplikasi.

**11) Persyaratan** (kandidat tambahan) — bisa teks pada gunung atau tabel.
- Awalnya cukup kolom teks; tabel bila butuh banyak item terstruktur.

**12) Riwayat Status Booking** (opsional) — tabel append-only untuk audit.
- Berguna untuk laporan & pertanggungjawaban; dapat ditunda.

### I.2 Ringkasan kandidat tabel

| Entitas | Tabel terpisah? | Catatan |
|---|---|---|
| Admin | Ya | Kredensial & peran |
| Gunung | Ya | `slug` unik |
| Jalur | Ya | FK gunung |
| Kuota | Ya | Unik (jalur, tanggal) |
| Booking | Ya | `kode_booking` unik |
| Pemesan | Belum (kolom di booking) | Pisah bila ada akun pelanggan |
| Peserta | Ya | FK booking |
| Dokumen | Ya | FK booking/peserta |
| Status booking | Kolom (ENUM/string) | Tabel lookup bila perlu atribut |
| Jenis dokumen | Kandidat tabel kecil | Tergantung aturan per gunung |
| Riwayat status | Opsional | Audit |

### I.3 Integritas data

- **Primary key** pada setiap tabel (auto-increment atau UUID internal).
- **Foreign key** untuk jalur→gunung, kuota→jalur, booking→jalur,
  peserta→booking, dokumen→booking/peserta; gunakan `ON DELETE RESTRICT` agar
  data bertransaksi tidak terhapus liar (nonaktifkan alih-alih hapus).
- **Unique constraint:** `gunung.slug`, `admin.username`, `booking.kode_booking`,
  `kuota(jalur_id, tanggal)`.
- **Data berulang:** data pemesan tidak diduplikasi per peserta; identitas peserta
  disimpan sekali per baris peserta.
- **Integritas kuota:** dijaga di level aplikasi (transaksi + lock) karena batas
  kuota bergantung agregat; constraint DB membantu (mis. `jumlah_peserta > 0`).
- **Tipe & panjang** kolom ditetapkan pada tahap desain; gunakan `utf8mb4`.

---

## J. Relasi Awal Antarentitas

```
Gunung 1 ──── N Jalur
Jalur  1 ──── N Kuota        (per tanggal, unik)
Jalur  1 ──── N Booking
Booking 1 ─── N Peserta
Booking 1 ─── N Dokumen      (dan/atau Dokumen N ── 1 Peserta)
Booking 1 ─── 1 Pemesan      (sebagai kolom, bukan tabel terpisah)
Admin  1 ─── N Booking       (opsional: admin pemroses)
```

Kardinalitas kunci:
- Gunung–Jalur: **1–N**.
- Jalur–Kuota: **1–N** (unik per tanggal).
- Jalur–Booking: **1–N**.
- Booking–Peserta: **1–N**.
- Booking–Dokumen: **1–N** (dokumen dapat ditautkan ke peserta tertentu).

---

## K. Kebutuhan Keamanan

| Ancaman | Solusi PHP Native |
|---|---|
| SQL Injection | PDO + **prepared statements**; tidak menyusun query dari input. |
| XSS | Escape output dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`; hindari menyisipkan input mentah ke HTML/atribut. |
| CSRF | Token per form di session, diverifikasi di server; token sekali pakai untuk submit booking. |
| Session security | `session_regenerate_id(true)` saat login; cookie `HttpOnly`, `SameSite=Lax/Strict`, `Secure` bila HTTPS. |
| Login admin | `password_hash`/`password_verify`; throttle percobaan; pesan error generik; gate di setiap halaman admin. |
| Password hashing | `password_hash()` algoritma default; jangan menyimpan plaintext. |
| Validasi form | Validasi **server-side** wajib; klien hanya pelengkap; whitelist nilai (mis. status, tanggal). |
| Upload file | Cek MIME nyata (`finfo`), batas ukuran, ekstensi whitelist, nama acak, simpan di folder terlindungi. |
| Akses dokumen pendaki | Simpan di `uploads/dokumen-pendaki/` + `.htaccess` deny; **sajikan lewat skrip PHP** yang cek otorisasi; cegah path traversal dengan nama file acak & validasi. |
| Akses halaman admin | `includes/functions.php` menyediakan `require_admin()`; dipanggil di awal setiap file admin. |
| Manipulasi data booking | Otorisasi berbasis kode booking + kontak; jangan percaya ID di URL; validasi kepemilikan. |
| Manipulasi jumlah peserta | Hitung ulang di server; batas terhadap sisa kuota; jangan percaya nilai POST. |
| Manipulasi kuota | Kuota hanya berubah via admin ber-otorisasi & transaksi; validasi `kuota_maks ≥ terpakai`. |
| Kebocoran kredensial | `config/database.php` di luar output; jangan pernah echo; jangan commit kredensial. |
| Enumerasi booking | Pesan error generik; hindari mengungkap keberadaan kode booking orang lain. |

---

## L. Risiko Sistem

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Over-booking akibat race condition | Kelebihan pendaki | Transaksi + row lock + hitung ulang di server. |
| Kuota drift (cache salah) | Sisa kuota keliru | Jadikan agregat DB sebagai sumber kebenaran. |
| Data pribadi pendaki bocor | Privasi & hukum | Folder terlindungi, akses via skrip, minimalkan data. |
| Dokumen diakses langsung | Kebocoran dokumen | `.htaccess` deny + penyajian via PHP. |
| File upload berbahaya | Eksekusi/penyalahgunaan | Validasi MIME, nama acak, nonaktifkan eksekusi di folder upload. |
| Spam booking | Kuota "dihabiskan" | Status `menunggu` dengan batas waktu/`kedaluwarsa`, verifikasi admin, idempotensi. |
| Admin salah menurunkan kuota | Data tidak konsisten | Tolak bila < terpakai; konfirmasi aksi. |
| Query laporan berat | Timeout di shared hosting | Indeks, batas periode, paginasi. |
| Ketergantungan peta eksternal | Peta gagal tampil | Peta interaktif opsional + fallback statis/koordinat. |
| Kehilangan data saat hapus | Riwayat hilang | Soft delete/nonaktifkan, `ON DELETE RESTRICT`. |
| Batas shared hosting (file/session) | Gangguan | Konfigurasi ringan, tanpa proses latar, ukuran upload wajar. |

---

## M. Strategi Deployment

- **Arsitektur:** PHP request–response + MySQL/MariaDB. Tanpa Node/Python/Docker/
  WebSocket/worker/cron wajib.
- **Path relatif:** semua `include`/`require` dan tautan menggunakan path relatif
  atau `__DIR__`; **tanpa absolute path Windows**. Hindari ketergantungan folder
  di luar proyek.
- **Konfigurasi terpusat:** `config/database.php` (tetap kosong sampai tahap DB)
  menjadi satu-satunya sumber kredensial; tidak pernah ditampilkan ke frontend.
- **Aset lokal:** Bootstrap 5 dan aset lain sebaiknya **disalin lokal** ke
  `assets/` agar tidak bergantung CDN (lebih andal di shared hosting). Tidak
  dipasang pada tahap ini.
- **Upload:** folder `uploads/dokumen-pendaki/` dengan `.htaccess` yang menolak
  akses langsung; penyajian via PHP. Pastikan hosting mengizinkan tulis folder.
- **Session:** gunakan session PHP standar; konfigurasi cookie aman.
- **Tanpa cron:** pembersihan/expiry dapat dijalankan **saat request** (mis. saat
  admin membuka modul) atau ditandai `kedaluwarsa` secara logis saat dibaca.
- **Ekspor laporan:** CSV dihasilkan saat request (murni PHP), tanpa layanan luar.
- **API eksternal:** tidak dipakai untuk fitur inti. Kandidat opsional:

| Layanan | Kegunaan | Wajib? | Biaya | Risiko | Alternatif |
|---|---|---|---|---|---|
| Tile peta OpenStreetMap (via Leaflet) | Peta interaktif | Tidak | Gratis (kebijakan penggunaan) | Bergantung internet & kebijakan tile | Peta statis/gambar + tautan koordinat |
| Email/WhatsApp gateway | Notifikasi booking | Tidak | Bervariasi | Butuh kredensial & biaya | Tampilkan status di halaman + cetak bukti |

**Kesimpulan deployment:** seluruh fitur inti dapat berjalan dengan PHP biasa,
MySQL, JavaScript browser, dan library lokal. Peta interaktif & notifikasi tetap
**opsional** dengan fallback.

---

## N. Rekomendasi Urutan Pengembangan

1. **Tahap desain database** — finalkan entitas, kolom, tipe, constraint, indeks,
   dan relasi dari kandidat di bagian I–J (tanpa implementasi kode).
2. **Fondasi inti** — `config/database.php` (koneksi PDO), `includes/functions.php`
   (helper escape, CSRF, session, auth gate), `header/navbar/footer`, aset lokal.
3. **Autentikasi admin** — login, logout, gate halaman admin.
4. **Master data admin** — CRUD gunung & jalur, upload gambar aman.
5. **Manajemen kuota** — penetapan kuota per jalur/tanggal, validasi terhadap
   terpakai.
6. **Situs publik baca** — beranda, daftar/detail gunung, jalur, cek kuota.
7. **Alur booking** — form pemesan & peserta, upload dokumen, simpan transaksional
   + kode booking, konfirmasi/bukti, cek status.
8. **Pemrosesan admin** — manajemen booking, verifikasi dokumen, perubahan status
   (dengan konsistensi kuota).
9. **Laporan** — rekap & ekspor CSV.
10. **Pengerasan keamanan & uji** — uji over-booking, XSS/CSRF, upload, akses
    dokumen, lalu uji di XAMPP dan simulasi shared hosting.

**Catatan:** setiap tahap dikerjakan hanya setelah instruksi eksplisit; dokumen ini
tidak mengimplementasikan kode, database, atau SQL.

---

## Lampiran — Keputusan Analisis Kunci

1. Pengunjung **tanpa akun wajib**; status via **kode booking + kontak**.
2. **Pembayaran online di luar cakupan awal**; booking → verifikasi admin.
3. **Kuota = agregat booking aktif** per (jalur, tanggal), dijaga transaksi + lock.
4. **Data pemesan = kolom booking** pada tahap awal; peserta & dokumen tabel sendiri.
5. **Status booking = kolom** (ENUM/string), bukan tabel lookup.
6. **Dokumen tidak dapat diakses publik langsung**; disajikan via PHP.
7. **Peta & notifikasi opsional**, fitur inti tetap jalan tanpanya.
8. **Tanpa background server, worker, atau cron wajib.**
