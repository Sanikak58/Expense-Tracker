<?php
require_once 'db.php';
require_once 'auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        login_user($user['id']);
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Expense Tracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="static/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-header">
            <img src="static/logo.png" alt="Logo" class="auth-logo">
            <h2>Login</h2>
        </div>
        <?php if ($error): ?>
            <div class="error" style="margin-bottom: 16px;"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="text" name="username" placeholder="Your username" required><br>
            <input type="password" name="password" placeholder="Your password" required><br>
            <button type="submit">Login</button>
        </form>
        <div class="auth-link-bottom">
            Don't have an account? <a href="signup.php">Sign up here</a><br>
            <a href="forgot_password.php">Forgot password?</a>
        </div>
    </div>
    <footer class="footer" style="text-align:center;padding:16px 0;color:#888;font-size:0.95em;background:#f5f5f5;position:fixed;left:0;bottom:0;width:100%;z-index:10;">
        <i class='fa-regular fa-copyright'></i> <?php echo date('Y'); ?> Expense Tracker. All rights reserved.
    </footer>
</body>
</html> 