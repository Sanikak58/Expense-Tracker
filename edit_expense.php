<?php
require_once 'auth.php';
require_login();
require_once 'db.php';
$user_id = $_SESSION['user_id'];
$error = '';
if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}
$id = $_GET['id'];

$stmt = $pdo->prepare('SELECT * FROM expenses WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $user_id]);
$expense = $stmt->fetch();
if (!$expense) {
    header('Location: dashboard.php');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $amount = $_POST['amount'];
    $date = $_POST['date'];
    $category = $_POST['category'];
    if ($name && $amount && $date && $category) {
        $stmt = $pdo->prepare('UPDATE expenses SET name = ?, amount = ?, date = ?, category = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$name, $amount, $date, $category, $id, $user_id]);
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
    <title>Edit Expense - Expense Tracker</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="static/style.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo-wrapper">
                <img src="static/logo.png" alt="Logo" class="sidebar-logo">
            </div>
            <h2>Expense Tracker</h2>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="add_expense.php">Add Expense</a></li>
                <li><a href="budgets.php">Budgets</a></li>
                <li><a href="recurring.php">Recurring</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="reports.php">Reports</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </div>
    <div class="main-content-wrapper">
        <div class="top-bar">
            <span class="app-title">Edit Expense</span>
        </div>
        <div class="page-content">
            <h3>Edit Expense</h3>
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post">
                <label>Name:</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($expense['name']); ?>" required><br>
                <label>Amount:</label>
                <input type="number" step="0.01" name="amount" value="<?php echo htmlspecialchars($expense['amount']); ?>" required><br>
                <label>Date:</label>
                <input type="date" name="date" value="<?php echo htmlspecialchars($expense['date']); ?>" required><br>
                <label>Category:</label>
                <input type="text" name="category" value="<?php echo htmlspecialchars($expense['category']); ?>" required><br>
                <button type="submit">Save Changes</button>
            </form>
        </div>
    </div>
</body>
</html> 