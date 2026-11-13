# COA Otomatis Berdasarkan Bidang Usaha

## Perubahan
- Form Tambah Usaha sekarang meminta pilihan bidang usaha: Kuliner, Retail, Jasa, Manufaktur, Fotokopi & ATK, atau Lainnya.
- Saat usaha baru dibuat, sistem memasukkan COA bawaan sesuai sektor ke usaha tersebut.
- Saldo referensi setiap akun bawaan diatur ke 0. Template ini tidak mengarang saldo awal usaha.
- COA dibuat satu kali pada proses pembuatan usaha. Mengedit profil atau membuka usaha kembali tidak memasukkan ulang template.
- Jurnal umum dan laporan tetap memakai mesin akuntansi yang sama.

## Cara memasang
1. Backup folder project dan database terlebih dahulu.
2. Ekstrak ZIP pembaruan.
3. Salin isi folder `akuncihuy-main` ke folder project lokal, misalnya `C:\\xampp\\htdocs\\akuncihuy-main`, dan izinkan file yang sama ditimpa.
4. Jangan import ulang `database.sql`; file tersebut adalah installer awal dan dapat menghapus tabel saat dijalankan.
5. Login, pilih **Tambah Usaha**, isi nama usaha, lalu pilih bidang usaha.
6. Setelah usaha dibuat, buka **Chart of Accounts** untuk melihat akun bawaan.

## Catatan
Fitur ini mengisi COA otomatis untuk usaha yang dibuat setelah pembaruan dipasang. Usaha yang sudah ada tidak diubah dan tidak diberi COA otomatis agar data atau akun yang sudah disesuaikan pengguna tidak tertimpa.
