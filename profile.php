<?php
require_once 'auth.php';
require_login();
require_once 'db.php';
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) {
    header('Location: logout.php');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_username'])) {
        $new_username = $_POST['new_username'];
        if ($new_username) {
            $stmt = $pdo->prepare('UPDATE users SET username = ? WHERE id = ?');
            $stmt->execute([$new_username, $user_id]);
            $success = 'Username updated.';
        }
    } elseif (isset($_POST['update_password'])) {
        $new_password = $_POST['new_password'];
        if ($new_password) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$hashed, $user_id]);
            $success = 'Password updated.';
        }
    } elseif (isset($_POST['update_currency'])) {
        $new_currency = $_POST['new_currency'];
        if ($new_currency) {
            $stmt = $pdo->prepare('UPDATE users SET currency = ? WHERE id = ?');
            $stmt->execute([$new_currency, $user_id]);
            $success = 'Currency updated.';
        }
    } elseif (isset($_POST['delete_account'])) {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$user_id]);
        header('Location: logout.php');
        exit();
    }
 
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings - Expense Tracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="static/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo-wrapper">
                <img src="static/logo.png" alt="Logo" class="sidebar-logo">
            </div>
            <h2>ExpenseTracker</h2>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a></li>
                <li><a href="add_expense.php"><i class="fa-solid fa-plus"></i> Add Expense</a></li>
                <li><a href="recurring.php"><i class="fa-solid fa-rotate"></i> Recurring</a></li>
                <li><a href="budgets.php"><i class="fa-solid fa-wallet"></i> Budgets</a></li>
                <li><a href="profile.php" class="active"><i class="fa-solid fa-gear"></i> Profile</a></li>
                <li><a href="reports.php"><i class="fa-solid fa-chart-bar"></i> Reports</a></li>
                <li><a href="about.php"><i class="fa-solid fa-circle-info"></i> About</a></li>
                <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Sign out</a></li>
            </ul>
        </nav>
    </div>
    <div class="main-content-wrapper">
        <div class="top-bar">
            <span class="app-title">ExpenseTracker</span>
            <nav class="top-bar-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="add_expense.php">Expenses</a>
                <a href="reports.php">Reports</a>
                <a href="about.php">About</a>
            </nav>
            <div class="top-bar-user">
                Hello, <?php echo htmlspecialchars($user['username']); ?>
                <span class="user-avatar"><?php echo strtoupper(substr($user['username'], 0, 1)); ?></span>
            </div>
        </div>
        <div class="page-content">
            <h2><i class="fa-solid fa-user" style="color:#2196f3;"></i> Settings</h2>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <div class="profile-page-grid">
                <div class="profile-info-card">
                    <img src="static/logo.png" alt="Profile" class="profile-pic" style="width:100px;height:100px;border-radius:50%;margin-bottom:10px;">
                    <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                    <p>Currency: <?php echo htmlspecialchars($user['currency']); ?></p>
                    <form method="post">
                        <button type="submit" name="delete_account" class="delete-account-btn" onclick="return confirm('Are you sure you want to delete your account?');"><i class="fa-solid fa-trash"></i> Delete Account</button>
                    </form>
                </div>
                <div class="profile-forms">
                    <form method="post" style="margin-bottom:20px;">
                        <h4>Update Username</h4>
                        <label>New Username:</label>
                        <input type="text" name="new_username" value="<?php echo htmlspecialchars($user['username']); ?>">
                        <button type="submit" name="update_username">Update Username</button>
                    </form>
                    <form method="post" style="margin-bottom:20px;">
                        <h4>Change Password</h4>
                        <label>New Password:</label>
                        <input type="password" name="new_password">
                        <button type="submit" name="update_password">Change Password</button>
                    </form>
                    <form method="post">
                        <h4>Set Display Currency</h4>
                        <label>Currency:</label>
                        <input type="text" name="new_currency" value="<?php echo htmlspecialchars($user['currency']); ?>">
                        <button type="submit" name="update_currency">Update Currency</button>
                    </form>
                </div>
            </div>
        </div>
        <footer class="footer">
            &copy; <?php echo date('Y'); ?> Expense Tracker. All rights reserved.
        </footer>
    </div>
</body>
</html> 