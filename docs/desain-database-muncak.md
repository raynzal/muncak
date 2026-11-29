# Desain Database MUNCAK (Tahap 3 — Final)

Dokumen ini adalah **rancangan final skema database** MUNCAK. Acuan: `AGENTS.md`,
`docs/analisis-sistem-muncak.md` (bagian I–J), dan keputusan analisis kunci.

Status: **desain saja**. Belum ada database, tabel, atau data yang dibuat/diimpor.
DDL tersedia di `database/schema.sql` dan menunggu persetujuan sebelum eksekusi.

---

## 0. Prinsip Desain

1. **Portal + admin, tanpa akun pengunjung.** Pengunjung tidak punya tabel user;
   status booking diakses via `kode_booking` + email/telepon.
2. **Kuota diturunkan dari agregat**, bukan kolom penghitung. Sumber kebenaran:
   `SUM(booking.jumlah_peserta)` untuk status aktif. Tidak ada double counting.
3. **Data pemesan = kolom di `booking`** (tidak ada tabel pemesan terpisah).
4. **Peserta dan dokumen = tabel terpisah** karena 1–N per booking.
5. **Status booking = kolom ENUM**, bukan tabel lookup.
6. **Jenis dokumen = konstanta aplikasi** (seragam untuk semua gunung), bukan tabel.
7. **Tanpa trigger, tanpa event scheduler, tanpa cron.** Konsistensi kuota dijaga
   di level aplikasi dengan transaksi PDO + `SELECT ... FOR UPDATE`.
8. **Portabel:** InnoDB, `utf8mb4`, tanpa fitur yang tidak ada di MySQL 5.7 /
   MariaDB 10.3 (shared hosting umum).
9. **Soft state:** data master gunung/jalur dinonaktifkan lewat kolom `status`,
   bukan dihapus, agar riwayat booking tidak rusak.

## 1. Ringkasan Tabel

| # | Tabel | Fungsi | Relasi |
|---|---|---|---|
| 1 | `admin` | Akun pengelola | 1–N `booking.diproses_oleh` |
| 2 | `gunung` | Master gunung | 1–N `jalur` |
| 3 | `jalur` | Jalur pendakian per gunung | N–1 `gunung`, 1–N `kuota`, 1–N `booking` |
| 4 | `kuota` | Kuota harian per jalur | N–1 `jalur` |
| 5 | `booking` | Transaksi pemesanan | N–1 `jalur`, 1–N `peserta`, 1–N `dokumen` |
| 6 | `peserta` | Identitas tiap pendaki | N–1 `booking`, 1–N `dokumen` |
| 7 | `dokumen` | Metadata berkas pendaki | N–1 `booking`, N–1 `peserta` (opsional) |

Ditunda (bukan sekarang): `riwayat_status_booking` (audit), `jenis_dokumen`
(tabel lookup), `pengaturan` (setting situs).

## 2. ERD

```
admin (1) ──────< (N) booking
                        │
gunung (1) ──< (N) jalur │
                        │
jalur (1) ──< (N) kuota  │  (unik per jalur+tanggal)
jalur (1) ──< (N) booking┘
booking (1) ──< (N) peserta ──< (N) dokumen (>0)
booking (1) ──< (N) dokumen
```

Kardinalitas kunci:

- `gunung` 1–N `jalur`
- `jalur` 1–N `kuota` (unik per tanggal)
- `jalur` 1–N `booking`
- `booking` 1–N `peserta`
- `booking` 1–N `dokumen` (`dokumen.peserta_id` boleh NULL untuk dokumen tingkat booking)
- `admin` 1–N `booking` (admin pemroses terakhir, opsional)

## 3. Konvensi

- Engine **InnoDB**, charset **utf8mb4**, collation **utf8mb4_unicode_ci**.
- Primary key: `id INT UNSIGNED AUTO_INCREMENT`.
- Nama tabel & kolom: `snake_case`, bahasa Indonesia.
- Setiap tabel punya `created_at` dan `updated_at` (`DATETIME`, default `CURRENT_TIMESTAMP`).
- Foreign key: `ON UPDATE CASCADE`, `ON DELETE RESTRICT` untuk data transaksional;
  `ON DELETE CASCADE` hanya untuk anak murni (`peserta`, `dokumen`).
