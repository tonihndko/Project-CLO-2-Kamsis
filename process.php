<?php
// ============================================
// Process.php - Proses Login & Registrasi dengan KEAMANAN
// ============================================

session_start();
include 'config.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Validasi CSRF Token
    if (empty($_POST['csrf_token']) || !SecurityManager::validateCSRFToken($_POST['csrf_token'])) {
        $error = "Keamanan CSRF token tidak valid!";
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        
        if ($action == "register") {
            // ============================================
            // PROSES REGISTRASI DENGAN KEAMANAN
            // ============================================
            
            // 1. RATE LIMITING - Cegah brute force
            $rate_check = SecurityManager::checkRateLimit('register', 5, 300);
            if (!$rate_check['allowed']) {
                $error = "Terlalu banyak percobaan registrasi. Coba lagi dalam " . ($rate_check['reset_time'] - time()) . " detik.";
            } else {
                
                // 2. VALIDASI INPUT - Cegah buffer overflow dan input tidak valid
                $username_raw = isset($_POST['username']) ? $_POST['username'] : '';
                $password_raw = isset($_POST['password']) ? $_POST['password'] : '';
                $confirm_password_raw = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
                
                // 3. CHECK BUFFER OVERFLOW
                if (!SecurityManager::preventBufferOverflow($username_raw, 100) || 
                    !SecurityManager::preventBufferOverflow($password_raw, 100)) {
                    $error = "Input terlalu panjang!";
                } else {
                    
                    // 4. SANITASI INPUT - Cegah XSS
                    $username = SecurityManager::sanitizeInput($username_raw);
                    $password = SecurityManager::sanitizeInput($password_raw);
                    $confirm_password = SecurityManager::sanitizeInput($confirm_password_raw);
                    
                    // 5. VALIDASI USERNAME
                    $username_validation = SecurityManager::validateUsername($username);
                    if (!$username_validation['valid']) {
                        $error = $username_validation['error'];
                    }
                    
                    // 6. VALIDASI PASSWORD
                    if (empty($error)) {
                        $password_validation = SecurityManager::validatePassword($password_raw);
                        if (!$password_validation['valid']) {
                            $error = $password_validation['error'];
                        }
                    }
                    
                    // 7. CEK PASSWORD COCOK
                    if (empty($error) && $password_raw !== $confirm_password_raw) {
                        $error = "Password tidak cocok!";
                    }
                    
                    // 8. CEK USERNAME SUDAH ADA - Menggunakan Prepared Statement (SQL Injection Prevention)
                    if (empty($error)) {
                        $check_result = SecurityManager::preparedSelect(
                            $conn,
                            "SELECT id FROM users WHERE username = ?",
                            [$username],
                            's'
                        );
                        
                        if ($check_result && $check_result->num_rows > 0) {
                            $error = "Username sudah terdaftar!";
                        }
                    }
                    
                    // 9. HASH PASSWORD DENGAN SALT - Menggunakan bcrypt
                    if (empty($error)) {
                        try {
                            $hashed_password = SecurityManager::hashPassword($password_raw);
                            
                            // 10. SIMPAN KE DATABASE - Menggunakan Prepared Statement
                            $insert_success = SecurityManager::preparedExecute(
                                $conn,
                                "INSERT INTO users (username, password) VALUES (?, ?)",
                                [$username, $hashed_password],
                                'ss'
                            );
                            
                            if ($insert_success) {
                                $success = "✓ Registrasi berhasil! Silakan login.";
                            } else {
                                $error = "Registrasi gagal! Coba lagi.";
                            }
                        } catch (Exception $e) {
                            error_log("Registration Error: " . $e->getMessage());
                            $error = "Terjadi kesalahan pada sistem!";
                        }
                    }
                }
            }
        } 
        else if ($action == "login") {
            // ============================================
            // PROSES LOGIN DENGAN KEAMANAN
            // ============================================
            
            // 1. RATE LIMITING - Cegah brute force
            $rate_check = SecurityManager::checkRateLimit('login', 5, 300);
            if (!$rate_check['allowed']) {
                $error = "Terlalu banyak percobaan login. Coba lagi dalam " . ($rate_check['reset_time'] - time()) . " detik.";
            } else {
                
                // 2. VALIDASI INPUT
                $username_raw = isset($_POST['username']) ? $_POST['username'] : '';
                $password_raw = isset($_POST['password']) ? $_POST['password'] : '';
                
                // 3. CHECK BUFFER OVERFLOW
                if (!SecurityManager::preventBufferOverflow($username_raw, 100) || 
                    !SecurityManager::preventBufferOverflow($password_raw, 100)) {
                    $error = "Input tidak valid!";
                } else {
                    
                    // 4. SANITASI INPUT - Cegah XSS
                    $username = SecurityManager::sanitizeInput($username_raw);
                    $password = SecurityManager::sanitizeInput($password_raw);
                    
                    if (empty($username) || empty($password)) {
                        $error = "Username dan Password tidak boleh kosong!";
                    } else {
                        
                        // 5. QUERY DATABASE - Menggunakan Prepared Statement (SQL Injection Prevention)
                        $result = SecurityManager::preparedSelect(
                            $conn,
                            "SELECT id, username, password FROM users WHERE username = ?",
                            [$username],
                            's'
                        );
                        
                        if ($result && $result->num_rows > 0) {
                            $row = $result->fetch_assoc();
                            
                            // 6. VERIFIKASI PASSWORD - Membandingkan dengan hash + salt
                            if (SecurityManager::verifyPassword($password_raw, $row['password'])) {
                                // 7. CEK JIKA HASH PERLU DI-REHASH (untuk upgrade keamanan)
                                if (SecurityManager::needsRehash($row['password'])) {
                                    $new_hash = SecurityManager::hashPassword($password_raw);
                                    SecurityManager::preparedExecute(
                                        $conn,
                                        "UPDATE users SET password = ? WHERE id = ?",
                                        [$new_hash, $row['id']],
                                        'si'
                                    );
                                }
                                
                                // 8. SET SESSION - Secure session variables
                                $_SESSION['user_id'] = $row['id'];
                                $_SESSION['username'] = $row['username'];
                                $_SESSION['login_time'] = time();
                                
                                $success = "✓ Login berhasil!";
                                header("Location: dashboard.php");
                                exit;
                            } else {
                                // Password tidak cocok - Log attempt
                                error_log("Failed login attempt for username: " . $username);
                                $error = "Username atau Password salah!";
                            }
                        } else {
                            // Username tidak ditemukan
                            error_log("Login attempt for non-existent username: " . $username);
                            $error = "Username atau Password salah!";
                        }
                    }
                }
            }
        }
    }
}

// Set session message
if (!empty($error)) {
    $_SESSION['error'] = $error;
}

if (!empty($success)) {
    $_SESSION['success'] = $success;
}

// Redirect kembali ke index.php
header("Location: index.php");
exit;
?>
