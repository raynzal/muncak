-- ============================================================
-- MUNCAK — Data gunung & jalur pendakian Jawa Tengah (revisi)
-- Sumber: data pemilik proyek (grup >3.000 mdpl, kawasan Dieng,
--         menengah & ramah pemula, plus Lawu & Merapi).
--
-- Impor: phpMyAdmin → pilih database → Import → file ini.
-- Sifat: aman dijalankan ulang (upsert per slug / per nama jalur).
--        Tidak menghapus booking/peserta/dokumen.
--
-- Kategori:
--   gunung_tinggi = kelompok gunung tinggi (>3.000 mdpl, termasuk Lawu & Merapi)
--   dieng         = kawasan Dataran Tinggi Dieng (<3.000 mdpl)
--   ramah_pemula  = gunung menengah & ramah pemula
--   lainnya       = belum dikelompokkan
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 1. Gunung
-- ------------------------------------------------------------
INSERT INTO gunung (nama, slug, kategori, provinsi, lokasi, ketinggian_mdpl, rating, rating_jumlah, deskripsi, status) VALUES
('Gunung Slamet', 'gunung-slamet', 'gunung_tinggi', 'Jawa Tengah',
 'Pemalang, Banyumas, Brebes, Tegal, Purbalingga', 3428, 4.7, 1600,
 'Gunung tertinggi di Jawa Tengah. Gunung berapi aktif yang wilayahnya meliputi lima kabupaten; jalur Bambangan (Purbalingga) paling populer dan paling ramai.', 'aktif'),

('Gunung Sumbing', 'gunung-sumbing', 'gunung_tinggi', 'Jawa Tengah',
 'Magelang, Temanggung, Wonosobo', 3371, 4.6, 2000,
 'Gunung berapi dengan puncak berbentuk kerucut. Jalur Garung (Wonosobo) paling populer; jalur Kaliangkrik/Butuh melewati desa wisata "Nepal van Java".', 'aktif'),

('Gunung Sindoro', 'gunung-sindoro', 'gunung_tinggi', 'Jawa Tengah',
 'Temanggung, Wonosobo', 3136, 4.6, 1800,
 'Gunung berapi kembaran Sumbing. Jalur Kledung (Temanggung) paling populer karena akses basecamp mudah; jalur Sigedang/Tambi melewati perkebunan teh.', 'aktif'),

('Gunung Merbabu', 'gunung-merbabu', 'gunung_tinggi', 'Jawa Tengah',
 'Boyolali, Magelang, Semarang', 3145, 4.6, 3100,
 'Gunung berapi dengan sabana luas yang ikonik. Jalur Selo (Boyolali) paling populer; jalur Suwanting terkenal terjal dan terus menanjak.', 'aktif'),

('Gunung Lawu', 'gunung-lawu', 'gunung_tinggi', 'Jawa Tengah & Jawa Timur',
 'Karanganyar, Magetan, Ngawi', 3265, 4.6, 2900,
 'Gunung berapi di perbatasan Jawa Tengah–Jawa Timur. Sisi Jawa Tengah: Cemoro Kandang, Candi Cetho, dan Tambak. Sisi Jawa Timur: Cemoro Sewu, Singolangu, dan Jogorogo.', 'aktif'),

('Gunung Merapi', 'gunung-merapi', 'gunung_tinggi', 'Jawa Tengah & DI Yogyakarta',
 'Boyolali, Magelang, Klaten, Sleman', 2930, 4.5, 3100,
 'Gunung berapi paling aktif di Indonesia. Jalur resmi yang dibuka hanya Selo / New Selo (sisi utara); jalur selatan dan barat ditutup permanen karena risiko vulkanik.', 'aktif'),

('Gunung Prau', 'gunung-prau', 'dieng', 'Jawa Tengah',
 'Wonosobo, Banjarnegara, Kendal, Batang, Temanggung', 2565, 4.8, 3600,
 'Gunung di kawasan Dataran Tinggi Dieng yang terkenal karena matahari terbit di atas lautan awan. Jalur Patak Banteng (Wonosobo) paling cepat dan paling populer.', 'aktif'),

('Gunung Pakuwaja', 'gunung-pakuwaja', 'dieng', 'Jawa Tengah',
 'Wonosobo', NULL, 4.8, 128,
 'Puncak di kawasan Dieng dengan jalur dari Parikesit dan Sembungan (Kejajar). Menjadi alternatif yang lebih sepi dibanding Prau.', 'aktif'),

('Gunung Bismo', 'gunung-bismo', 'dieng', 'Jawa Tengah',
 'Wonosobo', 2365, 4.9, 289,
 'Gunung ramah pemula di kawasan Dieng yang dikenal karena kawah purbanya. Jalur Silandak paling populer, jalur Sikunang paling pendek.', 'aktif'),

('Gunung Kembang', 'gunung-kembang', 'dieng', 'Jawa Tengah',
 'Wonosobo', NULL, 4.4, 436,
 'Puncak di kawasan Dieng dengan dua jalur: Blembem (Kaliurip) yang paling populer dan Lengkong.', 'aktif'),

