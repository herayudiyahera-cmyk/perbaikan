-- =========================================================
-- AgendaKampus - Skema Database
-- Sistem Manajemen & Pendaftaran Event Internal Kampus
-- =========================================================

CREATE DATABASE IF NOT EXISTS agendakampus;
USE agendakampus;

-- ---------------------------------------------------------
-- Tabel organisasi (SEMA / Himpunan)
-- ---------------------------------------------------------
CREATE TABLE organisasi (
    id_organisasi INT AUTO_INCREMENT PRIMARY KEY,
    nama_organisasi VARCHAR(100) NOT NULL,
    deskripsi VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','disetujui','ditolak') NOT NULL DEFAULT 'disetujui'
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel users (mahasiswa & panitia/admin organisasi)
-- ---------------------------------------------------------
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(30) DEFAULT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('mahasiswa','panitia','superadmin') NOT NULL DEFAULT 'mahasiswa',
    id_organisasi INT DEFAULT NULL,
    dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_organisasi) REFERENCES organisasi(id_organisasi) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel events
-- ---------------------------------------------------------
CREATE TABLE events (
    id_event INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    kategori ENUM('Seminar','Workshop','Festival Seni','Lomba','Lainnya') NOT NULL,
    lokasi VARCHAR(150) NOT NULL,
    tanggal_mulai DATETIME NOT NULL,
    tanggal_tutup_daftar DATETIME NOT NULL,
    kuota INT NOT NULL DEFAULT 0,
    id_organisasi INT NOT NULL,
    status ENUM('draft','published') NOT NULL DEFAULT 'published',
    dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_organisasi) REFERENCES organisasi(id_organisasi) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Tabel pendaftaran (registrasi mahasiswa ke event)
-- ---------------------------------------------------------
CREATE TABLE pendaftaran (
    id_pendaftaran INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_event INT NOT NULL,
    status ENUM('terdaftar','waiting','hadir','batal') NOT NULL DEFAULT 'terdaftar',
    waktu_daftar DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unik_daftar (id_user, id_event),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_event) REFERENCES events(id_event) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Data awal (contoh)
-- ---------------------------------------------------------
INSERT INTO organisasi (nama_organisasi, deskripsi) VALUES
('SEMA Universitas', 'Senat Mahasiswa tingkat universitas'),
('Himpunan Mahasiswa Sistem Informasi', 'Himpunan Mahasiswa Program Studi Sistem Informasi'),
('Himpunan Seni Rupa', 'Himpunan Mahasiswa Seni Rupa');

-- Password untuk SEMUA akun contoh di bawah: "password123" (kecuali superadmin: "super123")
-- (hash dibuat dengan password_hash($pw, PASSWORD_DEFAULT) di PHP)
INSERT INTO users (nama, nim, email, password, role, id_organisasi) VALUES
('Super Admin SEMA', NULL, 'superadmin.sema@kampus.ac.id', '$2y$10$/zUVtVtCJR13AIumS.X2jOT0/boJiOU96n5tocjLdFVtqRmRptGpu', 'superadmin', NULL),
('Admin SEMA', NULL, 'admin.sema@kampus.ac.id', '$2y$10$wTqWFAoOVHPCWolUQwRxVeRf2VAHqcfmsFqpLAWCpo.FdsEtkMwbK', 'panitia', 1),
('Admin HMSI', NULL, 'admin.hmsi@kampus.ac.id', '$2y$10$wTqWFAoOVHPCWolUQwRxVeRf2VAHqcfmsFqpLAWCpo.FdsEtkMwbK', 'panitia', 2),
('Hera', '60900124019', 'hera@kampus.ac.id', '$2y$10$wTqWFAoOVHPCWolUQwRxVeRf2VAHqcfmsFqpLAWCpo.FdsEtkMwbK', 'mahasiswa', NULL);

INSERT INTO events (judul, deskripsi, kategori, lokasi, tanggal_mulai, tanggal_tutup_daftar, kuota, id_organisasi, status) VALUES
('Seminar Nasional Kepemimpinan', 'Seminar membahas kepemimpinan mahasiswa di era digital.', 'Seminar', 'Aula Rektorat', '2026-08-10 09:00:00', '2026-08-08 23:59:59', 200, 1, 'published'),
('Workshop Pengembangan Web', 'Belajar dasar pengembangan web dengan PHP & MySQL.', 'Workshop', 'Lab Komputer FST', '2026-08-15 13:00:00', '2026-08-13 23:59:59', 40, 2, 'published'),
('Festival Seni Kampus 2026', 'Pameran karya seni mahasiswa lintas jurusan.', 'Festival Seni', 'Gedung Kesenian Kampus', '2026-09-01 10:00:00', '2026-08-28 23:59:59', 300, 3, 'published');
