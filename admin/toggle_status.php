<?php
session_start();
include '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['member_id'], $_POST['new_status'])) {
    $member_id = $_POST['member_id'];
    $new_status = $_POST['new_status'];

    try {
        $stmt = $pdo->prepare("UPDATE members SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $member_id]);

        $_SESSION['success'] = "Member status updated successfully!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating status: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Invalid request!";
}

// Redirect back to the members list
header("Location: members.php");
exit;
?>
