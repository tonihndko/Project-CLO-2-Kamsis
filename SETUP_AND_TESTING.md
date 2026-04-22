# PANDUAN SETUP & TESTING KEAMANAN KAMSIS

## Quick Setup Guide

### 1. Database Setup

```bash
# Login ke MySQL
mysql -u root -p

# Run database script
source database.sql;

# Verify tables
USE login_db;
SHOW TABLES;
DESC users;
```

### 2. Apache Configuration

#### Enable Required Modules:

```bash
# Windows (XAMPP)
# Edit: C:\xampp\apache\conf\httpd.conf
# Uncomment (remove #):
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule headers_module modules/mod_headers.so

# Linux
sudo a2enmod rewrite
sudo a2enmod headers
sudo a2enmod ssl
sudo systemctl restart apache2
```

#### Copy SSL Configuration:

```bash
# Linux/Docker
cp ssl.conf /etc/apache2/sites-available/
a2ensite ssl
systemctl restart apache2

# Windows (XAMPP)
# Copy ssl.conf settings to httpd-ssl.conf
```

### 3. Generate Self-Signed SSL Certificate (Untuk Testing)

```bash
# Windows PowerShell
$CertPath = "C:\xampp\apache\conf\ssl.crt"
$KeyPath = "C:\xampp\apache\conf\ssl.key"

# Create directory if not exists
New-Item -ItemType Directory -Path $CertPath -Force

# Generate self-signed certificate (365 days)
openssl req -x509 -newkey rsa:4096 -keyout $KeyPath\server.key -out $CertPath\server.crt -days 365 -nodes

# Linux
sudo mkdir -p /etc/apache2/ssl
sudo openssl req -x509 -newkey rsa:4096 -keyout /etc/apache2/ssl/server.key -out /etc/apache2/ssl/server.crt -days 365 -nodes
```

### 4. Set File Permissions

```bash
# Linux
sudo chown -R www-data:www-data /var/www/html/Project\ CLO\ 2\ -\ Kamsis
sudo chmod 755 /var/www/html/Project\ CLO\ 2\ -\ Kamsis
sudo chmod 644 /var/www/html/Project\ CLO\ 2\ -\ Kamsis/*.php
```

### 5. Start Application

```bash
# XAMPP (Windows)
- Start Apache
- Start MySQL
- Open https://localhost/Project%20CLO%202%20-%20Kamsis/

# Docker (Jika menggunakan Dockerfile)
docker-compose up -d

# Linux (Direct)
sudo systemctl start apache2
sudo systemctl start mysql
```

---

## TESTING GUIDE

### Test 1: HTTPS Configuration

```bash
# Check SSL Certificate
curl -I https://localhost/Project%20CLO%202%20-%20Kamsis/
# Expected: HTTP/2 200 (atau HTTP/1.1 200)

# Check HSTS Header
curl -I https://localhost/Project%20CLO%202%20-%20Kamsis/ | grep Strict-Transport-Security
# Expected: Strict-Transport-Security: max-age=31536000; includeSubDomains; preload

# HTTP Redirect Test
curl -I http://localhost/Project%20CLO%202%20-%20Kamsis/
# Expected: HTTP/1.1 301 Moved Permanently
# Location: https://...
```

### Test 2: Password Hashing & Salt

```bash
# Register test account
Username: testuser123
Password: TestPass123

# Check database
SELECT * FROM users;

# Password harus dalam format bcrypt: $2y$12$...
# Setiap password berbeda format (due to unique salt)
```

### Test 3: SQL Injection Prevention

#### Test Case 1:

```
Username: admin' OR '1'='1
Password: anything
Result: "Username atau Password salah!" (Should NOT login as admin)
```

#### Test Case 2:

```
Username: test' OR 1=1 --
Password: anything
Result: "Username atau Password salah!" (Should NOT bypass login)
```

#### Test Case 3:

```
Username: test'; DROP TABLE users; --
Password: anything
Result: Table should NOT be dropped
Check: SELECT COUNT(*) FROM users; (Should still have rows)
```

### Test 4: XSS Prevention

#### Test Case 1:

```
Username: <script>alert('XSS')</script>
Password: TestPass123
Expected: Form should reject or sanitize (HTML entities)
```

#### Test Case 2:

```
Username: testuser<img src=x onerror=alert('XSS')>
Password: TestPass123
Expected: Username should display as plain text with &lt; &gt; entities
```

#### Test Case 3 (Stored XSS):

```
Username: normaluser
Password: TestPass123!
After login, username displayed as: normaluser (Should be safe, not executable)
```

### Test 5: CSRF Protection

```bash
# Try sending form without csrf_token
curl -X POST https://localhost/Project%20CLO%202%20-%20Kamsis/process.php \
  -d "action=login&username=test&password=test"

# Expected: CSRF token validation error
# Or: No processing without valid token
```

### Test 6: Rate Limiting

```bash
# Try login 5 times with wrong password
Username: testuser
Password: wrong1, wrong2, wrong3, wrong4, wrong5

# 5th attempt: Should block dengan message:
# "Terlalu banyak percobaan login. Coba lagi dalam XXX detik."

# Wait 300+ seconds, then try again - should work
```

### Test 7: Buffer Overflow Prevention

```bash
# Try very long username (> 100 characters)
Username: aaaaaaaaaa...aaaaaaaaa (500+ karakter)
Password: TestPass123

Expected: "Input terlalu panjang!" error

# Try very long password (> 100 characters, server-side check)
Username: testuser
Password: aaaaaaaaaa...aaaaaaaaa (500+ karakter)

Expected: "Input terlalu panjang!" error
```

