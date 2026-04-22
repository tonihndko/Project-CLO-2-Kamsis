<?php
// ============================================
// Konfigurasi Sistem Keamanan & Database
// ============================================

// 1. KONFIGURASI ERROR REPORTING
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'error.log');

// 2. FORCE HTTPS (Redirect HTTP ke HTTPS)
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
    $redirect = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    header('HTTP/1.1 301 Moved Permanently');
    header('Location: ' . $redirect);
    exit();
}

// 3. KONFIGURASI SESSION AMAN
ini_set('session.cookie_secure', 1);        // Hanya kirim cookie via HTTPS
ini_set('session.cookie_httponly', 1);      // Akses cookie hanya via HTTP (cegah XSS)
ini_set('session.cookie_samesite', 'Strict'); // CSRF protection
ini_set('session.use_strict_mode', 1);      // Gunakan strict mode
ini_set('session.gc_maxlifetime', 3600);    // Session timeout 1 jam

// 4. KONFIGURASI DATABASE
// Menggunakan environment variable (Docker) dengan fallback ke default (XAMPP)
$db_host = getenv('DB_HOST') ?: "localhost";
$db_user = getenv('DB_USER') ?: "root";
$db_password = getenv('DB_PASSWORD') ?: "";
$db_name = getenv('DB_NAME') ?: "login_db";

// Buat Koneksi dengan MySQLi
$conn = new mysqli($db_host, $db_user, $db_password, $db_name);

// Cek Koneksi
if ($conn->connect_error) {
    error_log("Database Connection Error: " . $conn->connect_error);
    die("Koneksi Database Gagal!");
}

// Set charset UTF-8
if (!$conn->set_charset("utf8mb4")) {
    error_log("Error loading character set utf8mb4: " . $conn->error);
}

// Enable strict mode untuk prepared statements
$conn->set_charset("utf8mb4");

// 5. INCLUDE SECURITY MANAGER
require_once 'security.php';

// 6. SET SECURITY HEADERS
SecurityManager::setSecurityHeaders();

?>

