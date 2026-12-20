-- ============================================================
-- MUNCAK — Skema Database (Tahap 3: Desain Final)
-- Target  : MySQL 5.7+/8.0, MariaDB 10.3+ (shared hosting umum)
-- Engine  : InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- Catatan : File ini BELUM diimpor. Impor hanya setelah disetujui.
--           Buat database lebih dulu (mis. `db_muncak`), lalu import file ini.
-- Dokumen : docs/desain-database-muncak.md
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. admin — akun pengelola (login panel admin)
-- ------------------------------------------------------------
CREATE TABLE admin (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  nama_lengkap  VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NULL DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('superadmin','admin') NOT NULL DEFAULT 'admin',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  last_login_at DATETIME     NULL DEFAULT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username),
  UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. gunung — master data gunung
-- ------------------------------------------------------------
CREATE TABLE gunung (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama            VARCHAR(100) NOT NULL,
  slug            VARCHAR(120) NOT NULL,
  kategori        ENUM('gunung_tinggi','dieng','ramah_pemula','lainnya') NOT NULL DEFAULT 'lainnya',
  provinsi        VARCHAR(100) NULL DEFAULT NULL,
  lokasi          VARCHAR(150) NULL DEFAULT NULL,
  ketinggian_mdpl INT UNSIGNED NULL DEFAULT NULL,
  rating          DECIMAL(2,1) NULL DEFAULT NULL,
  rating_jumlah   INT UNSIGNED NULL DEFAULT NULL,
  deskripsi       TEXT         NULL DEFAULT NULL,
  persyaratan     TEXT         NULL DEFAULT NULL,
  gambar          VARCHAR(255) NULL DEFAULT NULL,
  latitude        DECIMAL(10,7) NULL DEFAULT NULL,
  longitude       DECIMAL(10,7) NULL DEFAULT NULL,
  status          ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_gunung_slug (slug),
  KEY idx_gunung_status (status),
  KEY idx_gunung_kategori (kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. jalur — jalur pendakian milik satu gunung
-- ------------------------------------------------------------
CREATE TABLE jalur (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  gunung_id    INT UNSIGNED NOT NULL,
  nama         VARCHAR(100) NOT NULL,
  titik_awal   VARCHAR(150) NULL DEFAULT NULL,
  jarak_km     DECIMAL(5,2) NULL DEFAULT NULL,
  estimasi_jam DECIMAL(4,1) NULL DEFAULT NULL,
  kesulitan    ENUM('mudah','sedang','sulit') NULL DEFAULT NULL,
  deskripsi    TEXT         NULL DEFAULT NULL,
  status       ENUM('buka','tutup') NOT NULL DEFAULT 'buka',
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jalur_gunung_nama (gunung_id, nama),
  KEY idx_jalur_gunung (gunung_id),
  CONSTRAINT fk_jalur_gunung FOREIGN KEY (gunung_id) REFERENCES gunung (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. kuota — kuota harian per jalur (unik: jalur + tanggal)
--    Kuota terpakai TIDAK disimpan; dihitung dari agregat booking aktif.
-- ------------------------------------------------------------
CREATE TABLE kuota (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jalur_id   INT UNSIGNED NOT NULL,
  tanggal    DATE         NOT NULL,
  kuota_maks SMALLINT UNSIGNED NOT NULL,
  status     ENUM('buka','tutup') NOT NULL DEFAULT 'buka',
  catatan    VARCHAR(255) NULL DEFAULT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kuota_jalur_tanggal (jalur_id, tanggal),
  CONSTRAINT fk_kuota_jalur FOREIGN KEY (jalur_id) REFERENCES jalur (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. booking — transaksi pemesanan (data pemesan = kolom di sini)
--    Status aktif (menahan kuota): menunggu, dikonfirmasi, selesai
-- ------------------------------------------------------------
CREATE TABLE booking (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_booking     CHAR(12)     NOT NULL,
  jalur_id         INT UNSIGNED NOT NULL,
  tanggal          DATE         NOT NULL,
  jumlah_peserta   TINYINT UNSIGNED NOT NULL,
  nama_pemesan     VARCHAR(100) NOT NULL,
  email_pemesan    VARCHAR(120) NOT NULL,
  telepon_pemesan  VARCHAR(20)  NOT NULL,
  alamat_pemesan   VARCHAR(255) NULL DEFAULT NULL,
  catatan          TEXT         NULL DEFAULT NULL,
  status           ENUM('menunggu','dikonfirmasi','ditolak','dibatalkan','selesai','kedaluwarsa')
                     NOT NULL DEFAULT 'menunggu',
  token_submit     CHAR(64)     NULL DEFAULT NULL,
  pengguna_id      INT UNSIGNED NULL DEFAULT NULL,
  diproses_oleh    INT UNSIGNED NULL DEFAULT NULL,
  diproses_pada    DATETIME     NULL DEFAULT NULL,
  alasan_status    VARCHAR(255) NULL DEFAULT NULL,
  nomor_simaksi    VARCHAR(60)  NULL DEFAULT NULL,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_booking_kode (kode_booking),
  UNIQUE KEY uq_booking_token (token_submit),
  KEY idx_booking_jalur_tanggal_status (jalur_id, tanggal, status),
  KEY idx_booking_status (status),
  KEY idx_booking_created (created_at),
  KEY idx_booking_pengguna (pengguna_id),
  CONSTRAINT fk_booking_jalur FOREIGN KEY (jalur_id) REFERENCES jalur (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_booking_admin FOREIGN KEY (diproses_oleh) REFERENCES admin (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_booking_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. peserta — identitas tiap pendaki dalam satu booking
-- ------------------------------------------------------------
CREATE TABLE peserta (
  id                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id                INT UNSIGNED NOT NULL,
  nama                      VARCHAR(100) NOT NULL,
  nik                       VARCHAR(16)  NOT NULL,
  jenis_kelamin             ENUM('L','P') NOT NULL,
  tanggal_lahir             DATE         NULL DEFAULT NULL,
  telepon                   VARCHAR(20)  NULL DEFAULT NULL,
  alamat                    VARCHAR(255) NULL DEFAULT NULL,
  kontak_darurat_nama       VARCHAR(100) NULL DEFAULT NULL,
  kontak_darurat_telepon    VARCHAR(20)  NULL DEFAULT NULL,
  urutan                    TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_at                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_peserta_booking_nik (booking_id, nik),
  KEY idx_peserta_booking (booking_id),
  CONSTRAINT fk_peserta_booking FOREIGN KEY (booking_id) REFERENCES booking (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. dokumen — metadata berkas pendaki (file fisik di uploads/, acak)
-- ------------------------------------------------------------
CREATE TABLE dokumen (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id    INT UNSIGNED NOT NULL,
  peserta_id    INT UNSIGNED NULL DEFAULT NULL,
  jenis         ENUM('ktp','surat_sehat','surat_izin','lainnya') NOT NULL DEFAULT 'ktp',
  nama_asli     VARCHAR(255) NOT NULL,
  nama_file     VARCHAR(255) NOT NULL,
  mime_type     VARCHAR(100) NOT NULL,
  ukuran        INT UNSIGNED NOT NULL,
  status        ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_admin VARCHAR(255) NULL DEFAULT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dokumen_file (nama_file),
  KEY idx_dokumen_booking (booking_id),
  KEY idx_dokumen_peserta (peserta_id),
  CONSTRAINT fk_dokumen_booking FOREIGN KEY (booking_id) REFERENCES booking (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_dokumen_peserta FOREIGN KEY (peserta_id) REFERENCES peserta (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. pembayaran — bukti bayar per booking, diperiksa manual admin
--    Tanpa payment gateway: hosting gratis memblokir webhook (request
--    mesin ke mesin), jadi pembayaran dicatat lalu diverifikasi admin.
-- ------------------------------------------------------------
CREATE TABLE pembayaran (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id     INT UNSIGNED NOT NULL,
  metode         ENUM('transfer_bank','qris','e_wallet','tunai') NOT NULL DEFAULT 'transfer_bank',
  nominal        INT UNSIGNED NOT NULL DEFAULT 0,
  nama_pengirim  VARCHAR(100) NULL DEFAULT NULL,
  bukti_file     VARCHAR(255) NULL DEFAULT NULL,
  bukti_mime     VARCHAR(100) NULL DEFAULT NULL,
  bukti_ukuran   INT UNSIGNED NULL DEFAULT NULL,
  status         ENUM('menunggu','diterima','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_admin  VARCHAR(255) NULL DEFAULT NULL,
  diperiksa_oleh INT UNSIGNED NULL DEFAULT NULL,
  diperiksa_pada DATETIME     NULL DEFAULT NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pembayaran_booking (booking_id),
  KEY idx_pembayaran_status (status),
  CONSTRAINT fk_pembayaran_booking FOREIGN KEY (booking_id) REFERENCES booking (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pembayaran_admin FOREIGN KEY (diperiksa_oleh) REFERENCES admin (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. booking_status_log — riwayat perubahan status booking
--    Baris pertama (status_dari NULL) menandai pemesanan dibuat.
-- ------------------------------------------------------------
CREATE TABLE booking_status_log (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_id  INT UNSIGNED NOT NULL,
  status_dari ENUM('menunggu','dikonfirmasi','ditolak','dibatalkan','selesai','kedaluwarsa')
                NULL DEFAULT NULL,
  status_ke   ENUM('menunggu','dikonfirmasi','ditolak','dibatalkan','selesai','kedaluwarsa')
                NOT NULL,
  alasan      VARCHAR(255) NULL DEFAULT NULL,
  aktor       ENUM('sistem','pemesan','admin') NOT NULL DEFAULT 'sistem',
  admin_id    INT UNSIGNED NULL DEFAULT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_log_booking (booking_id, created_at),
  CONSTRAINT fk_log_booking FOREIGN KEY (booking_id) REFERENCES booking (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES admin (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. pengguna — akun pendaki (terpisah dari tabel admin)
-- ------------------------------------------------------------
CREATE TABLE pengguna (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NOT NULL,
  telepon       VARCHAR(20)  NULL DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  last_login_at DATETIME     NULL DEFAULT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pengguna_email (email),
  KEY idx_pengguna_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 11. ulasan — satu ulasan per pendaki per gunung
--     booking_id wajib terisi agar hanya pendaki yang pernah mendaki
--     (pesanan selesai/dikonfirmasi) yang bisa mengulas.
-- ------------------------------------------------------------
CREATE TABLE ulasan (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  gunung_id   INT UNSIGNED NOT NULL,
  pengguna_id INT UNSIGNED NOT NULL,
  booking_id  INT UNSIGNED NULL DEFAULT NULL,
  rating      TINYINT UNSIGNED NOT NULL DEFAULT 5,
  komentar    VARCHAR(1000) NULL DEFAULT NULL,
  status      ENUM('tampil','sembunyi') NOT NULL DEFAULT 'tampil',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ulasan_pengguna_gunung (pengguna_id, gunung_id),
  UNIQUE KEY uq_ulasan_booking (booking_id),
  KEY idx_ulasan_gunung_status (gunung_id, status),
  CONSTRAINT fk_ulasan_gunung FOREIGN KEY (gunung_id) REFERENCES gunung (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_booking FOREIGN KEY (booking_id) REFERENCES booking (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Query acuan (bukan bagian instalasi, hanya dokumentasi)
-- ============================================================
-- Catatan revisi (Tahap 6 + revisi data):
--   gunung.kategori, gunung.rating, gunung.rating_jumlah ditambahkan untuk
--   menyimpan kategori (gunung tinggi / kawasan Dieng / ramah pemula) dan
--   rating pengunjung. jalur.kesulitan dibuat boleh NULL = "belum ditentukan".
--
-- Kuota terpakai per jalur+tanggal:
--   SELECT COALESCE(SUM(jumlah_peserta), 0) AS terpakai
--   FROM booking
--   WHERE jalur_id = ? AND tanggal = ?
--     AND status IN ('menunggu','dikonfirmasi','selesai');
--
-- Kunci baris kuota sebelum menulis booking:
--   SELECT kuota_maks, status FROM kuota
--   WHERE jalur_id = ? AND tanggal = ? FOR UPDATE;
