<?php
require_once 'auth.php';
require_login();
require_once 'db.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
$user_id = $_SESSION['user_id'];
$error = '';
$predefined_categories = ['Food', 'Groceries', 'Rent', 'Utilities', 'Transport', 'Health', 'Education', 'Entertainment', 'Shopping', 'Travel', 'Bills', 'Salary', 'Other'];

$stmt = $pdo->prepare('SELECT DISTINCT category FROM budgets WHERE user_id = ?');
$stmt->execute([$user_id]);
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category'])) {
    $category = $_POST['category'] === 'Other' ? $_POST['custom_category'] : $_POST['category'];
    $amount = $_POST['amount'];
    if ($category && $amount) {
        $stmt = $pdo->prepare('SELECT id FROM budgets WHERE user_id = ? AND category = ?');
        $stmt->execute([$user_id, $category]);
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare('UPDATE budgets SET amount = ? WHERE user_id = ? AND category = ?');
            $stmt->execute([$amount, $user_id, $category]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO budgets (user_id, category, amount) VALUES (?, ?, ?)');
            $stmt->execute([$user_id, $category, $amount]);
        }
    } else {
        $error = 'All fields are required.';
    }
}

$search = $_GET['search'] ?? '';
$filter_category = $_GET['filter_category'] ?? '';
$min_amount = $_GET['min_amount'] ?? '';
$max_amount = $_GET['max_amount'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$query = 'SELECT * FROM budgets WHERE user_id = ?';
$params = [$user_id];
if ($search) {
    $query .= ' AND category LIKE ?';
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
    $query .= ' AND date >= ?';
    $params[] = $start_date;
}
if ($end_date !== '') {
    $query .= ' AND date <= ?';
    $params[] = $end_date;
}
$query .= ' ORDER BY category ASC';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$budgets = $stmt->fetchAll();

$spent = [];
$stmt = $pdo->prepare('SELECT category, SUM(amount) as total FROM expenses WHERE user_id = ? GROUP BY category');
$stmt->execute([$user_id]);
foreach ($stmt->fetchAll() as $row) {
    $spent[$row['category']] = $row['total'];
}

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['budget_alerts'])) $_SESSION['budget_alerts'] = [];
foreach ($budgets as $b) {
    $cat = $b['category'];
    $budget = $b['amount'];
    $spent_amt = isset($spent[$cat]) ? $spent[$cat] : 0;
    $remaining = $budget - $spent_amt;
    $ok = $remaining >= 0;
    if (!$ok && empty($_SESSION['budget_alerts'][$cat])) {
        $user_email = get_user_email($user_id);
        if ($user_email) {
            $subject = "Budget Exceeded: $cat";
            $message = "Dear user,\n\nYou have exceeded your budget for the category '$cat'.\nBudget: ₹$budget\nSpent: ₹$spent_amt\n\nPlease review your expenses in the Expense Tracker app.";
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = getenv('EXPENSE_TRACKER_EMAIL');
                $mail->Password = getenv('EXPENSE_TRACKER_APP_PASSWORD');
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;
                $mail->setFrom(getenv('EXPENSE_TRACKER_EMAIL'), 'Expense Tracker');
                $mail->addAddress($user_email);
                $mail->Subject = $subject;
                $mail->Body = nl2br($message);
                $mail->AltBody = $message;
                $mail->isHTML(true);
                $mail->send();
            } catch (Exception $e) {
                
            }
            $_SESSION['budget_alerts'][$cat] = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Budgets - Expense Tracker</title>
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
                <li><a href="budgets.php" class="active"><i class="fa-solid fa-wallet"></i> Budgets</a></li>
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
            <form class="topbar-search-form" method="get" action="budgets.php">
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
            <h2>Budgets</h2>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <div class="card">
                <h3>Set Monthly Budget</h3>
                <form method="post">
                    <label>Category:</label>
                    <select name="category" required onchange="toggleCustomCategory(this)">
                        <option value="">Select Category</option>
                        <?php foreach ($predefined_categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="custom_category" id="custom-category-input" style="display:none;margin-top:8px;" placeholder="Enter custom category">
                    <label>Budget Amount (₹):</label>
                    <input type="number" step="0.01" name="amount" required>
                    <button type="submit">Set Budget</button>
                </form>
            </div>
            <h3>Your Monthly Budgets &amp; Spending</h3>
            <table>
                <tr>
                    <th>Category</th>
                    <th>Budget (₹)</th>
                    <th>Spent (₹)</th>
                    <th>Remaining (₹)</th>
                    <th>Status</th>
                </tr>
                <?php foreach ($budgets as $b): 
                    $cat = $b['category'];
                    $budget = $b['amount'];
                    $spent_amt = isset($spent[$cat]) ? $spent[$cat] : 0;
                    $remaining = $budget - $spent_amt;
                    $ok = $remaining >= 0;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($cat); ?></td>
                    <td>₹<?php echo number_format($budget, 2); ?></td>
                    <td>₹<?php echo number_format($spent_amt, 2); ?></td>
                    <td>₹<?php echo number_format($remaining, 2); ?></td>
                    <td><?php if ($ok): ?><span style="color:green;"><i class="fa-solid fa-check-circle"></i> OK</span><?php else: ?><span style="color:red;"><i class="fa-solid fa-times-circle"></i> Exceeded</span><?php endif; ?></td>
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