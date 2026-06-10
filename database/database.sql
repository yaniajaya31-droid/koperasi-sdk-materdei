-- ============================================================
-- Sistem Informasi Koperasi SDK Mater Dei
-- Database: koperasi_sdk_materdei
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS koperasi_sdk_materdei DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE koperasi_sdk_materdei;

DROP TABLE IF EXISTS transaksi_detail;
DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS persediaan;
DROP TABLE IF EXISTS barang;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS histori_login;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS users;

-- =========== Tabel Users ===========
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    bio TEXT NULL,
    role ENUM('admin','kepsek','pegawai') NOT NULL DEFAULT 'pegawai',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========== Histori Login ===========
CREATE TABLE histori_login (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    status ENUM('sukses','gagal') NOT NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========== Login Attempts (Rate Limit) ===========
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45) NULL,
    attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (username, attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========== Kategori ===========
CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL UNIQUE,
    keterangan TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========== Barang ===========
CREATE TABLE barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT NOT NULL,
    nama VARCHAR(150) NOT NULL,
    ukuran VARCHAR(20) NULL,
    harga_beli DECIMAL(12,2) NOT NULL DEFAULT 0,
    harga_jual DECIMAL(12,2) NOT NULL DEFAULT 0,
    stok INT NOT NULL DEFAULT 0,
    minimal_stok INT NOT NULL DEFAULT 5,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========== Persediaan (Riwayat Restock) ===========
CREATE TABLE persediaan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barang_id INT NOT NULL,
    user_id INT NOT NULL,
    jumlah INT NOT NULL,
    keterangan VARCHAR(255) NULL,
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========== Transaksi ===========
CREATE TABLE transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    bayar DECIMAL(12,2) NOT NULL DEFAULT 0,
    kembalian DECIMAL(12,2) NOT NULL DEFAULT 0,
    status ENUM('sukses','batal') NOT NULL DEFAULT 'sukses',
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========== Transaksi Detail ===========
CREATE TABLE transaksi_detail (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT NOT NULL,
    barang_id INT NOT NULL,
    nama_snapshot VARCHAR(150) NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    qty INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SEEDER DATA
-- ============================================================

-- Users (password = admin123 / kepsek123 / pegawai123)
INSERT INTO users (username, password, nama, bio, role) VALUES
('admin','$2b$10$Fbj3.VD.PVu.QQSHUQan9ersw2C9I31hTnkA0BcnCs3TpXwtAq7lq','Administrator','Admin Koperasi SDK Mater Dei','admin'),
('kepsek','$2b$10$liFtepBXLrpeVdcrpGlYBuDELyNeyRI/2QqPZnZuAbYIfGP2nz5nC','Kepala Sekolah','Pengawas Koperasi','kepsek'),
('pegawai','$2b$10$yFSn6R3lrMY2/RQsUTgjwOPGKRRZFnZBujcNPl.fr8oY/6niOQoci','Kasir Koperasi','Petugas Kasir Harian','pegawai');

-- Kategori
INSERT INTO kategori (nama, keterangan) VALUES
('Baju Seragam','Seragam atasan siswa'),
('Celana Seragam','Celana seragam siswa'),
('Rok Seragam','Rok seragam siswi'),
('ATK','Alat Tulis Kantor / Buku'),
('Aksesoris','Dasi, kaos kaki, sabuk dan perlengkapan lain');

-- Barang
INSERT INTO barang (kategori_id, nama, ukuran, harga_beli, harga_jual, stok, minimal_stok) VALUES
(1, 'Baju Batik Hijau', 'S', 50000, 75000, 20, 5),
(1, 'Baju Batik Hijau', 'M', 50000, 75000, 20, 5),
(1, 'Baju Batik Hijau', 'L', 50000, 75000, 20, 5),
(1, 'Baju Batik Hijau', 'XL', 50000, 75000, 20, 5),
(1, 'Baju Batik Hijau', '3L', 50000, 75000, 20, 5),
(1, 'Baju Batik Hijau', '4L', 50000, 75000, 20, 5),
(1, 'Baju Batik Hijau', '5L', 50000, 75000, 20, 5),
(1, 'Baju Batik Hijau', '6L', 50000, 75000, 20, 5),
(1, 'Baju Batik Hijau', '7L', 50000, 75000, 20, 5),
(1, 'Baju Batik Hijau', '8L', 50000, 75000, 20, 5),
(1, 'Baju Batik Hijau', '9L', 50000, 75000, 20, 5),
(1, 'Baju Nasional', 'S', 50000, 75000, 20, 5),
(1, 'Baju Nasional', 'M', 50000, 75000, 20, 5),
(1, 'Baju Nasional', 'L', 50000, 75000, 20, 5),
(1, 'Baju Nasional', 'XL', 50000, 75000, 20, 5),
(1, 'Baju Nasional', '3L', 50000, 75000, 20, 5),
(1, 'Baju Nasional', '4L', 50000, 75000, 20, 5),
(1, 'Baju Nasional', '5L', 50000, 75000, 20, 5),
(1, 'Baju Nasional', '6L', 50000, 75000, 20, 5),
(1, 'Baju Nasional', '7L', 50000, 75000, 20, 5),
(1, 'Baju Nasional', '8L', 50000, 75000, 20, 5),
(1, 'Baju Nasional', '9L', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', 'S', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', 'M', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', 'L', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', 'XL', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', '3L', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', '4L', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', '5L', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', '6L', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', '7L', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', '8L', 50000, 75000, 20, 5),
(1, 'Baju Kotak-Kotak', '9L', 50000, 75000, 20, 5),
(1, 'Baju SPM', 'S', 50000, 75000, 20, 5),
(1, 'Baju SPM', 'M', 50000, 75000, 20, 5),
(1, 'Baju SPM', 'L', 50000, 75000, 20, 5),
(1, 'Baju SPM', 'XL', 50000, 75000, 20, 5),
(1, 'Baju SPM', '3L', 50000, 75000, 20, 5),
(1, 'Baju SPM', '4L', 50000, 75000, 20, 5),
(1, 'Baju SPM', '5L', 50000, 75000, 20, 5),
(1, 'Baju SPM', '6L', 50000, 75000, 20, 5),
(1, 'Baju SPM', '7L', 50000, 75000, 20, 5),
(1, 'Baju SPM', '8L', 50000, 75000, 20, 5),
(1, 'Baju SPM', '9L', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', 'S', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', 'M', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', 'L', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', 'XL', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', '3L', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', '4L', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', '5L', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', '6L', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', '7L', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', '8L', 50000, 75000, 20, 5),
(1, 'Baju Olahraga', '9L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', 'S', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', 'M', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', 'L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', 'XL', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', '3L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', '4L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', '5L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', '6L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', '7L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', '8L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Siaga', '9L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', 'S', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', 'M', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', 'L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', 'XL', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', '3L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', '4L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', '5L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', '6L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', '7L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', '8L', 50000, 75000, 20, 5),
(1, 'Baju Pramuka Penggalang', '9L', 50000, 75000, 20, 5),
(2, 'Celana Hijau', 'S', 45000, 70000, 20, 5),
(2, 'Celana Hijau', 'M', 45000, 70000, 20, 5),
(2, 'Celana Hijau', 'L', 45000, 70000, 20, 5),
(2, 'Celana Hijau', 'XL', 45000, 70000, 20, 5),
(2, 'Celana Hijau', '3L', 45000, 70000, 20, 5),
(2, 'Celana Hijau', '4L', 45000, 70000, 20, 5),
(2, 'Celana Hijau', '5L', 45000, 70000, 20, 5),
(2, 'Celana Hijau', '6L', 45000, 70000, 20, 5),
(2, 'Celana Hijau', '7L', 45000, 70000, 20, 5),
(2, 'Celana Hijau', '8L', 45000, 70000, 20, 5),
(2, 'Celana Hijau', '9L', 45000, 70000, 20, 5),
(2, 'Celana Merah', 'S', 45000, 70000, 20, 5),
(2, 'Celana Merah', 'M', 45000, 70000, 20, 5),
(2, 'Celana Merah', 'L', 45000, 70000, 20, 5),
(2, 'Celana Merah', 'XL', 45000, 70000, 20, 5),
(2, 'Celana Merah', '3L', 45000, 70000, 20, 5),
(2, 'Celana Merah', '4L', 45000, 70000, 20, 5),
(2, 'Celana Merah', '5L', 45000, 70000, 20, 5),
(2, 'Celana Merah', '6L', 45000, 70000, 20, 5),
(2, 'Celana Merah', '7L', 45000, 70000, 20, 5),
(2, 'Celana Merah', '8L', 45000, 70000, 20, 5),
(2, 'Celana Merah', '9L', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', 'S', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', 'M', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', 'L', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', 'XL', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', '3L', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', '4L', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', '5L', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', '6L', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', '7L', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', '8L', 45000, 70000, 20, 5),
(2, 'Celana Kotak-Kotak', '9L', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', 'S', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', 'M', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', 'L', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', 'XL', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', '3L', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', '4L', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', '5L', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', '6L', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', '7L', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', '8L', 45000, 70000, 20, 5),
(2, 'Celana Pramuka', '9L', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', 'S', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', 'M', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', 'L', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', 'XL', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', '3L', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', '4L', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', '5L', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', '6L', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', '7L', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', '8L', 45000, 70000, 20, 5),
(2, 'Celana Olahraga Cowo', '9L', 45000, 70000, 20, 5),
(3, 'Rok Hijau', 'S', 45000, 70000, 20, 5),
(3, 'Rok Hijau', 'M', 45000, 70000, 20, 5),
(3, 'Rok Hijau', 'L', 45000, 70000, 20, 5),
(3, 'Rok Hijau', 'XL', 45000, 70000, 20, 5),
(3, 'Rok Hijau', '3L', 45000, 70000, 20, 5),
(3, 'Rok Hijau', '4L', 45000, 70000, 20, 5),
(3, 'Rok Hijau', '5L', 45000, 70000, 20, 5),
(3, 'Rok Hijau', '6L', 45000, 70000, 20, 5),
(3, 'Rok Hijau', '7L', 45000, 70000, 20, 5),
(3, 'Rok Hijau', '8L', 45000, 70000, 20, 5),
(3, 'Rok Hijau', '9L', 45000, 70000, 20, 5),
(3, 'Rok Merah', 'S', 45000, 70000, 20, 5),
(3, 'Rok Merah', 'M', 45000, 70000, 20, 5),
(3, 'Rok Merah', 'L', 45000, 70000, 20, 5),
(3, 'Rok Merah', 'XL', 45000, 70000, 20, 5),
(3, 'Rok Merah', '3L', 45000, 70000, 20, 5),
(3, 'Rok Merah', '4L', 45000, 70000, 20, 5),
(3, 'Rok Merah', '5L', 45000, 70000, 20, 5),
(3, 'Rok Merah', '6L', 45000, 70000, 20, 5),
(3, 'Rok Merah', '7L', 45000, 70000, 20, 5),
(3, 'Rok Merah', '8L', 45000, 70000, 20, 5),
(3, 'Rok Merah', '9L', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', 'S', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', 'M', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', 'L', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', 'XL', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', '3L', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', '4L', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', '5L', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', '6L', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', '7L', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', '8L', 45000, 70000, 20, 5),
(3, 'Rok Kotak-Kotak', '9L', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', 'S', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', 'M', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', 'L', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', 'XL', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', '3L', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', '4L', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', '5L', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', '6L', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', '7L', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', '8L', 45000, 70000, 20, 5),
(3, 'Rok Pramuka', '9L', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', 'S', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', 'M', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', 'L', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', 'XL', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', '3L', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', '4L', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', '5L', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', '6L', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', '7L', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', '8L', 45000, 70000, 20, 5),
(3, 'Rok Olahraga Cewek', '9L', 45000, 70000, 20, 5),
(4, 'Buku Tugas', NULL, 3000, 5000, 50, 10),
(4, 'Buku Kotak', NULL, 3000, 5000, 50, 10),
(4, 'Buku Garis Besar', NULL, 3000, 5000, 50, 10),
(4, 'Buku Garis Halus', NULL, 3000, 5000, 50, 10),
(4, 'Kertas Ulangan', NULL, 3000, 5000, 50, 10),
(5, 'Dasi Hijau Cowo', NULL, 8000, 15000, 10, 5),
(5, 'Dasi Hijau Cewe', NULL, 8000, 15000, 10, 5),
(5, 'Kaos Kaki Putih', NULL, 10000, 18000, 30, 5),
(5, 'Kaos Kaki Hitam', NULL, 10000, 18000, 30, 5),
(5, 'Sabuk', NULL, 25000, 40000, 20, 5);

-- Contoh persediaan
INSERT INTO persediaan (barang_id, user_id, jumlah, keterangan) VALUES
(1, 1, 20, 'Stok awal'),
(2, 1, 20, 'Stok awal'),
(3, 3, 10, 'Restock harian');

-- Contoh transaksi
INSERT INTO transaksi (kode_transaksi, user_id, total, bayar, kembalian, status, tanggal) VALUES
('TRX20250101001', 3, 145000, 150000, 5000, 'sukses', NOW() - INTERVAL 5 DAY),
('TRX20250101002', 3, 75000, 100000, 25000, 'sukses', NOW() - INTERVAL 2 DAY),
('TRX20250101003', 1, 90000, 100000, 10000, 'sukses', NOW());

INSERT INTO transaksi_detail (transaksi_id, barang_id, nama_snapshot, harga, qty, subtotal) VALUES
(1, 1, 'Baju Batik Hijau S', 75000, 1, 75000),
(1, 12, 'Celana Hijau S', 70000, 1, 70000),
(2, 89, 'Buku Tugas', 5000, 15, 75000),
(3, 95, 'Dasi Hijau Cowo', 15000, 6, 90000);

SET FOREIGN_KEY_CHECKS = 1;

