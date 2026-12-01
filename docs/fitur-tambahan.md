# Fitur Tambahan MUNCAK — Pembayaran, Riwayat Status, SIMAKSI, Pengujian

Dokumen ini menjelaskan lima fitur yang ditambahkan setelah tahap booking, dan
**keputusan desain** yang membuatnya tetap patuh pada `AGENTS.md` dan batasan
InfinityFree. Baca bagian "Batasan yang membentuk desain" sebelum meminta
integrasi yang lebih "otomatis".

---

## 1. Batasan yang membentuk desain

| Permintaan | Kenyataan teknis | Yang dibangun |
|---|---|---|
| Pembayaran online | Payment gateway butuh API key + **webhook** (request mesin ke mesin). InfinityFree memblokir request non-browser; `AGENTS.md` §4 melarang API key dan ketergantungan server eksternal. | Pencatatan pembayaran manual: instruksi transfer/QRIS + unggah bukti + verifikasi admin. |
| Notifikasi email/WhatsApp otomatis | `mail()` diblokir hosting; WhatsApp butuh API berbayar + API key. | Riwayat status yang tampil di halaman pemesan + tautan `wa.me` siap-kirim (tanpa API) + panel "Perlu tindakan" di dashboard admin. |
| Integrasi SIMAKSI resmi | SIMAKSI tidak menyediakan API publik; penerbit izin adalah pengelola kawasan. | Kolom `booking.nomor_simaksi` + tautan pengelola resmi per gunung (`config/tautan-resmi.php`). MUNCAK hanya mencatat nomor, bukan menerbitkan izin. |
| Riwayat perubahan status | Murni PHP + MySQL. | Tabel `booking_status_log`, ditulis di setiap transisi. |
| Pengujian otomatis | Tidak boleh Node/Docker/PHPUnit-Composer. | Runner PHP CLI murni di `tests/`. |

**Konsekuensi yang harus disadari:** tidak ada konfirmasi pembayaran otomatis dan
tidak ada pesan yang terkirim tanpa tindakan manusia. Ini disengaja — bukan
kekurangan implementasi, melainkan syarat agar situs tetap jalan di hosting gratis
dan tidak melanggar aturan proyek.

---

## 2. Pembayaran

### Alur
1. Pendaki mengirim booking → status `menunggu`.
2. Di halaman konfirmasi muncul bagian **06 Pembayaran**: tagihan, rekening/QRIS,
   dan formulir unggah bukti.