- Uang, berat, koordinat: `DECIMAL` (bukan `FLOAT`).
- Enum dipakai untuk nilai yang kecil & stabil. Menambah nilai = `ALTER TABLE`
  (diterima, karena status jarang berubah).

## 4. Spesifikasi Tabel

### 4.1 `admin`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT UNSIGNED | tidak | AI | PK |
| `username` | VARCHAR(50) | tidak | — | **UNIQUE**, login |
| `nama_lengkap` | VARCHAR(100) | tidak | — | tampilan |
| `email` | VARCHAR(120) | ya | NULL | **UNIQUE** (NULL diizinkan) |
| `password_hash` | VARCHAR(255) | tidak | — | hasil `password_hash()` |
| `role` | ENUM('superadmin','admin') | tidak | 'admin' | superadmin = kelola admin |
| `is_active` | TINYINT(1) | tidak | 1 | 0 = tidak bisa login |
| `last_login_at` | DATETIME | ya | NULL | info terakhir login |
| `created_at` / `updated_at` | DATETIME | tidak | CURRENT_TIMESTAMP | — |

Index: `uq_admin_username`, `uq_admin_email`.
Aturan: akun admin **tidak** boleh dihapus; nonaktifkan `is_active`.

### 4.2 `gunung`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT UNSIGNED | tidak | AI | PK |
| `nama` | VARCHAR(100) | tidak | — | nama gunung |
| `slug` | VARCHAR(120) | tidak | — | **UNIQUE**, URL ramah |
| `kategori` | ENUM('tujuh_summits','ramah_pemula','lainnya') | tidak | 'lainnya' | kelompok tampil publik |
| `provinsi` | VARCHAR(100) | ya | NULL | provinsi |
| `lokasi` | VARCHAR(150) | ya | NULL | kabupaten/daerah |
| `ketinggian_mdpl` | INT UNSIGNED | ya | NULL | meter |
| `rating` | DECIMAL(2,1) | ya | NULL | nilai 0–5 (boleh NULL = belum ada rating) |
| `rating_jumlah` | INT UNSIGNED | ya | NULL | jumlah ulasan |
| `deskripsi` | TEXT | ya | NULL | narasi panjang |
| `persyaratan` | TEXT | ya | NULL | ketentuan pendakian (teks) |
| `gambar` | VARCHAR(255) | ya | NULL | path relatif di `assets/img/` |
| `latitude` | DECIMAL(10,7) | ya | NULL | koordinat |
| `longitude` | DECIMAL(10,7) | ya | NULL | koordinat |
| `status` | ENUM('aktif','nonaktif') | tidak | 'aktif' | nonaktif = tidak tampil publik |
| `created_at` / `updated_at` | DATETIME | tidak | CURRENT_TIMESTAMP | — |

Index: `uq_gunung_slug`, `idx_gunung_status`, `idx_gunung_kategori`.

> **Revisi Tahap 6:** kolom `kategori`, `rating`, `rating_jumlah` ditambahkan
> untuk menyimpan kategori (gunung tinggi / kawasan Dieng / ramah pemula) dan rating yang
> diberikan pemilik proyek. `jalur.kesulitan` dibuat boleh **NULL** yang berarti
> "belum ditentukan" — nilai tidak dikarang bila data belum ada.

### 4.3 `jalur`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT UNSIGNED | tidak | AI | PK |
| `gunung_id` | INT UNSIGNED | tidak | — | FK → `gunung.id` |
| `nama` | VARCHAR(100) | tidak | — | contoh: "Selo", "Watu Rumpuk" |
| `titik_awal` | VARCHAR(150) | ya | NULL | basecamp/desa |
| `jarak_km` | DECIMAL(5,2) | ya | NULL | jarak tempuh |
| `estimasi_jam` | DECIMAL(4,1) | ya | NULL | estimasi jam pendakian |
| `kesulitan` | ENUM('mudah','sedang','sulit') | ya | NULL | NULL = belum ditentukan |
| `deskripsi` | TEXT | ya | NULL | info jalur |
| `status` | ENUM('buka','tutup') | tidak | 'buka' | tutup = tidak bisa dibooking |
| `created_at` / `updated_at` | DATETIME | tidak | CURRENT_TIMESTAMP | — |

