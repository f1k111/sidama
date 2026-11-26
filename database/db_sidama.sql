-- =====================================================================
-- SiDaMa (Sistem Data Mahasiswa) - skema & data awal
-- Import lewat phpMyAdmin: tab "Import" -> pilih file ini -> "Go".
-- Skrip membuat database db_sidama sendiri, jadi tidak perlu membuat DB dulu.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS db_sidama
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_sidama;

DROP TABLE IF EXISTS log_aktivitas;
DROP TABLE IF EXISTS mahasiswa;
DROP TABLE IF EXISTS admin;

-- ---------------------------------------------------------------------
-- Tabel admin (akun yang boleh login)
-- ---------------------------------------------------------------------
CREATE TABLE admin (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  password      VARCHAR(255) NOT NULL COMMENT 'hash bcrypt dari password_hash()',
  nama_lengkap  VARCHAR(100) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel mahasiswa
-- ---------------------------------------------------------------------
CREATE TABLE mahasiswa (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nim         VARCHAR(10)  NOT NULL,
  nama        VARCHAR(100) NOT NULL,
  prodi       VARCHAR(60)  NOT NULL,
  angkatan    YEAR         NOT NULL,
  email       VARCHAR(100) NULL,
  alamat      TEXT         NULL,
  status      ENUM('Aktif','Cuti','Lulus','Nonaktif') NOT NULL DEFAULT 'Aktif',
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mahasiswa_nim (nim)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tabel log_aktivitas (bukti untuk dicocokkan dengan capture Wireshark)
-- ---------------------------------------------------------------------
CREATE TABLE log_aktivitas (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id        INT UNSIGNED NULL,
  username_input  VARCHAR(100) NULL COMMENT 'username yang diketik / dipakai',
  aksi            ENUM('LOGIN_BERHASIL','LOGIN_GAGAL','LOGOUT','TAMBAH','UBAH','HAPUS') NOT NULL,
  detail          TEXT         NULL,
  ip_address      VARCHAR(45)  NOT NULL,
  user_agent      VARCHAR(255) NULL,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_log_created (created_at),
  KEY idx_log_ip (ip_address),
  KEY idx_log_aksi (aksi),
  CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES admin (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Akun admin (hash bcrypt dari password_hash(..., PASSWORD_BCRYPT))
--   admin / sidama123  -> Taufiq Komara (pemilik)
--   sofi  / sofi2026   -> Sofi Hadi Permana (akun yang diberikan ke teman)
-- ---------------------------------------------------------------------
INSERT INTO admin (username, password, nama_lengkap) VALUES
('admin', '$2y$10$A3WiamrH5GvokNZN/LKojumykXY4/cAEpitHubooZftj0vTgsksum', 'Taufiq Komara'),
('sofi',  '$2y$10$fQ26o.T/d1RXff34J8QgQugcKED1Z41rquAIBaJqPY4A/oQt.I5cO', 'Sofi Hadi Permana');

-- ---------------------------------------------------------------------
-- 7 data mahasiswa contoh (nama fiktif)
-- created_at diisi tanggal lampau supaya tidak dihitung "ditambah hari ini"
-- ---------------------------------------------------------------------
INSERT INTO mahasiswa (nim, nama, prodi, angkatan, email, alamat, status, created_at, updated_at) VALUES
('2430511001', 'Rizky Maulana',       'Teknik Informatika', 2024, 'rizky@mhs.example',  'Cikole, Kota Sukabumi',      'Aktif', '2026-11-02 08:10:00', '2026-11-02 08:10:00'),
('2430511014', 'Nadia Putri Lestari', 'Teknik Informatika', 2024, 'nadia@mhs.example',  'Gunungpuyuh, Kota Sukabumi', 'Aktif', '2026-11-02 08:12:00', '2026-11-02 08:12:00'),
('2330511027', 'Fajar Ramadhan',      'Teknik Informatika', 2023, 'fajar@mhs.example',  'Cisaat, Kab. Sukabumi',      'Aktif', '2026-11-02 08:15:00', '2026-11-02 08:15:00'),
('2430521008', 'Siti Aisyah',         'Sistem Informasi',   2024, 'aisyah@mhs.example', 'Citamiang, Kota Sukabumi',   'Aktif', '2026-11-02 08:18:00', '2026-11-02 08:18:00'),
('2330521019', 'Dimas Prasetyo',      'Sistem Informasi',   2023, 'dimas@mhs.example',  'Sukaraja, Kab. Sukabumi',    'Cuti',  '2026-11-02 08:20:00', '2026-11-02 08:20:00'),
('2430511033', 'Intan Permata Sari',  'Teknik Informatika', 2024, 'intan@mhs.example',  'Warudoyong, Kota Sukabumi',  'Aktif', '2026-11-02 08:23:00', '2026-11-02 08:23:00'),
('2230511041', 'Gilang Saputra',      'Teknik Informatika', 2022, 'gilang@mhs.example', 'Baros, Kota Sukabumi',       'Aktif', '2026-11-02 08:25:00', '2026-11-02 08:25:00');
