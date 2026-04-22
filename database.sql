-- ============================================
-- Database Login Kamsis dengan Keamanan
-- ============================================

-- Buat Database
CREATE DATABASE IF NOT EXISTS login_db;
USE login_db;

-- Buat Tabel Users dengan kolom keamanan
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,  -- 255 bytes untuk bcrypt hash + metadata
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username)
);

-- Dokumentasi:
-- password field: VARCHAR(255) untuk menyimpan bcrypt hash
-- Bcrypt format: $2y$12$salt(22 chars)hash(31 chars) = 60 characters
-- VARCHAR(255) memberikan buffer untuk upgrade algoritma hashing di masa depan

