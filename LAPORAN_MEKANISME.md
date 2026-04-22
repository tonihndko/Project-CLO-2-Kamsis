# LAPORAN MEKANISME KEAMANAN SISTEM LOGIN KAMSIS

---

## 1. KONFIGURASI HTTPS

**Implementasi:**
- Apache VirtualHost dengan SSLEngine on di `ssl.conf`
- Force redirect HTTP → HTTPS via `.htaccess` (HTTP 301)
- HSTS Header: `max-age=31536000; includeSubDomains; preload`

**Hasil:**
- Semua transmisi data terenkripsi dengan TLS/SSL
- Browser memaksa HTTPS selama 1 tahun
- Mencegah downgrade attack dan man-in-the-middle

---

## 2. PASSWORD HASHING DENGAN SALT

**Algoritma:** bcrypt

**Mekanisme:**
- Automatic salt generation: 16 bytes random (`bin2hex(random_bytes(16))`)
- Computational cost: 12 (optimal untuk brute force protection)
- Format: `$2y$12$[22 char salt][31 char hash]` = 60 karakter

**Implementasi:**
```
User Password: "MyPassword123"
  ↓
Generate Salt (16 bytes): random & unique setiap password
  ↓
Hash dengan bcrypt cost=12: password_hash($password, PASSWORD_BCRYPT, $options)
  ↓
Simpan di database: $2y$12$...
  ↓
Login: password_verify(input, stored_hash)
```

**Keuntungan:**
- Salt terintegrasi dalam hash (tidak perlu kolom terpisah)
- Setiap password berbeda meskipun sama string
- Adaptive hashing: bisa upgrade cost di kemudian hari

---

## 3. SQL INJECTION PREVENTION

**Teknik:** Prepared Statements + Parameter Binding

**Implementasi:**

```php
// SEBELUM (Vulnerable):
"SELECT * FROM users WHERE username = '$username'"

// SESUDAH (Aman):
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?")
$stmt->bind_param("s", $username)
$stmt->execute()
```

**Mekanisme:**
1. Query structure diparse FIRST oleh database engine
2. Placeholder (?) tidak bisa diinterpretasi sebagai SQL code
3. Parameter ditreat sebagai plain value, bukan command

**Contoh Perlindungan:**
- Input: `' OR '1'='1`
- Treated as: Literal string `' OR '1'='1`, bukan SQL logic
- Result: Query tidak dimodifikasi

---

## 4. XSS (CROSS-SITE SCRIPTING) PREVENTION

**Lapisan 1: Input Sanitization**
```php
htmlspecialchars($input, ENT_QUOTES, 'UTF-8')
// <script> → &lt;script&gt;
// Converted to HTML entities untuk safe display
```

**Lapisan 2: Output Escaping**
- Escape semua output sebelum ditampilkan ke HTML
- Function: `SecurityManager::escapeOutput()`

**Lapisan 3: Content Security Policy (CSP)**
```
Header: Content-Security-Policy: default-src 'self'; script-src 'self'
Efek: 
  - Hanya allow inline script dari domain sendiri
  - External script tidak bisa dimuat
  - eval() diblokir
```

**Lapisan 4: Additional Headers**
- `X-Frame-Options: DENY` → Prevent iframe embedding
- `X-XSS-Protection: 1; mode=block` → Browser built-in XSS filter
- `X-Content-Type-Options: nosniff` → Prevent MIME sniffing

---

## 5. BUFFER OVERFLOW PREVENTION

**Validasi Input Length:**

| Field | Min | Max | Alasan |
|-------|-----|-----|--------|
| Username | 3 | 50 | Prevent oversized allocation |
| Password | 8 | 72 | bcrypt limit 72 bytes |
| General Input | - | 1000 | Default buffer limit |

**Implementasi:**
```php
if (strlen($input) > $max_length) {
    die("Input terlalu panjang!");
}
// Byte-level checking, bukan character counting
```

**Perlindungan:**
- Mencegah buffer overflow di C-level database driver
- Mencegah denial of service dengan huge payload
- Enforce maximum field sizes

