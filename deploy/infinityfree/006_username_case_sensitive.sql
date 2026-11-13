-- Akuncihuy: jadikan username case-sensitive.
-- Jalankan SATU KALI pada database akuncihuy melalui phpMyAdmin.
-- Index UNIQUE pada username tetap dipertahankan; setelah collation berubah,
-- Dilan, dilan, dan DILAN dianggap sebagai username yang berbeda.
ALTER TABLE pengguna
  MODIFY username VARCHAR(50)
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_bin
  NOT NULL;
