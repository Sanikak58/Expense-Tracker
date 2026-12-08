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
    $next_date = $_POST['next_date'];
    $frequency = $_POST['frequency'];
    $category = $_POST['category'] === 'Other' ? $_POST['custom_category'] : $_POST['category'];
    if ($name && $amount && $next_date && $frequency && $category) {
        $stmt = $pdo->prepare('INSERT INTO recurring_expenses (user_id, name, amount, next_date, frequency, category) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$user_id, $name, $amount, $next_date, $frequency, $category]);
    } else {
        $error = 'All fields are required.';
    }
}

$stmt = $pdo->prepare('SELECT * FROM recurring_expenses WHERE user_id = ? ORDER BY next_date ASC');
$stmt->execute([$user_id]);
$recurrings = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT DISTINCT category FROM recurring_expenses WHERE user_id = ?');
$stmt->execute([$user_id]);
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

$search = $_GET['search'] ?? '';
$filter_category = $_GET['filter_category'] ?? '';
$min_amount = $_GET['min_amount'] ?? '';
$max_amount = $_GET['max_amount'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$query = 'SELECT * FROM recurring_expenses WHERE user_id = ?';
$params = [$user_id];
if ($search) {
    $query .= ' AND name LIKE ?';
    $params[] = "%$search%";
}
if ($filter_category) {
    $query .= ' AND category = ?';
    $params[] = $filter_category;
}
if ($min_amount !== '') {
    $query .= ' AND amount >= ?';
    $params[] = $min_amount;
}
if ($max_amount !== '') {
    $query .= ' AND amount <= ?';
    $params[] = $max_amount;
}
if ($start_date !== '') {
    $query .= ' AND next_date >= ?';
    $params[] = $start_date;
}
if ($end_date !== '') {
    $query .= ' AND next_date <= ?';
    $params[] = $end_date;
}
$query .= ' ORDER BY next_date ASC';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$recurrings = $stmt->fetchAll();

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['recurring_alerts'])) $_SESSION['recurring_alerts'] = [];
$today = date('Y-m-d');
foreach ($recurrings as $r) {
    $rec_id = $r['id'];
    $next_date = $r['next_date'];
    if ($next_date <= $today && empty($_SESSION['recurring_alerts'][$rec_id])) {
        $user_email = get_user_email($user_id);
        if ($user_email) {
            $subject = "Recurring Payment Due: {$r['name']}";
            $message = "Dear user,\n\nYour recurring expense '{$r['name']}' (₹{$r['amount']}) is due on {$r['next_date']}.\nCategory: {$r['category']}\n\nPlease ensure timely payment.\n\n- Expense Tracker";
            $headers = "From: no-reply@expensetracker.local";
            mail($user_email, $subject, $message, $headers);
            $_SESSION['recurring_alerts'][$rec_id] = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Recurring Expenses - Expense Tracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="static/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    .filter-dropdown { position: relative; display: inline-block; }
    .filter-dropdown-content {
        display: none;
        position: absolute;
        right: 0;
        background: #fff;
        min-width: 220px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        padding: 12px;
        z-index: 1001;
        border-radius: 8px;
    }
    .filter-dropdown.show .filter-dropdown-content { display: block; }
    .filter-dropdown-content input,
    .filter-dropdown-content select {
        width: 100%;
        margin-bottom: 8px;
        padding: 5px;
        border-radius: 4px;
        border: 1px solid #ccc;
        font-size: 0.95em;
    }
    .filter-btn {
        background: none;
        border: none;
        cursor: pointer;
        font-size: 1.2em;
        color: #333;
        margin-left: 4px;
        padding: 4px 6px;
    }
    .topbar-search-form { display: flex; align-items: center; gap: 0.5em; }
    .topbar-search-form input[type="text"] { width: 260px; }
    </style>
    <script>
    function toggleCustomCategory(sel) {
        var custom = document.getElementById('custom-category-input');
        if (sel.value === 'Other') {
            custom.style.display = 'block';
        } else {
            custom.style.display = 'none';
        }
    }
    function toggleFilterDropdown() {
        var dd = document.getElementById('filterDropdown');
        dd.classList.toggle('show');
    }
    window.onclick = function(event) {
        if (!event.target.matches('.filter-btn') && !event.target.closest('.filter-dropdown-content')) {
            var dropdowns = document.getElementsByClassName('filter-dropdown');
            for (var i = 0; i < dropdowns.length; i++) {
                dropdowns[i].classList.remove('show');
            }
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
                <li><a href="add_expense.php"><i class="fa-solid fa-plus"></i> Add Expense</a></li>
                <li><a href="recurring.php" class="active"><i class="fa-solid fa-rotate"></i> Recurring</a></li>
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
            <form class="topbar-search-form" method="get" action="recurring.php">
                <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                <div class="filter-dropdown" id="filterDropdown">
                    <button type="button" class="filter-btn" onclick="toggleFilterDropdown()" title="Filter"><i class="fa-solid fa-sliders"></i></button>
                    <div class="filter-dropdown-content">
                        <select name="filter_category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" <?php if ($filter_category === $cat) echo 'selected'; ?>><?php echo htmlspecialchars($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date ?? ''); ?>">
                        <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date ?? ''); ?>">
                        <input type="number" name="min_amount" placeholder="Min Amount" value="<?php echo htmlspecialchars($min_amount); ?>">
                        <input type="number" name="max_amount" placeholder="Max Amount" value="<?php echo htmlspecialchars($max_amount); ?>">
                        <button type="submit" style="width:100%;margin-top:4px;"><i class="fa fa-search"></i> Apply</button>
                    </div>
                </div>
            </form>
            <a href="profile.php" class="top-bar-user" style="text-decoration:none;color:inherit;">
                Hello, <?php echo htmlspecialchars($user['username'] ?? 'User'); ?>
                <span class="user-avatar"><?php echo strtoupper(substr($user['username'] ?? 'U', 0, 1)); ?></span>
            </a>
        </div>
        <div class="page-content">
            <h2>Recurring Expenses</h2>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <div class="card">
                <h3>Add New Recurring Expense</h3>
                <form method="post">
                    <label>Name:</label>
                    <input type="text" name="name" required placeholder="e.g., Monthly Rent">
                    <label>Amount (₹):</label>
                    <input type="number" step="0.01" name="amount" required placeholder="e.g., 15000.00">
                    <label>Category:</label>
                    <select name="category" required onchange="toggleCustomCategory(this)">
                        <option value="">Select Category</option>
                        <?php foreach ($predefined_categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="custom_category" id="custom-category-input" style="display:none;margin-top:8px;" placeholder="Enter custom category">
                    <label>Frequency:</label>
                    <select name="frequency" required>
                        <option value="Monthly">Monthly</option>
                        <option value="Weekly">Weekly</option>
                        <option value="Yearly">Yearly</option>
                        <option value="Daily">Daily</option>
                    </select>
                    <label>Next Due Date:</label>
                    <input type="date" name="next_date" required>
                    <button type="submit">Add Recurring Expense</button>
                </form>
            </div>
            <h3>Your Recurring Expenses</h3>
            <table>
                <tr>
                    <th>Name</th>
                    <th>Amount (₹)</th>
                    <th>Category</th>
                    <th>Frequency</th>
                    <th>Next Due Date</th>
                </tr>
                <?php foreach ($recurrings as $r): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['name']); ?></td>
                    <td>₹<?php echo number_format($r['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars($r['category']); ?></td>
                    <td><?php echo htmlspecialchars($r['frequency']); ?></td>
                    <td><?php echo htmlspecialchars($r['next_date']); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <footer class="footer">
            <i class='fa-regular fa-copyright'></i> <?php echo date('Y'); ?> Expense Tracker. All rights reserved.
        </footer>
    </div>
</body>
</html> 