<?php
session_start();
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $staff_id = $_POST['staff_id'];

    $stmt = $pdo->prepare("UPDATE staff_attendance SET checkout_time = NOW(), status = 'Checked Out' WHERE staff_id = ? AND checkout_time IS NULL");
    $stmt->execute([$staff_id]);

    header("Location: staff_attendance.php?success=checkout");
    exit;
}
?>