Index: `uq_jalur_gunung_nama (gunung_id, nama)`, `idx_jalur_gunung (gunung_id)`,
FK `fk_jalur_gunung` (`ON DELETE RESTRICT`).

### 4.4 `kuota`

Kuota bersifat **per jalur per tanggal**. Tidak ada baris kuota = tanggal itu
tidak dapat dibooking.

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT UNSIGNED | tidak | AI | PK |
| `jalur_id` | INT UNSIGNED | tidak | — | FK → `jalur.id` |
| `tanggal` | DATE | tidak | — | tanggal pendakian |
| `kuota_maks` | SMALLINT UNSIGNED | tidak | — | batas peserta/hari |
| `status` | ENUM('buka','tutup') | tidak | 'buka' | tutup = tanggal ditutup admin |
| `catatan` | VARCHAR(255) | ya | NULL | mis. "libur nasional" |
| `created_at` / `updated_at` | DATETIME | tidak | CURRENT_TIMESTAMP | — |

Index: `uq_kuota_jalur_tanggal (jalur_id, tanggal)`, FK `fk_kuota_jalur`.
Aturan: `kuota_maks` minimal 1; menurunkan `kuota_maks` wajib `>= terpakai`.

**Tidak ada kolom `terpakai`.** Kuota terpakai dihitung:

```sql
SELECT COALESCE(SUM(jumlah_peserta), 0)
FROM booking
WHERE jalur_id = :jalur_id
  AND tanggal = :tanggal
  AND status IN ('menunggu','dikonfirmasi','selesai');
```

### 4.5 `booking`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT UNSIGNED | tidak | AI | PK |
| `kode_booking` | CHAR(12) | tidak | — | **UNIQUE**, kode publik (mis. `MNC-7K3D9A`) |
| `jalur_id` | INT UNSIGNED | tidak | — | FK → `jalur.id` |
| `tanggal` | DATE | tidak | — | tanggal pendakian |
| `jumlah_peserta` | TINYINT UNSIGNED | tidak | — | >= 1, harus = jumlah baris `peserta` |
| `nama_pemesan` | VARCHAR(100) | tidak | — | data pemesan |
| `email_pemesan` | VARCHAR(120) | tidak | — | kunci verifikasi status |
| `telepon_pemesan` | VARCHAR(20) | tidak | — | kunci verifikasi status |
| `alamat_pemesan` | VARCHAR(255) | ya | NULL | opsional |
| `catatan` | TEXT | ya | NULL | permintaan khusus |
| `status` | ENUM('menunggu','dikonfirmasi','ditolak','dibatalkan','selesai','kedaluwarsa') | tidak | 'menunggu' | lihat §5 |
| `token_submit` | CHAR(64) | ya | NULL | **UNIQUE**, anti submit ganda |
| `diproses_oleh` | INT UNSIGNED | ya | NULL | FK → `admin.id` |
| `diproses_pada` | DATETIME | ya | NULL | waktu aksi admin terakhir |
| `alasan_status` | VARCHAR(255) | ya | NULL | alasan tolak/batal |
| `created_at` / `updated_at` | DATETIME | tidak | CURRENT_TIMESTAMP | — |

Index:
`uq_booking_kode`, `uq_booking_token`, `idx_booking_jalur_tanggal_status
(jalur_id, tanggal, status)` ← index utama cek kuota, `idx_booking_status`,
`idx_booking_created (created_at)` ← laporan.

FK: `fk_booking_jalur` (`RESTRICT`), `fk_booking_admin` (`SET NULL`).

`token_submit` = hash dari token CSRF booking; unique agar double-submit gagal
di level database (bukan hanya di aplikasi).