('Gunung Ungaran', 'gunung-ungaran', 'ramah_pemula', 'Jawa Tengah',
 'Semarang, Kendal', 2050, 4.6, 1200,
 'Gunung berapi di selatan Semarang. Jalur Mawar (Bandungan) punya camping ground lengkap; jalur Promasan melewati kebun teh Medini di Limbangan, Kendal.', 'aktif'),

('Gunung Telomoyo', 'gunung-telomoyo', 'ramah_pemula', 'Jawa Tengah',
 'Magelang, Semarang', 1894, 4.6, 5100,
 'Gunung berapi yang sebagian jalurnya dapat ditempuh kendaraan bermotor sampai dekat puncak. Jalur Dalangan (Ngablak) untuk kendaraan, jalur Arsal (Sepakung) untuk berjalan kaki.', 'aktif'),

('Gunung Andong', 'gunung-andong', 'ramah_pemula', 'Jawa Tengah',
 'Magelang', 1726, NULL, NULL,
 'Gunung ramah pemula di Magelang dengan banyak pilihan jalur; jalur Sawit paling populer karena waktu tempuh singkat.', 'aktif'),

('Gunung Muria', 'gunung-muria', 'ramah_pemula', 'Jawa Tengah',
 'Kudus, Jepara, Pati', 1602, NULL, NULL,
 'Gunung di pesisir utara Jawa Tengah. Jalur Rahtawu (Kudus) menuju Puncak Songolikur/Natas Angin; jalur Tempur dari sisi Jepara.', 'aktif'),

('Gunung Tidar', 'gunung-tidar', 'ramah_pemula', 'Jawa Tengah',
 'Kota Magelang', 503, 4.7, 721,
 'Puncak di tengah Kota Magelang, dikelola sebagai Kebun Raya Gunung Tidar dan tempat wisata religi; jalurnya berupa tangga beton berlampu.', 'aktif')
ON DUPLICATE KEY UPDATE
    nama            = VALUES(nama),
    kategori        = VALUES(kategori),
    provinsi        = VALUES(provinsi),
    lokasi          = VALUES(lokasi),
    ketinggian_mdpl = VALUES(ketinggian_mdpl),
    rating          = VALUES(rating),
    rating_jumlah   = VALUES(rating_jumlah),
    deskripsi       = VALUES(deskripsi),
    status          = VALUES(status);

-- ------------------------------------------------------------
-- 2. Jalur pendakian
--    Detail teknis (jarak, estimasi, kesulitan) diisi pada bagian 5.
-- ------------------------------------------------------------

