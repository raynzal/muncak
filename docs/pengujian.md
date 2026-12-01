# Pengujian Otomatis MUNCAK

Pengujian memakai **PHP CLI murni** — tanpa PHPUnit, Composer, Node, atau Docker,
agar tetap bisa dijalankan di XAMPP dan tidak menambah dependency hosting.

## Menjalankan

```bash
# dari root proyek
C:\xampp\php\php.exe tests\run.php
```

Di Git Bash:

```bash
/c/xampp/php/php.exe tests/run.php
```

Keluaran: satu baris per kasus, ringkasan `Lolos: n dari n`.
Exit code `0` bila semua lolos, `1` bila ada yang gagal (bisa dipakai di hook git).

## Cakupan

27 kasus, dibagi tiga kelompok:

1. **Fungsi murni** — `e()`, `slugify()`, `csv_aman()`, `tanggal_indo()`,
   `rupiah()`, label/badge status booking & pembayaran, aturan transisi status,
   `sql_menahan_kuota()`, `nominal_pembayaran()`, `pembayaran_batas()`,
   `pembayaran_terlambat()`, `wa_tautan()`, `wa_pesan_booking()`,
   `rate_pesan()`.
2. **State & pembatasan laju** — `ratelimit()` diuji dengan kunci unik lalu
   berkasnya dibersihkan; memastikan permintaan ke-(maks+1) diblokir.
3. **Pemeriksaan statis berkas** — setiap proses POST memuat `csrf_require()`
   (endpoint baca-saja harus memeriksa `REQUEST_METHOD`), setiap halaman admin
   memasang `require_admin()`/`require_role()`, jumlah `csrf_field()` ≥ jumlah
   form POST di seluruh berkas, folder unggahan punya `.htaccess` penolak,
   `schema.sql` dan migrasi memuat tabel fitur tambahan, serta ekspor laporan
   memuat kolom pembayaran/SIMAKSI dan tetap lewat `csv_aman()`.

## Yang TIDAK dicakup runner ini

- Query database dan transaksi (`SELECT … FOR UPDATE`, agregat kuota). Tidak
  dibuat karena butuh MySQL hidup; mencampur tes DB dengan tes CLI membuat
  runner rapuh di mesin tanpa XAMPP.
- Perilaku HTTP, sesi, unggahan nyata, dan tampilan. Itu diverifikasi manual
  (lihat daftar di bawah) karena InfinityFree dan XAMPP berbeda di level server.

## Verifikasi manual yang disarankan setelah perubahan

Jalankan XAMPP (Apache + MySQL), lalu:

1. `pages/booking.php` → kirim booking → kode muncul di `pages/konfirmasi.php`.
2. Unggah 3 dokumen wajib → status dokumen "menunggu verifikasi".
3. Unggah bukti bayar (setelah `PEMBAYARAN_*` diisi di `config/app.php`).
4. Admin → Pembayaran → terima bukti → pendaki melihat "Pembayaran sudah diterima".
5. Admin → Booking → ubah status + isi nomor SIMAKSI → cek kartu **Riwayat status**.
6. Pastikan `uploads/bukti-bayar/` dan `uploads/dokumen-pendaki/` tidak bisa
   dibuka langsung lewat browser (harus 403).
7. Dashboard admin menampilkan panel **Perlu tindakan** saat ada berkas menunggu.

## Hasil pengujian terakhir

```
Lolos: 27 dari 27 — Semua pengujian lolos.
```

Diverifikasi juga lewat HTTP (PHP built-in server + MySQL lokal):
semua halaman publik `200` tanpa `Fatal error`/`Warning`, halaman admin `302`
tanpa login, unggah bukti bayar menyimpan baris `pembayaran` + berkas acak,
verifikasi admin mengubah status, riwayat tercatat untuk aktor `admin` dan
`pemesan`, dan nomor SIMAKSI tersimpan.
