<?php
require_once 'auth.php';
require_login();
require_once 'db.php';
$user_id = $_SESSION['user_id'];
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="expenses_export_' . date('Ymd_His') . '.csv"');
$output = fopen('php://output', 'w');
fputcsv($output, ['Name', 'Amount', 'Date', 'Category']);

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
while ($row = $stmt->fetch()) {
    fputcsv($output, [
        $row['name'],
        $row['amount'],
        $row['date'],
        $row['category']
    ]);
}
fclose($output);
exit(); 