-- Gunung Slamet (7 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Bambangan' AS nama, 'Purbalingga' AS titik_awal,
           'Jalur paling populer dan paling ramai, jarak tempuh relatif lebih pendek.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Guci', 'Tegal', 'Jalur dari sisi Tegal, dengan bonus pemandangan pemandian air panas di kaki gunung.', 'buka'
    UNION ALL SELECT 'Jalur Permadi', 'Tegal', 'Jalur alternatif dari sisi Tegal.', 'buka'
    UNION ALL SELECT 'Jalur Kaliwadas', 'Brebes', 'Jalur alternatif dari sisi barat gunung.', 'buka'
    UNION ALL SELECT 'Jalur Baturraden', 'Banyumas', 'Jalur alternatif dari arah Banyumas.', 'buka'
    UNION ALL SELECT 'Jalur Dipajaya', 'Pemalang', 'Jalur dari sisi Pemalang yang bertemu jalur Bambangan di Pos 3.', 'buka'
    UNION ALL SELECT 'Jalur Jurangmangu', 'Pemalang', 'Jalur alternatif dari sisi Pemalang.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-slamet'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Sumbing (6 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Garung' AS nama, 'Wonosobo' AS titik_awal,
           'Jalur klasik dan paling tua, paling populer bagi pendaki.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Kaliangkrik / Butuh', 'Magelang', 'Basecamp berada di desa wisata yang dijuluki "Nepal van Java".', 'buka'
    UNION ALL SELECT 'Jalur Mangli', 'Magelang', 'Jalur alternatif dari arah Magelang.', 'buka'
    UNION ALL SELECT 'Jalur Bowongso', 'Wonosobo', 'Relatif lebih santai, namun ada aturan adat setempat yang cukup ketat.', 'buka'
    UNION ALL SELECT 'Jalur Cepit Parakan', 'Temanggung', 'Jalur dari arah Parakan, Temanggung.', 'buka'
    UNION ALL SELECT 'Jalur Banaran', 'Temanggung', 'Jalur alternatif dari arah Temanggung.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-sumbing'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Sindoro (6 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Kledung' AS nama, 'Temanggung' AS titik_awal,
           'Jalur favorit karena akses transportasi ke basecamp mudah dan jalurnya jelas.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Bansari', 'Temanggung', 'Jalur alternatif dari arah Temanggung.', 'buka'
    UNION ALL SELECT 'Jalur Sigedang / Tambi', 'Wonosobo', 'Jalur utara yang melewati hamparan perkebunan teh Tambi.', 'buka'
    UNION ALL SELECT 'Jalur Alang-Alang Sewu', 'Wonosobo', 'Jalur dengan pemandangan hamparan rumput alang-alang.', 'buka'
    UNION ALL SELECT 'Jalur Bedakah', 'Wonosobo', 'Jalur alternatif dari arah Wonosobo.', 'buka'
    UNION ALL SELECT 'Jalur Ndoro Arum', 'Wonosobo', 'Jalur alternatif dari arah Wonosobo.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-sindoro'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Merbabu (5 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Selo' AS nama, 'Boyolali' AS titik_awal,
           'Jalur favorit utama dengan sabana luas yang ikonik.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Suwanting', 'Magelang', 'Trek terjal dan terus menanjak, dengan vegetasi pinus yang rapat.', 'buka'
    UNION ALL SELECT 'Jalur Wekas', 'Magelang', 'Relatif lebih pendek dan populer karena sumber airnya melimpah.', 'buka'
    UNION ALL SELECT 'Jalur Thekelan', 'Semarang', 'Jalur dari sisi Semarang.', 'buka'
    UNION ALL SELECT 'Jalur Cuntel', 'Semarang', 'Jalur alternatif dari sisi Semarang.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-merbabu'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Lawu (6 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Cemoro Kandang' AS nama, 'Karanganyar (Jawa Tengah)' AS titik_awal,
           'Jalur landai dan memutar, tertata rapi dan sangat populer dari sisi Jawa Tengah.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Candi Cetho', 'Karanganyar (Jawa Tengah)', 'Jalur terpanjang, melewati kawasan candi dan sabana Bulak Peperangan.', 'buka'
    UNION ALL SELECT 'Jalur Tambak', 'Karanganyar (Jawa Tengah)', 'Jalur alternatif di sisi barat yang relatif sepi dan teduh.', 'buka'
    UNION ALL SELECT 'Jalur Cemoro Sewu', 'Magetan (Jawa Timur)', 'Jalur terpendek dengan trek tangga batu yang terjal.', 'buka'
    UNION ALL SELECT 'Jalur Singolangu', 'Magetan (Jawa Timur)', 'Jalur dari sisi Jawa Timur.', 'buka'
    UNION ALL SELECT 'Jalur Jogorogo', 'Ngawi (Jawa Timur)', 'Jalur dari sisi Ngawi, Jawa Timur.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-lawu'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Merapi (1 buka + 3 ditutup)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur New Selo' AS nama, 'Boyolali' AS titik_awal,
           'Satu-satunya jalur resmi yang dibuka (sisi utara). Pendakian dibatasi sampai Pasar Bubrah karena aktivitas vulkanik.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Kinahrejo / Kaliurang', 'Sleman (DI Yogyakarta)', 'Jalur selatan yang ditutup permanen pascaerupsi 2010 karena risiko awan panas.', 'tutup'
    UNION ALL SELECT 'Jalur Babadan', 'Magelang', 'Jalur lama yang tidak lagi dibuka untuk pendakian umum.', 'tutup'
    UNION ALL SELECT 'Jalur Deles', 'Klaten', 'Jalur lama yang tidak lagi dibuka untuk pendakian umum.', 'tutup'
) v ON 1 = 1
WHERE g.slug = 'gunung-merapi'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Prau (6 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Patak Banteng' AS nama, 'Wonosobo' AS titik_awal,
           'Jalur paling cepat dan paling populer, sekitar 2–3 jam hingga puncak.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Dieng Wetan', 'Wonosobo', 'Jalur dari Dieng Wetan, lebih santai dan landai.', 'buka'
    UNION ALL SELECT 'Jalur Dwarawati', 'Banjarnegara', 'Jalur dari sisi Banjarnegara.', 'buka'
    UNION ALL SELECT 'Jalur Kalilembu', 'Wonosobo', 'Jalur alternatif yang santai dan tidak terlalu padat pendaki.', 'buka'
    UNION ALL SELECT 'Jalur Wates', 'Temanggung', 'Jalur dari sisi Temanggung.', 'buka'
    UNION ALL SELECT 'Jalur Igirmranak', 'Wonosobo', 'Jalur alternatif dari arah Wonosobo.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-prau'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Pakuwaja (3 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Parikesit' AS nama, 'Kejajar, Wonosobo' AS titik_awal,
           'Jalur dari Parikesit, Kejajar.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Sembungan', 'Kejajar, Wonosobo', 'Jalur dari desa Sembungan, desa tertinggi di Jawa.', 'buka'
    UNION ALL SELECT 'Jalur Wates', 'Temanggung / Wonosobo', 'Jalur dari sisi Wates.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-pakuwaja'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Bismo (5 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Silandak' AS nama, 'Wonosobo' AS titik_awal,
           'Jalur paling populer untuk menikmati pemandangan kawah purba Bismo.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Sikunang', 'Wonosobo', 'Jalur terpendek menuju puncak.', 'buka'
    UNION ALL SELECT 'Jalur Deroduwur', 'Wonosobo', 'Jalur alternatif dengan waktu tempuh singkat.', 'buka'
    UNION ALL SELECT 'Jalur Pulosari', 'Wonosobo', 'Jalur alternatif dari arah Pulosari.', 'buka'
    UNION ALL SELECT 'Jalur Maron', 'Wonosobo', 'Jalur alternatif dari sisi Maron.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-bismo'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Kembang (2 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Blembem' AS nama, 'Kaliurip, Wonosobo' AS titik_awal,
           'Jalur paling populer dari Kaliurip.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Lengkong', 'Wonosobo', 'Jalur alternatif dari sisi Lengkong.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-kembang'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Ungaran (4 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Mawar' AS nama, 'Bandungan, Semarang' AS titik_awal,
           'Jalur paling populer dengan fasilitas camping ground yang lengkap.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Perantunan', 'Bandungan, Semarang', 'Jalur yang menyajikan hutan masih asri.', 'buka'
    UNION ALL SELECT 'Jalur Promasan', 'Limbangan, Kendal', 'Jalur yang melewati hamparan kebun teh Medini.', 'buka'
    UNION ALL SELECT 'Jalur Gedong Songo', 'Bandungan, Semarang', 'Jalur yang melewati kawasan candi Gedong Songo.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-ungaran'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Telomoyo (4 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Dalangan' AS nama, 'Ngablak, Magelang' AS titik_awal,
           'Berupa jalan aspal/beton: bisa ditempuh sepeda motor atau jip sampai dekat puncak.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Arsal', 'Sepakung, Semarang', 'Jalur untuk berjalan kaki secara konvensional.', 'buka'
    UNION ALL SELECT 'Jalur Pandean', 'Semarang', 'Jalur alternatif dari sisi Pandean.', 'buka'
    UNION ALL SELECT 'Jalur Awu-awu', 'Semarang', 'Jalur alternatif dari sisi Awu-awu.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-telomoyo'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Andong (6 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Sawit' AS nama, 'Magelang' AS titik_awal,
           'Jalur paling populer dan paling singkat menuju puncak.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Pendem', 'Magelang', 'Jalur alternatif dari sisi Pendem.', 'buka'
    UNION ALL SELECT 'Jalur Gogik', 'Magelang', 'Jalur alternatif dari sisi Gogik.', 'buka'
    UNION ALL SELECT 'Jalur Temu', 'Magelang', 'Jalur alternatif dari sisi Temu.', 'buka'
    UNION ALL SELECT 'Jalur Kudusan', 'Magelang', 'Jalur alternatif dari sisi Kudusan.', 'buka'
    UNION ALL SELECT 'Jalur Sekararum Kembangan', 'Magelang', 'Jalur alternatif dari sisi Sekararum Kembangan.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-andong'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Muria (4 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Rahtawu' AS nama, 'Kudus' AS titik_awal,
           'Jalur utama menuju Puncak Songolikur / Natas Angin.' AS deskripsi, 'buka' AS status
    UNION ALL SELECT 'Jalur Colo', 'Kudus', 'Jalur dari sisi Colo, Kudus.', 'buka'
    UNION ALL SELECT 'Jalur Tempur', 'Jepara', 'Jalur dari sisi Tempur, Jepara.', 'buka'
    UNION ALL SELECT 'Jalur Semliro', 'Kudus', 'Jalur alternatif dari sisi Kudus.', 'buka'
) v ON 1 = 1
WHERE g.slug = 'gunung-muria'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- Gunung Tidar (1 jalur)
INSERT INTO jalur (gunung_id, nama, titik_awal, deskripsi, status)
SELECT g.id, v.nama, v.titik_awal, v.deskripsi, v.status
FROM gunung g JOIN (
    SELECT 'Jalur Tangga Kebonpolo' AS nama, 'Kota Magelang' AS titik_awal,
           'Jalur tangga beton yang rapi dan berlampu, dikelola sebagai Kebun Raya Gunung Tidar.' AS deskripsi, 'buka' AS status
) v ON 1 = 1
WHERE g.slug = 'gunung-tidar'
ON DUPLICATE KEY UPDATE titik_awal = VALUES(titik_awal), deskripsi = VALUES(deskripsi), status = VALUES(status);

-- ------------------------------------------------------------
-- 3. Bersihkan jalur lama yang tidak ada di daftar terbaru
--    (hanya jalan bila jalur itu belum dipakai booking/kuota)
-- ------------------------------------------------------------
DELETE FROM jalur WHERE gunung_id = (SELECT id FROM gunung WHERE slug = 'gunung-sumbing')
  AND nama IN ('Jalur Sipetung');
DELETE FROM jalur WHERE gunung_id = (SELECT id FROM gunung WHERE slug = 'gunung-prau')
  AND nama IN ('Jalur Dieng', 'Jalur Patak Banteng Baru');
DELETE FROM jalur WHERE gunung_id = (SELECT id FROM gunung WHERE slug = 'gunung-telomoyo')
  AND nama IN ('Jalur Pagergedog');
DELETE FROM jalur WHERE gunung_id = (SELECT id FROM gunung WHERE slug = 'gunung-bismo')
  AND nama IN ('Jalur Maron / Deroduwur');
DELETE FROM jalur WHERE gunung_id = (SELECT id FROM gunung WHERE slug = 'gunung-sumbing')
  AND nama IN ('Jalur Butuh Kaliangkrik');
DELETE FROM jalur WHERE gunung_id = (SELECT id FROM gunung WHERE slug = 'gunung-sindoro')
  AND nama IN ('Jalur Sigedang');


-- Kesulitan belum ditentukan untuk semua jalur.
UPDATE jalur SET kesulitan = NULL;

-- ------------------------------------------------------------
-- 4. Foto gunung (Wikimedia Commons + ilustrasi MUNCAK)
--    Atribusi: config/kredit-foto.php dan halaman "Kredit foto".
-- ------------------------------------------------------------
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-slamet.jpg'   WHERE slug = 'gunung-slamet';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-sumbing.jpg'  WHERE slug = 'gunung-sumbing';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-lawu.jpg'     WHERE slug = 'gunung-lawu';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-sindoro.jpg'  WHERE slug = 'gunung-sindoro';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-merbabu.jpg'  WHERE slug = 'gunung-merbabu';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-merapi.jpg'   WHERE slug = 'gunung-merapi';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-prau.jpg'     WHERE slug = 'gunung-prau';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-bismo.webp'   WHERE slug = 'gunung-bismo';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-ungaran.jpg'  WHERE slug = 'gunung-ungaran';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-telomoyo.jpg' WHERE slug = 'gunung-telomoyo';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-tidar.jpg'    WHERE slug = 'gunung-tidar';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-pakuwaja.jpg' WHERE slug = 'gunung-pakuwaja';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-kembang.jpg'  WHERE slug = 'gunung-kembang';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-andong.jpg'   WHERE slug = 'gunung-andong';
UPDATE gunung SET gambar = 'assets/img/gunung/gunung-muria.jpg'    WHERE slug = 'gunung-muria';

-- Koordinat puncak (perkiraan, bisa diubah di Admin > Gunung)
UPDATE gunung SET latitude=-7.2420, longitude=109.2080 WHERE slug='gunung-slamet';
UPDATE gunung SET latitude=-7.3840, longitude=110.0700 WHERE slug='gunung-sumbing';
UPDATE gunung SET latitude=-7.6250, longitude=111.1910 WHERE slug='gunung-lawu';
UPDATE gunung SET latitude=-7.3000, longitude=109.9960 WHERE slug='gunung-sindoro';
UPDATE gunung SET latitude=-7.4550, longitude=110.4400 WHERE slug='gunung-merbabu';
UPDATE gunung SET latitude=-7.5400, longitude=110.4460 WHERE slug='gunung-merapi';
UPDATE gunung SET latitude=-7.1920, longitude=109.9250 WHERE slug='gunung-prau';
UPDATE gunung SET latitude=-7.1830, longitude=109.9160 WHERE slug='gunung-bismo';
UPDATE gunung SET latitude=-7.2000, longitude=109.9500 WHERE slug='gunung-kembang';
UPDATE gunung SET latitude=-7.2110, longitude=109.9310 WHERE slug='gunung-pakuwaja';
UPDATE gunung SET latitude=-7.1800, longitude=110.3500 WHERE slug='gunung-ungaran';
UPDATE gunung SET latitude=-7.3800, longitude=110.4000 WHERE slug='gunung-telomoyo';
UPDATE gunung SET latitude=-7.3940, longitude=110.3630 WHERE slug='gunung-andong';
UPDATE gunung SET latitude=-7.4800, longitude=110.2200 WHERE slug='gunung-tidar';
UPDATE gunung SET latitude=-6.6200, longitude=110.8830 WHERE slug='gunung-muria';

-- ===========================================================================
-- Jalur Merbabu: titik awal & uraian mengikuti situs resmi Balai TN Gunung
-- Merbabu (tngunungmerbabu.org). Memakai JOIN slug + nama agar tidak
-- bergantung pada ID hasil auto-increment.
-- ===========================================================================
UPDATE jalur j JOIN gunung g ON g.id = j.gunung_id
   SET j.titik_awal = 'Basecamp Genting, Desa Selo, Boyolali',
       j.deskripsi  = 'Basecamp Genting, Desa Selo (Boyolali). Jalur favorit dengan savana luas dan pemandangan ke arah Gunung Merapi. Uraian Balai TN Gunung Merbabu menyebut sepanjang jalur ini tidak dijumpai sumber mata air, jadi bawa air secukupnya. Satwa yang sering terlihat antara lain rek-rekan, lutung, dan monyet ekor panjang.'
 WHERE g.slug = 'gunung-merbabu' AND j.nama = 'Jalur Selo';

UPDATE jalur j JOIN gunung g ON g.id = j.gunung_id
   SET j.titik_awal = 'Jl. Suwanting, Banyuroto, Sawangan, Magelang',
       j.deskripsi  = 'Basecamp Jl. Suwanting, Banyuroto, Sawangan (Magelang), sisi barat gunung. Situs resmi menyebut kemiringan rata-rata 30,8 derajat dengan beberapa tanjakan mencapai 59,1 derajat, sehingga dijuluki jalur tanpa bonus dan tidak disarankan untuk pendaki pemula.'
 WHERE g.slug = 'gunung-merbabu' AND j.nama = 'Jalur Suwanting';

UPDATE jalur j JOIN gunung g ON g.id = j.gunung_id
   SET j.titik_awal = 'Basecamp Wekas, Kec. Pakis, Magelang',
       j.deskripsi  = 'Basecamp Wekas, Kecamatan Pakis (Kab. Magelang). Situs resmi Balai TN Gunung Merbabu belum memuat uraian jalur ini dan kuota hariannya belum diumumkan; konfirmasi kondisi jalur ke pengelola basecamp sebelum berangkat.'
 WHERE g.slug = 'gunung-merbabu' AND j.nama = 'Jalur Wekas';

UPDATE jalur j JOIN gunung g ON g.id = j.gunung_id
   SET j.titik_awal = 'Basecamp Cuntel, Kopeng, Getasan, Semarang',
       j.deskripsi  = 'Basecamp Cuntel, Kopeng, Kecamatan Getasan (Kab. Semarang). Sumber air ada di sekitar Pos I; sebelum pemancar terdapat hamparan edelweiss dan pandangan ke Rawa Pening. Jalur ini bertemu jalur Thekelan dan Wekas di batas tiga kabupaten. Kuota harian belum diumumkan resmi, konfirmasi ke pengelola.'
 WHERE g.slug = 'gunung-merbabu' AND j.nama = 'Jalur Cuntel';

UPDATE jalur j JOIN gunung g ON g.id = j.gunung_id
   SET j.titik_awal = 'Basecamp Thekelan, Desa Batur, Getasan, Semarang',
       j.deskripsi  = 'Basecamp Thekelan, Desa Batur, Kecamatan Getasan (Kab. Semarang). Melewati Puncak Syarif lalu Kenteng Songo dan Triangulasi, dengan beberapa sumber mata air serta titik pandang Pereng Putih dan Watu Gubug. Setelah Pos III jalur terbuka dan menanjak curam.'
 WHERE g.slug = 'gunung-merbabu' AND j.nama = 'Jalur Thekelan';

UPDATE gunung
   SET persyaratan = '1) SIMAKSI (izin masuk kawasan) wajib dan diajukan daring melalui www.tngunungmerbabu.org. Bukti pemesanan di MUNCAK bukan izin masuk.\n2) Wajib mematuhi protokol wisata pendakian sesuai SK Kepala Balai No. SK.39/T.35/TEK/04/2024.\n3) Tarif tiket mengikuti PP No. 36 Tahun 2024.\n4) Bawa KTP asli dan surat keterangan sehat; unggah salinannya di halaman konfirmasi.\n5) Kuota harian per jalur dibatasi; cek sisa kuota sebelum menentukan tanggal.'
 WHERE slug = 'gunung-merbabu';


-- ===========================================================================
-- 5. Detail teknis jalur (jarak, estimasi, kesulitan, status)
--    Sumber: data pemilik proyek. Estimasi berupa satu angka (titik tengah
--    rentang yang diberikan), karena kolom estimasi_jam bertipe DECIMAL.
-- ===========================================================================
UPDATE jalur j
JOIN gunung g ON g.id = j.gunung_id
JOIN (
    SELECT 'gunung-slamet' AS slug, 'Jalur Bambangan' AS nama, 7 AS jarak, 10 AS jam, 'sulit' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-slamet' AS slug, 'Jalur Baturraden' AS nama, 8 AS jarak, 10.5 AS jam, 'sulit' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-slamet' AS slug, 'Jalur Dipajaya' AS nama, 9 AS jarak, 12 AS jam, 'sulit' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-slamet' AS slug, 'Jalur Guci' AS nama, 9 AS jarak, 11 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-slamet' AS slug, 'Jalur Jurangmangu' AS nama, 8 AS jarak, 10.5 AS jam, 'sulit' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-slamet' AS slug, 'Jalur Kaliwadas' AS nama, 10 AS jarak, 13.5 AS jam, 'sulit' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-slamet' AS slug, 'Jalur Permadi' AS nama, 9 AS jarak, 11 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sumbing' AS slug, 'Jalur Banaran' AS nama, 7 AS jarak, 8 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sumbing' AS slug, 'Jalur Bowongso' AS nama, 8 AS jarak, 9 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sumbing' AS slug, 'Jalur Cepit Parakan' AS nama, 6 AS jarak, 7 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sumbing' AS slug, 'Jalur Garung' AS nama, 7 AS jarak, 8 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sumbing' AS slug, 'Jalur Kaliangkrik / Butuh' AS nama, 8 AS jarak, 9 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sumbing' AS slug, 'Jalur Mangli' AS nama, 7 AS jarak, 8 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-lawu' AS slug, 'Jalur Candi Cetho' AS nama, 8 AS jarak, 7 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-lawu' AS slug, 'Jalur Cemoro Kandang' AS nama, 6 AS jarak, 6 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-lawu' AS slug, 'Jalur Cemoro Sewu' AS nama, 7 AS jarak, 7 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-lawu' AS slug, 'Jalur Jogorogo' AS nama, 8 AS jarak, 8 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-lawu' AS slug, 'Jalur Singolangu' AS nama, 9.5 AS jarak, 9 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-lawu' AS slug, 'Jalur Tambak' AS nama, 7 AS jarak, 7 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-merbabu' AS slug, 'Jalur Cuntel' AS nama, 7 AS jarak, 8 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-merbabu' AS slug, 'Jalur Selo' AS nama, 6 AS jarak, 7 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-merbabu' AS slug, 'Jalur Suwanting' AS nama, 7 AS jarak, 8 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-merbabu' AS slug, 'Jalur Thekelan' AS nama, 8 AS jarak, 9 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-merbabu' AS slug, 'Jalur Wekas' AS nama, 7 AS jarak, 8 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sindoro' AS slug, 'Jalur Alang-Alang Sewu' AS nama, 7 AS jarak, 8 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sindoro' AS slug, 'Jalur Bansari' AS nama, 8 AS jarak, 9 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sindoro' AS slug, 'Jalur Bedakah' AS nama, 7 AS jarak, 8 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sindoro' AS slug, 'Jalur Kledung' AS nama, 6 AS jarak, 7 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sindoro' AS slug, 'Jalur Ndoro Arum' AS nama, 7 AS jarak, 8 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-sindoro' AS slug, 'Jalur Sigedang / Tambi' AS nama, 8 AS jarak, 9 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-merapi' AS slug, 'Jalur Babadan' AS nama, NULL AS jarak, NULL AS jam, 'sulit' AS kesulitan, 'tutup' AS status
    UNION ALL     SELECT 'gunung-merapi' AS slug, 'Jalur Deles' AS nama, NULL AS jarak, NULL AS jam, 'sulit' AS kesulitan, 'tutup' AS status
    UNION ALL     SELECT 'gunung-merapi' AS slug, 'Jalur Kinahrejo / Kaliurang' AS nama, NULL AS jarak, NULL AS jam, 'sulit' AS kesulitan, 'tutup' AS status
    UNION ALL     SELECT 'gunung-merapi' AS slug, 'Jalur New Selo' AS nama, 4 AS jarak, 4 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-prau' AS slug, 'Jalur Dieng Wetan' AS nama, 4 AS jarak, 3.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-prau' AS slug, 'Jalur Dwarawati' AS nama, 5 AS jarak, 4.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-prau' AS slug, 'Jalur Igirmranak' AS nama, 4.5 AS jarak, 4 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-prau' AS slug, 'Jalur Kalilembu' AS nama, 4 AS jarak, 3.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-prau' AS slug, 'Jalur Patak Banteng' AS nama, 4.5 AS jarak, 4 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-prau' AS slug, 'Jalur Wates' AS nama, 5 AS jarak, 4.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-bismo' AS slug, 'Jalur Deroduwur' AS nama, 4 AS jarak, 3.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-bismo' AS slug, 'Jalur Maron' AS nama, 4.5 AS jarak, 4 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-bismo' AS slug, 'Jalur Pulosari' AS nama, 4 AS jarak, 3.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-bismo' AS slug, 'Jalur Sikunang' AS nama, 3.5 AS jarak, 3.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-bismo' AS slug, 'Jalur Silandak' AS nama, 4 AS jarak, 3.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-ungaran' AS slug, 'Jalur Gedong Songo' AS nama, 4 AS jarak, 3.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-ungaran' AS slug, 'Jalur Mawar' AS nama, 4.5 AS jarak, 4 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-ungaran' AS slug, 'Jalur Perantunan' AS nama, 5 AS jarak, 4.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-ungaran' AS slug, 'Jalur Promasan' AS nama, 5 AS jarak, 4.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-telomoyo' AS slug, 'Jalur Arsal' AS nama, 3 AS jarak, 2.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-telomoyo' AS slug, 'Jalur Awu-awu' AS nama, 3.5 AS jarak, 3 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-telomoyo' AS slug, 'Jalur Dalangan' AS nama, 4 AS jarak, 3.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-telomoyo' AS slug, 'Jalur Pandean' AS nama, 3.5 AS jarak, 3 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-andong' AS slug, 'Jalur Gogik' AS nama, 3 AS jarak, 2.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-andong' AS slug, 'Jalur Kudusan' AS nama, 3 AS jarak, 2.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-andong' AS slug, 'Jalur Pendem' AS nama, 2.5 AS jarak, 2.3 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-andong' AS slug, 'Jalur Sawit' AS nama, 3 AS jarak, 2.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-andong' AS slug, 'Jalur Sekararum Kembangan' AS nama, 3 AS jarak, 2.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-andong' AS slug, 'Jalur Temu' AS nama, 3 AS jarak, 2.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-muria' AS slug, 'Jalur Colo' AS nama, 5 AS jarak, 4.5 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-muria' AS slug, 'Jalur Rahtawu' AS nama, 5 AS jarak, 4.5 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-muria' AS slug, 'Jalur Semliro' AS nama, 5 AS jarak, 4.5 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-muria' AS slug, 'Jalur Tempur' AS nama, 6 AS jarak, 5.5 AS jam, 'sedang' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-tidar' AS slug, 'Jalur Tangga Kebonpolo' AS nama, 1 AS jarak, 0.8 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-kembang' AS slug, 'Jalur Blembem' AS nama, 3 AS jarak, 2.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-kembang' AS slug, 'Jalur Lengkong' AS nama, 3 AS jarak, 2.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-pakuwaja' AS slug, 'Jalur Parikesit' AS nama, 3 AS jarak, 2.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-pakuwaja' AS slug, 'Jalur Sembungan' AS nama, 3 AS jarak, 2.5 AS jam, 'mudah' AS kesulitan, 'buka' AS status
    UNION ALL     SELECT 'gunung-pakuwaja' AS slug, 'Jalur Wates' AS nama, 3.5 AS jarak, 3 AS jam, 'mudah' AS kesulitan, 'buka' AS status
) v ON v.slug = g.slug AND v.nama = j.nama
SET j.jarak_km     = v.jarak,
    j.estimasi_jam = v.jam,
    j.kesulitan    = v.kesulitan,
    j.status       = v.status;


-- ===========================================================================
-- 6. Kuota resmi Gunung Merbabu (27 November - 10 Desember 2026)
--    Sumber: pengumuman resmi Balai TN Gunung Merbabu. Tidak ditimpa.
-- ===========================================================================
INSERT INTO kuota (jalur_id, tanggal, kuota_maks, status, catatan)
SELECT j.id, v.tanggal, r.maks, 'buka',
       'Kuota mengikuti pengumuman resmi Balai TN Gunung Merbabu (2025). Perbarui bila ada jadwal baru.'
FROM jalur j
JOIN gunung g ON g.id = j.gunung_id
JOIN (
      SELECT 'Jalur Selo' AS nama, 578 AS maks
      UNION ALL SELECT 'Jalur Suwanting', 164
      UNION ALL SELECT 'Jalur Thekelan', 118
) r ON r.nama = j.nama
JOIN (
      SELECT '2026-11-27' AS tanggal
      UNION ALL SELECT '2026-11-28'
      UNION ALL SELECT '2026-11-29'
      UNION ALL SELECT '2026-11-30'
      UNION ALL SELECT '2026-12-01'
      UNION ALL SELECT '2026-12-02'
      UNION ALL SELECT '2026-12-03'
      UNION ALL SELECT '2026-12-04'
      UNION ALL SELECT '2026-12-05'
      UNION ALL SELECT '2026-12-06'
      UNION ALL SELECT '2026-12-07'
      UNION ALL SELECT '2026-12-08'
      UNION ALL SELECT '2026-12-09'
      UNION ALL SELECT '2026-12-10'
) v
WHERE g.slug = 'gunung-merbabu'
  AND NOT EXISTS (
      SELECT 1 FROM kuota k WHERE k.jalur_id = j.id AND k.tanggal = v.tanggal
  );

INSERT INTO kuota (jalur_id, tanggal, kuota_maks, status)
SELECT j.id, '2026-11-30', 30, 'buka'
FROM jalur j JOIN gunung g ON g.id = j.gunung_id
WHERE g.slug = 'gunung-prau' AND j.nama = 'Jalur Patak Banteng'
  AND NOT EXISTS (
      SELECT 1 FROM kuota k WHERE k.jalur_id = j.id AND k.tanggal = '2026-11-30'
  );

-- ===========================================================================
-- 7. Kuota default: 30 orang per jalur untuk 1-30 Desember 2026.
--    Baris yang sudah ada tidak diubah; status mengikuti status jalur.
-- ===========================================================================
INSERT INTO kuota (jalur_id, tanggal, kuota_maks, status, catatan)
SELECT j.id, v.tanggal, 30, j.status, 'Kuota default 30 orang per jalur.'
FROM jalur j
JOIN (
      SELECT '2026-12-01' AS tanggal
      UNION ALL SELECT '2026-12-02'
      UNION ALL SELECT '2026-12-03'
      UNION ALL SELECT '2026-12-04'
      UNION ALL SELECT '2026-12-05'
      UNION ALL SELECT '2026-12-06'
      UNION ALL SELECT '2026-12-07'
      UNION ALL SELECT '2026-12-08'
      UNION ALL SELECT '2026-12-09'
      UNION ALL SELECT '2026-12-10'
      UNION ALL SELECT '2026-12-11'
      UNION ALL SELECT '2026-12-12'
      UNION ALL SELECT '2026-12-13'
      UNION ALL SELECT '2026-12-14'
      UNION ALL SELECT '2026-12-15'
      UNION ALL SELECT '2026-12-16'
      UNION ALL SELECT '2026-12-17'
      UNION ALL SELECT '2026-12-18'
      UNION ALL SELECT '2026-12-19'
      UNION ALL SELECT '2026-12-20'
      UNION ALL SELECT '2026-12-21'
      UNION ALL SELECT '2026-12-22'
      UNION ALL SELECT '2026-12-23'
      UNION ALL SELECT '2026-12-24'
      UNION ALL SELECT '2026-12-25'
      UNION ALL SELECT '2026-12-26'
      UNION ALL SELECT '2026-12-27'
      UNION ALL SELECT '2026-12-28'
      UNION ALL SELECT '2026-12-29'
      UNION ALL SELECT '2026-12-30'
) v
WHERE NOT EXISTS (
    SELECT 1 FROM kuota k
    WHERE k.jalur_id = j.id AND k.tanggal = v.tanggal
);
