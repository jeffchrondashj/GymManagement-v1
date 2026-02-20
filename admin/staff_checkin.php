<?php
session_start();
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $staff_id = $_POST['staff_id'];

    // Insert check-in record
    $stmt = $pdo->prepare("INSERT INTO staff_attendance (staff_id, checkin_time, status) VALUES (?, NOW(), 'Checked In')");
    $stmt->execute([$staff_id]);

    // Log the activity
    $admin_id = $_SESSION['admin_id'] ?? null; // Assuming admin ID is stored in session
    $action = "Staff Check-in";
    $details = "Staff ID $staff_id checked in.";

    $log_stmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, staff_id, member_id, action, details, timestamp) VALUES (?, ?, NULL, ?, ?, NOW())");
    $log_stmt->execute([$admin_id, $staff_id, $action, $details]);

    header("Location: staff_attendance.php?success=checkin");
    exit;
}
?>
