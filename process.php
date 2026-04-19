<?php
// Aktifkan Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'config.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action == "register") {
        // Proses Registrasi
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validasi Input
        if (empty($username) || empty($password)) {
            $error = "Username dan Password tidak boleh kosong!";
        } else if ($password !== $confirm_password) {
            $error = "Password tidak cocok!";
        } else if (strlen($password) < 6) {
            $error = "Password minimal 6 karakter!";
        } else {
            // Cek username sudah ada
            $check_query = "SELECT id FROM users WHERE username = ?";
            $stmt = $conn->prepare($check_query);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = "Username sudah terdaftar!";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert ke database
                $insert_query = "INSERT INTO users (username, password) VALUES (?, ?)";
                $stmt = $conn->prepare($insert_query);
                $stmt->bind_param("ss", $username, $hashed_password);
                
                if ($stmt->execute()) {
                    $success = "Registrasi berhasil! Silakan login.";
                } else {
                    $error = "Registrasi gagal! Coba lagi.";
                }
            }
            $stmt->close();
        }
    } 
    else if ($action == "login") {
        // Proses Login
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        
        // Validasi Input
        if (empty($username) || empty($password)) {
            $error = "Username dan Password tidak boleh kosong!";
        } else {
            // Query user
            $login_query = "SELECT id, username, password FROM users WHERE username = ?";
            $stmt = $conn->prepare($login_query);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                
                // Verifikasi password
                if (password_verify($password, $row['password'])) {
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $success = "Login berhasil!";
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = "Password salah!";
                }
            } else {
                $error = "Username tidak ditemukan!";
            }
            $stmt->close();
        }
    }
}

if (!empty($error)) {
    $_SESSION['error'] = $error;
}

if (!empty($success)) {
    $_SESSION['success'] = $success;
}

header("Location: index.php");
exit;