### 4.6 `peserta`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT UNSIGNED | tidak | AI | PK |
| `booking_id` | INT UNSIGNED | tidak | — | FK → `booking.id` |
| `nama` | VARCHAR(100) | tidak | — | nama sesuai identitas |
| `nik` | VARCHAR(16) | tidak | — | 16 digit |
| `jenis_kelamin` | ENUM('L','P') | tidak | — | — |
| `tanggal_lahir` | DATE | ya | NULL | — |
| `telepon` | VARCHAR(20) | ya | NULL | — |
| `alamat` | VARCHAR(255) | ya | NULL | — |
| `kontak_darurat_nama` | VARCHAR(100) | ya | NULL | keselamatan |
| `kontak_darurat_telepon` | VARCHAR(20) | ya | NULL | keselamatan |
| `urutan` | TINYINT UNSIGNED | tidak | 1 | urutan tampil |
| `created_at` / `updated_at` | DATETIME | tidak | CURRENT_TIMESTAMP | — |

Index: `uq_peserta_booking_nik (booking_id, nik)` (NIK ganda dalam satu booking
ditolak), `idx_peserta_booking`, FK `fk_peserta_booking` (`ON DELETE CASCADE`).

### 4.7 `dokumen`

| Kolom | Tipe | Null | Default | Keterangan |
|---|---|---|---|---|
| `id` | INT UNSIGNED | tidak | AI | PK |
| `booking_id` | INT UNSIGNED | tidak | — | FK → `booking.id` |
| `peserta_id` | INT UNSIGNED | ya | NULL | FK → `peserta.id`, NULL = dokumen booking |
| `jenis` | ENUM('ktp','surat_sehat','surat_izin','lainnya') | tidak | 'ktp' | jenis dokumen |
| `nama_asli` | VARCHAR(255) | tidak | — | nama file asli (hanya info) |
| `nama_file` | VARCHAR(255) | tidak | — | **UNIQUE**, nama acak di server |
| `mime_type` | VARCHAR(100) | tidak | — | hasil `finfo`, bukan dari klien |
| `ukuran` | INT UNSIGNED | tidak | — | byte |
| `status` | ENUM('menunggu','disetujui','ditolak') | tidak | 'menunggu' | verifikasi admin |
| `catatan_admin` | VARCHAR(255) | ya | NULL | alasan tolak |
| `created_at` / `updated_at` | DATETIME | tidak | CURRENT_TIMESTAMP | — |

Index: `uq_dokumen_file`, `idx_dokumen_booking`, `idx_dokumen_peserta`.
FK: `fk_dokumen_booking` (CASCADE), `fk_dokumen_peserta` (CASCADE).

Aturan aplikasi (bukan DB):
- Jenis wajib: `ktp`, `surat_sehat` (konstanta `DOKUMEN_WAJIB` di `functions.php`).
- MIME diizinkan: `application/pdf`, `image/jpeg`, `image/png`; maksimal 2 MB.
- File fisik di `uploads/dokumen-pendaki/`, **tidak** diakses langsung; disajikan
  lewat skrip PHP yang memeriksa otorisasi.

## 5. Siklus Status Booking

```
                 ┌──────────────┐
   submit form → │   menunggu   │ ── admin setuju ──→ dikonfirmasi ── selesai
                 └──────────────┘                     │
                    │      │                          └── admin batal → dibatalkan
      admin tolak   │      │  lewat batas waktu
                    ↓      ↓
                 ditolak  kedaluwarsa        pemesan minta batal → dibatalkan
```

| Status | Menahan kuota | Bisa diubah ke |
|---|---|---|
| `menunggu` | ya | dikonfirmasi, ditolak, dibatalkan, kedaluwarsa |
| `dikonfirmasi` | ya | selesai, dibatalkan |
| `selesai` | ya (riwayat) | — (final) |
| `ditolak` | tidak | — (final) |
| `dibatalkan` | tidak | — (final) |
| `kedaluwarsa` | tidak | — (final) |

**Aturan kedaluwarsa tanpa cron:** booking `menunggu` yang `created_at` lebih tua
dari `BATAS_TUNGGU_JAM` (konstanta, usulan 24 jam) diperlakukan sebagai
`kedaluwarsa` secara **logis** saat dibaca (query kuota memakai predikat waktu),
dan admin punya aksi massal "tandai kedaluwarsa" saat membuka modul booking.
Tidak ada proses latar belakang.

