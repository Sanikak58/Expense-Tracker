<?php
require_once 'auth.php';
require_login();
require_once 'db.php';
$user_id = $_SESSION['user_id'];
$error = '';
$predefined_categories = ['Food', 'Groceries', 'Rent', 'Utilities', 'Transport', 'Health', 'Education', 'Entertainment', 'Shopping', 'Travel', 'Bills', 'Salary', 'Other'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $amount = $_POST['amount'];
    $date = $_POST['date'];
    $category = $_POST['category'] === 'Other' ? $_POST['custom_category'] : $_POST['category'];
    if ($name && $amount && $date && $category) {
        $stmt = $pdo->prepare('INSERT INTO expenses (user_id, name, amount, date, category) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$user_id, $name, $amount, $date, $category]);
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'All fields are required.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Expense - Expense Tracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="static/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
    function toggleCustomCategory(sel) {
        var custom = document.getElementById('custom-category-input');
        if (sel.value === 'Other') {
            custom.style.display = 'block';
        } else {
            custom.style.display = 'none';
        }
    }
    </script>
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
                <li><a href="add_expense.php" class="active"><i class="fa-solid fa-plus"></i> Add Expense</a></li>
                <li><a href="recurring.php"><i class="fa-solid fa-rotate"></i> Recurring</a></li>
                <li><a href="budgets.php"><i class="fa-solid fa-wallet"></i> Budgets</a></li>
                <li><a href="profile.php"><i class="fa-solid fa-gear"></i> Profile</a></li>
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
            <a href="profile.php" class="top-bar-user" style="text-decoration:none;color:inherit;">
                Hello, <?php echo htmlspecialchars($user['username'] ?? 'User'); ?>
                <span class="user-avatar"><?php echo strtoupper(substr($user['username'] ?? 'U', 0, 1)); ?></span>
            </a>
        </div>
        <div class="page-content">
            <h2><i class="fa-solid fa-plus-circle" style="color:#4caf50;"></i> Add New Expense</h2>
            <div class="card">
                <?php if ($error): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="post">
                    <label>Name:</label>
                    <input type="text" name="name" required placeholder="e.g., Coffee, Groceries">
                    <label>Amount (₹):</label>
                    <input type="number" step="0.01" name="amount" required placeholder="e.g., 50.00">
                    <label>Date:</label>
                    <input type="date" name="date" required value="<?php echo date('Y-m-d'); ?>">
                    <label>Category:</label>
                    <select name="category" required onchange="toggleCustomCategory(this)">
                        <option value="">Select Category</option>
                        <?php foreach ($predefined_categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="custom_category" id="custom-category-input" style="display:none;margin-top:8px;" placeholder="Enter custom category">
                    <button type="submit">Add Expense</button>
                </form>
            </div>
        </div>
        <footer class="footer">
            &copy; <?php echo date('Y'); ?> Expense Tracker. All rights reserved.
        </footer>
    </div>
</body>
</html> 