-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 13, 2026 at 12:24 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `akuncihuy`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id_log` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED DEFAULT NULL,
  `id_pengguna` bigint(20) UNSIGNED DEFAULT NULL,
  `aksi` varchar(100) NOT NULL,
  `entitas` varchar(80) DEFAULT NULL,
  `id_entitas` varchar(100) DEFAULT NULL,
  `detail` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`detail`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `id_barang` bigint(20) UNSIGNED NOT NULL,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` varchar(150) NOT NULL,
  `kategori` varchar(80) DEFAULT NULL,
  `satuan` varchar(30) NOT NULL,
  `stok` decimal(14,2) NOT NULL DEFAULT 0.00,
  `harga_beli` decimal(18,2) NOT NULL DEFAULT 0.00,
  `harga_jual` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `id_gudang` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_business`, `id_barang`, `kode_barang`, `nama_barang`, `kategori`, `satuan`, `stok`, `harga_beli`, `harga_jual`, `status_aktif`, `created_at`, `updated_at`) VALUES
(1, 1, 'BRG-001', 'Kertas HVS A4 80 gsm', 'Kertas', 'Rim', 35.00, 48000.00, 55000.00, 1, '2026-11-13 07:16:50', '2026-11-13 08:35:12'),
(1, 2, 'BRG-002', 'Kertas HVS F4 80 gsm', 'Kertas', 'Rim', 28.00, 52000.00, 60000.00, 1, '2026-11-13 07:16:50', '2026-11-13 08:35:12'),
(1, 3, 'BRG-003', 'Pulpen Hitam 0.5 mm', 'Alat Tulis', 'Pcs', 120.00, 2500.00, 4000.00, 1, '2026-11-13 07:16:50', '2026-11-13 08:35:12'),
(1, 4, 'BRG-004', 'Pensil 2B', 'Alat Tulis', 'Pcs', 90.00, 2000.00, 3500.00, 1, '2026-11-13 07:16:50', '2026-11-13 08:35:12'),
(1, 5, 'BRG-005', 'Map Plastik Kancing', 'Perlengkapan Kantor', 'Pcs', 75.00, 1800.00, 3000.00, 1, '2026-11-13 07:16:50', '2026-11-13 08:35:12'),
(1, 6, 'BRG-006', 'Tinta Printer Hitam 100 ml', 'Tinta dan Toner', 'Botol', 18.00, 55000.00, 68000.00, 1, '2026-11-13 07:16:50', '2026-11-13 08:35:12'),
(1, 7, 'BRG-007', 'Spiral Jilid Plastik 10 mm', 'Jilid', 'Pcs', 60.00, 1500.00, 3000.00, 1, '2026-11-13 07:16:50', '2026-11-13 08:35:12'),
(1, 8, 'BRG-008', 'Lakban Bening 2 inch', 'Perlengkapan Kantor', 'Roll', 25.00, 9000.00, 12000.00, 1, '2026-11-13 07:16:50', '2026-11-13 08:35:12'),
(2, 11, 'MKN-001', 'Mie Ayam', 'Pedas Gurih', '-', 1.00, 10000.00, 10000.00, 1, '2026-11-13 10:18:01', '2026-11-13 10:18:01');

-- --------------------------------------------------------

--
-- Table structure for table `businesses`
--

CREATE TABLE `businesses` (
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `nama_usaha` varchar(150) NOT NULL,
  `jenis_usaha` varchar(100) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `standar_akuntansi` varchar(50) NOT NULL DEFAULT 'SAK EMKM',
  `status_usaha` enum('aktif','nonaktif','arsip') NOT NULL DEFAULT 'aktif',
  `kategori_usaha` enum('jasa','dagang','manufaktur') NOT NULL DEFAULT 'dagang',
  `metode_persediaan` enum('FIFO','Rata-rata Tertimbang') NOT NULL DEFAULT 'Rata-rata Tertimbang',
  `npwp` varchar(30) DEFAULT NULL,
  `nib` varchar(30) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `businesses`
--

INSERT INTO `businesses` (`id_business`, `nama_usaha`, `jenis_usaha`, `alamat`, `telepon`, `email`, `standar_akuntansi`, `status_usaha`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Fotokopi & ATK Maju Jaya', 'pp', 'jjn', '89898', NULL, 'SAK EMKM', 'aktif', 1, '2026-11-13 08:25:17', '2026-11-13 08:25:17'),
(2, 'Mie Ayam Boyolali', 'Makanan', NULL, NULL, NULL, 'SAK EMKM', 'aktif', 1, '2026-11-13 08:46:17', '2026-11-13 08:46:17'),
(3, 'Barber mas riski', 'Jasa', NULL, NULL, NULL, 'SAK EMKM', 'aktif', 9, '2026-11-13 10:02:44', '2026-11-13 10:02:44'),
(4, 'Mie Ayam Boyolali Surabaya', 'Kuliner', NULL, NULL, NULL, 'SAK EMKM', 'nonaktif', 1, '2026-11-13 10:45:43', '2026-11-13 10:52:13'),
(5, 'mnm', 'Fotokopi & ATK', NULL, NULL, NULL, 'SAK EMKM', 'nonaktif', 1, '2026-11-13 10:50:53', '2026-11-13 10:51:57');

-- --------------------------------------------------------

--
-- Table structure for table `business_invitations`
--

CREATE TABLE `business_invitations` (
  `id_invitation` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `id_role` bigint(20) UNSIGNED NOT NULL,
  `invited_by` bigint(20) UNSIGNED NOT NULL,
  `status` enum('pending','accepted','declined','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `responded_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `business_invitations`
--

INSERT INTO `business_invitations` (`id_invitation`, `id_business`, `id_pengguna`, `id_role`, `invited_by`, `status`, `created_at`, `responded_at`) VALUES
(1, 2, 6, 5, 1, 'accepted', '2026-11-13 09:12:19', '2026-11-13 09:13:13'),
(2, 2, 9, 5, 1, 'declined', '2026-11-13 10:36:37', '2026-11-13 10:37:02');

-- --------------------------------------------------------

--
-- Table structure for table `business_members`
--

