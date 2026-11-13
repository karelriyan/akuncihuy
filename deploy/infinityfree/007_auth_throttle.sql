-- ============================================================
-- MIGRASI 07: RATE LIMIT LOGIN & REGISTER (auth_throttle)
-- Untuk database yang SUDAH ter-import di hosting.
--
-- CARA PAKAI:
-- 1. Buka phpMyAdmin dari panel hosting.
-- 2. Klik nama database aplikasi di daftar sebelah KIRI.
-- 3. Tab "SQL" -> tempel isi file ini -> "Go".
--
-- Idempoten: CREATE TABLE IF NOT EXISTS, aman dijalankan ulang.
-- Tabel dipakai api.php untuk membatasi maksimal 5 percobaan gagal
-- per 15 menit per kunci (login:<ip>:<username> dan reg:<ip>).
-- ============================================================

CREATE TABLE IF NOT EXISTS auth_throttle (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  kunci VARCHAR(191) NOT NULL,
  percobaan INT NOT NULL DEFAULT 0,
  pertama_pada DATETIME NOT NULL,
  terakhir_pada DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_auth_throttle_kunci (kunci)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
