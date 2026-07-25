-- =========================================================
-- Database: pos_warkop
-- Sistem Point of Sale (POS) Berbasis Web untuk Warung Kopi
-- Import file ini melalui phpMyAdmin (XAMPP) sebelum menjalankan aplikasi
-- =========================================================

CREATE DATABASE IF NOT EXISTS pos_warkop CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE pos_warkop;

-- =========================================================
-- Tabel: users (admin/pemilik & kasir)
-- =========================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    role ENUM('admin','kasir') NOT NULL DEFAULT 'kasir',
    status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- CATATAN: akun admin & kasir default (admin/password123 dan kasir1/password123)
-- dibuat OTOMATIS oleh aplikasi (config/database.php) saat pertama kali diakses,
-- karena hash password bcrypt harus dibuat oleh PHP yang menjalankan aplikasi ini.
-- Jadi tabel users sengaja dibiarkan kosong di sini.

-- =========================================================
-- Tabel: kategori menu
-- =========================================================
CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

INSERT INTO kategori (nama_kategori) VALUES
('Kopi'),
('Non-Kopi'),
('Makanan Ringan'),
('Makanan Berat');

-- =========================================================
-- Tabel: menu
-- =========================================================
CREATE TABLE menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_menu VARCHAR(20) NOT NULL UNIQUE,
    nama_menu VARCHAR(100) NOT NULL,
    kategori_id INT NOT NULL,
    harga INT NOT NULL DEFAULT 0,
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT NOT NULL DEFAULT 5,
    status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO menu (kode_menu, nama_menu, kategori_id, harga, stok, stok_minimum) VALUES
('KP001', 'Kopi Hitam', 1, 8000, 50, 10),
('KP002', 'Kopi Susu', 1, 10000, 50, 10),
('KP003', 'Kopi Tubruk', 1, 8000, 40, 10),
('KP004', 'Es Kopi Susu Gula Aren', 1, 15000, 30, 10),
('KP005', 'Cappuccino', 1, 18000, 25, 5),
('NK001', 'Teh Manis', 2, 5000, 40, 10),
('NK002', 'Es Teh', 2, 5000, 40, 10),
('NK003', 'Coklat Panas', 2, 12000, 20, 5),
('MR001', 'Pisang Goreng', 3, 10000, 20, 5),
('MR002', 'Tahu Isi', 3, 6000, 25, 5),
('MB001', 'Mie Instan Rebus', 4, 10000, 20, 5),
('MB002', 'Nasi Goreng', 4, 15000, 15, 5);

-- =========================================================
-- Tabel: transaksi
-- =========================================================
CREATE TABLE transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_transaksi VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    total INT NOT NULL DEFAULT 0,
    bayar INT NOT NULL DEFAULT 0,
    kembalian INT NOT NULL DEFAULT 0,
    metode_bayar ENUM('tunai','qris') NOT NULL DEFAULT 'tunai',
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- =========================================================
-- Tabel: transaksi_detail
-- =========================================================
CREATE TABLE transaksi_detail (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaksi_id INT NOT NULL,
    menu_id INT NOT NULL,
    nama_menu VARCHAR(100) NOT NULL,
    harga INT NOT NULL,
    qty INT NOT NULL,
    subtotal INT NOT NULL,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_id) REFERENCES menu(id)
) ENGINE=InnoDB;
