<?php
/**
 * ============================================
 * Security Headers - Sistem Keamanan HTTP Headers
 * Include file ini di semua halaman PHP
 * ============================================
 * 
 * Headers ini mencegah berbagai jenis serangan:
 * - HSTS: Memaksa HTTPS
 * - CSP: Cegah XSS dan injeksi script
 * - X-Frame-Options: Cegah clickjacking
 * - X-Content-Type-Options: Cegah MIME sniffing
 * - Referrer-Policy: Batasi info referrer
 * - Permissions-Policy: Restrict browser features
 */

// 1. Strict Transport Security (HSTS)
// Memaksa browser untuk menggunakan HTTPS selama 1 tahun
// includeSubDomains: Apply ke semua subdomain
// preload: Izinkan inclusion dalam HSTS preload list
header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");

// 2. Content Security Policy (CSP)
// Mencegah XSS dengan membatasi sumber resource yang dapat dimuat
// - default-src 'self': Hanya allow resource dari domain sendiri
// - script-src 'self' 'unsafe-inline': Allow inline scripts (bisa di-tighten ke 'self' saja)
// - style-src 'self' 'unsafe-inline': Allow inline styles
// - img-src 'self' data: https:: Allow images dari self, data URI, dan HTTPS
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self'; connect-src 'self'; frame-ancestors 'none';");

// 3. X-Content-Type-Options
// Cegah MIME type sniffing - gunakan content-type yang dideklarasikan
header("X-Content-Type-Options: nosniff");

// 4. X-Frame-Options
// Cegah clickjacking - halaman tidak boleh di-embed dalam iframe
// DENY: Tidak boleh di-embed dalam iframe dari mana pun
header("X-Frame-Options: DENY");

// 5. X-XSS-Protection
// Browser built-in XSS protection (deprecated tapi masih penting untuk browser lama)
// mode=block: Jika XSS terdeteksi, block rendering halaman
header("X-XSS-Protection: 1; mode=block");

// 6. Referrer-Policy
// Kontrol informasi referrer yang dikirim dengan requests
// strict-origin-when-cross-origin: Send full referrer untuk same-site, hanya origin untuk cross-site
header("Referrer-Policy: strict-origin-when-cross-origin");

// 7. Permissions-Policy (Permissions-Policy, sebelumnya Feature-Policy)
// Disable fitur browser yang tidak dibutuhkan application
// Cegah malicious scripts untuk mengakses features sensitif
header("Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), usb=(), magnetometer=(), gyroscope=(), accelerometer=()");

// 8. Remove Server Signature
// Jangan expose informasi server dalam headers (dikontrol via .htaccess ServerTokens Prod)
// Bisa juga di-set di PHP:
if (function_exists('header_remove')) {
    header_remove('X-Powered-By');
}

// 9. Set Content-Type Charset
// Pastikan charset UTF-8 untuk mencegah encoding-based attacks
header("Content-Type: text/html; charset=UTF-8");

// 10. Cache Control untuk Dynamic Content
// Jangan cache sensitive pages (login, dashboard, dll)
if (strpos($_SERVER['REQUEST_URI'], 'dashboard.php') !== false || 
    strpos($_SERVER['REQUEST_URI'], 'process.php') !== false ||
    strpos($_SERVER['REQUEST_URI'], 'index.php') !== false) {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("Expires: 0");
}

?>

