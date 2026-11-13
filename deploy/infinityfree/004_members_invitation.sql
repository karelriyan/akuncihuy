-- Akuncihuy: undangan anggota dan pembuatan akun karyawan
-- Jalankan satu kali pada database akuncihuy melalui phpMyAdmin.
ALTER TABLE pengguna ADD COLUMN email VARCHAR(150) NULL AFTER nama_lengkap;
ALTER TABLE pengguna ADD UNIQUE KEY uq_pengguna_email (email);

CREATE TABLE business_invitations (
  id_invitation BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_business BIGINT UNSIGNED NOT NULL,
  id_pengguna BIGINT UNSIGNED NOT NULL,
  id_role BIGINT UNSIGNED NOT NULL,
  invited_by BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','declined','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  responded_at TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (id_invitation),
  UNIQUE KEY uq_business_invitation (id_business,id_pengguna,status),
  KEY idx_invitation_user (id_pengguna,status),
  CONSTRAINT fk_invitation_business FOREIGN KEY (id_business) REFERENCES businesses(id_business) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_invitation_user FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_invitation_role FOREIGN KEY (id_role) REFERENCES roles(id_role),
  CONSTRAINT fk_invitation_inviter FOREIGN KEY (invited_by) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
