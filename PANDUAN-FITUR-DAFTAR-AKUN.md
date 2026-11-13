# Fitur Daftar Akun Akuncihuy

## Perubahan
- Menambahkan pilihan **Buat akun** pada halaman login.
- Pendaftaran meminta nama lengkap, username, password, dan konfirmasi password.
- Username 3–50 karakter: huruf, angka, titik, garis bawah, dan tanda hubung.
- Username dibandingkan secara case-sensitive (contoh `Dilan` dan `dilan` berbeda).
- Password minimal 8 karakter dan disimpan menggunakan `password_hash()`.
- Akun baru otomatis login dan diarahkan ke Business Hub; akun belum otomatis menjadi anggota usaha mana pun.
- Akun baru menggunakan role dasar `karyawan` di tabel pengguna; role anggota per usaha ditentukan terpisah melalui `business_members`.

## Instalasi
1. Backup folder aplikasi.
2. Ekstrak ZIP.
3. Salin folder `akuncihuy-main` ke `C:\xampp\htdocs\`, timpa file aplikasi lama.
4. Tidak perlu import SQL tambahan. Fitur ini menggunakan tabel `pengguna` yang sudah ada dan collation username case-sensitive yang telah diterapkan.

## Tes
1. Buka halaman login, klik **Buat akun**.
2. Daftarkan nama, username, dan password.
3. Pastikan masuk ke Business Hub.
4. Logout, lalu login dengan akun baru.
5. Coba username dengan kapitalisasi berbeda; harus dianggap berbeda jika string-nya memang berbeda.

Catatan: ini adalah pendaftaran mandiri terbuka. Jika aplikasi nantinya dipublikasikan ke internet, pertimbangkan verifikasi email, rate limiting, dan CAPTCHA.
