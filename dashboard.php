<?php
require_once 'auth.php';
require_login();
require_once 'db.php';
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT DISTINCT category FROM expenses WHERE user_id = ?');
$stmt->execute([$user_id]);
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

$search = $_GET['search'] ?? '';
$filter_category = $_GET['filter_category'] ?? '';
$min_amount = $_GET['min_amount'] ?? '';
$max_amount = $_GET['max_amount'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$query = 'SELECT * FROM expenses WHERE user_id = ?';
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
if ($start_date) {
    $query .= ' AND date >= ?';
    $params[] = $start_date;
}
if ($end_date) {
    $query .= ' AND date <= ?';
    $params[] = $end_date;
}
$query .= ' ORDER BY date DESC LIMIT 5';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$expenses = $stmt->fetchAll();


$stmt = $pdo->prepare('SELECT SUM(amount) FROM expenses WHERE user_id = ?');
$stmt->execute([$user_id]);
$total_expenses = $stmt->fetchColumn() ?: 0;


$this_month_first = date('Y-m-01');
$this_month_last = date('Y-m-t');
$stmt = $pdo->prepare('SELECT SUM(amount) FROM expenses WHERE user_id = ? AND date BETWEEN ? AND ?');
$stmt->execute([$user_id, $this_month_first, $this_month_last]);
$this_month = $stmt->fetchColumn() ?: 0;


$last_month_first = date('Y-m-01', strtotime('first day of last month'));
$last_month_last = date('Y-m-t', strtotime('last day of last month'));
$stmt = $pdo->prepare('SELECT SUM(amount) FROM expenses WHERE user_id = ? AND date BETWEEN ? AND ?');
$stmt->execute([$user_id, $last_month_first, $last_month_last]);
$last_month = $stmt->fetchColumn() ?: 0;


if ($last_month > 0) {
    $change_percent = (($this_month - $last_month) / $last_month) * 100;
} else {
    $change_percent = 0;
}


$stmt = $pdo->prepare('SELECT category, SUM(amount) as total FROM expenses WHERE user_id = ? AND date BETWEEN ? AND ? GROUP BY category ORDER BY total DESC LIMIT 1');
$stmt->execute([$user_id, $this_month_first, $this_month_last]);
$top = $stmt->fetch();
$top_category = $top ? $top['category'] : '-';
$top_category_amount = $top ? $top['total'] : 0;


$days_in_month = date('j'); 
$daily_avg = $days_in_month > 0 ? ($this_month / $days_in_month) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Expense Tracker</title>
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
                <li><a href="dashboard.php" class="active"><i class="fa-solid fa-gauge"></i> Dashboard</a></li>
                <li><a href="add_expense.php"><i class="fa-solid fa-plus"></i> Add Expense</a></li>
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
            <form class="topbar-search-form" method="get" action="dashboard.php">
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
                        <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                        <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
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
            <h2>Dashboard</h2>
            <div class="dashboard-summary-cards">
                <div class="summary-card card1">
                    <div class="icon-wrapper"><i class="fa-solid fa-dollar-sign"></i></div>
                    <div class="card-title">Total Expenses</div>
                    <div class="card-value">₹<?php echo number_format($total_expenses, 2); ?></div>
                </div>
                <div class="summary-card card2">
                    <div class="icon-wrapper"><i class="fa-solid fa-calendar"></i></div>
                    <div class="card-title">This Month</div>
                    <div class="card-value">₹<?php echo number_format($this_month, 2); ?></div>
                    <div class="card-comparison <?php echo ($change_percent < 0) ? 'negative' : 'positive'; ?>">
                        <i class="fa-solid fa-arrow-<?php echo ($change_percent < 0) ? 'down' : 'up'; ?>"></i> <?php echo number_format(abs($change_percent), 2); ?>% vs last month
                    </div>
                </div>
                <div class="summary-card card3">
                    <div class="icon-wrapper"><i class="fa-solid fa-tag"></i></div>
                    <div class="card-title">Top Category (This Month)</div>
                    <div class="card-value"><?php echo htmlspecialchars($top_category); ?></div>
                    <div class="card-value">₹<?php echo number_format($top_category_amount, 2); ?></div>
                </div>
                <div class="summary-card card4">
                    <div class="icon-wrapper"><i class="fa-solid fa-chart-line"></i></div>
                    <div class="card-title">Daily Average (This Month)</div>
                    <div class="card-value">₹<?php echo number_format($daily_avg, 2); ?></div>
                </div>
            </div>
            <div class="recent-expenses-card">
                <h3>Recent Expenses</h3>
                <table>
                    <tr>
                        <th>Name</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Action</th>
                    </tr>
                    <?php foreach ($expenses as $exp): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($exp['name']); ?></td>
                        <td>₹<?php echo number_format($exp['amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars($exp['date']); ?></td>
                        <td><span class="category-tag"><?php echo htmlspecialchars($exp['category']); ?></span></td>
                        <td>
                            <a href="edit_expense.php?id=<?php echo $exp['id']; ?>" class="edit-btn">Edit</a>
                            <a href="delete_expense.php?id=<?php echo $exp['id']; ?>" class="delete-btn" onclick="return confirm('Delete this expense?');">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
        <footer class="footer">
            <i class='fa-regular fa-copyright'></i> <?php echo date('Y'); ?> Expense Tracker. All rights reserved.
        </footer>
    </div>
</body>
</html> 