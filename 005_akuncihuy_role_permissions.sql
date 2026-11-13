-- Akuncihuy Stage 7: permission granular per modul dan per tindakan
-- Jalankan satu kali di database akuncihuy. Aman untuk dijalankan ulang.
SET NAMES utf8mb4;

INSERT INTO permissions(kode_permission,nama_permission,modul,aksi) VALUES
('dashboard.view','View dashboard','dashboard','view'),
('coa.view','View coa','coa','view'),
('coa.create','Create coa','coa','create'),
('coa.update','Update coa','coa','update'),
('coa.delete','Delete coa','coa','delete'),
('barang.view','View barang','barang','view'),
('barang.create','Create barang','barang','create'),
('barang.update','Update barang','barang','update'),
('barang.delete','Delete barang','barang','delete'),
('pelanggan.view','View pelanggan','pelanggan','view'),
('pelanggan.create','Create pelanggan','pelanggan','create'),
('pelanggan.update','Update pelanggan','pelanggan','update'),
('pelanggan.delete','Delete pelanggan','pelanggan','delete'),
('pemasok.view','View pemasok','pemasok','view'),
('pemasok.create','Create pemasok','pemasok','create'),
('pemasok.update','Update pemasok','pemasok','update'),
('pemasok.delete','Delete pemasok','pemasok','delete'),
('karyawan.view','View karyawan','karyawan','view'),
('karyawan.create','Create karyawan','karyawan','create'),
('karyawan.update','Update karyawan','karyawan','update'),
('karyawan.delete','Delete karyawan','karyawan','delete'),
('journals.view','View journals','journals','view'),
('journals.create','Create journals','journals','create'),
('journals.update','Update journals','journals','update'),
('journals.delete','Delete journals','journals','delete'),
('reports.view','View reports','reports','view'),
('settings.view','View settings','settings','view'),
('settings.update','Update settings','settings','update'),
('members.view','View members','members','view'),
('members.manage','Manage members','members','manage')
ON DUPLICATE KEY UPDATE nama_permission=VALUES(nama_permission),modul=VALUES(modul),aksi=VALUES(aksi);

-- Default Admin: dapat mengelola operasional, tetapi bukan anggota dan pengaturan inti.
INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT r.id_role,p.id_permission FROM roles r JOIN permissions p
WHERE r.kode_role='admin' AND p.kode_permission IN (
'dashboard.view','coa.view','coa.create','coa.update','coa.delete',
'barang.view','barang.create','barang.update','barang.delete',
'pelanggan.view','pelanggan.create','pelanggan.update','pelanggan.delete',
'pemasok.view','pemasok.create','pemasok.update','pemasok.delete',
'karyawan.view','karyawan.create','karyawan.update','karyawan.delete',
'journals.view','journals.create','journals.update','journals.delete',
'reports.view','settings.view','members.view');

-- Default Karyawan: hanya melihat dashboard, barang, pelanggan, dan pemasok.
-- Owner selalu memiliki seluruh izin melalui pemeriksaan backend.
INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT r.id_role,p.id_permission FROM roles r JOIN permissions p
WHERE r.kode_role='karyawan' AND p.kode_permission IN (
'dashboard.view','barang.view','pelanggan.view','pemasok.view');

-- Verifikasi katalog dan default role.
SELECT r.nama_role,p.kode_permission FROM role_permissions rp
JOIN roles r ON r.id_role=rp.id_role JOIN permissions p ON p.id_permission=rp.id_permission
ORDER BY r.kode_role,p.modul,p.aksi;
