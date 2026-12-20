-- ============================================================
-- MUNCAK — Migrasi: akun pendaki & ulasan
--
-- Menambah (tanpa menghapus data yang ada):
--   10. pengguna  — akun pendaki (daftar, masuk, riwayat pesanan)
--   11. ulasan    — ulasan & rating gunung dari pendaki yang pernah memesan
--   kolom booking.pengguna_id — penghubung pesanan ke akun pendaki
--
-- Cara pakai: phpMyAdmin → pilih database → tab Import → file ini → Go.
-- Aman dijalankan ulang:
--   * CREATE TABLE memakai IF NOT EXISTS.
--   * Bila langkah ALTER gagal karena kolom/indeks sudah ada, itu tanda
--     migrasi sebelumnya sudah dijalankan — lanjutkan saja.
--
-- Target: MySQL 5.7+/8.0, MariaDB 10.3+
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 10. pengguna — akun pendaki (terpisah dari tabel admin)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengguna (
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
--     booking_id diisi bila ulasan berasal dari pesanan yang selesai,
--     sehingga hanya pendaki yang benar-benar mendaki yang bisa mengulas.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ulasan (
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

-- ------------------------------------------------------------
-- booking.pengguna_id — agar akun bisa menampilkan "Pesanan saya".
-- Pesanan lama tetap sah (NULL) dan tetap bisa dibuka lewat kode + email.
-- ------------------------------------------------------------
ALTER TABLE booking
  ADD COLUMN pengguna_id INT UNSIGNED NULL DEFAULT NULL AFTER token_submit;

ALTER TABLE booking
  ADD KEY idx_booking_pengguna (pengguna_id);

ALTER TABLE booking
  ADD CONSTRAINT fk_booking_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna (id)
    ON UPDATE CASCADE ON DELETE SET NULL;
