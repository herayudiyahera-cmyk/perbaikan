-- =========================================================
-- update_pengajuan.sql
-- Jalankan ini SEKALI di database `agendakampus` yang SUDAH ADA
-- (tidak perlu drop / import ulang dari nol).
-- Caranya: buka database agendakampus di phpMyAdmin -> tab SQL
-- -> paste semua isi file ini -> klik Go
-- =========================================================

USE agendakampus;

-- 1. Tambah kolom status di tabel organisasi (kalau belum ada).
--    Organisasi yang sudah ada otomatis dianggap 'disetujui'.
ALTER TABLE organisasi
    ADD COLUMN status ENUM('pending','disetujui','ditolak') NOT NULL DEFAULT 'disetujui' AFTER deskripsi;

-- 2. Rapikan nama organisasi contoh: BEM -> SEMA, HMTI -> HMSI
--    (aman dijalankan walau nama sebelumnya sudah beda / sudah pernah diganti manual).
UPDATE organisasi
SET nama_organisasi = 'SEMA Universitas', deskripsi = 'Senat Mahasiswa tingkat universitas'
WHERE nama_organisasi = 'BEM Universitas';

UPDATE organisasi
SET nama_organisasi = 'Himpunan Mahasiswa Sistem Informasi',
    deskripsi = 'Himpunan Mahasiswa Program Studi Sistem Informasi'
WHERE nama_organisasi = 'Himpunan Teknik Informatika';

-- 3. Rapikan akun panitia contoh supaya emailnya konsisten dengan SEMA/HMSI.
UPDATE users SET nama = 'Admin SEMA', email = 'admin.sema@kampus.ac.id'
WHERE email = 'admin.bem@kampus.ac.id';

UPDATE users SET nama = 'Admin HMSI', email = 'admin.hmsi@kampus.ac.id'
WHERE email = 'admin.hmti@kampus.ac.id';

-- 4. Buat akun Super Admin, diperankan oleh SEMA (kalau belum ada).
--    Login: superadmin.sema@kampus.ac.id
--    Password: super123
INSERT INTO users (nama, nim, email, password, role, id_organisasi) VALUES
('Super Admin SEMA', NULL, 'superadmin.sema@kampus.ac.id', '$2y$10$/zUVtVtCJR13AIumS.X2jOT0/boJiOU96n5tocjLdFVtqRmRptGpu', 'superadmin', NULL);
