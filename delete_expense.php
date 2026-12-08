<?php
require_once 'auth.php';
require_login();
require_once 'db.php';
$user_id = $_SESSION['user_id'];
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare('DELETE FROM expenses WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $user_id]);
}
header('Location: dashboard.php');
exit(); 