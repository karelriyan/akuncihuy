-- ============================================================
-- MIGRASI 08: BERSIHKAN 7 PERMISSION USANG
-- coa.manage, barang.manage, pelanggan.manage, pemasok.manage,
-- karyawan.manage, journals.manage, settings.manage
-- tidak dipakai kode mana pun (hanya kode .view/.create/.update/.delete).
--
-- CARA PAKAI:
-- 1. Buka phpMyAdmin dari panel hosting.
-- 2. Tab "SQL" -> tempel isi file ini -> "Go".
--
-- Idempoten: baris yang sudah tidak ada akan di-skip begitu saja.
-- Penghapusan dilakukan dari role_permissions/member_permissions lebih
-- dulu, baru dari permissions, agar aman walau FK tidak aktif.
-- ============================================================

SET NAMES utf8mb4;

DELETE rp
FROM role_permissions rp
JOIN permissions p ON p.id_permission = rp.id_permission
WHERE p.kode_permission IN (
  'coa.manage', 'barang.manage', 'pelanggan.manage', 'pemasok.manage',
  'karyawan.manage', 'journals.manage', 'settings.manage'
);

DELETE mp
FROM member_permissions mp
JOIN permissions p ON p.id_permission = mp.id_permission
WHERE p.kode_permission IN (
  'coa.manage', 'barang.manage', 'pelanggan.manage', 'pemasok.manage',
  'karyawan.manage', 'journals.manage', 'settings.manage'
);

DELETE FROM permissions
WHERE kode_permission IN (
  'coa.manage', 'barang.manage', 'pelanggan.manage', 'pemasok.manage',
  'karyawan.manage', 'journals.manage', 'settings.manage'
);
