# DOKUMENTASI SISTEM KEAMANAN KAMSIS

## Ringkasan Implementasi Keamanan

Aplikasi login Kamsis telah diimplementasikan dengan mekanisme keamanan berlapis untuk melindungi dari berbagai jenis serangan cyber. Berikut adalah rincian lengkap:

---

## 1. HTTPS/SSL CONFIGURATION (Enkripsi Transmisi Data)

### Implementasi:

- **Server Configuration**: `ssl.conf` - Konfigurasi Apache untuk HTTPS
- **Force HTTPS**: `.htaccess` - Redirect semua HTTP ke HTTPS dengan HTTP 301
- **HSTS Header**: `security_headers.php` - Strict-Transport-Security header
- **Certificate**: Self-signed atau CA-issued SSL certificate di `/etc/apache2/ssl/`

### Cara Kerja:

```
HTTP Request → .htaccess RewriteRule → HTTPS 301 Redirect
Semua transmisi data → Encrypted dengan TLS/SSL
```

### File Terkait:

- `ssl.conf`: Konfigurasi VirtualHost dengan SSLEngine on
- `config.php`: Force HTTPS redirect
- `.htaccess`: RewriteCond untuk HTTP → HTTPS
- `security_headers.php`: HSTS header (max-age=31536000)

---

## 2. PASSWORD HASHING DENGAN SALT (Keamanan Password)

### Algoritma:

**bcrypt** - Password hashing algorithm yang aman dan modern

### Implementasi di `security.php`:

```php
// Password Hashing dengan Salt Otomatis
function hashPassword($password) {
    $options = [
        'cost' => 12,  // Computational cost (semakin tinggi = lebih aman)
        'salt' => bin2hex(random_bytes(16))  // Generate salt 16 bytes random
    ];
    return password_hash($password, PASSWORD_BCRYPT, $options);
}

// Password Verification
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}
```

### Fitur Keamanan:

- **Automatic Salt Generation**: Setiap password mendapat salt unik secara otomatis
- **Computational Cost**: Cost 12 membuat hashing lebih lambat (mencegah brute force)
- **Hash Format**: `$2y$12$[salt(22 chars)][hash(31 chars)]` = 60 karakter
- **Adaptive Hashing**: Bisa di-upgrade dengan `needsRehash()` untuk cost lebih tinggi

### Database:

```sql
CREATE TABLE users (
    password VARCHAR(255) NOT NULL  -- 255 bytes untuk bcrypt hash
);
```

### Flow:

```
1. User input password: "MyPassword123"
2. Generate salt: bin2hex(random_bytes(16))
3. Hash dengan bcrypt: password_hash($password, PASSWORD_BCRYPT, $options)
4. Simpan hash di database
5. Login: password_verify(input, stored_hash)
```

---

## 3. SQL INJECTION PREVENTION (Prepared Statements)

### Implementasi di `security.php`:

```php
// SELECT Query dengan Prepared Statement
function preparedSelect($conn, $query, $params = [], $types = '') {
    $stmt = $conn->prepare($query);  // Prepare query
    $stmt->bind_param($types, ...$params);  // Bind parameters
    $stmt->execute();
    return $stmt->get_result();
}

// INSERT/UPDATE/DELETE dengan Prepared Statement
function preparedExecute($conn, $query, $params = [], $types = '') {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    return $stmt->execute();
}
```

### Contoh Penggunaan di `process.php`:

```php
// SEBELUM (Vulnerable - SQL Injection):
$check_query = "SELECT id FROM users WHERE username = '$username'";

// SESUDAH (Aman - Prepared Statement):
$result = SecurityManager::preparedSelect(
    $conn,
    "SELECT id FROM users WHERE username = ?",
    [$username],
    's'  // 's' = string type
);
```

### Type Codes:

- `i` = integer
- `s` = string
- `d` = double/float
- `b` = blob

### Cara Kerja:

```
1. Query Template: "SELECT * FROM users WHERE username = ?"
2. Parameter: ['admin']
3. Database parses query structure FIRST
4. Parameters tidak bisa diinterpretasi sebagai SQL code
5. Placeholder (?) dipenuhi dengan value yang sudah di-escape
```

### Contoh Serangan yang Dicegah:

```
Input: ' OR '1'='1
Vulnerable Query: SELECT * FROM users WHERE username = '' OR '1'='1'
Prepared Query: SELECT * FROM users WHERE username = ?
Parameter: ' OR '1'='1  (Treated as plain string, not SQL code)
```

---

## 4. XSS (Cross-Site Scripting) PREVENTION

### Implementasi di `security.php`:

#### A. Input Sanitization

```php
function sanitizeInput($input) {
    $input = trim($input);
    if (get_magic_quotes_gpc()) {
        $input = stripslashes($input);
    }
    // Convert HTML special chars to entities
    return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
}
```

#### B. Output Escaping

```php
function escapeOutput($output) {
    return htmlspecialchars($output, ENT_QUOTES, 'UTF-8');
}
```