3. Bukti disimpan di `uploads/bukti-bayar/` (nama acak, folder ditolak `.htaccess`).
4. Admin membuka **Pembayaran**, memeriksa berkas, menandai *diterima*/*ditolak*.
5. Status pembayaran tampil ke pendaki saat halaman konfirmasi dibuka lagi.

### Yang wajib diisi sebelum dipakai
Di `config/app.php`:

```php
define('PEMBAYARAN_NOMINAL_PER_ORANG', 25000);  // 0 = belum ditetapkan
define('PEMBAYARAN_REKENING', [
    ['bank' => 'BCA', 'nomor' => '1234567890', 'atas_nama' => 'Pengelola Basecamp'],
]);
define('PEMBAYARAN_QRIS_LABEL', '');            // mis. "QRIS basecamp, minta ke petugas"
define('KONTAK_WA_ADMIN', '081234567890');      // kosong = tombol WhatsApp disembunyikan
```

Selama nilai rekening masih berawalan `ISI-` dan label QRIS kosong,
`pembayaran_siap()` bernilai `false` sehingga **instruksi dan formulir unggah
disembunyikan** dari pendaki. Halaman admin menampilkan peringatan agar tidak
lupa. Ini mencegah pendaki diarahkan ke rekening contoh.

### Keamanan
- Hanya pemesan yang sudah membuka booking di sesi ini (`$_SESSION['akses_booking']`).
- CSRF wajib; pembatasan laju `RATE_PEMBAYARAN` (10 per 15 menit per IP).
- Tipe berkas dari `finfo`, ukuran ≤ `UPLOAD_MAX_BYTES`, nama berkas diacak.
- Berkas tidak pernah disajikan langsung: hanya lewat `admin/pembayaran-unduh.php`
  setelah `require_admin()` dan `basename()` (anti path traversal).
- Satu baris pembayaran per booking (`UNIQUE booking_id`); unggah ulang
  mengganti berkas lama dan mengembalikan status ke `menunggu`.

### Yang sengaja TIDAK dilakukan
- Tidak menyimpan data kartu/VA apa pun.
- Tidak memanggil layanan pihak ketiga.
- Tidak mengubah status booking otomatis saat pembayaran diterima: konfirmasi
  tetap mensyaratkan dokumen wajib lengkap (`DOKUMEN_WAJIB`).

---

## 3. Riwayat perubahan status

Tabel: `booking_status_log` (booking_id, status_dari, status_ke, alasan, aktor,
admin_id, created_at). Ditulis oleh:

| Kejadian | Berkas | Aktor |
|---|---|---|
| Booking dibuat | `proses/simpan-booking.php` | `pemesan` |
| Admin mengubah status | `admin/booking.php` | `admin` |
| Admin menandai kedaluwarsa massal | `admin/booking.php` | `admin` |
| Pemesan membatalkan sendiri | `pages/konfirmasi.php` | `pemesan` |

Fungsi `riwayat_status_catat()` **tidak melempar error** bila tabel belum ada
(hanya masuk `error_log`), sehingga aplikasi yang sudah terpasang tidak mati
sebelum migrasi diimpor.

Tampil di: `admin/booking.php` (kartu *Riwayat status*) dan
`pages/konfirmasi.php` (bagian *03 Status pemesanan*).

---

## 4. SIMAKSI

- Kolom `booking.nomor_simaksi` (VARCHAR 60, divalidasi
  `^[A-Za-z0-9-/. ]{3,60}$`).
- Diisi admin dari halaman detail booking.
- Tautan pengelola resmi per gunung sudah ada di `config/tautan-resmi.php`.
- Nomor ikut tampil di halaman pemesan dan di pesan `wa.me`.

Ini **pencatatan**, bukan integrasi API. Jangan menuliskan di halaman publik
bahwa MUNCAK menerbitkan SIMAKSI.

---

## 5. Notifikasi (tanpa API)

- `wa_tautan($telepon, $pesan)` menormalkan `08…`, `8…`, `+62…` menjadi
  `https://wa.me/62…` dan menyandikan pesan. Tidak ada API key, tidak ada
  pengiriman otomatis: tautan dibuka pengguna.
- Admin: tombol "Kabari pemesan" di detail booking dan daftar pembayaran.
- Pendaki: tombol "Tanyakan lewat WhatsApp" di halaman konfirmasi (aktif bila
  `KONTAK_WA_ADMIN` diisi).
- Dashboard admin menampilkan panel **Perlu tindakan** berisi jumlah bukti bayar
  dan dokumen yang menunggu — pengganti notifikasi push/email.

---

## 6. Laporan & ekspor CSV

`admin/laporan.php` menampilkan kartu **Pembayaran periode ini** (nominal diterima,
jumlah bukti diterima/menunggu/ditolak, dan jumlah booking tanpa catatan bayar).
Nominal memakai nilai yang dicatat admin; bila kosong, dipakai
`PEMBAYARAN_NOMINAL_PER_ORANG` × jumlah peserta. Bila keduanya nol, tercatat 0.

Ekspor CSV menambah empat kolom setelah `Status`:

```
Nomor SIMAKSI, Nominal Bayar, Status Bayar, Metode Bayar
```

Semua sel tetap melewati `csv_aman()` sehingga isi tidak bisa menjadi formula Excel.

**Fallback penting:** bila `pembayaran` belum ada (hosting yang belum diimpor
migrasinya), halaman mendeteksinya dengan `SELECT 1 FROM pembayaran LIMIT 1`,
kartu disembunyikan, dan CSV kembali ke 10 kolom lama — bukan error 500.

---

## 7. Migrasi database

Untuk database yang **sudah berisi data** (hosting):

1. phpMyAdmin → pilih database → **Import** →
   `database/migrasi-fitur-tambahan.sql` → Go.
2. Pastikan muncul tabel `pembayaran` dan `booking_status_log`, dan kolom
   `booking.nomor_simaksi` ada.
3. File aman dijalankan ulang untuk pembuatan tabel; langkah `ALTER TABLE` akan
   gagal bila kolom sudah ada — itu tanda migrasi sudah pernah dijalankan.

Instalasi baru cukup memakai `database/schema.sql` (sudah memuat keduanya).

---

## 8. Berkas yang ditambah/diubah

**Baru**

```
database/migrasi-fitur-tambahan.sql
proses/upload-pembayaran.php
admin/pembayaran.php
admin/pembayaran-unduh.php
uploads/bukti-bayar/.htaccess
tests/run.php
tests/kasus.php
docs/fitur-tambahan.md
docs/pengujian.md
```

**Diubah**

```
config/app.php                 konstanta pembayaran + kontak WA
includes/functions.php         riwayat, pembayaran, rupiah, wa_tautan
includes/navbar.php            menu Pembayaran
pages/konfirmasi.php           bagian 06 pembayaran, riwayat, SIMAKSI, WA
proses/simpan-booking.php      catat riwayat awal
admin/booking.php              log transisi, kartu SIMAKSI/pembayaran/riwayat
admin/dashboard.php            panel Perlu tindakan
admin/laporan.php              kartu pembayaran + 4 kolom CSV baru
database/schema.sql            tabel + kolom baru
assets/css/style.css           gaya riwayat & instruksi pembayaran
.gitignore                     bukti bayar tidak masuk repo
```

**Catatan:** `AGENTS.md` bagian 10 belum memuat folder `tests/`. Struktur itu
adalah aturan permanen, jadi penambahannya menunggu persetujuan pemilik proyek.
