<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>About - Expense Tracker</title>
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
            <h2>Expense Tracker</h2>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="add_expense.php">Add Expense</a></li>
                <li><a href="budgets.php">Budgets</a></li>
                <li><a href="recurring.php">Recurring</a></li>
                <li><a href="profile.php"><i class="fa-solid fa-gear"></i> Profile</a></li>
                <li><a href="reports.php">Reports</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </div>
    <div class="main-content-wrapper">
        <div class="top-bar">
            <span class="app-title">About</span>
        </div>
        <div class="page-content">
            <section class="about-hero">
                <div class="about-logo">
                    <img src="static/logo.png" alt="Expense Tracker Logo">
                </div>
                <h2><i class="fa-solid fa-wallet"></i> About Expense Tracker</h2>
                <p><strong>Expense Tracker</strong> is a modern web application designed to help you manage your personal finances with ease. Track your daily expenses, set monthly budgets, manage recurring costs, and generate insightful reports to understand your spending habits. Built with PHP, MySQL, HTML, and CSS, it offers a clean, user-friendly interface and robust features for all users.</p>
            </section>
            <section class="about-features card">
                <h3><i class="fa-solid fa-star"></i> Key Features</h3>
                <ul class="features-list">
                    <li><i class="fa-solid fa-gauge"></i> Dashboard overview of your spending</li>
                    <li><i class="fa-solid fa-plus-circle"></i> Add, edit, and delete expenses</li>
                    <li><i class="fa-solid fa-wallet"></i> Set and monitor monthly budgets by category</li>
                    <li><i class="fa-solid fa-rotate"></i> Manage recurring expenses (subscriptions, rent, etc.)</li>
                    <li><i class="fa-solid fa-chart-bar"></i> View detailed reports and charts</li>
                    <li><i class="fa-solid fa-sliders"></i> Search and filter expenses by category, date, and amount</li>
                    <li><i class="fa-solid fa-user-shield"></i> Profile management and secure authentication</li>
                </ul>
            </section>
            <section class="about-howto card">
                <h3><i class="fa-solid fa-circle-info"></i> How to Use</h3>
                <ol class="howto-list">
                    <li><i class="fa-solid fa-user-plus"></i> <strong>Sign Up / Log In:</strong> Create an account or log in to your dashboard.</li>
                    <li><i class="fa-solid fa-plus-circle"></i> <strong>Add Expenses:</strong> Use the 'Add Expense' page to record your daily spending. Choose a category or add a custom one.</li>
                    <li><i class="fa-solid fa-wallet"></i> <strong>Set Budgets:</strong> Go to 'Budgets' to set monthly limits for each category and track your progress.</li>
                    <li><i class="fa-solid fa-rotate"></i> <strong>Recurring Expenses:</strong> Add regular payments (like rent or subscriptions) in the 'Recurring' section.</li>
                    <li><i class="fa-solid fa-chart-bar"></i> <strong>Reports:</strong> Analyze your spending with charts and tables in the 'Reports' section. Use the search bar and filters to focus on specific data.</li>
                    <li><i class="fa-solid fa-user-gear"></i> <strong>Profile:</strong> Update your personal information and settings in the 'Profile' page.</li>
                    <li><i class="fa-solid fa-right-from-bracket"></i> <strong>Logout:</strong> Always log out after use for security.</li>
                </ol>
            </section>
            <section class="about-contact card">
                <h3><i class="fa-solid fa-envelope"></i> Contact</h3>
                <p>For any questions or feedback, please contact the developer or refer to the documentation provided with this project.</p>
            </section>
        </div>
        <footer class="footer">
            <i class='fa-regular fa-copyright'></i> <?php echo date('Y'); ?> Expense Tracker. All rights reserved.
        </footer>
    </div>
</body>
</html> 