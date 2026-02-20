<?php
require '../db.php';

$response = [];

// Get total members
$stmt = $pdo->query("SELECT COUNT(*) AS total FROM members");
$response['totalMembers'] = $stmt->fetchColumn();

// Get active members
$stmt = $pdo->query("SELECT COUNT(*) AS active FROM members WHERE CURDATE() BETWEEN start_date AND end_date");
$response['activeMembers'] = $stmt->fetchColumn();

// Get total revenue
$stmt = $pdo->query("SELECT SUM(amount) AS revenue FROM payments WHERE status = 'Paid'");
$response['totalRevenue'] = $stmt->fetchColumn() ?: 0;

// Get today's attendance
$stmt = $pdo->query("SELECT COUNT(*) AS attendance FROM attendance WHERE DATE(check_in) = CURDATE()");
$response['attendanceToday'] = $stmt->fetchColumn();

echo json_encode($response);
?>
