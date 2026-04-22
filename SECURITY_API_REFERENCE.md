# SecurityManager API Reference

Quick reference for using the SecurityManager class in your application.

## Table of Contents

1. [Password Functions](#password-functions)
2. [Input Validation](#input-validation)
3. [Input Sanitization](#input-sanitization)
4. [CSRF Protection](#csrf-protection)
5. [Rate Limiting](#rate-limiting)
6. [Database Functions](#database-functions)
7. [Security Headers](#security-headers)
8. [Buffer Overflow Prevention](#buffer-overflow-prevention)

---

## Password Functions

### `hashPassword($password)`

Hash password dengan bcrypt algorithm + automatic salt generation.

**Parameters:**

- `$password` (string): Plain text password (8-72 characters)

**Returns:**

- `string`: Hashed password in bcrypt format

**Example:**

```php
$hashed = SecurityManager::hashPassword("MyPassword123");
// Result: $2y$12$[salt][hash]
```

**Throws:**

- `Exception`: If password < 8 or > 72 characters

---

### `verifyPassword($password, $hash)`

Verify plain text password against stored bcrypt hash.

**Parameters:**

- `$password` (string): Plain text password from user
- `$hash` (string): Stored bcrypt hash from database

**Returns:**

- `bool`: True if password matches, false otherwise

**Example:**

```php
if (SecurityManager::verifyPassword($user_input, $stored_hash)) {
    echo "Password correct!";
}
```

---

### `needsRehash($hash)`

Check if hash needs to be rehashed with newer cost/algorithm.

**Parameters:**

- `$hash` (string): Stored bcrypt hash

**Returns:**

- `bool`: True if hash should be updated

**Example:**

```php
if (SecurityManager::needsRehash($hash)) {
    $new_hash = SecurityManager::hashPassword($password);
    $conn->query("UPDATE users SET password = ? WHERE id = ?");
}
```

---

## Input Validation

### `validateUsername($username)`

Validate username format and length.

**Parameters:**

- `$username` (string): Username input

**Returns:**

- `array`: ['valid' => bool, 'value' => string, 'error' => string]

**Requirements:**

- Min 3 characters
- Max 50 characters
- Only alphanumeric and underscore: `^[a-zA-Z0-9_]+$`

**Example:**

```php
$result = SecurityManager::validateUsername("user_123");
if (!$result['valid']) {
    echo $result['error'];
}
```

---

### `validatePassword($password)`

Validate password strength and requirements.

**Parameters:**

- `$password` (string): Password input

**Returns:**

- `array`: ['valid' => bool, 'value' => string, 'error' => string]

**Requirements:**

- Min 8 characters
- Max 72 characters (bcrypt limit)
- Contains uppercase: `[A-Z]`
- Contains lowercase: `[a-z]`
- Contains digit: `[0-9]`

**Example:**

```php
$result = SecurityManager::validatePassword("MyPass123");
if ($result['valid']) {
    $hash = SecurityManager::hashPassword("MyPass123");
}
```

---

### `validateEmail($email)`

Validate email format.

**Parameters:**

- `$email` (string): Email input

**Returns:**

- `array`: ['valid' => bool, 'value' => string, 'error' => string]

**Example:**

```php
$result = SecurityManager::validateEmail("user@example.com");
if ($result['valid']) {
    // Email is valid
}
```

---

## Input Sanitization

### `sanitizeInput($input)`

Sanitize input by removing/escaping potentially dangerous content.

**Parameters:**

- `$input` (string): Raw user input

**Returns:**

- `string`: Sanitized input

**Functions:**

- Trim whitespace
- Remove backslashes (magic quotes)
- Convert HTML special chars to entities

**Example:**

```php
$username = SecurityManager::sanitizeInput($_POST['username']);
// Input: <script>alert('xss')</script>
// Output: &lt;script&gt;alert('xss')&lt;/script&gt;
```

---

### `escapeOutput($output)`

Escape output for safe HTML display.

**Parameters:**

- `$output` (string): String to display

**Returns:**

- `string`: HTML-escaped string

**Example:**

```php
$safe_username = SecurityManager::escapeOutput($username);
echo "Welcome, " . $safe_username;  // Safe from XSS
```

---

## CSRF Protection

### `generateCSRFToken()`

Generate and store CSRF token in session.

**Parameters:** None

**Returns:**

- `string`: CSRF token (64 hex characters)

**Example:**

```php
$token = SecurityManager::generateCSRFToken();
// Store in form:
echo '<input type="hidden" name="csrf_token" value="' . $token . '">';
```

---

### `validateCSRFToken($token)`

Validate CSRF token from form submission.

**Parameters:**

- `$token` (string): Token from POST data

**Returns:**

- `bool`: True if valid

**Example:**

```php
if (!SecurityManager::validateCSRFToken($_POST['csrf_token'])) {
    die("CSRF token invalid!");
}
```

---

## Rate Limiting

### `checkRateLimit($action, $max_attempts, $time_window)`

Check if action exceeds rate limit.

**Parameters:**

- `$action` (string): Action name (e.g., 'login', 'register')
- `$max_attempts` (int): Maximum attempts allowed [default: 5]
- `$time_window` (int): Time window in seconds [default: 300]

**Returns:**

- `array`: [
  'allowed' => bool,
  'attempts' => int,
  'reset_time' => int (unix timestamp)
  ]

**Example:**

```php
// Max 5 login attempts per 5 minutes
$check = SecurityManager::checkRateLimit('login', 5, 300);

if (!$check['allowed']) {
    $wait = $check['reset_time'] - time();
    echo "Too many attempts. Try again in " . $wait . " seconds.";
} else {
    // Process login
}
```

---

## Database Functions

### `preparedSelect($conn, $query, $params, $types)`

Execute SELECT query with prepared statements (SQL Injection prevention).

**Parameters:**

- `$conn` (mysqli): Database connection
- `$query` (string): Query with ? placeholders
- `$params` (array): Parameter values
- `$types` (string): Type hints (i=int, s=string, d=double, b=blob)

**Returns:**

- `mysqli_result|false`: Result object or false on error

**Example:**

```php
$result = SecurityManager::preparedSelect(
    $conn,
    "SELECT id, username FROM users WHERE username = ? AND status = ?",
    ["john_doe", "active"],
    "ss"  // both strings
);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
}
```

---

### `preparedExecute($conn, $query, $params, $types)`

Execute INSERT/UPDATE/DELETE query with prepared statements.

**Parameters:**

- `$conn` (mysqli): Database connection
- `$query` (string): Query with ? placeholders
- `$params` (array): Parameter values
- `$types` (string): Type hints

**Returns:**

- `bool`: True on success, false on failure

**Example:**

```php
// INSERT
$success = SecurityManager::preparedExecute(
    $conn,
    "INSERT INTO users (username, password, email) VALUES (?, ?, ?)",
    ["john_doe", $hash, "john@example.com"],
    "sss"
);

// UPDATE
$success = SecurityManager::preparedExecute(
    $conn,
    "UPDATE users SET password = ? WHERE id = ?",
    [$new_hash, $user_id],
    "si"  // string, integer
);

// DELETE
$success = SecurityManager::preparedExecute(
    $conn,
    "DELETE FROM users WHERE id = ?",
    [$user_id],
    "i"
);
```

---

### `getLastInsertId($conn)`

Get last inserted row ID.

**Parameters:**

- `$conn` (mysqli): Database connection

**Returns:**

- `int`: Last insert ID

**Example:**

```php
SecurityManager::preparedExecute($conn, $insert_query, [...]);
$new_user_id = SecurityManager::getLastInsertId($conn);
```

---

## Buffer Overflow Prevention

### `preventBufferOverflow($input, $max_length)`

Check if input length is within safe limits.

**Parameters:**

- `$input` (string): Input string
- `$max_length` (int): Maximum allowed length [default: 1000]

**Returns:**

- `bool`: True if safe, false if exceeds limit

**Example:**

```php
if (!SecurityManager::preventBufferOverflow($_POST['username'], 100)) {
    die("Input too long!");
}

if (!SecurityManager::preventBufferOverflow($_POST['password'], 100)) {
    die("Input too long!");
}
```

---

## Security Headers

### `setSecurityHeaders()`

Set all security-related HTTP headers.

**Parameters:** None

**Returns:** void

**Headers Set:**

- Strict-Transport-Security (HSTS)
- Content-Security-Policy (CSP)
- X-Content-Type-Options
- X-Frame-Options
- X-XSS-Protection
- Referrer-Policy
- Permissions-Policy

**Example:**

```php
// Call in config.php or before output
SecurityManager::setSecurityHeaders();

// Or manually via Apache .htaccess
Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
Header always set Content-Security-Policy "default-src 'self'"
```

---

## Complete Login Example

```php
<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. CSRF Validation
    if (!SecurityManager::validateCSRFToken($_POST['csrf_token'])) {
        $error = "Security error: Invalid token";
    } else {
        // 2. Rate Limiting
        $rate = SecurityManager::checkRateLimit('login', 5, 300);
        if (!$rate['allowed']) {
            $error = "Too many login attempts";
        } else {
            // 3. Input Validation
            $username_raw = $_POST['username'];
            $password_raw = $_POST['password'];

            // 4. Buffer Overflow Prevention
            if (!SecurityManager::preventBufferOverflow($username_raw, 100)) {
                $error = "Input too long";
            } else {
                // 5. Input Sanitization
                $username = SecurityManager::sanitizeInput($username_raw);
                $password = SecurityManager::sanitizeInput($password_raw);

                // 6. Username Validation
                $user_val = SecurityManager::validateUsername($username);
                if (!$user_val['valid']) {
                    $error = $user_val['error'];
                } else {
                    // 7. Query with Prepared Statements (SQL Injection Prevention)
                    $result = SecurityManager::preparedSelect(
                        $conn,
                        "SELECT id, username, password FROM users WHERE username = ?",
                        [$username],
                        "s"
                    );

                    if ($result && $result->num_rows > 0) {
                        $row = $result->fetch_assoc();

                        // 8. Password Verification (with bcrypt + salt)
                        if (SecurityManager::verifyPassword($password_raw, $row['password'])) {
                            // 9. Hash Upgrade Check
                            if (SecurityManager::needsRehash($row['password'])) {
                                $new_hash = SecurityManager::hashPassword($password_raw);
                                SecurityManager::preparedExecute(
                                    $conn,
                                    "UPDATE users SET password = ? WHERE id = ?",
                                    [$new_hash, $row['id']],
                                    "si"
                                );
                            }

                            // 10. Set Session (HttpOnly, Secure, SameSite)
                            $_SESSION['user_id'] = $row['id'];
                            $_SESSION['username'] = $row['username'];
                            $_SESSION['login_time'] = time();

                            header("Location: dashboard.php");
                            exit;
                        } else {
                            $error = "Invalid credentials";
                        }
                    } else {
                        $error = "Invalid credentials";
                    }
                }
            }
        }
    }
}

// Generate CSRF Token for form
$csrf_token = SecurityManager::generateCSRFToken();
?>

<!-- HTML Form -->
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
    <input type="text" name="username" required>
    <input type="password" name="password" required>
    <button type="submit">Login</button>
</form>
```

---

**API Reference Version: 1.0**
**Last Updated: April 22, 2026**
