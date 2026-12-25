<?php
/**
 * Site Login Proxy
 * Auto-submits login credentials to a store's INV login page.
 * Usage: site_login.php?ip=192.168.82.6
 */
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$ip = $_GET['ip'] ?? '';
if (!$ip || !filter_var($ip, FILTER_VALIDATE_IP)) {
    echo "Invalid IP address.";
    exit;
}

$target = "http://{$ip}/INV/login.php";
$username = "Administrator";
$password = "Me1c0m";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Redirecting to Store...</title>
    <style>
        body {
            background: #0f172a;
            color: #f1f5f9;
            font-family: 'Inter', 'Segoe UI', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
        }
        .loader {
            text-align: center;
        }
        .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid rgba(255,255,255,0.1);
            border-top-color: #6366f1;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 16px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        p { font-size: 14px; opacity: 0.7; }
    </style>
</head>
<body>
    <div class="loader">
        <div class="spinner"></div>
        <p>Logging into store <?= htmlspecialchars($ip) ?>...</p>
    </div>

    <form id="auto-login" method="POST" action="<?= htmlspecialchars($target) ?>">
        <input type="hidden" name="username" value="<?= htmlspecialchars($username) ?>">
        <input type="hidden" name="password" value="<?= htmlspecialchars($password) ?>">
    </form>

    <script>
        // Auto-submit after a brief visual delay
        setTimeout(function() {
            document.getElementById('auto-login').submit();
        }, 300);
    </script>
</body>
</html>