### Test 8: Security Headers

```bash
# Check all security headers
curl -I https://localhost/Project%20CLO%202%20-%20Kamsis/ | grep -i "Strict-Transport\|Content-Security\|X-Frame\|X-Content\|X-XSS\|Referrer\|Permissions"

# Expected headers:
# Strict-Transport-Security: max-age=31536000; includeSubDomains; preload
# Content-Security-Policy: default-src 'self'; ...
# X-Frame-Options: DENY
# X-Content-Type-Options: nosniff
# X-XSS-Protection: 1; mode=block
# Referrer-Policy: strict-origin-when-cross-origin
# Permissions-Policy: ...
```

### Test 9: Secure Session

```bash
# After login, check session cookies
Browser DevTools → Application → Cookies

# Expected:
# PHPSESSID:
#   - Secure: ✓ (HTTPS only)
#   - HttpOnly: ✓ (No JavaScript access)
#   - SameSite: Strict
```

### Test 10: Directory Listing & File Access

```bash
# Try to list directory
curl https://localhost/Project%20CLO%202%20-%20Kamsis/

# Expected: Should NOT show directory listing
# Result: 403 Forbidden atau redirect

# Try to access config file
curl https://localhost/Project%20CLO%202%20-%20Kamsis/config.php

# Expected: 403 Forbidden (blocked by .htaccess)
```

---

## SECURITY MONITORING

### Check Apache Logs

```bash
# Linux
tail -f /var/log/apache2/error.log
tail -f /var/log/apache2/access.log

# Windows (XAMPP)
C:\xampp\apache\logs\error.log
C:\xampp\apache\logs\access.log
```

### Check PHP Error Log

```bash
# Linux
tail -f /var/log/apache2/error.log

# Windows (XAMPP)
C:\xampp\apache\logs\error.log
```

### Monitor Failed Logins

```sql
-- Check database for unusual login attempts
SELECT * FROM users WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR);

-- View access logs for suspicious patterns
grep "failed\|error\|injection" /var/log/apache2/error.log
```

---

## TROUBLESHOOTING

### Issue: "Koneksi Database Gagal"

**Solution:**

```bash
# Check MySQL is running
# Windows: Check XAMPP MySQL service
# Linux: sudo systemctl status mysql

# Check database exists
mysql -u root -p -e "USE login_db;"

# Check user permissions
mysql -u root -p -e "SHOW GRANTS FOR 'root'@'localhost';"
```

### Issue: "Certificate not trusted"

**Solution:**

```bash
# For self-signed certificates, add exception in browser
# Or import certificate to trusted store:

# Windows:
certutil -addstore "Root" server.crt

# Linux:
sudo cp server.crt /usr/local/share/ca-certificates/
sudo update-ca-certificates
```

### Issue: ".htaccess not working"

**Solution:**

```bash
# Check Apache rewrite module is enabled
# Windows: Check in httpd.conf
grep "LoadModule rewrite_module" /path/to/httpd.conf

# Linux:
apache2ctl -M | grep rewrite

# Check AllowOverride setting
# In ssl.conf or httpd.conf:
<Directory /var/www/html>
    AllowOverride All  # Should be "All"
</Directory>

# Restart Apache:
sudo systemctl restart apache2  (Linux)
# Or restart XAMPP (Windows)
```

### Issue: "CSRF token validation error"

**Solution:**

```php
// Check session is properly initiated
session_start();  // Must be before any output

// Check token is generated and included in form
<?php echo SecurityManager::generateCSRFToken(); ?>

// Check token matches in process.php
SecurityManager::validateCSRFToken($_POST['csrf_token'])
```

### Issue: "Password verification fails"

**Solution:**

```php
// Check password hashing is working
$test_pass = "TestPass123";
$hash = SecurityManager::hashPassword($test_pass);
// Should output: $2y$12$...

// Check verification
$verify = SecurityManager::verifyPassword($test_pass, $hash);
// Should output: true

// If getting NULL or false, check bcrypt is available:
if (!function_exists('password_hash')) {
    echo "bcrypt not available!";
}
```

---

## PRODUCTION DEPLOYMENT

### Pre-Production Checklist

- [ ] Use CA-signed SSL certificate (not self-signed)
- [ ] Update CSP headers for production domain
- [ ] Disable display_errors in php.ini
- [ ] Set log_errors = On
- [ ] Configure error_log path
- [ ] Set file permissions correctly (644 for files, 755 for dirs)
- [ ] Set database user password (not default/empty)
- [ ] Configure firewall (ufw, iptables)
- [ ] Set up automated backups
- [ ] Enable access logs monitoring
- [ ] Set up SSL certificate renewal (Let's Encrypt)
- [ ] Configure automatic updates
- [ ] Set up intrusion detection
- [ ] Create deployment documentation
- [ ] Test disaster recovery

### Recommended Configuration

```php
// php.ini production settings
display_errors = Off
log_errors = On
error_log = /var/log/php/error.log
expose_php = Off

// security.php settings
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
```

---

## Support & Documentation

- Read: `SECURITY_DOCUMENTATION.md` (Detailed explanation of all security mechanisms)
- Check: `security.php` (SecurityManager class with all functions)
- Review: `.htaccess` (Apache server security settings)
- Verify: `security_headers.php` (HTTP security headers)

---

**Setup Guide Updated: April 22, 2026**