---

## 6. CSRF PROTECTION

**Mekanisme:** Token-based validation

**Flow:**
1. Generate token di session: `bin2hex(random_bytes(32))` (64 hex chars)
2. Embed dalam form sebagai hidden field
3. Validate di server: `hash_equals()` (timing-attack resistant)

**Implementasi:**
```html
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo $token; ?>">
</form>
```

```php
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die("CSRF token invalid!");
}
// hash_equals() = comparison aman dari timing attack
```

---

## 7. RATE LIMITING

**Tujuan:** Prevent brute force attack

**Konfigurasi:**
- Max 5 login attempts per 300 detik (5 menit)
- Max 5 register attempts per 300 detik
- Auto reset setelah time window berlalu

**Implementasi:**
```php
$rate = SecurityManager::checkRateLimit('login', 5, 300)

if (!$rate['allowed']) {
    $wait_time = $rate['reset_time'] - time()
    die("Terlalu banyak attempt. Coba dalam " . $wait_time . " detik")
}
```

---

## 8. SESSION SECURITY

**Session Configuration:**

```php
ini_set('session.cookie_secure', 1)          // HTTPS only
ini_set('session.cookie_httponly', 1)        // No JS access
ini_set('session.cookie_samesite', 'Strict') // CSRF protection
ini_set('session.use_strict_mode', 1)        // Strict session ID validation
ini_set('session.gc_maxlifetime', 3600)      // 1 hour timeout
```

**Cookie Security:**
- Secure flag: Cookie only sent via HTTPS
- HttpOnly flag: Inaccessible to JavaScript (prevent XSS cookie theft)
- SameSite=Strict: Cookie tidak dikirim dalam cross-site requests (CSRF)

**Session Timeout:**
- Automatic logout setelah 1 jam idle
- Prevent unauthorized session reuse

---

## 9. INPUT VALIDATION

**Username Validation:**
- Length: 3-50 karakter
- Format: Hanya alfanumerik dan underscore `^[a-zA-Z0-9_]+$`
- Uniqueness: Check di database (prepared statement)

**Password Validation:**
- Length: 8-72 karakter
- Strength: Minimum harus contain uppercase, lowercase, digit
- Pattern: `(?=.*[a-z])(?=.*[A-Z])(?=.*\d)`

---

## 10. SECURITY HEADERS

| Header | Fungsi | Value |
|--------|--------|-------|
| Strict-Transport-Security | Force HTTPS | max-age=31536000 |
| Content-Security-Policy | Restrict resource source | default-src 'self' |
| X-Frame-Options | Prevent clickjacking | DENY |
| X-Content-Type-Options | Prevent MIME sniffing | nosniff |
| X-XSS-Protection | Browser XSS filter | 1; mode=block |
| Referrer-Policy | Limit referrer info | strict-origin-when-cross-origin |
| Permissions-Policy | Disable browser features | geo=(), mic=(), cam=() |

---

## 11. SERVER SECURITY (.htaccess)

**Konfigurasi:**

| Rule | Fungsi |
|------|--------|
| RewriteCond %{HTTPS} off | Force HTTPS redirect |
| Options -Indexes | Disable directory listing |
| FilesMatch "\.php$" → Deny | Block PHP execution di upload dir |
| FilesMatch "^\." → Deny | Block hidden files access |
| RewriteCond REQUEST_URI "\.\." | Block path traversal |
| RewriteCond QUERY_STRING "(union\|select\|delete)" | Block SQL pattern in URL |
| AddOutputFilterByType DEFLATE | Enable gzip compression |

---

## 12. ERROR HANDLING & LOGGING

**Security Measures:**
- `display_errors = Off` (production) → Hide error details dari user
- `log_errors = On` → Log errors ke file
- `error_log = /path/to/error.log` → Centralized logging
- Failed login attempts logged dengan username & timestamp

**Benefit:**
- Prevent info disclosure
- Enable security auditing
- Facilitate incident investigation

---

## 13. DATABASE SCHEMA

