<?php
session_start();
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $staff_id = $_POST['staff_id'];

    // Update checkout time and status
    $stmt = $pdo->prepare("UPDATE staff_attendance SET checkout_time = NOW(), status = 'Checked Out' WHERE staff_id = ? AND checkout_time IS NULL");
    $stmt->execute([$staff_id]);

    // Log the activity
    $admin_id = $_SESSION['admin_id'] ?? null; // Assuming admin ID is stored in session
    $ip_address = $_SERVER['REMOTE_ADDR']; 
    $action = "Staff Checkout";
    $details = "Staff ID $staff_id checked out.";

    $log_stmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, staff_id, member_id, action, details, timestamp) VALUES (?, ?, NULL, ?, ?, NOW())");
    $log_stmt->execute([$admin_id, $staff_id, $action, $details]);

    header("Location: staff_attendance.php?success=checkout");
    exit;
}
?>
