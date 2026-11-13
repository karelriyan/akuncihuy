# Perbaikan Permission Akuncihuy

## Masalah yang diperbaiki
Tampilan sebelumnya menyembunyikan tombol tambah/edit/hapus secara statis hanya karena role bernilai `karyawan`. Akibatnya, izin yang diberikan kembali oleh Owner tetap tidak muncul di UI meskipun override sudah tersimpan.

## Perubahan
- Menambahkan API `my_permissions` untuk mengembalikan permission efektif pada usaha aktif.
- Frontend mengambil permission efektif saat halaman dimuat dan setiap berpindah halaman.
- Tombol tambah, edit, dan hapus ditampilkan berdasarkan permission masing-masing, bukan label role.
- Pengecekan backend tetap menjadi otoritas; endpoint CRUD tetap menolak request tanpa izin.

## Instalasi
1. Backup folder aplikasi.
2. Ekstrak ZIP.
3. Salin isi folder `akuncihuy-main` ke folder aplikasi yang sedang dipakai, timpa file lama.
4. Jangan import SQL lagi. Perbaikan ini tidak mengubah struktur database.
5. Logout dari akun Karyawan, lalu login kembali. Jika tab masih terbuka, lakukan hard refresh dengan `Ctrl + F5`.

## Validasi
Sintaks `api.php`, `index.php`, dan `assets/app.js` telah diperiksa. Pengujian runtime pada database lokal belum dilakukan.
