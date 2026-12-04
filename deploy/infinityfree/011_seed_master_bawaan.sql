-- 011_seed_master_bawaan.sql
--
-- Menambahkan master data umum bawaan (satuan, metode pembayaran, periode
-- akuntansi) untuk SETIAP usaha yang belum memilikinya.
--
-- Kenapa perlu: pembuatan usaha baru hanya menyalin COA, sehingga form
-- Tambah Transaksi tidak punya pilihan metode pembayaran, dan tab Satuan /
-- Periode Akuntansi kosong. Migrasi ini memperbaiki usaha yang sudah ada.
--
-- Aman dijalankan berulang: memakai INSERT IGNORE sehingga bentrok pada kunci
-- unik (id_business + kode) dilewati. Tidak menghapus atau mengubah data lain.
-- Pelanggan dan pemasok TIDAK diisi karena itu data nyata milik pengguna.

SET FOREIGN_KEY_CHECKS = 0;

INSERT IGNORE INTO satuan (id_business, kode_satuan, nama_satuan, keterangan, status_aktif)
SELECT b.id_business, v.kode, v.nama, v.ket, 1
FROM businesses b
JOIN (
    SELECT 'SAT001' AS kode, 'Pcs'   AS nama, 'Satuan per buah'      AS ket
    UNION ALL SELECT 'SAT002', 'Rim',   'Satuan per rim'
    UNION ALL SELECT 'SAT003', 'Box',   'Satuan per kotak'
    UNION ALL SELECT 'SAT004', 'Kg',    'Satuan per kilogram'
    UNION ALL SELECT 'SAT005', 'Liter', 'Satuan per liter'
) v;

INSERT IGNORE INTO metode_pembayaran (id_business, kode_metode, nama_metode, kode_akun, status_aktif)
SELECT b.id_business, v.kode, v.nama, NULL, 1
FROM businesses b
JOIN (
    SELECT 'TUN' AS kode, 'Tunai'         AS nama
    UNION ALL SELECT 'TRF', 'Transfer Bank'
    UNION ALL SELECT 'QRIS',     'QRIS'
) v;

INSERT IGNORE INTO periode_akuntansi (id_business, tahun, tanggal_mulai, tanggal_selesai, status)
SELECT b.id_business, YEAR(CURDATE()), MAKEDATE(YEAR(CURDATE()), 1), LAST_DAY(CONCAT(YEAR(CURDATE()), '-12-01')), 'terbuka'
FROM businesses b;

SET FOREIGN_KEY_CHECKS = 1;