```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,  -- 255 bytes untuk bcrypt hash
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username)
);
```

**Design:**
- Password field 255 bytes: Buffer untuk upgrade algoritma hashing
- Index pada username: Faster lookup dengan prepared statements
- Timestamps: Audit trail

---

## 14. FLOW DIAGRAM

### LOGIN FLOW:
```
User Input (Username + Password)
  ↓
CSRF Token Validation ← Check dalam session
  ↓
Rate Limiting Check ← Max 5 attempts per 5 min
  ↓
Input Length Validation ← Max 100 bytes
  ↓
Input Sanitization ← htmlspecialchars() untuk XSS
  ↓
Prepared SELECT Query ← Prevent SQL injection
  Database: SELECT password FROM users WHERE username = ?
  ↓
Password Verification ← password_verify(input, bcrypt_hash)
  ↓
Session Creation ← Set HttpOnly + Secure + SameSite cookies
  ↓
Redirect to Dashboard
```

### REGISTRATION FLOW:
```
User Input (Username + Password + Confirm)
  ↓
CSRF Token Validation
  ↓
Rate Limiting Check (5 attempts per 5 min)
  ↓
Buffer Overflow Check (3-50 for username, 8-72 for password)
  ↓
Format Validation (username format, password strength)
  ↓
Username Uniqueness Check ← Prepared SELECT
  ↓
Password Hashing ← bcrypt with automatic salt
  ↓
Prepared INSERT Query ← Prevent SQL injection
  ↓
Success Message
```

---

## 15. SECURITY TESTING CHECKLIST

| Test | Command/Method | Expected Result |
|------|----------------|-----------------|
| HTTPS | `curl -I https://localhost/` | HTTP/2 200 + SSL cert |
| SQL Injection | Username: `admin' OR '1'='1` | Login fails (not bypassed) |
| XSS | Username: `<script>alert()` | Text displayed, not executed |
| CSRF | POST tanpa token | Validation error |
| Rate Limit | 6 login attempts in 5 min | 6th blocked |
| Buffer Overflow | 500 char username | "Input terlalu panjang" |
| Password Hash | Check database | Format: `$2y$12$...` |
| Security Headers | `curl -I` check | All headers present |

---

## 16. DEPLOYMENT REQUIREMENTS

**Apache Modules:**
- `mod_rewrite` → URL rewriting
- `mod_headers` → Header manipulation
- `mod_ssl` → SSL/TLS support
- `mod_deflate` → Gzip compression

**PHP Extensions:**
- `mysqli` → Database connection
- `openssl` → Encryption functions
- `filter` → Input validation
- `hash` → Hashing functions (built-in)

**System Requirements:**
- PHP 7.4+
- MySQL 5.7+
- Apache 2.4+
- OpenSSL support
- Write permission untuk error logs

---

## 17. SECURITY INCIDENTS RESPONSE

**Log Monitoring:**
```bash
# Failed login patterns
grep "failed\|error" /var/log/apache2/error.log

# SQL error patterns (potential injection attempts)
grep "SQL\|syntax" /var/log/apache2/error.log

# Brute force attempts
grep "rate limit\|too many" /var/log/apache2/error.log
```

**Actions:**
1. Check Apache error logs harian
2. Monitor failed login attempts
3. Alert jika > 10 failed logins per IP per jam
4. Potential IP ban jika pattern terdeteksi

---

## KESIMPULAN

Sistem keamanan Kamsis mengimplementasikan **7 lapisan proteksi**:

1. **Transport Layer** → HTTPS/SSL encryption
2. **Authentication Layer** → bcrypt + salt hashing
3. **Input Layer** → Validation + sanitization
4. **Database Layer** → Prepared statements
5. **Session Layer** → HttpOnly + Secure + SameSite
6. **Application Layer** → CSRF + rate limiting
7. **Server Layer** → .htaccess security rules

Kombinasi ini mencakup **OWASP Top 10** vulnerabilities dan mengikuti industry best practices untuk aplikasi authentication yang aman.
