<?php
/**
 * ============================================
 * Security Utility Class - Sistem Keamanan Terpadu
 * ============================================
 * Fitur:
 * - Password Hashing dengan Salt (bcrypt)
 * - Input Validation & Sanitization
 * - SQL Injection Prevention
 * - XSS Prevention
 * - CSRF Protection
 * - Rate Limiting
 */

class SecurityManager {
    
    // ========== PASSWORD HASHING WITH SALT ==========
    /**
     * Hash password dengan bcrypt (automatic salt generation)
     * Bcrypt otomatis menghasilkan salt unik untuk setiap password
     * 
     * @param string $password - Password yang akan di-hash
     * @return string - Hash password dengan salt terintegrasi
     */
    public static function hashPassword($password) {
        // Validasi panjang password
        if (strlen($password) < 8) {
            throw new Exception("Password minimal 8 karakter!");
        }
        
        if (strlen($password) > 72) {
            throw new Exception("Password maksimal 72 karakter!");
        }
        
        // Gunakan password_hash dengan BCRYPT (cost = 12 untuk keamanan optimal)
        // Bcrypt secara otomatis menghasilkan salt acak dan mengintegrasikannya dalam hash
        $options = [
            'cost' => 12,  // Semakin tinggi = semakin lambat (keamanan lebih baik)
            'salt' => bin2hex(random_bytes(16))  // Generate salt 16 bytes
        ];
        
        return password_hash($password, PASSWORD_BCRYPT, $options);
    }
    
    /**
     * Verifikasi password dengan hash yang tersimpan
     * 
     * @param string $password - Password yang diinput user
     * @param string $hash - Hash password dari database
     * @return bool - True jika cocok
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Check apakah hash password perlu di-rehash (untuk upgrade keamanan)
     * 
     * @param string $hash - Hash dari database
     * @return bool - True jika perlu di-rehash
     */
    public static function needsRehash($hash) {
        $options = ['cost' => 12];
        return password_needs_rehash($hash, PASSWORD_BCRYPT, $options);
    }
    
    
    // ========== INPUT VALIDATION & SANITIZATION ==========
    /**
     * Validasi dan sanitasi username
     * Hanya alfanumerik dan underscore yang diperbolehkan
     * 
     * @param string $username - Username input
     * @return array - ['valid' => bool, 'value' => string, 'error' => string]
     */
    public static function validateUsername($username) {
        $username = trim($username);
        
        // Validasi panjang
        if (strlen($username) < 3) {
            return ['valid' => false, 'value' => '', 'error' => 'Username minimal 3 karakter'];
        }
        
        if (strlen($username) > 50) {
            return ['valid' => false, 'value' => '', 'error' => 'Username maksimal 50 karakter'];
        }
        
        // Validasi format (hanya alfanumerik dan underscore)
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return ['valid' => false, 'value' => '', 'error' => 'Username hanya boleh berisi huruf, angka, dan underscore'];
        }
        
