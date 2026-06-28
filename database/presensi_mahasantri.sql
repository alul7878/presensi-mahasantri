-- =========================================================
-- DATABASE: presensi_mahasantri
-- Sistem Informasi Presensi Mahasantri Berbasis Web
-- =========================================================

CREATE DATABASE IF NOT EXISTS presensi_mahasantri
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

USE presensi_mahasantri;

-- ---------------------------------------------------------
-- Tabel: users (akun login -> admin/pengurus & mahasantri)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INT(11) NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','mahasantri') NOT NULL DEFAULT 'mahasantri',
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------
-- Tabel: kelas / kelompok mahasantri (opsional, untuk filter)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS kelompok (
  id INT(11) NOT NULL AUTO_INCREMENT,
  nama_kelompok VARCHAR(100) NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------
-- Tabel: mahasantri (data diri/profil)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS mahasantri (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  nim VARCHAR(30) NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  kelompok_id INT(11) DEFAULT NULL,
  no_hp VARCHAR(20) DEFAULT NULL,
  alamat TEXT DEFAULT NULL,
  foto VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY nim (nim),
  KEY user_id (user_id),
  KEY kelompok_id (kelompok_id),
  CONSTRAINT fk_mahasantri_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_mahasantri_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------
-- Tabel: kegiatan (jenis kegiatan/sesi presensi)
-- contoh: Sholat Subuh Berjamaah, Ngaji Pagi, Kajian Kitab, dll
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS kegiatan (
  id INT(11) NOT NULL AUTO_INCREMENT,
  nama_kegiatan VARCHAR(150) NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  keterangan TEXT DEFAULT NULL,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_by INT(11) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------
-- Tabel: presensi (catatan kehadiran)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS presensi (
  id INT(11) NOT NULL AUTO_INCREMENT,
  mahasantri_id INT(11) NOT NULL,
  kegiatan_id INT(11) NOT NULL,
  tanggal DATE NOT NULL,
  jam_presensi TIME NOT NULL,
  status ENUM('hadir','izin','sakit','alpha') NOT NULL DEFAULT 'hadir',
  keterangan TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY unik_presensi (mahasantri_id, kegiatan_id, tanggal),
  KEY mahasantri_id (mahasantri_id),
  KEY kegiatan_id (kegiatan_id),
  CONSTRAINT fk_presensi_mahasantri FOREIGN KEY (mahasantri_id) REFERENCES mahasantri(id) ON DELETE CASCADE,
  CONSTRAINT fk_presensi_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- DATA AWAL (SEED DATA)
-- =========================================================

-- Password untuk semua akun di bawah ini = "password123"
-- (sudah di-hash dengan bcrypt / password_hash PHP default)
INSERT INTO users (username, password, role, status) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.YeYudDDwAFkb9z0Iv6jjqLE6Y1zJYciAS', 'admin', 'aktif'),
('A710230001', '$2y$10$92IXUNpkjO0rOQ5byMi.YeYudDDwAFkb9z0Iv6jjqLE6Y1zJYciAS', 'mahasantri', 'aktif'),
('A710230002', '$2y$10$92IXUNpkjO0rOQ5byMi.YeYudDDwAFkb9z0Iv6jjqLE6Y1zJYciAS', 'mahasantri', 'aktif'),
('A710230003', '$2y$10$92IXUNpkjO0rOQ5byMi.YeYudDDwAFkb9z0Iv6jjqLE6Y1zJYciAS', 'mahasantri', 'aktif');

INSERT INTO kelompok (nama_kelompok) VALUES
('Kelompok A'),
('Kelompok B'),
('Kelompok C');

INSERT INTO mahasantri (user_id, nim, nama_lengkap, kelompok_id, no_hp, alamat) VALUES
(2, 'A710230001', 'Ahmad Fauzan', 1, '081234567801', 'Surakarta'),
(3, 'A710230002', 'Bilal Ramadhan', 1, '081234567802', 'Sukoharjo'),
(4, 'A710230003', 'Citra Aulia', 2, '081234567803', 'Boyolali');

INSERT INTO kegiatan (nama_kegiatan, jam_mulai, jam_selesai, keterangan, status, created_by) VALUES
('Sholat Subuh Berjamaah', '04:30:00', '05:30:00', 'Presensi kehadiran sholat subuh berjamaah', 'aktif', 1),
('Ngaji Pagi', '06:00:00', '07:00:00', 'Kegiatan tadarus dan ngaji pagi', 'aktif', 1),
('Kajian Kitab Sore', '16:00:00', '17:30:00', 'Kajian kitab kuning sore hari', 'aktif', 1),
('Sholat Isya Berjamaah', '19:00:00', '20:00:00', 'Presensi kehadiran sholat isya berjamaah', 'aktif', 1);

-- Contoh data presensi
INSERT INTO presensi (mahasantri_id, kegiatan_id, tanggal, jam_presensi, status, keterangan) VALUES
(1, 1, CURDATE(), '04:35:00', 'hadir', NULL),
(2, 1, CURDATE(), '04:40:00', 'hadir', NULL),
(3, 1, CURDATE(), '04:32:00', 'izin', 'Sakit demam');
