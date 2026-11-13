# Akuncihuy – Tahap 7: Hak Akses

## Isi perubahan
- Owner dapat membuka tombol **Hak Akses** pada anggota.
- Izin dapat diatur per modul dan tindakan: Lihat, Tambah, Edit, Hapus.
- Izin mengikuti role sebagai default, lalu dapat ditimpa per anggota (allow/deny).
- Backend memeriksa izin pada endpoint baca/tulis sehingga menyembunyikan tombol saja tidak dianggap keamanan.
- Owner selalu memiliki akses penuh. Default Admin mengelola operasional; default Karyawan hanya melihat dashboard, barang, pelanggan, dan pemasok.

## Instalasi
1. Backup database `akuncihuy`.
2. phpMyAdmin → database `akuncihuy` → Import → `005_akuncihuy_role_permissions.sql`.
3. Ekstrak ZIP dan timpa file aplikasi dengan isi folder `akuncihuy-main` (jangan timpa file konfigurasi lokal jika berbeda).
4. Login sebagai Owner → pilih usaha → Anggota Usaha → tombol **Hak Akses** pada anggota.

## Catatan
- Hak akses disimpan per anggota dan per usaha melalui `member_permissions`.
- Centang berarti izinkan; hilangkan centang berarti tolak, termasuk izin bawaan role.
- Menu belum disembunyikan otomatis seluruhnya pada tampilan; backend tetap menolak request yang tidak memiliki izin.
- Pengujian koneksi ke database lokal pengguna belum dilakukan.
