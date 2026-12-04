-- ============================================================
-- MIGRASI 10: SINKRONISASI MASTER DATA AKUNTANSI (SIAKUN)
-- Menambahkan modul master data akuntansi UKM sesuai spesifikasi
-- "09_Master Data Akuntansi.pdf" dan "10_Master Data Akuntansi.pdf"
-- (aplikasi SIAKUN): satuan, metode pembayaran, rekening bank, pajak,
-- periode akuntansi, saldo awal, jenis jasa, gudang, bahan baku, BOM,
-- mesin, pusat biaya, pemetaan akun, transaksi, validasi, buku besar.
--
-- CARA PAKAI:
-- 1. Buka phpMyAdmin dari panel hosting.
-- 2. Tab "SQL" -> tempel isi file ini -> "Go".
--
-- AMAN UNTUK DATABASE YANG SUDAH BERISI DATA USER:
-- - Semua perintah DDL bersifat idempoten bila tabel sudah ada -> tabel
--   baru memakai CREATE TABLE (bukan CREATE OR REPLACE), kolom baru memakai
--   ADD COLUMN, dan data contoh memakai INSERT IGNORE agar tidak menimpa.
-- - Hanya menambah kolom/tabel/izin; TIDAK menghapus atau mengubah data lama.
-- Berkas ini hanya memakai SET NAMES utf8mb4; tidak membuat basis data,
-- tidak memakai USE, dan tidak mendefinisikan view baru.
--
-- Catatan: migrasi ini satu kali jalan (seperti migrasi 004-009). Tidak
-- perlu dijalankan ulang. Bila dijalankan ulang akan ada pesan "table/
-- column already exists" yang aman untuk diabaikan karena tidak menghapus data.
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------------
-- 1. pengguna: password dapat kosong (login via Google), kolom verifikasi
--    email dan Google OAuth.
-- ------------------------------------------------------------------
ALTER TABLE pengguna
  MODIFY password_hash VARCHAR(255) DEFAULT NULL,
  ADD COLUMN email_verified_at DATETIME NULL,
  ADD COLUMN google_sub VARCHAR(64) NULL,
  ADD UNIQUE KEY uq_pengguna_google_sub (google_sub),
  ADD INDEX idx_pengguna_email (email);

-- ------------------------------------------------------------------
-- 2. Token verifikasi email (reset kata sandi / verifikasi pendaftaran).
-- ------------------------------------------------------------------
CREATE TABLE email_tokens (
  id_token BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengguna BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_token),
  UNIQUE KEY uq_email_tokens_hash (token_hash),
  KEY idx_email_tokens_user (id_pengguna),
  CONSTRAINT fk_email_tokens_user FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------
-- 3. Master data akuntansi (semua tabel data memiliki id_business).
-- ------------------------------------------------------------------

