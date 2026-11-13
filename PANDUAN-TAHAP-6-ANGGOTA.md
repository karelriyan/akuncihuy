# Tahap 6 — Manajemen Anggota Akuncihuy

## Fitur
- Owner/Admin dapat mengundang akun Akuncihuy yang sudah ada melalui username atau email.
- Undangan muncul di Business Hub akun tujuan dan dapat diterima/ditolak.
- Owner/Admin dapat membuat akun karyawan baru; akun langsung menjadi anggota usaha dengan role yang dipilih.
- Daftar anggota menampilkan nama, username, email, role, jabatan, dan status.
- Owner/Admin dapat mengubah role/jabatan dan menonaktifkan keanggotaan.
- Akun yang dinonaktifkan tidak dihapus; aksesnya ke usaha tersebut dicabut.
- Role usaha hanya Owner, Admin, dan Karyawan. Jabatan adalah teks terpisah.

## Instalasi
1. Backup database `akuncihuy` dan folder aplikasi.
2. Buka phpMyAdmin, pilih database `akuncihuy`.
3. Import file `004_members_invitation.sql` satu kali.
4. Ekstrak ZIP ini dan timpa file aplikasi lama dengan isi folder `akuncihuy-main`.
5. Login sebagai Owner, pilih usaha, lalu buka menu **Anggota Usaha**.

## Cara mengundang akun yang sudah ada
1. Klik **Undang Username/Email**.
2. Masukkan username atau email yang terdaftar di Akuncihuy.
3. Pilih Admin atau Karyawan, lalu kirim.
4. Pengguna tujuan login; undangan tampil di Business Hub.
5. Pengguna memilih Terima. Setelah itu usaha muncul dalam daftar usahanya.

## Cara membuat akun karyawan
1. Klik **Buat Akun Karyawan**.
2. Isi nama, username, password awal, email (opsional), role, dan jabatan.
3. Berikan username dan password awal kepada karyawan.
4. Karyawan login menggunakan akun tersebut dan usaha langsung tersedia di Business Hub.

Catatan: email belum dipakai untuk mengirim surel otomatis. Undangan dikirim sebagai notifikasi di dalam Business Hub. Untuk login pertama kali, karyawan memakai password awal yang dibuat Owner dan dapat menggantinya dari Settings.
