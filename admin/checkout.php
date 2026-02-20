<?php
session_start();
require 'db.php'; // Database connection

// Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

// Validate CSRF token
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token']) && isset($_POST['id'])) {
    if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Invalid request token!";
        header("Location: attendance.php");
        exit;
    }

    $id = filter_var(trim($_POST['id']), FILTER_VALIDATE_INT);
    if ($id === false || $id <= 0) {
        $_SESSION['error'] = "Invalid attendance ID!";
        header("Location: attendance.php");
        exit;
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE attendance SET checkout_time = NOW(), status = 'Checked Out' 
                              WHERE id = :id AND status = 'Checked In'");
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() > 0) {
            $pdo->commit();
            $_SESSION['success'] = "Member checked out successfully!";
        } else {
            $pdo->rollBack();
            $_SESSION['error'] = "No active check-in found for this record!";
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error checking out member: " . $e->getMessage();
    }
    $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, action, details) VALUES (:admin_id, 'Check-Out', :details)");
$logStmt->execute([
    ':admin_id' => $_SESSION['admin_id'],
    ':details' => "Checked out member ID: $member_id"
]);

} else {
    $_SESSION['error'] = "Invalid request!";
}

header("Location: attendance.php");
exit;
?>