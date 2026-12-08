<?php
require_once 'db.php';

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $security_question = $_POST['security_question'];
    $security_answer = $_POST['security_answer'];
    $currency = $_POST['currency'] ?? '₹';
    $email = $_POST['email'];
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        $error = 'Username or Email already exists.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO users (username, password, security_question, security_answer, currency, email) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$username, $password, $security_question, $security_answer, $currency, $email]);
        $success = 'Signup successful! Please <a href="login.php">log in</a>.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up - Expense Tracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="static/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-header">
            <img src="static/logo.png" alt="Logo" class="auth-logo">
            <h2>Sign Up</h2>
        </div>
        <?php if ($error): ?>
            <div class="error" style="margin-bottom: 16px;"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success" style="margin-bottom: 16px;"><?php echo $success; ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="text" name="username" placeholder="Choose a username" required><br>
            <input type="password" name="password" placeholder="Create a password" required><br>
            <input type="text" name="security_question" placeholder="e.g., What is your favorite color?" required><br>
            <input type="text" name="security_answer" placeholder="Your answer" required><br>
            <input type="email" name="email" placeholder="Your email" required><br>
            <select name="currency" required>
                <option value="₹">₹ INR</option>
                <option value="$">$ USD</option>
                <option value="€">€ EUR</option>
                <option value="£">£ GBP</option>
                <option value="¥">¥ JPY</option>
            </select><br>
            <button type="submit">Sign Up</button>
        </form>
        <div class="auth-link-bottom">
            Already have an account? <a href="login.php">Log in here</a>
        </div>
    </div>
    <footer class="footer" style="text-align:center;padding:16px 0;color:#888;font-size:0.95em;background:#f5f5f5;position:fixed;left:0;bottom:0;width:100%;z-index:10;">
        <i class='fa-regular fa-copyright'></i> <?php echo date('Y'); ?> Expense Tracker. All rights reserved.
    </footer>
</body>
</html> 