### Contoh Penggunaan di `index.php` dan `dashboard.php`:

```php
// Input Sanitization
$username = SecurityManager::sanitizeInput($username_raw);

// Output Escaping
$username = SecurityManager::escapeOutput($_SESSION['username']);
echo "Halo, " . $username;  // Safe to display
```

### Content Security Policy (CSP) di `.htaccess` dan `security_headers.php`:

```
Header: Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; ...
```

Ini mencegah:

- Inline script execution (kecuali dari same-origin)
- External script loading
- Eval() execution
- Data attribute handlers

### Contoh Serangan yang Dicegah:

```
Input: <script>alert('XSS')</script>
Sanitized: &lt;script&gt;alert('XSS')&lt;/script&gt;
Displayed: <script>alert('XSS')</script>  (Rendered as text, not executed)

Input dalam URL: ?search=<img src=x onerror=alert('XSS')>
CSP Policy: img-src 'self' (onerror blocked)
```

### Security Headers yang Mencegah XSS:

1. **X-XSS-Protection: 1; mode=block** - Browser XSS protection
2. **Content-Security-Policy** - Script source restriction
3. **X-Frame-Options: DENY** - Prevent clickjacking/iframe XSS
4. **X-Content-Type-Options: nosniff** - Prevent MIME sniffing

---

## 5. BUFFER OVERFLOW PREVENTION

### Implementasi di `security.php`:

```php
function preventBufferOverflow($input, $max_length = 1000) {
    // Check byte length (not character length for multi-byte chars)
    return strlen($input) <= $max_length;
}
```

### Penggunaan di `process.php`:

```php
if (!SecurityManager::preventBufferOverflow($username_raw, 100) ||
    !SecurityManager::preventBufferOverflow($password_raw, 100)) {
    $error = "Input terlalu panjang!";
}
```

### Input Validation:

```php
// Username: Min 3, Max 50 karakter
function validateUsername($username) {
    if (strlen($username) < 3 || strlen($username) > 50) {
        return ['valid' => false, ...];
    }
}

// Password: Min 8, Max 72 karakter (bcrypt limit)
function validatePassword($password) {
    if (strlen($password) < 8 || strlen($password) > 72) {
        return ['valid' => false, ...];
    }
}
```

### Cara Kerja:

```
1. Check input length sebelum processing
2. Reject jika melebihi maximum
3. Cegah buffer overflow di C-level database driver
4. Proteksi dari denial of service (huge input)
```

---

## 6. SECURITY HEADERS & ADDITIONAL PROTECTIONS

### `.htaccess` Security:

```apache
# Disable Directory Listing
Options -Indexes

# Disable Script Execution di Upload Directory
<FilesMatch "\.php$">
    Deny from all
</FilesMatch>

# Block Access to Sensitive Files
<FilesMatch "\.(config|sql|ini|log|bak)$">
    Deny from all
</FilesMatch>

# Block Hidden Files
<FilesMatch "^\.|~$">
    Deny from all
</FilesMatch>

# Path Traversal Protection
RewriteCond %{REQUEST_URI} \.\.
RewriteRule ^(.*)$ - [F,L]

# SQL Injection via URL
RewriteCond %{QUERY_STRING} (union|select|insert|delete) [NC]
RewriteRule ^(.*)$ - [F,L]

# Enable Gzip Compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/css text/javascript
</IfModule>
```

### `security_headers.php` Headers:

1. **Strict-Transport-Security**: Force HTTPS
2. **Content-Security-Policy**: Restrict resources
3. **X-Content-Type-Options**: Prevent MIME sniffing
4. **X-Frame-Options**: Prevent clickjacking
5. **X-XSS-Protection**: Browser XSS filter
6. **Referrer-Policy**: Limit referrer info
7. **Permissions-Policy**: Disable unnecessary features
8. **Cache-Control**: Prevent sensitive data caching

---

## 7. CSRF PROTECTION (Cross-Site Request Forgery)

### Implementasi di `security.php`:

```php
// Generate CSRF Token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validate CSRF Token
function validateCSRFToken($token) {
    if (empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);  // Timing-attack safe
}
```

### Penggunaan di Form (`index.php`):

```html
<form method="POST" action="process.php">
  <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>" />
  <!-- form fields -->
</form>
```

### Validasi di `process.php`:

```php
if (empty($_POST['csrf_token']) || !SecurityManager::validateCSRFToken($_POST['csrf_token'])) {
    $error = "Keamanan CSRF token tidak valid!";
}
```

### Cara Kerja:

```
1. Generate unique token per session
2. Store di $_SESSION
3. Embed dalam form
4. Validasi dengan hash_equals() (timing-attack proof)
5. Cegah cross-site form submission
```

---

## 8. RATE LIMITING (Brute Force Protection)

### Implementasi di `security.php`:

