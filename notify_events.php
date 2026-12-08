<?php

require_once 'db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$smtp_host = 'smtp.gmail.com';
$smtp_user = getenv('EXPENSE_TRACKER_EMAIL');
$smtp_pass = getenv('EXPENSE_TRACKER_APP_PASSWORD');
$smtp_port = 587;
$smtp_secure = 'tls';
$from_email = $smtp_user;
$from_name = 'Expense Tracker';

function send_notification($to, $subject, $body) {
    global $smtp_host, $smtp_user, $smtp_pass, $smtp_port, $smtp_secure, $from_email, $from_name;
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $smtp_host;
        $mail->SMTPAuth = true;
        $mail->Username = $smtp_user;
        $mail->Password = $smtp_pass;
        $mail->SMTPSecure = $smtp_secure;
        $mail->Port = $smtp_port;
        $mail->setFrom($from_email, $from_name);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->send();
        echo "Email sent to $to: $subject\n";
    } catch (Exception $e) {
        echo "Mailer Error to $to: {$mail->ErrorInfo}\n";
    }
}

$sql = "SELECT u.id AS user_id, u.email, b.category, b.amount AS budget, IFNULL(SUM(e.amount),0) AS spent
        FROM users u
        JOIN budgets b ON u.id = b.user_id
        LEFT JOIN expenses e ON b.user_id = e.user_id AND b.category = e.category AND YEAR(e.date) = YEAR(CURDATE()) AND MONTH(e.date) = MONTH(CURDATE())
        GROUP BY u.id, b.category";
$stmt = $pdo->query($sql);
$budget_alerts = [];
foreach ($stmt as $row) {
    if ($row['spent'] > $row['budget'] && !empty($row['email'])) {
        $budget_alerts[$row['user_id']][] = [
            'email' => $row['email'],
            'category' => $row['category'],
            'budget' => $row['budget'],
            'spent' => $row['spent']
        ];
    }
}
foreach ($budget_alerts as $user_id => $alerts) {
    $to = $alerts[0]['email'];
    $body = '<h3>Budget Exceeded Alert</h3><ul>';
    foreach ($alerts as $alert) {
        $body .= "<li>Category: <b>{$alert['category']}</b> | Budget: {$alert['budget']} | Spent: {$alert['spent']}</li>";
    }
    $body .= '</ul>';
    send_notification($to, 'Budget Exceeded Notification', $body);
}

$sql = "SELECT u.email, r.name, r.amount, r.next_date, r.frequency
        FROM users u
        JOIN recurring_expenses r ON u.id = r.user_id
        WHERE r.next_date = CURDATE()";
$stmt = $pdo->query($sql);
foreach ($stmt as $row) {
    if (!empty($row['email'])) {
        $body = "<h3>Recurring Expense Due Today</h3><ul>"
              . "<li>Name: <b>{$row['name']}</b></li>"
              . "<li>Amount: {$row['amount']}</li>"
              . "<li>Due Date: {$row['next_date']}</li>"
              . "<li>Frequency: {$row['frequency']}</li>"
              . "</ul>";
        send_notification($row['email'], 'Recurring Expense Due Notification', $body);
    }
}

