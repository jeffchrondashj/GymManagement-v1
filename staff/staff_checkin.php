<?php
session_start();
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $staff_id = $_POST['staff_id'];

    $stmt = $pdo->prepare("INSERT INTO staff_attendance (staff_id, checkin_time, status) VALUES (?, NOW(), 'Checked In')");
    $stmt->execute([$staff_id]);

    header("Location: staff_attendance.php?success=checkin");
    exit;
}
?>
