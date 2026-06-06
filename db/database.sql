-- Database: db_arsip_sukoharjo
CREATE DATABASE IF NOT EXISTS db_arsip_sukoharjo;
USE db_arsip_sukoharjo;

-- 1. Table user
CREATE TABLE IF NOT EXISTS user (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin', 'kepala_sekolah') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Table surat_masuk
CREATE TABLE IF NOT EXISTS surat_masuk (
    id_surat_masuk INT AUTO_INCREMENT PRIMARY KEY,
    no_agenda VARCHAR(50) UNIQUE NOT NULL,
    no_surat VARCHAR(100) NOT NULL,
    tgl_surat DATE NOT NULL,
    tgl_diterima DATE NOT NULL,
    asal_surat VARCHAR(150) NOT NULL,
    perihal TEXT NOT NULL,
    kategori VARCHAR(100) NOT NULL,
    file_surat VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table surat_keluar
CREATE TABLE IF NOT EXISTS surat_keluar (
    id_surat_keluar INT AUTO_INCREMENT PRIMARY KEY,
    no_agenda VARCHAR(50) UNIQUE NOT NULL,
    no_surat VARCHAR(100) NOT NULL,
    tgl_surat DATE NOT NULL,
    tgl_catat DATE NOT NULL,
    tujuan_surat VARCHAR(150) NOT NULL,
    perihal TEXT NOT NULL,
    isi_surat TEXT NULL,
    kategori VARCHAR(100) NOT NULL,
    file_surat VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table disposisi
CREATE TABLE IF NOT EXISTS disposisi (
    id_disposisi INT AUTO_INCREMENT PRIMARY KEY,
    id_surat_masuk INT NOT NULL,
    ditujukan_kepada VARCHAR(100) NOT NULL,
    isi_disposisi TEXT NOT NULL,
    sifat ENUM('Biasa', 'Penting', 'Sangat Penting', 'Rahasia') NOT NULL DEFAULT 'Biasa',
    batas_waktu DATE NOT NULL,
    catatan TEXT NULL,
    status ENUM('Belum Dibaca', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Belum Dibaca',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_surat_masuk) REFERENCES surat_masuk(id_surat_masuk) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Table laporan
CREATE TABLE IF NOT EXISTS laporan (
    id_laporan INT AUTO_INCREMENT PRIMARY KEY,
    tipe_laporan ENUM('Surat Masuk', 'Surat Keluar', 'Disposisi') NOT NULL,
    tgl_mulai DATE NOT NULL,
    tgl_selesai DATE NOT NULL,
    dibuat_oleh VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seeding Default Users (Password: admin123 and kepsek123)
-- admin: $2y$10$I1kSb86rqIxHhJb72MiBmuaTn5dOQAvyrzlxVpEg35S8kcSADeJuS
-- kepsek: $2y$10$P2Qk1.EvZnhUmfj7B4LGZ.DwLaFWi3X2aqJvbgs.U14yAPzHHOXb6
INSERT INTO user (username, password, nama_lengkap, role) VALUES 
('admin', '$2y$10$I1kSb86rqIxHhJb72MiBmuaTn5dOQAvyrzlxVpEg35S8kcSADeJuS', 'Administrator SMAN 1 Sukoharjo', 'admin'),
('kepsek', '$2y$10$P2Qk1.EvZnhUmfj7B4LGZ.DwLaFWi3X2aqJvbgs.U14yAPzHHOXb6', 'Drs. H. Sriyono, M.Pd.', 'kepala_sekolah')
ON DUPLICATE KEY UPDATE id_user=id_user;

-- Seeding Sample Surat Masuk for demo
INSERT INTO surat_masuk (id_surat_masuk, no_agenda, no_surat, tgl_surat, tgl_diterima, asal_surat, perihal, kategori, file_surat) VALUES
(1, 'SM-2026-0001', '421/102/2026', '2026-05-10', '2026-05-12', 'Dinas Pendidikan Jawa Tengah', 'Undangan Rapat Koordinasi Kepala Sekolah SMAN/SMKN', 'Undangan', NULL),
(2, 'SM-2026-0002', '800/045/IV/2026', '2026-05-14', '2026-05-15', 'Badan Kepegawaian Daerah', 'Pemberitahuan Kenaikan Pangkat Pegawai', 'Dinas', NULL)
ON DUPLICATE KEY UPDATE id_surat_masuk=id_surat_masuk;

-- Seeding Sample Surat Keluar for demo
INSERT INTO surat_keluar (id_surat_keluar, no_agenda, no_surat, tgl_surat, tgl_catat, tujuan_surat, perihal, kategori, file_surat) VALUES
(1, 'SK-2026-0001', '421.3/567/SMAN1/2026', '2026-05-15', '2026-05-15', 'Orang Tua/Wali Murid Kelas XII', 'Pemberitahuan Kelulusan Siswa Tahun Ajaran 2025/2026', 'Pemberitahuan', NULL)
ON DUPLICATE KEY UPDATE id_surat_keluar=id_surat_keluar;

-- Seeding Sample Disposisi for demo
INSERT INTO disposisi (id_disposisi, id_surat_masuk, ditujukan_kepada, isi_disposisi, sifat, batas_waktu, catatan, status) VALUES
(1, 1, 'Wakasek Bidang Humas', 'Mohon diwakili dan buatkan laporan hasil rapat koordinasi.', 'Penting', '2026-05-20', 'Serahkan laporan paling lambat H+1 rapat.', 'Belum Dibaca')
ON DUPLICATE KEY UPDATE id_disposisi=id_disposisi;
