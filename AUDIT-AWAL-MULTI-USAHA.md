# Audit Awal Akuncihuy — Baseline sebelum Multi-Usaha

Tanggal audit: 13 November 2026  
Sumber: `akuncihuy-main.zip`

## Ringkasan

Project saat ini adalah aplikasi akuntansi satu usaha berbasis PHP, PDO, MySQL, HTML/CSS/JavaScript. Source terdiri dari `index.php`, `api.php`, `config/`, `assets/`, dan `database.sql`. Database awal memuat profil usaha, COA, barang, pelanggan, pemasok, karyawan, pengguna, jurnal umum, dan detail jurnal (serta dua view laporan).

**Status: belum aman untuk multi-usaha.** Jangan menjalankan migrasi multi-tenant atau membuka akses multi-user sebelum query backend diubah menjadi tenant-scoped. Menambahkan kolom `business_id` saja tidak cukup.

## Temuan kritis

1. **Query backend belum memiliki konteks usaha.** Endpoint dashboard, list, save, delete, COA, jurnal, laporan, dan settings membaca/menulis tabel secara global. Jika hanya UI pemilih usaha ditambahkan, data tetap tercampur dan dapat diakses lewat request langsung.
2. **Otorisasi masih dua tingkat.** `api.php` membedakan `super_admin` dan `karyawan`; belum ada membership per usaha, role per usaha, atau permission CRUD.
3. **Identitas karyawan belum menjadi akses multi-usaha.** `pengguna.id_karyawan` hanya menghubungkan satu akun ke satu baris karyawan. Belum ada keanggotaan akun pada banyak usaha.
4. **COA tidak mendukung kode akun berulang antar-usaha.** `coa.kode_akun` adalah primary key global. `detail_jurnal.kode_akun` memiliki FK ke kolom itu saja.
5. **Nomor jurnal dan kode master global.** `nomor_jurnal`, `kode_barang`, `kode_pelanggan`, `kode_pemasok`, dan `kode_karyawan` unik secara global, bukan per usaha.
6. **Session belum menyimpan/validasi business context.** Session hanya memuat ID pengguna, username, nama, peran, dan ID karyawan.
7. **Tidak ada forced password change.** SQL menulis bahwa password awal harus diganti, tetapi tidak ada flag maupun alur pemaksaan di login.
8. **CSRF belum memadai.** Pemeriksaan `X-Requested-With` bukan token CSRF; header tersebut dapat dikirim oleh request lintas situs tertentu atau klien non-browser.
9. **Akun demo memakai password awal yang sama.** Hash yang sama dipakai oleh akun `admin`, `andi`, `siti`, `dimas`, dan `nadia`. Kredensial demo tidak layak dipakai untuk produksi.
10. **Penghapusan COA berisiko terhadap histori.** Endpoint `delete` mencoba menghapus akun; database memang dapat menolak jika masih direferensikan, tetapi UX seharusnya menonaktifkan akun historis, bukan mengandalkan error FK.
11. **Jurnal langsung diposting.** `save_journal` membuat status `Posted` langsung; belum ada siklus draft/edit/post/cancel dan belum ada permission terpisah.
12. **Skrip database awal destruktif.** `database.sql` menjalankan `DROP VIEW` dan `DROP TABLE` untuk tabel aplikasi sebelum membuat ulang. Jangan import ulang ke database berisi data yang ingin dipertahankan.
13. **Laporan memakai saldo referensi ketika tidak ada jurnal posted.** Ini adalah nilai workbook, bukan saldo hasil transaksi. UI/API perlu memberi label yang jelas dan memisahkan saldo pembukaan dari laporan transaksi.
14. **Pengaturan usaha mengunci satu baris.** `save_settings` memperbarui `profil_usaha WHERE id=1`, sehingga belum dapat mengelola lebih dari satu usaha.

## Peta komponen yang ada

- `index.php`: login sederhana dan shell UI satu workspace.
- `api.php`: API JSON untuk login, dashboard, CRUD master, COA, jurnal, laporan, dan settings.
- `config/auth.php`: session dan gate `super_admin`.
- `config/database.php`: koneksi PDO dari credentials/env/default XAMPP.
- `assets/app.js`: UI SPA ringan; memanggil endpoint `api.php?action=...`.
- `database.sql`: database awal Maju Jaya, data contoh, COA, jurnal, view laporan.
- `deploy/infinityfree/`: skrip dan dokumentasi deployment hosting, bukan rancangan multi-tenant.

## Urutan implementasi yang aman

1. Buat backup database dan snapshot source.
2. Tambahkan model `businesses`, `memberships`, `roles`, `permissions`, `role_permissions`, `audit_logs`.
3. Backfill seluruh data lama ke business Maju Jaya tanpa menghapus/mengubah ID lama.
4. Ubah relasi COA dan detail jurnal menjadi tenant-aware (FK komposit `(business_id, kode_akun)`).
5. Ubah unique key kode master dan nomor jurnal menjadi unik per usaha.
6. Bangun helper backend `require_business_context()` dan `require_permission(module, action)`; jangan menerima business_id tanpa validasi membership.
7. Migrasikan setiap endpoint agar semua SELECT/UPDATE/DELETE menyertakan business_id yang telah diverifikasi.
8. Implementasikan pilihan usaha, membership, akun karyawan, forced password change, CSRF token, audit log, dan session hardening.
9. Uji lintas-tenant, RBAC, jurnal, serta laporan dengan dua usaha yang memiliki kode COA sama.
10. Baru setelah pengujian, siapkan installer dan ZIP final.

## Keputusan keamanan

Tidak ada migrasi database yang dijalankan terhadap database pengguna dalam tahap audit ini. Tidak ada tabel/data yang dihapus atau diubah. Migrasi final harus dijalankan setelah implementasi endpoint tenant-scoped siap, karena skema multi-tenant tanpa backend enforcement justru dapat memberi rasa aman yang keliru.