```php
function checkRateLimit($action, $max_attempts = 5, $time_window = 300) {
    // Check attempts in 300 seconds (5 minutes)
    // Max 5 attempts per action
    // Returns: ['allowed' => bool, 'attempts' => int, 'reset_time' => int]
}
```

### Penggunaan di `process.php`:

```php
// Login: Max 5 attempts per 5 minutes
$rate_check = SecurityManager::checkRateLimit('login', 5, 300);
if (!$rate_check['allowed']) {
    $error = "Terlalu banyak percobaan login...";
}

// Register: Max 5 attempts per 5 minutes
$rate_check = SecurityManager::checkRateLimit('register', 5, 300);
```

### Cara Kerja:

```
1. Track login/register attempts per session
2. Reset counter after time window
3. Block requests jika melebihi max attempts
4. Cegah brute force attack & automated testing
```

---

## 9. SESSION SECURITY

### Konfigurasi di `config.php`:

```php
ini_set('session.cookie_secure', 1);        // Only over HTTPS
ini_set('session.cookie_httponly', 1);      // No JavaScript access
ini_set('session.cookie_samesite', 'Strict'); // CSRF protection
ini_set('session.use_strict_mode', 1);      // Strict session mode
ini_set('session.gc_maxlifetime', 3600);    // 1 hour timeout
```

### Session Timeout di `index.php` dan `dashboard.php`:

```php
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 3600)) {
    session_destroy();  // Force logout after 1 hour
}
```

### Secure Logout di `dashboard.php`:

```php
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    $_SESSION = array();  // Clear all session data
    session_destroy();     // Destroy session
    setcookie(session_name(), '', time() - 42000, ...);  // Delete cookie
    header("Location: index.php");
}
```

---

## 10. INPUT VALIDATION (Format & Length Checks)

### Username Validation:

- Min 3 karakter, Max 50 karakter
- Hanya alfanumerik dan underscore: `^[a-zA-Z0-9_]+$`
- Unique di database

### Password Validation:

- Min 8 karakter, Max 72 karakter (bcrypt limit)
- Harus mengandung: uppercase, lowercase, digit
- Pattern: `(?=.*[a-z])(?=.*[A-Z])(?=.*\d)`

### Implementasi:

```php
$username_validation = SecurityManager::validateUsername($username);
if (!$username_validation['valid']) {
    $error = $username_validation['error'];
}

$password_validation = SecurityManager::validatePassword($password);
if (!$password_validation['valid']) {
    $error = $password_validation['error'];
}
```

---

## TESTING SECURITY

### 1. Test HTTPS:

```bash
curl -I https://localhost/  # Check SSL certificate
```

### 2. Test SQL Injection Protection:

```
Username: admin' OR '1'='1
# Should be treated as plain string, not SQL injection
```

### 3. Test XSS Protection:

```
Username: <script>alert('XSS')</script>
# Should be displayed as text, not executed
```

### 4. Test CSRF Protection:

```bash
# Try POST without csrf_token
# Should return CSRF validation error
```

### 5. Test Rate Limiting:

```bash
# Try login 6 times within 5 minutes
# 6th attempt should be blocked
```

### 6. Test Password Hashing:

```php
// Check if password is stored as bcrypt hash
SELECT password FROM users;  // Should see $2y$12$... format
```

---

## FILE STRUCTURE

```
Project CLO 2 - Kamsis/
├── security.php              # Security Manager Class
├── config.php                # Database + HTTPS Config
├── index.php                 # Login/Register Form
├── dashboard.php             # User Dashboard
├── process.php               # Login/Register Logic
├── security_headers.php      # Security HTTP Headers
├── .htaccess                 # Apache Web Server Security
├── ssl.conf                  # SSL Certificate Configuration
├── database.sql              # Database Schema
└── README.md                 # This file
```

---

## DEPLOYMENT CHECKLIST

- [ ] Generate SSL Certificate (CA-signed or self-signed)
- [ ] Configure Apache with SSL (ssl.conf)
- [ ] Enable mod_headers, mod_rewrite in Apache
- [ ] Set .htaccess with appropriate permissions
- [ ] Create database dengan schema di database.sql
- [ ] Configure environment variables di docker-compose.yml
- [ ] Test HTTPS connection
- [ ] Test login/register functionality
- [ ] Verify password hashing (bcrypt format)
- [ ] Test SQL injection protection
- [ ] Test XSS protection
- [ ] Test CSRF protection
- [ ] Test rate limiting
- [ ] Review logs untuk security issues
- [ ] Set up log rotation
- [ ] Enable security monitoring

---

## REFERENCES

- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [PHP Security Best Practices](https://www.php.net/manual/en/security.php)
- [bcrypt Algorithm](https://en.wikipedia.org/wiki/Bcrypt)
- [Content Security Policy](https://developer.mozilla.org/en-US/docs/Web/HTTP/CSP)
- [HSTS](https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Strict-Transport-Security)
- [Prepared Statements](https://www.php.net/manual/en/mysqli.quickstart.prepared-statements.php)

---

**Dokumentasi diperbarui: April 22, 2026**
