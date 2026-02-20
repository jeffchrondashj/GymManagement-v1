<?php
session_start();
require 'db.php'; // Database connection

// Ensure staff is logged in
if (!isset($_SESSION['staff_id'])) {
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

        // Fetch member_id before updating
        $stmt = $pdo->prepare("SELECT member_id FROM attendance WHERE id = :id AND status = 'Checked In'");
        $stmt->execute([':id' => $id]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$member) {
            $_SESSION['error'] = "No active check-in found for this record!";
            $pdo->rollBack();
            header("Location: attendance.php");
            exit;
        }

        $member_id = $member['member_id'];

        // Update checkout time
        $stmt = $pdo->prepare("UPDATE attendance SET checkout_time = NOW(), status = 'Checked Out' 
                              WHERE id = :id AND status = 'Checked In'");
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            // Log the checkout action
            $logStmt = $pdo->prepare("INSERT INTO activity_logs (staff_id, action, details) 
                                      VALUES (:staff_id, 'Check-Out', :details)");
            $logStmt->execute([
                ':staff_id' => $_SESSION['staff_id'],
                ':details' => "Checked out member ID: $member_id"
            ]);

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
} else {
    $_SESSION['error'] = "Invalid request!";
}

header("Location: attendance.php");
exit;
?>