## 6. Transaksi Booking (anti over-booking)

Urutan wajib di `proses/simpan-booking.php`:

```text
1  Validasi CSRF + whitelist input (jalur_id, tanggal, jumlah_peserta, data peserta)
2  BEGIN TRANSACTION
3  SELECT kuota_maks, status FROM kuota
     WHERE jalur_id = ? AND tanggal = ? FOR UPDATE      -- serialisasi per (jalur,tanggal)
4  jika tidak ada baris / status = 'tutup'  → ROLLBACK, "tanggal tidak tersedia"
5  SELECT COALESCE(SUM(jumlah_peserta),0) FROM booking
     WHERE jalur_id = ? AND tanggal = ?
       AND status IN ('menunggu','dikonfirmasi','selesai')
6  jika terpakai + jumlah_peserta > kuota_maks → ROLLBACK, "kuota tidak cukup"
7  INSERT booking (kode_booking, token_submit unik, status 'menunggu')
8  INSERT peserta (semua baris)
9  COMMIT
10 jika INSERT gagal karena duplikat token_submit → tampilkan hasil submit sebelumnya
```

Aturan pengaman tambahan:

- Semua penulisan booking (insert, ubah status) **wajib** lebih dulu mengunci
  baris `kuota` yang sama, agar agregat tidak berubah di tengah transaksi.
- Membatalkan booking = ubah status → agregat otomatis turun (tidak ada
  pengurangan manual).
- Perubahan `kuota_maks` oleh admin divalidasi `kuota_maks >= terpakai` di dalam
  transaksi yang sama.
- `jumlah_peserta` dihitung ulang dari jumlah data peserta di server, tidak
  dipercaya dari POST.

## 7. Keamanan pada Level Skema

- `password_hash` VARCHAR(255) → siap untuk `PASSWORD_DEFAULT` (bcrypt/argon2).
- Tidak ada kolom token/session di DB; session PHP yang menyimpan CSRF token.
- Tidak menyimpan data sensitif berlebih: NIK diperlukan untuk identitas pendaki
  (wajib di pendakian), tidak ada nomor kartu/pembayaran.
- Tidak ada kolom API key / secret.
- Tidak ada akses langsung dari publik ke tabel; semua lewat `proses/*` & `admin/*`.

## 8. Rencana Data Awal (menunggu persetujuan)

Bila disetujui saat tahap fondasi PHP:

1. **Satu akun admin default** dibuat lewat skrip `database/seed-admin.php` yang
   membaca password dari input CLI/GET terlindungi, menyimpan hasil
   `password_hash()`. **Tidak** menanam password plaintext di SQL.
2. **Tidak ada data contoh gunung** di produksi. Data contoh gunung/jalur hanya
   untuk development dan dipisah (`database/seed-contoh.sql`), opsional.
3. `config/database.php` belum diisi sampai tahap koneksi dimulai.

## 9. Kompatibilitas Deployment

- Dibuat untuk **MySQL 5.7+/8.0** dan **MariaDB 10.3+** (shared hosting umum).
- Tidak memakai `IF NOT EXISTS` pada FK, tidak memakai stored procedure, trigger,
  event scheduler, atau `CHECK` sebagai satu-satunya penjaga aturan.
- Semua kunci memakai `utf8mb4` agar emoji/karakter non-ASCII aman.
- Estimasi ukuran: 7 tabel kecil; pertumbuhan utama di `booking`, `peserta`,
  `dokumen` (indeks sudah disiapkan untuk laporan per rentang tanggal).
- Import cukup dari phpMyAdmin hosting: buat database → import `database/schema.sql`.

## 10. Kriteria Selesai Tahap 3

- [x] Seluruh tabel, kolom, tipe, default, index, dan FK tertulis.
- [x] Aturan kuota & anti over-booking dinyatakan (agregat + `FOR UPDATE`).
- [x] DDL portabel tersedia di `database/schema.sql`.
- [ ] Database & tabel **belum** dibuat (menunggu persetujuan pemilik proyek).
- [ ] Koneksi `config/database.php` **belum** diisi (tahap berikutnya).
