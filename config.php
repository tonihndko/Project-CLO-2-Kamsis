<?php
// Aktifkan Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'error.log');

// Konfigurasi Database
// Menggunakan environment variable (Docker) dengan fallback ke default (XAMPP)
$host = getenv('DB_HOST') ?: "localhost";
$db_user = getenv('DB_USER') ?: "root";
$db_password = getenv('DB_PASSWORD') ?: "";
$db_name = getenv('DB_NAME') ?: "login_db";

// Buat Koneksi
$conn = new mysqli($host, $db_user, $db_password, $db_name);

// Cek Koneksi
if ($conn->connect_error) {
    die("Koneksi Gagal: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8");
?>
