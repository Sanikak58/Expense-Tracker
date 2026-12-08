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
$query .= ' ORDER BY date DESC';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$filtered_expenses = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT DATE_FORMAT(date, "%Y-%m") as month, SUM(amount) as total FROM expenses WHERE user_id = ? GROUP BY month ORDER BY month DESC LIMIT 6');
$stmt->execute([$user_id]);
$by_month = array_reverse($stmt->fetchAll());
$this_month_first = date('Y-m-01');
$this_month_last = date('Y-m-t');
$stmt = $pdo->prepare('SELECT category, SUM(amount) as total FROM expenses WHERE user_id = ? AND date BETWEEN ? AND ? GROUP BY category');
$stmt->execute([$user_id, $this_month_first, $this_month_last]);
$by_category = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT * FROM expenses WHERE user_id = ? ORDER BY amount DESC, date DESC LIMIT 5');
$stmt->execute([$user_id]);
$top_expenses = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT category, SUM(amount) as total FROM expenses WHERE user_id = ? GROUP BY category ORDER BY total DESC');
$stmt->execute([$user_id]);
$cat_analysis = $stmt->fetchAll();
$total_all = array_sum(array_column($cat_analysis, 'total'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports - Expense Tracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="static/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <li><a href="dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a></li>
                <li><a href="add_expense.php"><i class="fa-solid fa-plus"></i> Add Expense</a></li>
                <li><a href="recurring.php"><i class="fa-solid fa-rotate"></i> Recurring</a></li>
                <li><a href="budgets.php"><i class="fa-solid fa-wallet"></i> Budgets</a></li>
                <li><a href="profile.php"><i class="fa-solid fa-gear"></i> Profile</a></li>
                <li><a href="reports.php" class="active"><i class="fa-solid fa-chart-bar"></i> Reports</a></li>
                <li><a href="about.php"><i class="fa-solid fa-circle-info"></i> About</a></li>
                <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Sign out</a></li>
            </ul>
        </nav>
    </div>
    <div class="main-content-wrapper">
        <div class="top-bar">
            <span class="app-title">ExpenseTracker</span>
            <form class="topbar-search-form" method="get" action="reports.php">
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
            <h2>Expense Reports</h2>
            <div style="display: flex; justify-content: flex-end; margin-bottom: 10px;">
                <form method="get" action="export_expenses.php" style="margin:0;">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <input type="hidden" name="filter_category" value="<?php echo htmlspecialchars($filter_category); ?>">
                    <input type="hidden" name="min_amount" value="<?php echo htmlspecialchars($min_amount); ?>">
                    <input type="hidden" name="max_amount" value="<?php echo htmlspecialchars($max_amount); ?>">
                    <input type="hidden" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                    <input type="hidden" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                    <button type="submit" class="export-btn" style="background:#4CAF50;color:#fff;padding:8px 18px;border:none;border-radius:5px;font-size:1em;cursor:pointer;display:flex;align-items:center;gap:8px;"><i class="fa-solid fa-file-arrow-down"></i> Export</button>
                </form>
            </div>
            <div class="reports-grid">
                <div class="report-card">
                    <h3>Filtered Expenses</h3>
                    <table>
                        <tr><th>Name</th><th>Amount</th><th>Date</th><th>Category</th></tr>
                        <?php foreach ($filtered_expenses as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td>₹<?php echo number_format($row['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($row['date']); ?></td>
                            <td><?php echo htmlspecialchars($row['category']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <div class="report-card">
                    <h3>Monthly Summary</h3>
                    <canvas id="monthlyChart"></canvas>
                </div>
                <div class="report-card">
                    <h3>Category Distribution</h3>
                    <canvas id="categoryChart"></canvas>
                </div>
                <div class="report-card">
                    <h3>Top Expenses</h3>
                    <table>
                        <tr><th>Name</th><th>Amount</th><th>Date</th><th>Category</th></tr>
                        <?php foreach ($top_expenses as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td>₹<?php echo number_format($row['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($row['date']); ?></td>
                            <td><?php echo htmlspecialchars($row['category']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
                <div class="report-card">
                    <h3>Category Analysis</h3>
                    <table>
                        <tr><th>Category</th><th>Total</th><th>% of Total</th></tr>
                        <?php foreach ($cat_analysis as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['category']); ?></td>
                            <td>₹<?php echo number_format($row['total'], 2); ?></td>
                            <td><?php echo $total_all > 0 ? number_format(($row['total']/$total_all)*100, 1) : 0; ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </div>
        </div>
        <footer class="footer">
            <i class='fa-regular fa-copyright'></i> <?php echo date('Y'); ?> Expense Tracker. All rights reserved.
        </footer>
    </div>
    <script>
        // Monthly Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($by_month, 'month')); ?>,
                datasets: [{
                    label: 'Total',
                    data: <?php echo json_encode(array_map('floatval', array_column($by_month, 'total'))); ?>,
                    backgroundColor: '#61dafb',
                }]
            },
            options: {responsive: true, plugins: {legend: {display: false}}}
        });
        // Category Chart
        const catCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(catCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_column($by_category, 'category')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_map('floatval', array_column($by_category, 'total'))); ?>,
                    backgroundColor: ['#61dafb', '#4caf50', '#9c27b0', '#ff9800', '#ef5350', '#ffd600'],
                }]
            },
            options: {responsive: true}
        });
    </script>
</body>
</html> 