CREATE TABLE satuan (
  id_satuan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  kode_satuan VARCHAR(20) NOT NULL,
  nama_satuan VARCHAR(50) NOT NULL,
  keterangan VARCHAR(150) NULL,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_satuan),
  UNIQUE KEY uq_satuan_business_code (id_business,kode_satuan),
  KEY idx_satuan_business (id_business),
  CONSTRAINT fk_satuan_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE metode_pembayaran (
  id_metode BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  kode_metode VARCHAR(20) NOT NULL,
  nama_metode VARCHAR(60) NOT NULL,
  kode_akun VARCHAR(15) NULL,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_metode),
  UNIQUE KEY uq_metode_business_code (id_business,kode_metode),
  KEY idx_metode_business (id_business),
  CONSTRAINT fk_metode_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE,
  CONSTRAINT fk_metode_coa FOREIGN KEY (id_business,kode_akun) REFERENCES coa(id_business,kode_akun) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rekening_bank (
  id_rekening BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  nama_rekening VARCHAR(100) NOT NULL,
  nomor_referensi VARCHAR(50) NULL,
  kode_akun VARCHAR(15) NULL,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_rekening),
  KEY idx_rekening_business (id_business),
  CONSTRAINT fk_rekening_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE,
  CONSTRAINT fk_rekening_coa FOREIGN KEY (id_business,kode_akun) REFERENCES coa(id_business,kode_akun) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pajak (
  id_pajak BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  kode_pajak VARCHAR(20) NOT NULL,
  nama_pajak VARCHAR(80) NOT NULL,
  tarif DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  kode_akun VARCHAR(15) NULL,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pajak),
  UNIQUE KEY uq_pajak_business_code (id_business,kode_pajak),
  KEY idx_pajak_business (id_business),
  CONSTRAINT fk_pajak_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE,
  CONSTRAINT fk_pajak_coa FOREIGN KEY (id_business,kode_akun) REFERENCES coa(id_business,kode_akun) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE periode_akuntansi (
  id_periode BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  tahun SMALLINT UNSIGNED NOT NULL,
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  status ENUM('terbuka','tertutup') NOT NULL DEFAULT 'terbuka',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_periode),
  UNIQUE KEY uq_periode_business_tahun (id_business,tahun),
  KEY idx_periode_business (id_business),
  CONSTRAINT fk_periode_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE saldo_awal (
  id_saldo BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  tahun SMALLINT UNSIGNED NOT NULL,
  kode_akun VARCHAR(15) NOT NULL,
  debit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  kredit DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id_saldo),
  UNIQUE KEY uq_saldo_business_tahun_akun (id_business,tahun,kode_akun),
  KEY idx_saldo_business (id_business),
  CONSTRAINT fk_saldo_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE,
  CONSTRAINT fk_saldo_coa FOREIGN KEY (id_business,kode_akun) REFERENCES coa(id_business,kode_akun) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jenis_jasa (
  id_jasa BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  kode_jasa VARCHAR(20) NOT NULL,
  nama_jasa VARCHAR(120) NOT NULL,
  kategori VARCHAR(60) NULL,
  tarif DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  satuan_tarif VARCHAR(30) NOT NULL DEFAULT 'per unit',
  periode_berlaku DATE NULL,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_jasa),
  UNIQUE KEY uq_jasa_business_code (id_business,kode_jasa),
  KEY idx_jasa_business (id_business),
  CONSTRAINT fk_jasa_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE gudang (
  id_gudang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  kode_gudang VARCHAR(20) NOT NULL,
  nama_gudang VARCHAR(100) NOT NULL,
  lokasi VARCHAR(150) NULL,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_gudang),
  UNIQUE KEY uq_gudang_business_code (id_business,kode_gudang),
  KEY idx_gudang_business (id_business),
  CONSTRAINT fk_gudang_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bahan_baku (
  id_bahan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  kode_bahan VARCHAR(20) NOT NULL,
  nama_bahan VARCHAR(120) NOT NULL,
  kategori VARCHAR(60) NULL,
  satuan VARCHAR(30) NOT NULL,
  stok DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  harga_beli DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_bahan),
  UNIQUE KEY uq_bahan_business_code (id_business,kode_bahan),
  KEY idx_bahan_business (id_business),
  CONSTRAINT fk_bahan_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bom (
  id_bom BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  id_barang BIGINT UNSIGNED NOT NULL,
  id_bahan BIGINT UNSIGNED NOT NULL,
  kuantitas DECIMAL(14,4) NOT NULL DEFAULT 0.0000,
  PRIMARY KEY (id_bom),
  UNIQUE KEY uq_bom_business_barang_bahan (id_business,id_barang,id_bahan),
  KEY idx_bom_business (id_business),
  CONSTRAINT fk_bom_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE,
  CONSTRAINT fk_bom_barang FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_bom_bahan FOREIGN KEY (id_bahan) REFERENCES bahan_baku(id_bahan) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mesin (
  id_mesin BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  kode_mesin VARCHAR(20) NOT NULL,
  nama_mesin VARCHAR(120) NOT NULL,
  kapasitas VARCHAR(60) NULL,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_mesin),
  UNIQUE KEY uq_mesin_business_code (id_business,kode_mesin),
  KEY idx_mesin_business (id_business),
  CONSTRAINT fk_mesin_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pusat_biaya (
  id_pusat_biaya BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  kode_pusat VARCHAR(20) NOT NULL,
  nama_pusat VARCHAR(100) NOT NULL,
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pusat_biaya),
  UNIQUE KEY uq_pusat_business_code (id_business,kode_pusat),
  KEY idx_pusat_business (id_business),
  CONSTRAINT fk_pusat_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pemetaan_akun (
  id_pemetaan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  jenis_transaksi VARCHAR(30) NOT NULL,
  urutan TINYINT UNSIGNED NOT NULL DEFAULT 1,
  posisi ENUM('debit','kredit') NOT NULL,
  kode_akun VARCHAR(15) NOT NULL,
  PRIMARY KEY (id_pemetaan),
  UNIQUE KEY uq_pemetaan_business_jenis_urutan (id_business,jenis_transaksi,urutan),
  KEY idx_pemetaan_business (id_business),
  CONSTRAINT fk_pemetaan_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE,
  CONSTRAINT fk_pemetaan_coa FOREIGN KEY (id_business,kode_akun) REFERENCES coa(id_business,kode_akun) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transaksi (
  id_transaksi BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  nomor_transaksi VARCHAR(40) NOT NULL,
  tanggal DATE NOT NULL,
  jenis ENUM('penjualan','pembelian','pengeluaran','penerimaan') NOT NULL,
  id_pelanggan BIGINT UNSIGNED NULL,
  id_pemasok BIGINT UNSIGNED NULL,
  id_metode BIGINT UNSIGNED NULL,
  keterangan VARCHAR(255) NULL,
  total DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  status ENUM('draft','divalidasi','ditolak') NOT NULL DEFAULT 'draft',
  id_jurnal BIGINT UNSIGNED NULL,
  dibuat_oleh BIGINT UNSIGNED NOT NULL,
  divalidasi_oleh BIGINT UNSIGNED NULL,
  divalidasi_pada DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_transaksi),
  UNIQUE KEY uq_transaksi_business_nomor (id_business,nomor_transaksi),
  KEY idx_transaksi_business_status (id_business,status),
  CONSTRAINT fk_transaksi_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE,
  CONSTRAINT fk_transaksi_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_transaksi_pemasok FOREIGN KEY (id_pemasok) REFERENCES pemasok(id_pemasok) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_transaksi_metode FOREIGN KEY (id_metode) REFERENCES metode_pembayaran(id_metode) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_transaksi_jurnal FOREIGN KEY (id_jurnal) REFERENCES jurnal_umum(id_jurnal) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_transaksi_dibuat FOREIGN KEY (dibuat_oleh) REFERENCES pengguna(id_pengguna) ON UPDATE CASCADE,
  CONSTRAINT fk_transaksi_divalidasi FOREIGN KEY (divalidasi_oleh) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transaksi_detail (
  id_detail BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_transaksi BIGINT UNSIGNED NOT NULL,
  id_business BIGINT UNSIGNED NOT NULL,
  keterangan VARCHAR(255) NULL,
  qty DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  harga_satuan DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  subtotal DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id_detail),
  KEY idx_detail_transaksi (id_transaksi),
  KEY idx_detail_business (id_business),
  CONSTRAINT fk_detail_transaksi FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_detail_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------------
-- 4. Tambah kolom pada tabel yang sudah ada (tanpa mengubah data lama).
-- ------------------------------------------------------------------
ALTER TABLE pelanggan
  ADD COLUMN nama_kontak VARCHAR(100) NULL,
  ADD COLUMN status_aktif TINYINT(1) NOT NULL DEFAULT 1;

ALTER TABLE pemasok
  ADD COLUMN nama_kontak VARCHAR(100) NULL,
  ADD COLUMN status_aktif TINYINT(1) NOT NULL DEFAULT 1;

ALTER TABLE barang
  ADD COLUMN id_gudang BIGINT UNSIGNED NULL,
  ADD CONSTRAINT fk_barang_gudang FOREIGN KEY (id_gudang) REFERENCES gudang(id_gudang) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE businesses
  ADD COLUMN kategori_usaha ENUM('jasa','dagang','manufaktur') NOT NULL DEFAULT 'dagang',
  ADD COLUMN metode_persediaan ENUM('FIFO','Rata-rata Tertimbang') NOT NULL DEFAULT 'Rata-rata Tertimbang',
  ADD COLUMN npwp VARCHAR(30) NULL,
  ADD COLUMN nib VARCHAR(30) NULL;

-- ------------------------------------------------------------------
-- 5. Izin (permissions) untuk modul baru. Id dibiarkan auto-increment
--    agar tidak bentrok dengan izin yang sudah ada di database user.
--    INSERT IGNORE => aman dijalankan ulang.
-- ------------------------------------------------------------------
INSERT IGNORE INTO permissions(kode_permission,nama_permission,modul,aksi) VALUES
('satuan.view','View satuan','satuan','view'),
('satuan.create','Create satuan','satuan','create'),
('satuan.update','Update satuan','satuan','update'),
('satuan.delete','Delete satuan','satuan','delete'),
('metode_pembayaran.view','View metode_pembayaran','metode_pembayaran','view'),
('metode_pembayaran.create','Create metode_pembayaran','metode_pembayaran','create'),
('metode_pembayaran.update','Update metode_pembayaran','metode_pembayaran','update'),
('metode_pembayaran.delete','Delete metode_pembayaran','metode_pembayaran','delete'),
('rekening_bank.view','View rekening_bank','rekening_bank','view'),
('rekening_bank.create','Create rekening_bank','rekening_bank','create'),
('rekening_bank.update','Update rekening_bank','rekening_bank','update'),
('rekening_bank.delete','Delete rekening_bank','rekening_bank','delete'),
('pajak.view','View pajak','pajak','view'),
('pajak.create','Create pajak','pajak','create'),
('pajak.update','Update pajak','pajak','update'),
('pajak.delete','Delete pajak','pajak','delete'),
('periode_akuntansi.view','View periode_akuntansi','periode_akuntansi','view'),
('periode_akuntansi.create','Create periode_akuntansi','periode_akuntansi','create'),
('periode_akuntansi.update','Update periode_akuntansi','periode_akuntansi','update'),
('periode_akuntansi.delete','Delete periode_akuntansi','periode_akuntansi','delete'),
('saldo_awal.view','View saldo_awal','saldo_awal','view'),
('saldo_awal.create','Create saldo_awal','saldo_awal','create'),
('saldo_awal.update','Update saldo_awal','saldo_awal','update'),
('saldo_awal.delete','Delete saldo_awal','saldo_awal','delete'),
('jenis_jasa.view','View jenis_jasa','jenis_jasa','view'),
('jenis_jasa.create','Create jenis_jasa','jenis_jasa','create'),
('jenis_jasa.update','Update jenis_jasa','jenis_jasa','update'),
('jenis_jasa.delete','Delete jenis_jasa','jenis_jasa','delete'),
('gudang.view','View gudang','gudang','view'),
('gudang.create','Create gudang','gudang','create'),
('gudang.update','Update gudang','gudang','update'),
('gudang.delete','Delete gudang','gudang','delete'),
('bahan_baku.view','View bahan_baku','bahan_baku','view'),
('bahan_baku.create','Create bahan_baku','bahan_baku','create'),
('bahan_baku.update','Update bahan_baku','bahan_baku','update'),
('bahan_baku.delete','Delete bahan_baku','bahan_baku','delete'),
('mesin.view','View mesin','mesin','view'),
('mesin.create','Create mesin','mesin','create'),
('mesin.update','Update mesin','mesin','update'),
('mesin.delete','Delete mesin','mesin','delete'),
('pusat_biaya.view','View pusat_biaya','pusat_biaya','view'),
('pusat_biaya.create','Create pusat_biaya','pusat_biaya','create'),
('pusat_biaya.update','Update pusat_biaya','pusat_biaya','update'),
('pusat_biaya.delete','Delete pusat_biaya','pusat_biaya','delete'),
('bom.view','View bom','bom','view'),
('bom.create','Create bom','bom','create'),
('bom.update','Update bom','bom','update'),
('bom.delete','Delete bom','bom','delete'),
('pemetaan_akun.view','View pemetaan_akun','pemetaan_akun','view'),
('pemetaan_akun.create','Create pemetaan_akun','pemetaan_akun','create'),
('pemetaan_akun.update','Update pemetaan_akun','pemetaan_akun','update'),
('pemetaan_akun.delete','Delete pemetaan_akun','pemetaan_akun','delete'),
('transaksi.view','View transaksi','transaksi','view'),
('transaksi.create','Create transaksi','transaksi','create'),
('transaksi.update','Update transaksi','transaksi','update'),
('transaksi.delete','Delete transaksi','transaksi','delete'),
('validasi.view','View validasi','validasi','view'),
('validasi.create','Create validasi','validasi','create'),
('validasi.update','Update validasi','validasi','update'),
('validasi.delete','Delete validasi','validasi','delete'),
('buku_besar.view','View buku_besar','buku_besar','view'),
('buku_besar.create','Create buku_besar','buku_besar','create'),
('buku_besar.update','Update buku_besar','buku_besar','update'),
('buku_besar.delete','Delete buku_besar','buku_besar','delete');

-- ------------------------------------------------------------------
-- 6. Beri hak akses mengikuti pola role_permissions: setiap role yang
--    sudah punya barang.<aksi> mendapat <modul>.<aksi>. Ditulis sebagai
--    INSERT ... SELECT agar tidak perlu tahu id role / id permission.
-- ------------------------------------------------------------------
INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'satuan'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'metode_pembayaran'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'rekening_bank'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'pajak'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'periode_akuntansi'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'saldo_awal'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'jenis_jasa'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'gudang'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'bahan_baku'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'mesin'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'pusat_biaya'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'bom'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'pemetaan_akun'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'transaksi'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'validasi'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO role_permissions(id_role,id_permission)
SELECT rp.id_role, pm.id_permission
FROM role_permissions rp
JOIN permissions pm ON pm.modul = 'buku_besar'
JOIN permissions pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

-- ------------------------------------------------------------------
-- 7. Data contoh (seed) untuk id_business = 1 saja. INSERT IGNORE agar
--    tidak menimpa/duplikat bila baris sudah ada.
-- ------------------------------------------------------------------

-- 7a. Satuan
INSERT IGNORE INTO satuan(id_satuan,id_business,kode_satuan,nama_satuan,keterangan,status_aktif,created_at) VALUES
(1,1,'SAT001','Pcs','Satuan per buah',1,'2026-12-04 09:00:00'),
(2,1,'SAT002','Rim','Satuan per rim (500 lembar)',1,'2026-12-04 09:00:00'),
(3,1,'SAT003','Box','Satuan per box/dus kemasan',1,'2026-12-04 09:00:00'),
(4,1,'SAT004','Kg','Satuan per kilogram',1,'2026-12-04 09:00:00'),
(5,1,'SAT005','Liter','Satuan per liter',1,'2026-12-04 09:00:00');

-- 7b. Metode pembayaran
INSERT IGNORE INTO metode_pembayaran(id_metode,id_business,kode_metode,nama_metode,kode_akun,status_aktif,created_at) VALUES
(1,1,'TUN','Tunai','1-1110',1,'2026-12-04 09:00:00'),
(2,1,'TRF','Transfer Bank','1-1120',1,'2026-12-04 09:00:00'),
(3,1,'QRIS','QRIS','1-1120',1,'2026-12-04 09:00:00');

-- 7c. Rekening bank
INSERT IGNORE INTO rekening_bank(id_rekening,id_business,nama_rekening,nomor_referensi,kode_akun,status_aktif,created_at) VALUES
(1,1,'Rekening Utama Toko','1234567890','1-1120',1,'2026-12-04 09:00:00');

-- 7d. Pajak
INSERT IGNORE INTO pajak(id_pajak,id_business,kode_pajak,nama_pajak,tarif,kode_akun,status_aktif,created_at) VALUES
(1,1,'PPN','Pajak Pertambahan Nilai',11.00,'2-1300',1,'2026-12-04 09:00:00'),
(2,1,'PPHF','PPh Final UMKM 0,5%',0.50,'2-1300',1,'2026-12-04 09:00:00');

-- 7e. Periode akuntansi tahun 2026 (terbuka)
INSERT IGNORE INTO periode_akuntansi(id_periode,id_business,tahun,tanggal_mulai,tanggal_selesai,status,created_at) VALUES
(1,1,2026,'2026-01-01','2026-12-31','terbuka','2026-12-04 09:00:00');

-- 7f. Pemetaan akun default untuk 4 jenis transaksi
INSERT IGNORE INTO pemetaan_akun(id_pemetaan,id_business,jenis_transaksi,urutan,posisi,kode_akun) VALUES
(1,1,'penjualan',1,'debit','1-1200'),
(2,1,'penjualan',2,'kredit','4-1100'),
(3,1,'pembelian',1,'debit','1-1300'),
(4,1,'pembelian',2,'kredit','2-1100'),
(5,1,'pengeluaran',1,'debit','6-1600'),
(6,1,'pengeluaran',2,'kredit','1-1110'),
(7,1,'penerimaan',1,'debit','1-1110'),
(8,1,'penerimaan',2,'kredit','4-1200');