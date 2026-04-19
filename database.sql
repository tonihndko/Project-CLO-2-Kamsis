-- Buat Database
CREATE DATABASE IF NOT EXISTS login_db;
USE login_db;

-- Buat Tabel Users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Index untuk username (opsional untuk performa)
CREATE INDEX idx_username ON users(username);
