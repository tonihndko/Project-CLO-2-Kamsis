<?php
// Konfigurasi session aman untuk HTTPS
session_start();

// Include config dengan security manager
include 'config.php';

// Cek apakah user sudah login
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit;
}

// Validasi session timeout (1 jam)
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 3600)) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Proses Logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    // Clear session
    $_SESSION = array();
    
    // Destroy session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
    header("Location: index.php");
    exit;
}

// Escape username untuk output (XSS Prevention)
$username = SecurityManager::escapeOutput($_SESSION['username']);
?>
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            max-width: 500px;
            width: 100%;
        }

        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 32px;
        }

        .welcome-text {
            color: #667eea;
            font-size: 18px;
            margin-bottom: 30px;
            font-weight: 600;
        }

        .info-box {
            background: #f0f4ff;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #667eea;
        }

        .info-box p {
            color: #555;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .info-box strong {
            color: #333;
            font-size: 16px;
            display: block;
            margin-bottom: 5px;
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        a {
            flex: 1;
            padding: 12px;
            text-align: center;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.2s;
        }

        .btn-logout {
            background: #dc3545;
            color: white;
        }

        .btn-logout:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .btn-home {
            background: #667eea;
            color: white;
        }

        .btn-home:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-message">
            ✓ Login berhasil! Selamat datang.
        </div>

        <h1>Dashboard</h1>
        <div class="welcome-text">Halo, <?php echo $username; ?>! 👋</div>

        <div class="info-box">
            <strong>Informasi Akun:</strong>
            <p><strong>Username:</strong> <?php echo $username; ?></p>
            <p><strong>Status:</strong> Login</p>
            <p><strong>Session ID:</strong> <?php echo htmlspecialchars(session_id(), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>

        <div class="button-group">
            <a href="dashboard.php" class="btn-home">Refresh</a>
            <a href="dashboard.php?action=logout" class="btn-logout">Logout</a>
        </div>
    </div>
</body>
</html>