CREATE TABLE `business_members` (
  `id_member` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `id_role` bigint(20) UNSIGNED NOT NULL,
  `status_keanggotaan` enum('pending','aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `diundang_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `jabatan` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `business_members`
--

INSERT INTO `business_members` (`id_member`, `id_business`, `id_pengguna`, `id_role`, `status_keanggotaan`, `diundang_oleh`, `joined_at`, `jabatan`) VALUES
(1, 1, 1, 1, 'aktif', NULL, '2026-11-13 08:25:17', NULL),
(2, 2, 1, 1, 'aktif', NULL, '2026-11-13 08:46:17', NULL),
(3, 1, 6, 5, 'aktif', 1, '2026-11-13 08:56:02', 'Staff'),
(4, 2, 6, 5, 'aktif', 1, '2026-11-13 09:13:13', NULL),
(5, 1, 7, 2, 'aktif', 1, '2026-11-13 09:48:46', 'Kasir'),
(6, 3, 9, 1, 'aktif', NULL, '2026-11-13 10:02:44', NULL),
(7, 4, 1, 1, 'aktif', NULL, '2026-11-13 10:45:44', NULL),
(8, 5, 1, 1, 'aktif', NULL, '2026-11-13 10:50:53', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `coa`
--

CREATE TABLE `coa` (
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `kode_akun` varchar(15) NOT NULL,
  `nama_akun` varchar(120) NOT NULL,
  `kelompok_akun` enum('Aset','Liabilitas','Ekuitas','Pendapatan','HPP','Beban Operasional') NOT NULL,
  `jenis_akun` varchar(60) NOT NULL,
  `saldo_normal` enum('Debit','Kredit') NOT NULL,
  `saldo_referensi` decimal(18,2) NOT NULL DEFAULT 0.00 COMMENT 'Saldo referensi dari workbook; bukan saldo jurnal berjalan',
  `keterangan` text DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `coa`
--

INSERT INTO `coa` (`id_business`, `kode_akun`, `nama_akun`, `kelompok_akun`, `jenis_akun`, `saldo_normal`, `saldo_referensi`, `keterangan`, `status_aktif`, `created_at`) VALUES
(1, '1-1110', 'Kas Kecil (Kasir)', 'Aset', 'Aset Lancar', 'Debit', 2500000.00, 'Uang tunai fisik di laci kasir harian toko', 1, '2026-11-13 07:16:50'),
(1, '1-1120', 'Kas Bank / QRIS', 'Aset', 'Aset Lancar', 'Debit', 10000000.00, 'Saldo rekening bank toko / penampungan transaksi QRIS', 1, '2026-11-13 07:16:50'),
(1, '1-1200', 'Piutang Usaha', 'Aset', 'Aset Lancar', 'Debit', 4500000.00, 'Tagihan fotokopi/cetak bon nota langganan sekolah, instansi, & dinas', 1, '2026-11-13 07:16:50'),
(1, '1-1300', 'Persediaan Barang Dagang', 'Aset', 'Aset Lancar', 'Debit', 18000000.00, 'Stok kertas (A4, F4, A3), toner printer, mika, spiral jilid, & ATK', 1, '2026-11-13 07:16:50'),
(1, '1-1400', 'Perlengkapan Toko', 'Aset', 'Aset Lancar', 'Debit', 1200000.00, 'Lakban, kawat staples, klip, plastik pembungkus, pembersih mesin', 1, '2026-11-13 07:16:50'),
(1, '1-2100', 'Peralatan Toko', 'Aset', 'Aset Tetap', 'Debit', 45000000.00, '2 unit mesin fotokopi high-speed, 2 PC kasir/cetak, printer warna, mesin potong', 1, '2026-11-13 07:16:50'),
(1, '1-2200', 'Akumulasi Penyusutan', 'Aset', 'Aset Tetap', 'Kredit', -7500000.00, 'Akumulasi penyusutan nilai mesin fotokopi dan komputer toko', 1, '2026-11-13 07:16:50'),
(1, '2-1100', 'Utang Usaha', 'Liabilitas', 'Liabilitas Lancar', 'Kredit', 5000000.00, 'Tagihan tempo pembayaran kertas & toner ke distributor grosir', 1, '2026-11-13 07:16:50'),
(1, '2-1200', 'Utang Bank', 'Liabilitas', 'Liabilitas Lancar', 'Kredit', 12000000.00, 'Sisa angsuran pinjaman kredit modal kerja mesin fotokopi', 1, '2026-11-13 07:16:50'),
(1, '2-1300', 'Utang Pajak', 'Liabilitas', 'Liabilitas Lancar', 'Kredit', 175000.00, 'PPh Final UMKM 0,5% bulan berjalan', 1, '2026-11-13 07:16:50'),
(1, '3-1100', 'Modal Pemilik', 'Ekuitas', 'Ekuitas', 'Kredit', 45000000.00, 'Setoran modal awal pendirian toko fotokopi', 1, '2026-11-13 07:16:50'),
(1, '3-1200', 'Laba Ditahan', 'Ekuitas', 'Ekuitas', 'Kredit', 11525000.00, 'Akumulasi laba operasional bulan-bulan sebelumnya', 1, '2026-11-13 07:16:50'),
(1, '4-1100', 'Penjualan', 'Pendapatan', 'Pendapatan', 'Kredit', 35000000.00, 'Total omzet jasa fotokopi, print, jilid, laminating, & penjualan ATK', 1, '2026-11-13 07:16:50'),
(1, '4-1200', 'Pendapatan Lain-lain', 'Pendapatan', 'Pendapatan', 'Kredit', 600000.00, 'Komisi agen PPOB (listrik, pulsa, transfer bank)', 1, '2026-11-13 07:16:50'),
(1, '5-1100', 'Harga Pokok Penjualan', 'HPP', 'HPP', 'Debit', 16800000.00, 'Pemakaian kertas, tinta/toner, mika, & modal beli ATK terpakai', 1, '2026-11-13 07:16:50'),
(1, '6-1100', 'Beban Pembelian (Opsional)', 'Beban Operasional', 'Beban Operasional', 'Debit', 200000.00, 'Ongkos angkut/kurir pengambilan stok kertas dus-dusan', 1, '2026-11-13 07:16:50'),
(1, '6-1200', 'Beban Gaji dan Upah', 'Beban Operasional', 'Beban Operasional', 'Debit', 4500000.00, 'Gaji 2 operator fotokopi/pencetak', 1, '2026-11-13 07:16:50'),
(1, '6-1300', 'Beban Sewa', 'Beban Operasional', 'Beban Operasional', 'Debit', 1500000.00, 'Alokasi sewa ruko strategis per bulan (Rp18.000.000/tahun)', 1, '2026-11-13 07:16:50'),
(1, '6-1400', 'Beban Listrik dan Air', 'Beban Operasional', 'Beban Operasional', 'Debit', 1800000.00, 'Daya listrik pemanas mesin fotokopi, AC, & PC', 1, '2026-11-13 07:16:50'),
(1, '6-1500', 'Beban Pemasaran', 'Beban Operasional', 'Beban Operasional', 'Debit', 100000.00, 'Cetak brosur promo awal semester sekolah/kuliah', 1, '2026-11-13 07:16:50'),
(1, '6-1600', 'Beban Administrasi', 'Beban Operasional', 'Beban Operasional', 'Debit', 850000.00, 'Biaya servis berkala mesin fotokopi, sparepart, & Wi-Fi', 1, '2026-11-13 07:16:50'),
(1, '6-1700', 'Beban Lain-lain', 'Beban Operasional', 'Beban Operasional', 'Debit', 250000.00, 'Kebersihan, keamanan, dan konsumsi harian toko', 1, '2026-11-13 07:16:50'),
(2, '1-1110', 'Kas', 'Aset', 'Aset Lancar', 'Debit', 10000.00, '', 1, '2026-11-13 10:21:21'),
(2, '1-1400', 'Peralatan', 'Aset', 'Aset Lancar', 'Debit', 15000.00, '', 1, '2026-11-13 10:22:21'),
(2, '201', 'Utang usaha', 'Liabilitas', 'Aset Lancar', 'Kredit', 0.00, '', 1, '2026-11-13 10:31:00'),
(2, '301', 'ppp', 'Ekuitas', 'Aset Lancar', 'Kredit', 0.00, '', 1, '2026-11-13 10:31:30'),
(2, '401', 'Pendapatan', 'Pendapatan', 'Aset Lancar', 'Kredit', 0.00, '', 1, '2026-11-13 10:32:07'),
(4, '1-1100', 'Kas', 'Aset', 'Aset Lancar', 'Debit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '1-1200', 'Bank', 'Aset', 'Aset Lancar', 'Debit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '1-1300', 'Persediaan Bahan Baku', 'Aset', 'Aset Lancar', 'Debit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '1-2100', 'Peralatan Dapur', 'Aset', 'Aset Tetap', 'Debit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '2-1100', 'Utang Usaha', 'Liabilitas', 'Liabilitas Lancar', 'Kredit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '3-1100', 'Modal Pemilik', 'Ekuitas', 'Ekuitas', 'Kredit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '4-1100', 'Pendapatan Penjualan Makanan', 'Pendapatan', 'Pendapatan', 'Kredit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '4-1200', 'Pendapatan Penjualan Minuman', 'Pendapatan', 'Pendapatan', 'Kredit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '5-1100', 'Harga Pokok Penjualan', 'HPP', 'HPP', 'Debit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '6-1100', 'Beban Gaji', 'Beban Operasional', 'Beban Operasional', 'Debit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '6-1200', 'Beban Gas dan Bahan Bakar', 'Beban Operasional', 'Beban Operasional', 'Debit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '6-1300', 'Beban Listrik dan Air', 'Beban Operasional', 'Beban Operasional', 'Debit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(4, '6-1400', 'Beban Sewa', 'Beban Operasional', 'Beban Operasional', 'Debit', 0.00, 'Akun bawaan sektor Kuliner', 1, '2026-11-13 10:45:44'),
(5, '1-1100', 'Kas', 'Aset', 'Aset Lancar', 'Debit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '1-1200', 'Bank', 'Aset', 'Aset Lancar', 'Debit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '1-1300', 'Persediaan Kertas dan Tinta', 'Aset', 'Aset Lancar', 'Debit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '1-1400', 'Persediaan ATK', 'Aset', 'Aset Lancar', 'Debit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '1-2100', 'Mesin Fotokopi dan Printer', 'Aset', 'Aset Tetap', 'Debit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '2-1100', 'Utang Usaha', 'Liabilitas', 'Liabilitas Lancar', 'Kredit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '3-1100', 'Modal Pemilik', 'Ekuitas', 'Ekuitas', 'Kredit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '4-1100', 'Pendapatan Jasa Fotokopi dan Cetak', 'Pendapatan', 'Pendapatan', 'Kredit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '4-1200', 'Pendapatan Penjualan ATK', 'Pendapatan', 'Pendapatan', 'Kredit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '5-1100', 'Harga Pokok Penjualan', 'HPP', 'HPP', 'Debit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '6-1100', 'Beban Perawatan Mesin', 'Beban Operasional', 'Beban Operasional', 'Debit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54'),
(5, '6-1200', 'Beban Listrik dan Air', 'Beban Operasional', 'Beban Operasional', 'Debit', 0.00, 'Akun bawaan sektor Fotokopi & ATK', 1, '2026-11-13 10:50:54');

-- --------------------------------------------------------

--
-- Table structure for table `detail_jurnal`
--

CREATE TABLE `detail_jurnal` (
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `id_detail` bigint(20) UNSIGNED NOT NULL,
  `id_jurnal` bigint(20) UNSIGNED NOT NULL,
  `nomor_baris` smallint(5) UNSIGNED NOT NULL,
  `kode_akun` varchar(15) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `debit` decimal(18,2) NOT NULL DEFAULT 0.00,
  `kredit` decimal(18,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_jurnal`
--

INSERT INTO `detail_jurnal` (`id_business`, `id_detail`, `id_jurnal`, `nomor_baris`, `kode_akun`, `keterangan`, `debit`, `kredit`) VALUES
(2, 1, 1, 1, '1-1110', '', 100.00, 0.00),
(2, 2, 1, 2, '301', '', 0.00, 100.00);

-- --------------------------------------------------------

--
-- Table structure for table `jurnal_umum`
--

CREATE TABLE `jurnal_umum` (
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `id_jurnal` bigint(20) UNSIGNED NOT NULL,
  `nomor_jurnal` varchar(40) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` text NOT NULL,
  `status` enum('Draft','Posted','Dibatalkan') NOT NULL DEFAULT 'Draft',
  `dibuat_oleh` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jurnal_umum`
--

INSERT INTO `jurnal_umum` (`id_business`, `id_jurnal`, `nomor_jurnal`, `tanggal`, `keterangan`, `status`, `dibuat_oleh`, `created_at`, `updated_at`) VALUES
(2, 1, 'JU-20261113-113428-337', '2026-11-13', 'WOWO', 'Posted', NULL, '2026-11-13 10:34:28', '2026-11-13 10:34:28');

-- --------------------------------------------------------

--
-- Table structure for table `karyawan`
--

CREATE TABLE `karyawan` (
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `id_karyawan` bigint(20) UNSIGNED NOT NULL,
  `kode_karyawan` varchar(30) NOT NULL,
  `nama_karyawan` varchar(150) NOT NULL,
  `jabatan` varchar(80) DEFAULT NULL,
  `no_telepon` varchar(30) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `karyawan`
--

INSERT INTO `karyawan` (`id_business`, `id_karyawan`, `kode_karyawan`, `nama_karyawan`, `jabatan`, `no_telepon`, `alamat`, `status_aktif`, `created_at`) VALUES
(1, 1, 'KRY-001', 'Andi Pratama', 'Kasir', '081322220001', 'Jl. Anggrek No. 3', 1, '2026-11-13 07:16:50'),
(1, 2, 'KRY-002', 'Siti Rahmawati', 'Operator Fotokopi', '081322220002', 'Jl. Mawar No. 6', 1, '2026-11-13 07:16:50'),
(1, 3, 'KRY-003', 'Dimas Saputra', 'Operator Cetak dan Jilid', '081322220003', 'Jl. Cempaka No. 9', 1, '2026-11-13 07:16:50'),
(1, 4, 'KRY-004', 'Nadia Putri', 'Administrasi', '081322220004', 'Jl. Flamboyan No. 11', 1, '2026-11-13 07:16:50');

-- --------------------------------------------------------

--
-- Table structure for table `member_permissions`
--

CREATE TABLE `member_permissions` (
  `id_member` bigint(20) UNSIGNED NOT NULL,
  `id_permission` bigint(20) UNSIGNED NOT NULL,
  `efek` enum('allow','deny') NOT NULL DEFAULT 'allow',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `member_permissions`
--

INSERT INTO `member_permissions` (`id_member`, `id_permission`, `efek`, `created_at`) VALUES
(3, 1, 'allow', '2026-11-13 09:25:32'),
(3, 2, 'allow', '2026-11-13 09:25:32'),
(3, 4, 'allow', '2026-11-13 09:25:32'),
(3, 6, 'allow', '2026-11-13 09:25:32'),
(3, 8, 'allow', '2026-11-13 09:25:32'),
(3, 10, 'deny', '2026-11-13 09:25:32'),
(3, 12, 'allow', '2026-11-13 09:25:32'),
(3, 13, 'deny', '2026-11-13 09:25:32'),
(3, 15, 'allow', '2026-11-13 09:25:32'),
(3, 16, 'allow', '2026-11-13 09:25:32'),
(3, 18, 'deny', '2026-11-13 09:25:32'),
(3, 20, 'deny', '2026-11-13 09:25:32'),
(3, 21, 'deny', '2026-11-13 09:25:32'),
(3, 22, 'deny', '2026-11-13 09:25:32'),
(3, 23, 'deny', '2026-11-13 09:25:32'),
(3, 24, 'deny', '2026-11-13 09:25:32'),
(3, 25, 'deny', '2026-11-13 09:25:32'),
(3, 26, 'deny', '2026-11-13 09:25:32'),
(3, 27, 'deny', '2026-11-13 09:25:32'),
(3, 28, 'deny', '2026-11-13 09:25:32'),
(3, 29, 'deny', '2026-11-13 09:25:32'),
(3, 30, 'deny', '2026-11-13 09:25:32'),
(3, 31, 'deny', '2026-11-13 09:25:32'),
(3, 32, 'deny', '2026-11-13 09:25:32'),
(3, 33, 'deny', '2026-11-13 09:25:32'),
(3, 34, 'deny', '2026-11-13 09:25:32'),
(3, 35, 'deny', '2026-11-13 09:25:32'),
(3, 36, 'deny', '2026-11-13 09:25:32'),
(3, 37, 'deny', '2026-11-13 09:25:32');

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `id_pelanggan` bigint(20) UNSIGNED NOT NULL,
  `kode_pelanggan` varchar(30) NOT NULL,
  `nama_pelanggan` varchar(150) NOT NULL,
  `nama_kontak` varchar(100) DEFAULT NULL,
  `no_telepon` varchar(30) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`id_business`, `id_pelanggan`, `kode_pelanggan`, `nama_pelanggan`, `no_telepon`, `email`, `alamat`, `created_at`) VALUES
(1, 1, 'PLG-001', 'Koperasi Mahasiswa Sejahtera', '081234560101', 'kopma.simulasi@example.com', 'Jl. Kampus No. 1', '2026-11-13 07:16:50'),
(1, 2, 'PLG-002', 'SMA Harapan Bangsa', '081234560102', 'sma.harapan@example.com', 'Jl. Pendidikan No. 12', '2026-11-13 07:16:50'),
(1, 3, 'PLG-003', 'Kantor Kelurahan Sukamaju', '081234560103', 'kelurahan.sukamaju@example.com', 'Jl. Merdeka No. 5', '2026-11-13 07:16:50'),
(1, 4, 'PLG-004', 'Rina Amelia', '081234560104', 'rina.amelia@example.com', 'Jl. Melati No. 8', '2026-11-13 07:16:50'),
(1, 5, 'PLG-005', 'CV Karya Mandiri', '081234560105', 'karya.mandiri@example.com', 'Jl. Industri No. 21', '2026-11-13 07:16:50'),
(1, 6, 'PLG-006', 'Budi Santoso', '081234560106', 'budi.santoso@example.com', 'Jl. Kenanga No. 14', '2026-11-13 07:16:50'),
(2, 7, 'CST-001', 'Rizman', '0847624762', '', '', '2026-11-13 10:18:59');

-- --------------------------------------------------------

--
-- Table structure for table `pemasok`
--

CREATE TABLE `pemasok` (
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `id_pemasok` bigint(20) UNSIGNED NOT NULL,
  `kode_pemasok` varchar(30) NOT NULL,
  `nama_pemasok` varchar(150) NOT NULL,
  `nama_kontak` varchar(100) DEFAULT NULL,
  `no_telepon` varchar(30) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pemasok`
--

INSERT INTO `pemasok` (`id_business`, `id_pemasok`, `kode_pemasok`, `nama_pemasok`, `no_telepon`, `email`, `alamat`, `created_at`) VALUES
(1, 1, 'SUP-001', 'PT Sumber Kertas Nusantara', '082211110001', 'sales@sumberkertas.example.com', 'Jl. Raya Industri No. 10', '2026-11-13 07:16:50'),
(1, 2, 'SUP-002', 'CV Mitra ATK Sejahtera', '082211110002', 'mitra.atk@example.com', 'Jl. Perdagangan No. 7', '2026-11-13 07:16:50'),
(1, 3, 'SUP-003', 'Toko Grosir Tinta Jaya', '082211110003', 'tintajaya@example.com', 'Jl. Ahmad Yani No. 25', '2026-11-13 07:16:50'),
(1, 4, 'SUP-004', 'Distributor Mesin & Toner Prima', '082211110004', 'prima.toner@example.com', 'Jl. Pabrik No. 18', '2026-11-13 07:16:50'),
(1, 5, 'SUP-005', 'CV Aneka Perlengkapan Kantor', '082211110005', 'aneka.kantor@example.com', 'Jl. Sudirman No. 32', '2026-11-13 07:16:50'),
(2, 6, 'SPL-001', 'Bude Amel', '0218981381', '', '', '2026-11-13 10:19:30');

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `google_sub` varchar(64) DEFAULT NULL,
  `peran` enum('super_admin','karyawan') NOT NULL DEFAULT 'karyawan',
  `id_karyawan` bigint(20) UNSIGNED DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `username`, `password_hash`, `nama_lengkap`, `email`, `peran`, `id_karyawan`, `status_aktif`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$12$wVBdN9BZ8kJGgJbemBeaV.bqCPUvU2UNpD128UtFlgCmoTqBRYg8m', 'Super Admin', NULL, 'super_admin', NULL, 1, '2026-11-13 07:16:50', '2026-11-13 07:16:50'),
(2, 'andi', '$2y$12$wVBdN9BZ8kJGgJbemBeaV.bqCPUvU2UNpD128UtFlgCmoTqBRYg8m', 'Andi Pratama', NULL, 'karyawan', 1, 1, '2026-11-13 07:16:50', '2026-11-13 07:16:50'),
(3, 'siti', '$2y$12$wVBdN9BZ8kJGgJbemBeaV.bqCPUvU2UNpD128UtFlgCmoTqBRYg8m', 'Siti Rahmawati', NULL, 'karyawan', 2, 1, '2026-11-13 07:16:50', '2026-11-13 07:16:50'),
(4, 'dimas', '$2y$12$wVBdN9BZ8kJGgJbemBeaV.bqCPUvU2UNpD128UtFlgCmoTqBRYg8m', 'Dimas Saputra', NULL, 'karyawan', 3, 1, '2026-11-13 07:16:50', '2026-11-13 07:16:50'),
(5, 'nadia', '$2y$12$wVBdN9BZ8kJGgJbemBeaV.bqCPUvU2UNpD128UtFlgCmoTqBRYg8m', 'Nadia Putri', NULL, 'karyawan', 4, 1, '2026-11-13 07:16:50', '2026-11-13 07:16:50'),
(6, 'Dilan', '$2y$10$3Y4EdsA7YY.kuletsGaR7.r0oA0phwngnepETTqwT/H3ramV4/r/W', 'Dilan 1990', NULL, 'karyawan', NULL, 1, '2026-11-13 08:56:02', '2026-11-13 09:26:48'),
(7, 'dilan', '$2y$10$0jNJNBvzsz4/.Ybpqxm4Euga7Gc4uC2l1Pe6.chFMrvXKEXtrcbv.', 'Dilan 1991', NULL, 'karyawan', NULL, 1, '2026-11-13 09:48:46', '2026-11-13 09:48:46'),
(8, 'siimut', '$2y$10$7qgbb3naz9zPRcLEoWHur.PM0a5s9Wtj8pNw5anNnRnBTbAJPkT4i', 'Imut Rizman', NULL, 'karyawan', NULL, 1, '2026-11-13 09:55:55', '2026-11-13 09:55:55'),
(9, 'miftach', '$2y$10$OqgJtBnk3QcUVs9/qRpTtORBBxk8y3IjuljjnJAF1UBgEuiiy1xFq', 'Miftachudai', NULL, 'karyawan', NULL, 1, '2026-11-13 10:02:19', '2026-11-13 10:02:19');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id_permission` bigint(20) UNSIGNED NOT NULL,
  `kode_permission` varchar(80) NOT NULL,
  `nama_permission` varchar(100) NOT NULL,
  `modul` varchar(50) NOT NULL,
  `aksi` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id_permission`, `kode_permission`, `nama_permission`, `modul`, `aksi`) VALUES
(1, 'dashboard.view', 'View dashboard', 'dashboard', 'view'),
(2, 'coa.view', 'View coa', 'coa', 'view'),
(4, 'barang.view', 'View barang', 'barang', 'view'),
(6, 'pelanggan.view', 'View pelanggan', 'pelanggan', 'view'),
(8, 'pemasok.view', 'View pemasok', 'pemasok', 'view'),
(10, 'karyawan.view', 'View karyawan', 'karyawan', 'view'),
(12, 'journals.view', 'View journals', 'journals', 'view'),
(13, 'journals.create', 'Create journals', 'journals', 'create'),
(15, 'reports.view', 'View reports', 'reports', 'view'),
(16, 'settings.view', 'View settings', 'settings', 'view'),
(18, 'members.view', 'View members', 'members', 'view'),
(19, 'members.manage', 'Manage members', 'members', 'manage'),
(20, 'coa.create', 'Create coa', 'coa', 'create'),
(21, 'coa.update', 'Update coa', 'coa', 'update'),
(22, 'coa.delete', 'Delete coa', 'coa', 'delete'),
(23, 'barang.create', 'Create barang', 'barang', 'create'),
(24, 'barang.update', 'Update barang', 'barang', 'update'),
(25, 'barang.delete', 'Delete barang', 'barang', 'delete'),
(26, 'pelanggan.create', 'Create pelanggan', 'pelanggan', 'create'),
(27, 'pelanggan.update', 'Update pelanggan', 'pelanggan', 'update'),
(28, 'pelanggan.delete', 'Delete pelanggan', 'pelanggan', 'delete'),
(29, 'pemasok.create', 'Create pemasok', 'pemasok', 'create'),
(30, 'pemasok.update', 'Update pemasok', 'pemasok', 'update'),
(31, 'pemasok.delete', 'Delete pemasok', 'pemasok', 'delete'),
(32, 'karyawan.create', 'Create karyawan', 'karyawan', 'create'),
(33, 'karyawan.update', 'Update karyawan', 'karyawan', 'update'),
(34, 'karyawan.delete', 'Delete karyawan', 'karyawan', 'delete'),
(35, 'journals.update', 'Update journals', 'journals', 'update'),
(36, 'journals.delete', 'Delete journals', 'journals', 'delete'),
(37, 'settings.update', 'Update settings', 'settings', 'update'),
(38, 'satuan.view', 'View satuan', 'satuan', 'view'),
(39, 'satuan.create', 'Create satuan', 'satuan', 'create'),
(40, 'satuan.update', 'Update satuan', 'satuan', 'update'),
(41, 'satuan.delete', 'Delete satuan', 'satuan', 'delete'),
(42, 'metode_pembayaran.view', 'View metode_pembayaran', 'metode_pembayaran', 'view'),
(43, 'metode_pembayaran.create', 'Create metode_pembayaran', 'metode_pembayaran', 'create'),
(44, 'metode_pembayaran.update', 'Update metode_pembayaran', 'metode_pembayaran', 'update'),
(45, 'metode_pembayaran.delete', 'Delete metode_pembayaran', 'metode_pembayaran', 'delete'),
(46, 'rekening_bank.view', 'View rekening_bank', 'rekening_bank', 'view'),
(47, 'rekening_bank.create', 'Create rekening_bank', 'rekening_bank', 'create'),
(48, 'rekening_bank.update', 'Update rekening_bank', 'rekening_bank', 'update'),
(49, 'rekening_bank.delete', 'Delete rekening_bank', 'rekening_bank', 'delete'),
(50, 'pajak.view', 'View pajak', 'pajak', 'view'),
(51, 'pajak.create', 'Create pajak', 'pajak', 'create'),
(52, 'pajak.update', 'Update pajak', 'pajak', 'update'),
(53, 'pajak.delete', 'Delete pajak', 'pajak', 'delete'),
(54, 'periode_akuntansi.view', 'View periode_akuntansi', 'periode_akuntansi', 'view'),
(55, 'periode_akuntansi.create', 'Create periode_akuntansi', 'periode_akuntansi', 'create'),
(56, 'periode_akuntansi.update', 'Update periode_akuntansi', 'periode_akuntansi', 'update'),
(57, 'periode_akuntansi.delete', 'Delete periode_akuntansi', 'periode_akuntansi', 'delete'),
(58, 'saldo_awal.view', 'View saldo_awal', 'saldo_awal', 'view'),
(59, 'saldo_awal.create', 'Create saldo_awal', 'saldo_awal', 'create'),
(60, 'saldo_awal.update', 'Update saldo_awal', 'saldo_awal', 'update'),
(61, 'saldo_awal.delete', 'Delete saldo_awal', 'saldo_awal', 'delete'),
(62, 'jenis_jasa.view', 'View jenis_jasa', 'jenis_jasa', 'view'),
(63, 'jenis_jasa.create', 'Create jenis_jasa', 'jenis_jasa', 'create'),
(64, 'jenis_jasa.update', 'Update jenis_jasa', 'jenis_jasa', 'update'),
(65, 'jenis_jasa.delete', 'Delete jenis_jasa', 'jenis_jasa', 'delete'),
(66, 'gudang.view', 'View gudang', 'gudang', 'view'),
(67, 'gudang.create', 'Create gudang', 'gudang', 'create'),
(68, 'gudang.update', 'Update gudang', 'gudang', 'update'),
(69, 'gudang.delete', 'Delete gudang', 'gudang', 'delete'),
(70, 'bahan_baku.view', 'View bahan_baku', 'bahan_baku', 'view'),
(71, 'bahan_baku.create', 'Create bahan_baku', 'bahan_baku', 'create'),
(72, 'bahan_baku.update', 'Update bahan_baku', 'bahan_baku', 'update'),
(73, 'bahan_baku.delete', 'Delete bahan_baku', 'bahan_baku', 'delete'),
(74, 'mesin.view', 'View mesin', 'mesin', 'view'),
(75, 'mesin.create', 'Create mesin', 'mesin', 'create'),
(76, 'mesin.update', 'Update mesin', 'mesin', 'update'),
(77, 'mesin.delete', 'Delete mesin', 'mesin', 'delete'),
(78, 'pusat_biaya.view', 'View pusat_biaya', 'pusat_biaya', 'view'),
(79, 'pusat_biaya.create', 'Create pusat_biaya', 'pusat_biaya', 'create'),
(80, 'pusat_biaya.update', 'Update pusat_biaya', 'pusat_biaya', 'update'),
(81, 'pusat_biaya.delete', 'Delete pusat_biaya', 'pusat_biaya', 'delete'),
(82, 'bom.view', 'View bom', 'bom', 'view'),
(83, 'bom.create', 'Create bom', 'bom', 'create'),
(84, 'bom.update', 'Update bom', 'bom', 'update'),
(85, 'bom.delete', 'Delete bom', 'bom', 'delete'),
(86, 'pemetaan_akun.view', 'View pemetaan_akun', 'pemetaan_akun', 'view'),
(87, 'pemetaan_akun.create', 'Create pemetaan_akun', 'pemetaan_akun', 'create'),
(88, 'pemetaan_akun.update', 'Update pemetaan_akun', 'pemetaan_akun', 'update'),
(89, 'pemetaan_akun.delete', 'Delete pemetaan_akun', 'pemetaan_akun', 'delete'),
(90, 'transaksi.view', 'View transaksi', 'transaksi', 'view'),
(91, 'transaksi.create', 'Create transaksi', 'transaksi', 'create'),
(92, 'transaksi.update', 'Update transaksi', 'transaksi', 'update'),
(93, 'transaksi.delete', 'Delete transaksi', 'transaksi', 'delete'),
(94, 'validasi.view', 'View validasi', 'validasi', 'view'),
(95, 'validasi.create', 'Create validasi', 'validasi', 'create'),
(96, 'validasi.update', 'Update validasi', 'validasi', 'update'),
(97, 'validasi.delete', 'Delete validasi', 'validasi', 'delete'),
(98, 'buku_besar.view', 'View buku_besar', 'buku_besar', 'view'),
(99, 'buku_besar.create', 'Create buku_besar', 'buku_besar', 'create'),
(100, 'buku_besar.update', 'Update buku_besar', 'buku_besar', 'update'),
(101, 'buku_besar.delete', 'Delete buku_besar', 'buku_besar', 'delete');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id_role` bigint(20) UNSIGNED NOT NULL,
  `kode_role` varchar(30) NOT NULL,
  `nama_role` varchar(60) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id_role`, `kode_role`, `nama_role`, `deskripsi`, `created_at`) VALUES
(1, 'owner', 'Owner', 'Pemilik usaha', '2026-11-13 08:16:55'),
(2, 'admin', 'Admin', 'Administrator usaha', '2026-11-13 08:16:55'),
(5, 'karyawan', 'Karyawan', 'Anggota atau pekerja usaha', '2026-11-13 08:16:55');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id_role` bigint(20) UNSIGNED NOT NULL,
  `id_permission` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`id_role`, `id_permission`) VALUES
(2, 1),
(2, 2),
(2, 4),
(2, 6),
(2, 8),
(2, 10),
(2, 12),
(2, 13),
(2, 15),
(2, 16),
(2, 18),
(2, 20),
(2, 21),
(2, 22),
(2, 23),
(2, 24),
(2, 25),
(2, 26),
(2, 27),
(2, 28),
(2, 29),
(2, 30),
(2, 31),
(2, 32),
(2, 33),
(2, 34),
(2, 35),
(2, 36),
(5, 1),
(5, 4),
(5, 6),
(5, 8);

--
-- Hak akses modul baru (tabel master data akuntansi): setiap role yang
-- sudah punya barang.<aksi> mendapat <modul>.<aksi>. Ditulis INSERT ...
-- SELECT agar tidak perlu tahu id role / id permission.
--

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'satuan'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'metode_pembayaran'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'rekening_bank'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'pajak'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'periode_akuntansi'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'saldo_awal'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'jenis_jasa'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'gudang'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'bahan_baku'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'mesin'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'pusat_biaya'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'bom'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'pemetaan_akun'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'transaksi'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'validasi'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

INSERT IGNORE INTO `role_permissions` (`id_role`, `id_permission`)
SELECT rp.id_role, pm.id_permission
FROM `role_permissions` rp
JOIN `permissions` pm ON pm.modul = 'buku_besar'
JOIN `permissions` pb ON pb.kode_permission = CONCAT('barang.', pm.aksi)
WHERE rp.id_permission = pb.id_permission;

--
-- --------------------------------------------------------
--
-- Table structure for table `auth_throttle`
--

CREATE TABLE `auth_throttle` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kunci` varchar(191) NOT NULL,
  `percobaan` int(11) NOT NULL DEFAULT 0,
  `pertama_pada` datetime NOT NULL,
  `terakhir_pada` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `satuan`
--

CREATE TABLE `satuan` (
  `id_satuan` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `kode_satuan` varchar(20) NOT NULL,
  `nama_satuan` varchar(50) NOT NULL,
  `keterangan` varchar(150) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `satuan`
--

INSERT INTO `satuan` (`id_satuan`, `id_business`, `kode_satuan`, `nama_satuan`, `keterangan`, `status_aktif`, `created_at`) VALUES
(1, 1, 'SAT001', 'Pcs', 'Satuan per buah', 1, '2026-12-04 09:00:00'),
(2, 1, 'SAT002', 'Rim', 'Satuan per rim (500 lembar)', 1, '2026-12-04 09:00:00'),
(3, 1, 'SAT003', 'Box', 'Satuan per box/dus kemasan', 1, '2026-12-04 09:00:00'),
(4, 1, 'SAT004', 'Kg', 'Satuan per kilogram', 1, '2026-12-04 09:00:00'),
(5, 1, 'SAT005', 'Liter', 'Satuan per liter', 1, '2026-12-04 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `metode_pembayaran`
--

CREATE TABLE `metode_pembayaran` (
  `id_metode` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `kode_metode` varchar(20) NOT NULL,
  `nama_metode` varchar(60) NOT NULL,
  `kode_akun` varchar(15) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `metode_pembayaran`
--

INSERT INTO `metode_pembayaran` (`id_metode`, `id_business`, `kode_metode`, `nama_metode`, `kode_akun`, `status_aktif`, `created_at`) VALUES
(1, 1, 'TUN', 'Tunai', '1-1110', 1, '2026-12-04 09:00:00'),
(2, 1, 'TRF', 'Transfer Bank', '1-1120', 1, '2026-12-04 09:00:00'),
(3, 1, 'QRIS', 'QRIS', '1-1120', 1, '2026-12-04 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `rekening_bank`
--

CREATE TABLE `rekening_bank` (
  `id_rekening` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `nama_rekening` varchar(100) NOT NULL,
  `nomor_referensi` varchar(50) DEFAULT NULL,
  `kode_akun` varchar(15) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rekening_bank`
--

INSERT INTO `rekening_bank` (`id_rekening`, `id_business`, `nama_rekening`, `nomor_referensi`, `kode_akun`, `status_aktif`, `created_at`) VALUES
(1, 1, 'Rekening Utama Toko', '1234567890', '1-1120', 1, '2026-12-04 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `pajak`
--

CREATE TABLE `pajak` (
  `id_pajak` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `kode_pajak` varchar(20) NOT NULL,
  `nama_pajak` varchar(80) NOT NULL,
  `tarif` decimal(5,2) NOT NULL DEFAULT 0.00,
  `kode_akun` varchar(15) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pajak`
--

INSERT INTO `pajak` (`id_pajak`, `id_business`, `kode_pajak`, `nama_pajak`, `tarif`, `kode_akun`, `status_aktif`, `created_at`) VALUES
(1, 1, 'PPN', 'Pajak Pertambahan Nilai', 11.00, '2-1300', 1, '2026-12-04 09:00:00'),
(2, 1, 'PPHF', 'PPh Final UMKM 0,5%', 0.50, '2-1300', 1, '2026-12-04 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `periode_akuntansi`
--

CREATE TABLE `periode_akuntansi` (
  `id_periode` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `status` enum('terbuka','tertutup') NOT NULL DEFAULT 'terbuka',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `periode_akuntansi`
--

INSERT INTO `periode_akuntansi` (`id_periode`, `id_business`, `tahun`, `tanggal_mulai`, `tanggal_selesai`, `status`, `created_at`) VALUES
(1, 1, 2026, '2026-01-01', '2026-12-31', 'terbuka', '2026-12-04 09:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `saldo_awal`
--

CREATE TABLE `saldo_awal` (
  `id_saldo` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `kode_akun` varchar(15) NOT NULL,
  `debit` decimal(18,2) NOT NULL DEFAULT 0.00,
  `kredit` decimal(18,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jenis_jasa`
--

CREATE TABLE `jenis_jasa` (
  `id_jasa` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `kode_jasa` varchar(20) NOT NULL,
  `nama_jasa` varchar(120) NOT NULL,
  `kategori` varchar(60) DEFAULT NULL,
  `tarif` decimal(18,2) NOT NULL DEFAULT 0.00,
  `satuan_tarif` varchar(30) NOT NULL DEFAULT 'per unit',
  `periode_berlaku` date DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gudang`
--

CREATE TABLE `gudang` (
  `id_gudang` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `kode_gudang` varchar(20) NOT NULL,
  `nama_gudang` varchar(100) NOT NULL,
  `lokasi` varchar(150) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bahan_baku`
--

CREATE TABLE `bahan_baku` (
  `id_bahan` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `kode_bahan` varchar(20) NOT NULL,
  `nama_bahan` varchar(120) NOT NULL,
  `kategori` varchar(60) DEFAULT NULL,
  `satuan` varchar(30) NOT NULL,
  `stok` decimal(14,2) NOT NULL DEFAULT 0.00,
  `harga_beli` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bom`
--

CREATE TABLE `bom` (
  `id_bom` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `id_barang` bigint(20) UNSIGNED NOT NULL,
  `id_bahan` bigint(20) UNSIGNED NOT NULL,
  `kuantitas` decimal(14,4) NOT NULL DEFAULT 0.0000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mesin`
--

CREATE TABLE `mesin` (
  `id_mesin` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `kode_mesin` varchar(20) NOT NULL,
  `nama_mesin` varchar(120) NOT NULL,
  `kapasitas` varchar(60) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pusat_biaya`
--

CREATE TABLE `pusat_biaya` (
  `id_pusat_biaya` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `kode_pusat` varchar(20) NOT NULL,
  `nama_pusat` varchar(100) NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pemetaan_akun`
--

CREATE TABLE `pemetaan_akun` (
  `id_pemetaan` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `jenis_transaksi` varchar(30) NOT NULL,
  `urutan` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `posisi` enum('debit','kredit') NOT NULL,
  `kode_akun` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pemetaan_akun`
--

INSERT INTO `pemetaan_akun` (`id_pemetaan`, `id_business`, `jenis_transaksi`, `urutan`, `posisi`, `kode_akun`) VALUES
(1, 1, 'penjualan', 1, 'debit', '1-1200'),
(2, 1, 'penjualan', 2, 'kredit', '4-1100'),
(3, 1, 'pembelian', 1, 'debit', '1-1300'),
(4, 1, 'pembelian', 2, 'kredit', '2-1100'),
(5, 1, 'pengeluaran', 1, 'debit', '6-1600'),
(6, 1, 'pengeluaran', 2, 'kredit', '1-1110'),
(7, 1, 'penerimaan', 1, 'debit', '1-1110'),
(8, 1, 'penerimaan', 2, 'kredit', '4-1200');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `nomor_transaksi` varchar(40) NOT NULL,
  `tanggal` date NOT NULL,
  `jenis` enum('penjualan','pembelian','pengeluaran','penerimaan') NOT NULL,
  `id_pelanggan` bigint(20) UNSIGNED DEFAULT NULL,
  `id_pemasok` bigint(20) UNSIGNED DEFAULT NULL,
  `id_metode` bigint(20) UNSIGNED DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `total` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status` enum('draft','divalidasi','ditolak') NOT NULL DEFAULT 'draft',
  `id_jurnal` bigint(20) UNSIGNED DEFAULT NULL,
  `dibuat_oleh` bigint(20) UNSIGNED NOT NULL,
  `divalidasi_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `divalidasi_pada` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_detail`
--

CREATE TABLE `transaksi_detail` (
  `id_detail` bigint(20) UNSIGNED NOT NULL,
  `id_transaksi` bigint(20) UNSIGNED NOT NULL,
  `id_business` bigint(20) UNSIGNED NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `qty` decimal(14,2) NOT NULL DEFAULT 0.00,
  `harga_satuan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(18,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_tokens`
--

CREATE TABLE `email_tokens` (
  `id_token` bigint(20) UNSIGNED NOT NULL,
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `auth_throttle`
--
ALTER TABLE `auth_throttle`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_auth_throttle_kunci` (`kunci`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_audit_business_date` (`id_business`,`created_at`),
  ADD KEY `idx_audit_user_date` (`id_pengguna`,`created_at`);

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `uq_barang_business_code` (`id_business`,`kode_barang`),
  ADD KEY `idx_barang_business` (`id_business`);

--
-- Indexes for table `businesses`
--
ALTER TABLE `businesses`
  ADD PRIMARY KEY (`id_business`),
  ADD KEY `idx_businesses_created_by` (`created_by`),
  ADD KEY `idx_businesses_status` (`status_usaha`);

--
-- Indexes for table `business_invitations`
--
ALTER TABLE `business_invitations`
  ADD PRIMARY KEY (`id_invitation`),
  ADD UNIQUE KEY `uq_business_invitation` (`id_business`,`id_pengguna`,`status`),
  ADD KEY `idx_invitation_user` (`id_pengguna`,`status`),
  ADD KEY `fk_invitation_role` (`id_role`),
  ADD KEY `fk_invitation_inviter` (`invited_by`);

--
-- Indexes for table `business_members`
--
ALTER TABLE `business_members`
  ADD PRIMARY KEY (`id_member`),
  ADD UNIQUE KEY `uq_business_member` (`id_business`,`id_pengguna`),
  ADD KEY `idx_member_user` (`id_pengguna`),
  ADD KEY `idx_member_role` (`id_role`),
  ADD KEY `fk_business_members_inviter` (`diundang_oleh`);


--
-- Indexes for table `coa`
--
ALTER TABLE `coa`
  ADD PRIMARY KEY (`id_business`,`kode_akun`),
  ADD KEY `idx_coa_kode` (`kode_akun`),
  ADD KEY `idx_coa_business_group` (`id_business`,`kelompok_akun`);

--
-- Indexes for table `detail_jurnal`
--
ALTER TABLE `detail_jurnal`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `uq_jurnal_baris` (`id_jurnal`,`nomor_baris`),
  ADD KEY `idx_detail_akun` (`kode_akun`),
  ADD KEY `idx_detail_business_account` (`id_business`,`kode_akun`),
  ADD KEY `idx_detail_business_journal` (`id_business`,`id_jurnal`);


--
-- Indexes for table `jurnal_umum`
--
ALTER TABLE `jurnal_umum`
  ADD PRIMARY KEY (`id_jurnal`),
  ADD UNIQUE KEY `uq_jurnal_business_number` (`id_business`,`nomor_jurnal`),
  ADD UNIQUE KEY `uq_jurnal_business_id` (`id_business`,`id_jurnal`),
  ADD KEY `idx_jurnal_tanggal` (`tanggal`),
  ADD KEY `idx_jurnal_status` (`status`),
  ADD KEY `idx_jurnal_business_date` (`id_business`,`tanggal`);

--
-- Indexes for table `karyawan`
--
ALTER TABLE `karyawan`
  ADD PRIMARY KEY (`id_karyawan`),
  ADD UNIQUE KEY `uq_karyawan_business_code` (`id_business`,`kode_karyawan`),
  ADD KEY `idx_karyawan_business` (`id_business`);

--
-- Indexes for table `member_permissions`
--
ALTER TABLE `member_permissions`
  ADD PRIMARY KEY (`id_member`,`id_permission`),
  ADD KEY `fk_member_permissions_permission` (`id_permission`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`),
  ADD UNIQUE KEY `uq_pelanggan_business_code` (`id_business`,`kode_pelanggan`),
  ADD KEY `idx_pelanggan_business` (`id_business`);

--
-- Indexes for table `pemasok`
--
ALTER TABLE `pemasok`
  ADD PRIMARY KEY (`id_pemasok`),
  ADD UNIQUE KEY `uq_pemasok_business_code` (`id_business`,`kode_pemasok`),
  ADD KEY `idx_pemasok_business` (`id_business`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `uq_pengguna_email` (`email`),
  ADD UNIQUE KEY `uq_pengguna_google_sub` (`google_sub`),
  ADD KEY `idx_pengguna_email` (`email`),
  ADD KEY `fk_pengguna_karyawan` (`id_karyawan`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id_permission`),
  ADD UNIQUE KEY `uq_permissions_kode` (`kode_permission`);


--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_role`),
  ADD UNIQUE KEY `uq_roles_kode` (`kode_role`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id_role`,`id_permission`),
  ADD KEY `fk_role_permissions_permission` (`id_permission`);

--
-- Indexes for table `satuan`
--
ALTER TABLE `satuan`
  ADD PRIMARY KEY (`id_satuan`),
  ADD UNIQUE KEY `uq_satuan_business_code` (`id_business`,`kode_satuan`),
  ADD KEY `idx_satuan_business` (`id_business`);

--
-- Indexes for table `metode_pembayaran`
--
ALTER TABLE `metode_pembayaran`
  ADD PRIMARY KEY (`id_metode`),
  ADD UNIQUE KEY `uq_metode_business_code` (`id_business`,`kode_metode`),
  ADD KEY `idx_metode_business` (`id_business`);

--
-- Indexes for table `rekening_bank`
--
ALTER TABLE `rekening_bank`
  ADD PRIMARY KEY (`id_rekening`),
  ADD KEY `idx_rekening_business` (`id_business`);

--
-- Indexes for table `pajak`
--
ALTER TABLE `pajak`
  ADD PRIMARY KEY (`id_pajak`),
  ADD UNIQUE KEY `uq_pajak_business_code` (`id_business`,`kode_pajak`),
  ADD KEY `idx_pajak_business` (`id_business`);

--
-- Indexes for table `periode_akuntansi`
--
ALTER TABLE `periode_akuntansi`
  ADD PRIMARY KEY (`id_periode`),
  ADD UNIQUE KEY `uq_periode_business_tahun` (`id_business`,`tahun`),
  ADD KEY `idx_periode_business` (`id_business`);

--
-- Indexes for table `saldo_awal`
--
ALTER TABLE `saldo_awal`
  ADD PRIMARY KEY (`id_saldo`),
  ADD UNIQUE KEY `uq_saldo_business_tahun_akun` (`id_business`,`tahun`,`kode_akun`),
  ADD KEY `idx_saldo_business` (`id_business`);

--
-- Indexes for table `jenis_jasa`
--
ALTER TABLE `jenis_jasa`
  ADD PRIMARY KEY (`id_jasa`),
  ADD UNIQUE KEY `uq_jasa_business_code` (`id_business`,`kode_jasa`),
  ADD KEY `idx_jasa_business` (`id_business`);

--
-- Indexes for table `gudang`
--
ALTER TABLE `gudang`
  ADD PRIMARY KEY (`id_gudang`),
  ADD UNIQUE KEY `uq_gudang_business_code` (`id_business`,`kode_gudang`),
  ADD KEY `idx_gudang_business` (`id_business`);

--
-- Indexes for table `bahan_baku`
--
ALTER TABLE `bahan_baku`
  ADD PRIMARY KEY (`id_bahan`),
  ADD UNIQUE KEY `uq_bahan_business_code` (`id_business`,`kode_bahan`),
  ADD KEY `idx_bahan_business` (`id_business`);

--
-- Indexes for table `bom`
--
ALTER TABLE `bom`
  ADD PRIMARY KEY (`id_bom`),
  ADD UNIQUE KEY `uq_bom_business_barang_bahan` (`id_business`,`id_barang`,`id_bahan`),
  ADD KEY `idx_bom_business` (`id_business`);

--
-- Indexes for table `mesin`
--
ALTER TABLE `mesin`
  ADD PRIMARY KEY (`id_mesin`),
  ADD UNIQUE KEY `uq_mesin_business_code` (`id_business`,`kode_mesin`),
  ADD KEY `idx_mesin_business` (`id_business`);

--
-- Indexes for table `pusat_biaya`
--
ALTER TABLE `pusat_biaya`
  ADD PRIMARY KEY (`id_pusat_biaya`),
  ADD UNIQUE KEY `uq_pusat_business_code` (`id_business`,`kode_pusat`),
  ADD KEY `idx_pusat_business` (`id_business`);

--
-- Indexes for table `pemetaan_akun`
--
ALTER TABLE `pemetaan_akun`
  ADD PRIMARY KEY (`id_pemetaan`),
  ADD UNIQUE KEY `uq_pemetaan_business_jenis_urutan` (`id_business`,`jenis_transaksi`,`urutan`),
  ADD KEY `idx_pemetaan_business` (`id_business`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD UNIQUE KEY `uq_transaksi_business_nomor` (`id_business`,`nomor_transaksi`),
  ADD KEY `idx_transaksi_business_status` (`id_business`,`status`);

--
-- Indexes for table `transaksi_detail`
--
ALTER TABLE `transaksi_detail`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `idx_detail_transaksi` (`id_transaksi`),
  ADD KEY `idx_detail_business` (`id_business`);

--
-- Indexes for table `email_tokens`
--
ALTER TABLE `email_tokens`
  ADD PRIMARY KEY (`id_token`),
  ADD UNIQUE KEY `uq_email_tokens_hash` (`token_hash`),
  ADD KEY `idx_email_tokens_user` (`id_pengguna`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `auth_throttle`
--
ALTER TABLE `auth_throttle`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id_log` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `businesses`
--
ALTER TABLE `businesses`
  MODIFY `id_business` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `business_invitations`
--
ALTER TABLE `business_invitations`
  MODIFY `id_invitation` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `business_members`
--
ALTER TABLE `business_members`
  MODIFY `id_member` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `detail_jurnal`
--
ALTER TABLE `detail_jurnal`
  MODIFY `id_detail` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;


--
-- AUTO_INCREMENT for table `jurnal_umum`
--
ALTER TABLE `jurnal_umum`
  MODIFY `id_jurnal` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `karyawan`
--
ALTER TABLE `karyawan`
  MODIFY `id_karyawan` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id_pelanggan` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pemasok`
--
ALTER TABLE `pemasok`
  MODIFY `id_pemasok` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id_permission` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;


--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id_role` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `satuan`
--
ALTER TABLE `satuan`
  MODIFY `id_satuan` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `metode_pembayaran`
--
ALTER TABLE `metode_pembayaran`
  MODIFY `id_metode` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `rekening_bank`
--
ALTER TABLE `rekening_bank`
  MODIFY `id_rekening` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pajak`
--
ALTER TABLE `pajak`
  MODIFY `id_pajak` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `periode_akuntansi`
--
ALTER TABLE `periode_akuntansi`
  MODIFY `id_periode` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `saldo_awal`
--
ALTER TABLE `saldo_awal`
  MODIFY `id_saldo` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jenis_jasa`
--
ALTER TABLE `jenis_jasa`
  MODIFY `id_jasa` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gudang`
--
ALTER TABLE `gudang`
  MODIFY `id_gudang` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bahan_baku`
--
ALTER TABLE `bahan_baku`
  MODIFY `id_bahan` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bom`
--
ALTER TABLE `bom`
  MODIFY `id_bom` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mesin`
--
ALTER TABLE `mesin`
  MODIFY `id_mesin` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pusat_biaya`
--
ALTER TABLE `pusat_biaya`
  MODIFY `id_pusat_biaya` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pemetaan_akun`
--
ALTER TABLE `pemetaan_akun`
  MODIFY `id_pemetaan` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaksi_detail`
--
ALTER TABLE `transaksi_detail`
  MODIFY `id_detail` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_tokens`
--
ALTER TABLE `email_tokens`
  MODIFY `id_token` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `businesses`
--
ALTER TABLE `businesses`
  ADD CONSTRAINT `fk_businesses_creator` FOREIGN KEY (`created_by`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Constraints for table `business_invitations`
--
ALTER TABLE `business_invitations`
  ADD CONSTRAINT `fk_invitation_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_invitation_inviter` FOREIGN KEY (`invited_by`) REFERENCES `pengguna` (`id_pengguna`),
  ADD CONSTRAINT `fk_invitation_role` FOREIGN KEY (`id_role`) REFERENCES `roles` (`id_role`),
  ADD CONSTRAINT `fk_invitation_user` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `business_members`
--
ALTER TABLE `business_members`
  ADD CONSTRAINT `fk_business_members_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_business_members_inviter` FOREIGN KEY (`diundang_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_business_members_role` FOREIGN KEY (`id_role`) REFERENCES `roles` (`id_role`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_business_members_user` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;


--
-- Constraints for table `coa`
--
ALTER TABLE `coa`
  ADD CONSTRAINT `fk_coa_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `detail_jurnal`
--
ALTER TABLE `detail_jurnal`
  ADD CONSTRAINT `fk_detail_business_coa` FOREIGN KEY (`id_business`,`kode_akun`) REFERENCES `coa` (`id_business`, `kode_akun`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_business_journal` FOREIGN KEY (`id_business`,`id_jurnal`) REFERENCES `jurnal_umum` (`id_business`, `id_jurnal`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `jurnal_umum` (`id_jurnal`) ON DELETE CASCADE ON UPDATE CASCADE;


--
-- Constraints for table `jurnal_umum`
--
ALTER TABLE `jurnal_umum`
  ADD CONSTRAINT `fk_jurnal_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `karyawan`
--
ALTER TABLE `karyawan`
  ADD CONSTRAINT `fk_karyawan_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `member_permissions`
--
ALTER TABLE `member_permissions`
  ADD CONSTRAINT `fk_member_permissions_member` FOREIGN KEY (`id_member`) REFERENCES `business_members` (`id_member`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_member_permissions_permission` FOREIGN KEY (`id_permission`) REFERENCES `permissions` (`id_permission`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD CONSTRAINT `fk_pelanggan_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `pemasok`
--
ALTER TABLE `pemasok`
  ADD CONSTRAINT `fk_pemasok_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `barang` (id_gudang)
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_gudang` FOREIGN KEY (`id_gudang`) REFERENCES `gudang` (`id_gudang`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `satuan`
--
ALTER TABLE `satuan`
  ADD CONSTRAINT `fk_satuan_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `metode_pembayaran`
--
ALTER TABLE `metode_pembayaran`
  ADD CONSTRAINT `fk_metode_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_metode_coa` FOREIGN KEY (`id_business`, `kode_akun`) REFERENCES `coa` (`id_business`, `kode_akun`) ON UPDATE CASCADE;

--
-- Constraints for table `rekening_bank`
--
ALTER TABLE `rekening_bank`
  ADD CONSTRAINT `fk_rekening_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rekening_coa` FOREIGN KEY (`id_business`, `kode_akun`) REFERENCES `coa` (`id_business`, `kode_akun`) ON UPDATE CASCADE;

--
-- Constraints for table `pajak`
--
ALTER TABLE `pajak`
  ADD CONSTRAINT `fk_pajak_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pajak_coa` FOREIGN KEY (`id_business`, `kode_akun`) REFERENCES `coa` (`id_business`, `kode_akun`) ON UPDATE CASCADE;

--
-- Constraints for table `periode_akuntansi`
--
ALTER TABLE `periode_akuntansi`
  ADD CONSTRAINT `fk_periode_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `saldo_awal`
--
ALTER TABLE `saldo_awal`
  ADD CONSTRAINT `fk_saldo_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_saldo_coa` FOREIGN KEY (`id_business`, `kode_akun`) REFERENCES `coa` (`id_business`, `kode_akun`) ON UPDATE CASCADE;

--
-- Constraints for table `jenis_jasa`
--
ALTER TABLE `jenis_jasa`
  ADD CONSTRAINT `fk_jasa_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `gudang`
--
ALTER TABLE `gudang`
  ADD CONSTRAINT `fk_gudang_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `bahan_baku`
--
ALTER TABLE `bahan_baku`
  ADD CONSTRAINT `fk_bahan_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `bom`
--
ALTER TABLE `bom`
  ADD CONSTRAINT `fk_bom_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bom_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bom_bahan` FOREIGN KEY (`id_bahan`) REFERENCES `bahan_baku` (`id_bahan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `mesin`
--
ALTER TABLE `mesin`
  ADD CONSTRAINT `fk_mesin_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `pusat_biaya`
--
ALTER TABLE `pusat_biaya`
  ADD CONSTRAINT `fk_pusat_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `pemetaan_akun`
--
ALTER TABLE `pemetaan_akun`
  ADD CONSTRAINT `fk_pemetaan_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pemetaan_coa` FOREIGN KEY (`id_business`, `kode_akun`) REFERENCES `coa` (`id_business`, `kode_akun`) ON UPDATE CASCADE;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_transaksi_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_pemasok` FOREIGN KEY (`id_pemasok`) REFERENCES `pemasok` (`id_pemasok`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_metode` FOREIGN KEY (`id_metode`) REFERENCES `metode_pembayaran` (`id_metode`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `jurnal_umum` (`id_jurnal`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_dibuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_divalidasi` FOREIGN KEY (`divalidasi_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `transaksi_detail`
--
ALTER TABLE `transaksi_detail`
  ADD CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_business` FOREIGN KEY (`id_business`) REFERENCES `businesses` (`id_business`) ON UPDATE CASCADE;

--
-- Constraints for table `email_tokens`
--
ALTER TABLE `email_tokens`
  ADD CONSTRAINT `fk_email_tokens_user` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD CONSTRAINT `fk_pengguna_karyawan` FOREIGN KEY (`id_karyawan`) REFERENCES `karyawan` (`id_karyawan`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `fk_role_permissions_permission` FOREIGN KEY (`id_permission`) REFERENCES `permissions` (`id_permission`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`id_role`) REFERENCES `roles` (`id_role`) ON DELETE CASCADE ON UPDATE CASCADE;
-- Master data umum bawaan untuk SETIAP usaha, bukan hanya id_business=1.
-- Sama isinya dengan deploy/infinityfree/011_seed_master_bawaan.sql; ditaruh di sini
-- supaya satu kali import sudah lengkap (tidak perlu menjalankan migrasi setelahnya).
-- Pelanggan dan pemasok sengaja tidak diisi: itu data nyata milik pengguna.
INSERT IGNORE INTO `satuan` (`id_business`, `kode_satuan`, `nama_satuan`, `keterangan`, `status_aktif`)
SELECT b.id_business, v.kode, v.nama, v.ket, 1
FROM `businesses` b
JOIN (
    SELECT 'SAT001' AS kode, 'Pcs' AS nama, 'Satuan per buah' AS ket
    UNION ALL SELECT 'SAT002', 'Rim', 'Satuan per rim'
    UNION ALL SELECT 'SAT003', 'Box', 'Satuan per kotak'
    UNION ALL SELECT 'SAT004', 'Kg', 'Satuan per kilogram'
    UNION ALL SELECT 'SAT005', 'Liter', 'Satuan per liter'
) v;

INSERT IGNORE INTO `metode_pembayaran` (`id_business`, `kode_metode`, `nama_metode`, `kode_akun`, `status_aktif`)
SELECT b.id_business, v.kode, v.nama, NULL, 1
FROM `businesses` b
JOIN (
    SELECT 'TUN' AS kode, 'Tunai' AS nama
    UNION ALL SELECT 'TRF', 'Transfer Bank'
    UNION ALL SELECT 'QRIS', 'QRIS'
) v;

INSERT IGNORE INTO `periode_akuntansi` (`id_business`, `tahun`, `tanggal_mulai`, `tanggal_selesai`, `status`)
SELECT b.id_business, YEAR(CURDATE()), MAKEDATE(YEAR(CURDATE()), 1), LAST_DAY(CONCAT(YEAR(CURDATE()), '-12-01')), 'terbuka'
FROM `businesses` b;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
