<?php
session_start();
include 'db.php';

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $member_id = $_POST['member_id'];
    
    try {
        // Check if member is already checked in
        $stmtCheck = $pdo->prepare("SELECT id FROM attendance WHERE member_id = ? AND status = 'Checked In'");
        $stmtCheck->execute([$member_id]);
        
        if ($stmtCheck->rowCount() > 0) {
            $_SESSION['error'] = "Member is already checked in.";
        } else {
            // Insert new check-in record
            $stmt = $pdo->prepare("INSERT INTO attendance (member_id, checkin_time, status) VALUES (?, NOW(), 'Checked In')");
            $stmt->execute([$member_id]);
            $_SESSION['success'] = "Member checked in successfully.";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
}

header("Location: attendance.php");
exit;
