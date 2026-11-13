# Perubahan Username Case-Sensitive

## Dampak
- `Dilan`, `dilan`, dan `DILAN` dianggap username berbeda.
- Login harus menggunakan kapitalisasi username yang tepat.
- Password tetap case-sensitive seperti sebelumnya.
- Index UNIQUE username tetap aktif sehingga username yang sama persis tetap ditolak.
- Email tidak diubah oleh migrasi ini.

## Instalasi
1. Backup database `akuncihuy` terlebih dahulu.
2. Buka phpMyAdmin dan pilih database `akuncihuy`.
3. Buka tab Import, pilih `006_username_case_sensitive.sql`, lalu jalankan.
4. Tidak perlu mengimpor `database.sql` atau SQL migrasi lama lagi.
5. Salin folder aplikasi dari ZIP ke lokasi aplikasi jika diperlukan; untuk perubahan ini, perubahan utama ada pada database.

## Catatan
Migrasi ini mengubah collation kolom `pengguna.username` menjadi `utf8mb4_bin`. Index UNIQUE yang sudah ada tetap dipakai. Username lama tidak diubah.
