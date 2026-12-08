<?php
require_once 'db.php';
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $security_answer = $_POST['security_answer'];
    $new_password = $_POST['new_password'];
    $stmt = $pdo->prepare('SELECT id, security_answer FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && strtolower($user['security_answer']) === strtolower($security_answer)) {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([$hashed, $user['id']]);
        $success = 'Password reset successful! Please <a href="login.php">log in</a>.';
    } else {
        $error = 'Invalid username or security answer.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password - Expense Tracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="static/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-header">
            <img src="static/logo.png" alt="Logo" class="auth-logo">
            <h2>Forgot Password</h2>
        </div>
        <?php if ($error): ?>
            <div class="error" style="margin-bottom: 16px;"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success" style="margin-bottom: 16px;"><?php echo $success; ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="text" name="username" placeholder="Your username" required><br>
            <input type="text" name="security_answer" placeholder="Your security answer" required><br>
            <input type="password" name="new_password" placeholder="New password" required><br>
            <button type="submit">Reset Password</button>
        </form>
        <div class="auth-link-bottom">
            <a href="login.php">Back to Login</a>
        </div>
    </div>
    <footer class="footer" style="text-align:center;padding:16px 0;color:#888;font-size:0.95em;background:#f5f5f5;position:fixed;left:0;bottom:0;width:100%;z-index:10;">
        <i class='fa-regular fa-copyright'></i> <?php echo date('Y'); ?> Expense Tracker. All rights reserved.
    </footer>
</body>
</html> 