-- ============================================================
-- MIGRASI 09: HAPUS 3 TABEL MATI
-- profil_usaha, employee_positions, business_settings tidak dirujuk
-- kode mana pun (api.php, index.php, assets/app.js). audit_logs
-- TIDAK dihapus karena kini dipakai untuk pencatatan aktivitas.
--
-- CARA PAKAI:
-- 1. Buka phpMyAdmin dari panel hosting.
-- 2. Tab "SQL" -> tempel isi file ini -> "Go".
--
-- Idempoten: DROP TABLE IF EXISTS, aman dijalankan ulang.
-- SET FOREIGN_KEY_CHECKS=0/1 mengamankan penghapusan jika ada relasi
-- silang yang tersisa di database hosting.
-- ============================================================

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS profil_usaha;
DROP TABLE IF EXISTS employee_positions;
DROP TABLE IF EXISTS business_settings;
SET FOREIGN_KEY_CHECKS=1;