        return ['valid' => true, 'value' => $username, 'error' => ''];
    }
    
    /**
     * Validasi dan sanitasi password
     * Harus memenuhi kriteria keamanan tertentu
     * 
     * @param string $password - Password input
     * @return array - ['valid' => bool, 'value' => string, 'error' => string]
     */
    public static function validatePassword($password) {
        $password = trim($password);
        
        // Validasi panjang minimum
        if (strlen($password) < 8) {
            return ['valid' => false, 'value' => '', 'error' => 'Password minimal 8 karakter'];
        }
        
        // Validasi panjang maksimum (bcrypt limit)
        if (strlen($password) > 72) {
            return ['valid' => false, 'value' => '', 'error' => 'Password terlalu panjang (max 72 karakter)'];
        }
        
        // Opsional: Validasi kekuatan password
        // Minimal harus mengandung huruf besar, huruf kecil, dan angka
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
            return ['valid' => false, 'value' => '', 
                    'error' => 'Password harus mengandung huruf besar, huruf kecil, dan angka'];
        }
        
        return ['valid' => true, 'value' => $password, 'error' => ''];
    }
    
    /**
     * Sanitasi string untuk mencegah XSS
     * Mengkonversi HTML entities
     * 
     * @param string $input - Input string
     * @return string - String yang sudah di-sanitasi
     */
    public static function sanitizeInput($input) {
        // Remove whitespace
        $input = trim($input);
        
        // Remove backslashes
        if (get_magic_quotes_gpc()) {
            $input = stripslashes($input);
        }
        
        // Convert HTML special characters to entities untuk mencegah XSS
        return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Sanitasi output untuk XSS prevention
     * Sama dengan sanitizeInput
     * 
     * @param string $output - Output string
     * @return string - String yang sudah di-escape
     */
    public static function escapeOutput($output) {
        return htmlspecialchars($output, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Validasi email
     * 
     * @param string $email - Email input
     * @return array - ['valid' => bool, 'value' => string, 'error' => string]
     */
    public static function validateEmail($email) {
        $email = trim($email);
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'value' => '', 'error' => 'Email tidak valid'];
        }
        
        return ['valid' => true, 'value' => $email, 'error' => ''];
    }
    
    
    // ========== CSRF PROTECTION ==========
    /**
     * Generate CSRF token
     * 
     * @return string - CSRF token
     */
    public static function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Validasi CSRF token
     * 
     * @param string $token - Token dari form
     * @return bool - True jika token valid
     */
    public static function validateCSRFToken($token) {
        if (empty($_SESSION['csrf_token'])) {
            return false;
        }
        
        // Gunakan hash_equals untuk mencegah timing attack
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    
    // ========== RATE LIMITING ==========
    /**
     * Implementasi rate limiting sederhana menggunakan session
     * 
     * @param string $action - Nama action (login, register, dll)
     * @param int $max_attempts - Maksimal attempt
     * @param int $time_window - Time window dalam detik
     * @return array - ['allowed' => bool, 'attempts' => int, 'reset_time' => int]
     */
    public static function checkRateLimit($action, $max_attempts = 5, $time_window = 300) {
        $key = "rate_limit_{$action}";
        $now = time();
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [
                'attempts' => 1,
                'first_attempt' => $now,
                'reset_time' => $now + $time_window
            ];
            return ['allowed' => true, 'attempts' => 1, 'reset_time' => $_SESSION[$key]['reset_time']];
        }
        
        $limit = $_SESSION[$key];
        
        // Jika time window sudah berlalu, reset counter
        if ($now > $limit['reset_time']) {
            $_SESSION[$key] = [
                'attempts' => 1,
                'first_attempt' => $now,
                'reset_time' => $now + $time_window
            ];
            return ['allowed' => true, 'attempts' => 1, 'reset_time' => $_SESSION[$key]['reset_time']];
        }
        
        // Jika masih dalam time window
        if ($limit['attempts'] >= $max_attempts) {
            return [
                'allowed' => false,
                'attempts' => $limit['attempts'],
                'reset_time' => $limit['reset_time']
            ];
        }
        
        // Increment counter
        $_SESSION[$key]['attempts']++;
        return [
            'allowed' => true,
            'attempts' => $_SESSION[$key]['attempts'],
            'reset_time' => $_SESSION[$key]['reset_time']
        ];
    }
    
    
    // ========== BUFFER OVERFLOW PREVENTION ==========
    /**
     * Validasi panjang input untuk mencegah buffer overflow
     * 
     * @param string $input - Input string
     * @param int $max_length - Maksimal panjang
     * @return bool - True jika valid
     */
    public static function preventBufferOverflow($input, $max_length = 1000) {
        // Check byte length, bukan character length (untuk multi-byte chars)
        return strlen($input) <= $max_length;
    }
    
    
    // ========== SQL INJECTION PREVENTION (using prepared statements) ==========
    /**
     * Persiapkan query SELECT untuk mencegah SQL Injection
     * Menggunakan prepared statements
     * 
     * @param mysqli $conn - Database connection
     * @param string $query - Query dengan placeholder (?)
     * @param array $params - Parameter array
     * @param array $types - Type string (i=integer, s=string, d=double, b=blob)
     * @return mysqli_result|false - Result object atau false
     */
    public static function preparedSelect($conn, $query, $params = [], $types = '') {
        try {
            $stmt = $conn->prepare($query);
            
            if (!$stmt) {
                throw new Exception("Prepare statement failed: " . $conn->error);
            }
            
            if (!empty($params)) {
                if (empty($types)) {
                    // Auto-generate types string
                    $types = '';
                    foreach ($params as $param) {
                        if (is_int($param)) {
                            $types .= 'i';
                        } elseif (is_float($param)) {
                            $types .= 'd';
                        } else {
                            $types .= 's';
                        }
                    }
                }
                
                $stmt->bind_param($types, ...$params);
            }
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            $result = $stmt->get_result();
            return $result;
            
        } catch (Exception $e) {
            error_log("Database Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Persiapkan query INSERT/UPDATE/DELETE untuk mencegah SQL Injection
     * 
     * @param mysqli $conn - Database connection
     * @param string $query - Query dengan placeholder (?)
     * @param array $params - Parameter array
     * @param array $types - Type string
     * @return bool - True jika sukses
     */
    public static function preparedExecute($conn, $query, $params = [], $types = '') {
        try {
            $stmt = $conn->prepare($query);
            
            if (!$stmt) {
                throw new Exception("Prepare statement failed: " . $conn->error);
            }
            
            if (!empty($params)) {
                if (empty($types)) {
                    $types = '';
                    foreach ($params as $param) {
                        if (is_int($param)) {
                            $types .= 'i';
                        } elseif (is_float($param)) {
                            $types .= 'd';
                        } else {
                            $types .= 's';
                        }
                    }
                }
                
                $stmt->bind_param($types, ...$params);
            }
            
            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }
            
            return true;
            
        } catch (Exception $e) {
            error_log("Database Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get last insert ID
     * 
     * @param mysqli_stmt $stmt - Prepared statement
     * @return int - Last insert ID
     */
    public static function getLastInsertId($conn) {
        return $conn->insert_id;
    }
    
    
    // ========== SECURITY HEADERS ==========
    /**
     * Set security headers untuk pencegahan serangan
     */
    public static function setSecurityHeaders() {
        // Strict Transport Security - Paksa HTTPS
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
        
        // Content Security Policy - Cegah XSS
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:;");
        
        // X-Content-Type-Options - Cegah MIME sniffing
        header("X-Content-Type-Options: nosniff");
        
        // X-Frame-Options - Cegah clickjacking
        header("X-Frame-Options: DENY");
        
        // X-XSS-Protection
        header("X-XSS-Protection: 1; mode=block");
        
        // Referrer Policy
        header("Referrer-Policy: strict-origin-when-cross-origin");
        
        // Permissions Policy (Permissions-Policy)
        header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
        
        // Remove server signature
        header("Server: ");
    }
}

?>
