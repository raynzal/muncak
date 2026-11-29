# Data Gunung Merbabu — sumber resmi

Dokumen ini mencatat dari mana angka dan uraian jalur Merbabu di MUNCAK berasal,
supaya bisa diperiksa ulang dan diperbarui tanpa menebak.

Diperbarui: 27 November 2026 (data uji coba expo).

## Sumber

| Sumber | Dipakai untuk |
|---|---|
| <https://tngunungmerbabu.org/> (situs resmi Balai TN Gunung Merbabu) | daftar 5 jalur resmi, uraian jalur (Selo, Thekelan, Cuntel, Suwanting), basecamp, kewajiban SIMAKSI |
| <https://tngunungmerbabu.org/simaksi/> | alur perizinan: SIMAKSI wajib sebelum masuk kawasan |
| Pengumuman Balai TN, 17 Februari 2025 | Suwanting dibuka 20 Feb 2025 dengan kuota 50% = **164 orang/hari** |
| Kompas.com, 17 April 2025 (kutipan pengumuman Balai TN No. PG.8/T.35/TU/HMS/2.8/B/04/2025) | Selo dibuka 18 April 2025, kuota 100% = **578 orang/hari** |
| Kompas.com, 8 Desember 2025 (pengumuman No. PG.16/T.35/TU/HMS.1.8/B/12/2025) | Thekelan dibuka 10 Des 2025, kuota 30% = **118 orang/hari** dari daya dukung 391 |

## Jalur dan basecamp

| Jalur | Basecamp (resmi) | Kuota harian | Catatan |
|---|---|---|---|
| Selo | Basecamp Genting, Desa Selo, Boyolali | 578 | tanpa sumber air di sepanjang jalur |
| Suwanting | Jl. Suwanting, Banyuroto, Sawangan, Magelang | 164 | kemiringan rata-rata 30,8°, ada tanjakan 59,1° |
| Thekelan | Basecamp Thekelan, Desa Batur, Getasan, Semarang | 118 | Puncak Syarif → Kenteng Songo → Triangulasi |
| Cuntel | Basecamp Cuntel, Kopeng, Getasan, Semarang | belum diumumkan | sumber air di Pos I, edelweiss, view Rawa Pening |
| Wekas | Basecamp Wekas, Kec. Pakis, Magelang | belum diumumkan | situs resmi belum memuat uraian |

## Data teknis jalur

- **Jarak (km), estimasi jam, tingkat kesulitan** kelima jalur diisi berdasarkan
  data yang diberikan pemilik proyek, bukan angka resmi BTNGM. Estimasi berupa
  satu angka (titik tengah rentang), karena kolom `estimasi_jam` bertipe DECIMAL.
- **Kuota Wekas & Cuntel** tidak dibuatkan baris `kuota` karena belum ada angka
  resmi. Akibatnya kedua jalur itu tidak bisa dipesan sampai admin mengisi kuota
  yang benar.
- **Rating** dan **ketinggian** tidak diubah dari data sebelumnya.

## Cara memperbarui

1. Jalur & basecamp: Admin → Jalur (butuh peran `superadmin`).
2. Kuota harian: Admin → Kuota, pilih jalur + tanggal, isi kuota sesuai pengumuman
   terbaru, status `buka`.
3. Uraian gunung/persyaratan: Admin → Gunung → Edit.

Data jalur yang sama juga ditulis di `database/seed-gunung-jateng.sql`
(memakai JOIN `gunung.slug` + `jalur.nama`, bukan ID) agar ikut saat import di hosting.
