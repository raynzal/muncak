-- ============================================================
-- MUNCAK — Migrasi: fitur tambahan (pembayaran, riwayat status, SIMAKSI)
--
-- Untuk database yang SUDAH ada isinya (mis. yang sudah dipasang di hosting).
-- Instalasi baru TIDAK perlu file ini: database/schema.sql sudah memuatnya.
--
-- Cara pakai: phpMyAdmin → pilih database → tab Import → file ini → Go.
-- Aman dijalankan ulang: pembuatan tabel memakai IF NOT EXISTS.
-- Bila langkah ALTER gagal karena kolom sudah ada, itu tanda migrasi
-- sebelumnya sudah dijalankan — lanjutkan saja.
--
-- Target: MySQL 5.7+/8.0, MariaDB 10.3+
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 8. pembayaran — bukti bayar per booking (diverifikasi manual admin)
--    Tidak memakai payment gateway: hosting gratis memblokir webhook
--    (request mesin ke mesin), jadi pembayaran dicatat + diperiksa admin.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pembayaran (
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
--    Ditulis setiap kali status berubah (pemesan, admin, atau sistem).
--    Baris awal (dari NULL) menandai pemesanan dibuat.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS booking_status_log (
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
-- 10. booking.nomor_simaksi — nomor izin masuk resmi (SIMAKSI/e-SIMAKSI)
--     Diisi pengelola setelah pendaki menyerahkan izin dari pengelola
--     kawasan. MUNCAK tidak menerbitkan SIMAKSI, hanya mencatat nomornya.
-- ------------------------------------------------------------
ALTER TABLE booking
  ADD COLUMN nomor_simaksi VARCHAR(60) NULL DEFAULT NULL AFTER alasan_status,
  ADD KEY idx_booking_simaksi (nomor_simaksi);
