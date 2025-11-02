<?php
// login.php

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require 'includes/db.php';

// Initialize message
$message = '';

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $message = 'Please enter both username and password.';
    } else {
        try {
            // Fetch user by username
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Verify password
                if (password_verify($password, $user['password'])) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['phone'] = $user['phone'] ?? '';
                    $_SESSION['package_balance'] = $user['package_balance'] ?? 0;

                    // Debug log
                    error_log("User logged in: {$user['username']} Role: {$user['role']}");

                    // Absolute redirect URLs
                    $base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/';

                    if ($user['role'] === 'system_owner') {
                        header('Location: ' . $base_url . 'admin_dashboard.php');
                        exit;
                    } elseif ($user['role'] === 'bingo_owner') {
                        header('Location: ' . $base_url . 'cashier_dashboard.php');
                        exit;
                    } else {
                        $message = 'Your account role is not valid.';
                    }
                } else {
                    $message = 'Invalid password.';
                }
            } else {
                $message = 'User not found.';
            }
        } catch (PDOException $e) {
            $message = 'Database error: ' . $e->getMessage();
            error_log("Database error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Girum Bingo</title>
<style>
* { box-sizing: border-box; margin:0; padding:0; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
body { min-height:100vh; display:flex; justify-content:center; align-items:center; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); padding:20px; }
.login-container { background:white; padding:40px; border-radius:20px; box-shadow:0 15px 35px rgba(0,0,0,0.1); width:100%; max-width:400px; }
.logo { text-align:center; margin-bottom:30px; }
.logo h1 { background:linear-gradient(135deg,#667eea,#764ba2); -webkit-background-clip:text; -webkit-text-fill-color:transparent; font-size:28px; }
.form-group { margin-bottom:20px; }
.form-group label { display:block; margin-bottom:8px; font-weight:600; color:#333; }
.form-group input { width:100%; padding:15px; border:2px solid #e1e5e9; border-radius:10px; font-size:16px; transition:all 0.3s ease; }
.form-group input:focus { outline:none; border-color:#667eea; box-shadow:0 0 0 3px rgba(102,126,234,0.1); }
.login-btn { width:100%; padding:15px; background:linear-gradient(135deg,#667eea,#764ba2); color:white; border:none; border-radius:10px; font-size:16px; font-weight:600; cursor:pointer; transition:all 0.3s ease; }
.login-btn:hover { transform:translateY(-2px); box-shadow:0 5px 15px rgba(102,126,234,0.4); }
.error { background:#fee; color:#c33; padding:12px; border-radius:8px; margin-bottom:20px; border-left:4px solid #c33; text-align:center; }
</style>
</head>
<body>
<div class="login-container">
    <div class="logo"><h1>Girum Bingo</h1></div>

    <?php if($message): ?>
        <div class="error"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required placeholder="Enter your username">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required placeholder="Enter your password">
        </div>
        <button type="submit" class="login-btn">Login</button>
    </form>
</div>
</body>
</html>
