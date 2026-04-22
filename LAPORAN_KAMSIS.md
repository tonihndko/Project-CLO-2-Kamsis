1. PENDAHULUAN
   Aplikasi web modern memerlukan pendekatan keamanan berlapis dan infrastruktur yang terstandar. Proyek ini mengimplementasikan containerization menggunakan Docker dan menambahkan fitur keamanan komprehensif pada aplikasi login berbasis PHP.
   Dengan menggunakan Docker, aplikasi dapat di-deploy secara konsisten di berbagai lingkungan, sementara implementasi security features melindungi dari berbagai jenis serangan cyber.

2. TUJUAN PROYEK

Tujuan Umum
Mengimplementasikan aplikasi login yang aman dengan menggunakan containerization dan best practices security.
Tujuan Khusus
Container dengan nama sesuai NIM
Membuat kontainer dengan naming convention: Nama+NIM (Handoko022)
Instalasi OS Linux
Menggunakan OS berbasis Linux (Debian) untuk base image
Konfigurasi IP Kelas C
Menggunakan IP address 192.168.1.0/24 dengan octet terakhir sesuai NIM
Web Server & Database
Apache + PHP 8.2 untuk web server
MySQL 8.0 untuk database
Form Login Aman
Input validation dan sanitization
Username & Password fields
Mekanisme Pengamanan
Konfigurasi HTTPS pada web server
Teknik salting pada data login
Fungsi hash pada password
Proteksi dari SQL Injection
Proteksi dari Buffer Overflow
Proteksi dari XSS (Cross-Site Scripting)

3. Detail Arsitektur

a. Konfigurasi HTTPS

- Self-signed certificate dihasilkan menggunakan OpenSSL di Dockerfile
- Port HTTPS: 8443 (production: 443)
- HTTP (port 8000) otomatis redirect ke HTTPS
- Certificate berlaku 365 hari dengan CN=localhost
- File konfigurasi: docker-compose.yml, Dockerfile, ssl.conf

[SCREENSHOT PLACEHOLDER 1A: docker-compose.yml]
Tampilkan: Bagian port mapping - "8000:80" dan "8443:443"

[SCREENSHOT PLACEHOLDER 1B: Dockerfile]
Tampilkan: Perintah OpenSSL untuk generate certificate dan Apache SSL configuration

[SCREENSHOT PLACEHOLDER 1C: Browser HTTPS]
Tampilkan: URL bar dengan https://localhost:8443 dan lock icon certificate

---

b. Teknik Salting pada Data Login

- Salt: random string 16 karakter yang di-generate secara unik per user
- Proses: Salt dipadukan dengan password sebelum di-hash
- Tujuan: Mencegah rainbow table attack dan meningkatkan security
- Storage: Salt disimpan di database dalam tabel users, column "salt"

File implementasi: security.php

[SCREENSHOT PLACEHOLDER 2A: security.php - generateSalt() function]
Tampilkan: Code function generateSalt() yang menggunakan random_bytes()

[SCREENSHOT PLACEHOLDER 2B: phpMyAdmin - Users Table]
Tampilkan: Tabel users dengan column: id, username, password, salt, created_at
Highlight: Nilai salt di beberapa row

---

c. Fungsi Hash pada Password

- Algorithm: bcrypt (PASSWORD_BCRYPT)
- Cost factor: 12 (adaptive hashing)
- Flow: plaintext password + salt → combined → bcrypt hash → stored
- Hash length: ~60 karakter
- Karakteristik: one-way function, tidak bisa di-reverse menjadi plaintext

File implementasi: security.php, process.php

[SCREENSHOT PLACEHOLDER 3A: security.php - hashPassword() function]
Tampilkan: Code function hashPassword() dengan password_hash()

[SCREENSHOT PLACEHOLDER 3B: process.php - Hash usage on registration]
Tampilkan: Bagian registrasi yang memanggil hashPassword() function

[SCREENSHOT PLACEHOLDER 3C: phpMyAdmin - Password Hash]
Tampilkan: Isi password field di database (hash bcrypt format: $2y$12$...)

---

d. Proteksi SQL Injection

- Teknik: Prepared Statements dengan parameter binding
- Metode: mysqli prepared statement dengan placeholder (?)
- Benefit: SQL query terpisah dari user input, attacker input tidak bisa modify logic
- Diterapkan pada: login query, registrasi query, user verification query

File implementasi: process.php

[SCREENSHOT PLACEHOLDER 4A: process.php - Vulnerable Code (commented)]
Tampilkan: Contoh vulnerable query: "SELECT \* FROM users WHERE username = '$username'"

[SCREENSHOT PLACEHOLDER 4B: process.php - Safe Code with Prepared Statement]
Tampilkan: Code safe dengan prepared statement:

```php
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
```

[SCREENSHOT PLACEHOLDER 4C: Test Results]
Tampilkan: Pengujian SQL injection dengan input `' OR '1'='1`
Hasil: Error message "Username hanya boleh alfanumerik" (tidak ada injection)

---

e. Proteksi dari Buffer Overflow

- Front-end: maxlength attribute pada form input
- Back-end: server-side validation dengan regex pattern matching
- Input length: Username max 50 char, Password min 8 char
- Validation: Pattern [a-zA-Z0-9_-] untuk username
- Processing: substr() dan strlen() untuk memastikan panjang input

File implementasi: index.php, security.php

[SCREENSHOT PLACEHOLDER 5A: index.php - HTML Form Input Validation]
Tampilkan: Form input dengan maxlength, pattern, minlength attributes

```html
<input type="text" name="username" maxlength="50" pattern="[a-zA-Z0-9_-]+" />
<input type="password" name="password" minlength="8" />
```

[SCREENSHOT PLACEHOLDER 5B: security.php - Regex Validation]
Tampilkan: Function isValidUsername() dan isValidPassword() dengan regex

[SCREENSHOT PLACEHOLDER 5C: Test Result - Overflow Attempt]
Tampilkan: Form input dengan 100+ karakter
Hasil: Input dipotong/rejected, error message muncul

---

f. Proteksi dari XSS (Cross-Site Scripting)

- Teknik 1: Output Encoding menggunakan htmlspecialchars()
- Teknik 2: Security Headers (CSP, X-XSS-Protection, X-Content-Type-Options)
- Teknik 3: Input Sanitization dan Validation
- Whitelist approach: Hanya alfanumerik, underscore, dash yang diizinkan
- Escaping: < menjadi &lt;, > menjadi &gt;, " menjadi &quot;, ' menjadi &#039;

File implementasi: security.php, security_headers.php, process.php

[SCREENSHOT PLACEHOLDER 6A: security_headers.php - Security Headers]
Tampilkan: Header configuration:

```php
header("Content-Security-Policy: default-src 'self'");
header("X-XSS-Protection: 1; mode=block");
header("X-Content-Type-Options: nosniff");
```

[SCREENSHOT PLACEHOLDER 6B: security.php - sanitizeInput() function]
Tampilkan: Function sanitizeInput() dengan htmlspecialchars()

[SCREENSHOT PLACEHOLDER 6C: Test Result - XSS Attempt]
Tampilkan: Input field dengan `<script>alert('xss')</script>`
Hasil: Input di-encode, tidak dijalankan, browser console tidak ada error

[SCREENSHOT PLACEHOLDER 6D: Browser Developer Tools]
Tampilkan: Network tab menunjukkan security headers present
Tampilkan: Console tab tidak ada XSS execution
