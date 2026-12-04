# Akuncihuy — Sistem Informasi Akuntansi UKM

Aplikasi akuntansi PHP + MySQL multi-usaha untuk UMKM Indonesia (jasa, dagang, manufaktur).

## Kebutuhan
- PHP 8.0+ (ekstensi `pdo_mysql`, `curl`, `mbstring`)
- MySQL 5.7+ / MariaDB
- Browser modern

## Instalasi lokal
1. Salin folder proyek ke `C:\xampp\htdocs\akuncihuy`.
2. Jalankan **Apache** dan **MySQL** di XAMPP.
3. Buka `http://localhost/phpmyadmin`, pilih database, tab **Import**, pilih `database.sql`.
4. Sesuaikan kredensial di `config/credentials.php` (atau biarkan default XAMPP).
5. Buka `http://localhost/akuncihuy/`.

## Modul
- **Dashboard** — ringkasan aset, liabilitas, ekuitas, laba bersih, grafik pendapatan/beban.
- **Master Data** (satu halaman, banyak tab): Akun Akuntansi, Produk/Barang, Pemasok, Pelanggan,
  Satuan, Metode Pembayaran, Rekening Kas/Bank, Pajak, Periode Akuntansi, Saldo Awal, plus tab
  khusus sesuai jenis usaha — Jasa (Jenis Jasa), Dagang (Gudang), Manufaktur (Bahan Baku, BOM, Mesin).
- **Transaksi** — penjualan, pembelian, pengeluaran, penerimaan beserta rincian barang.
- **Validasi** — setujui/tolak transaksi draft; persetujuan otomatis membentuk jurnal dari aturan pemetaan akun.
- **Jurnal Umum** — entri manual dengan validasi debit = kredit.
- **Buku Besar** — mutasi per akun dengan saldo berjalan.
- **Laporan Keuangan** — laba rugi, posisi keuangan, neraca saldo.
- **Pengaturan** — profil usaha, pemetaan akun, template COA per jenis usaha, anggota, log aktivitas.

## Akuntansi
- COA memakai kode 4 digit: digit pertama = kelompok (1 Aset, 2 Liabilitas, 3 Ekuitas,
  4 Pendapatan, 5 HPP/Biaya Produksi, 6 Beban Operasional).
- **Saldo awal tidak diisi di COA.** Semua akun dibuat dengan saldo 0; saldo awal diisi di tab
  **Saldo Awal** per tahun dan wajib seimbang (total debit = total kredit).
- Template COA otomatis dimuat saat membuat usaha baru sesuai kategori (jasa/dagang/manufaktur),
  atau bisa diterapkan menyusul dari Pengaturan → Template COA.

## Autentikasi
- Login dengan **username atau email** + password.
- **Verifikasi email** lewat tautan sekali pakai (berlaku 24 jam). Pengiriman memakai HTTP API
  (Brevo/Resend), bukan SMTP, karena hosting gratis memblokir port SMTP.
- **Login Google** (OAuth 2.0 authorization code) — tombol muncul otomatis bila kredensial diisi.
- Sesi, CSRF token per sesi, rate limit login, RBAC per usaha, dan audit log.

Konfigurasi dibaca berurutan: `config/*.credentials.php` → variabel lingkungan → default.
Berkas kredensial dibuat otomatis oleh workflow deploy dari GitHub Secrets dan tidak masuk git.

## Deploy
Panduan klik-per-klik: `docs/CARA-DEPLOY-INFINITYFREE.md`.
Push ke `main` memicu lint PHP lalu upload FTP ke `htdocs/`.

