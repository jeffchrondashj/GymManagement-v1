<?php
session_start();
include '../db.php';

// Ensure the user is logged in (Admin or Staff)
if (!isset($_SESSION['staff_id']) && !isset($_SESSION['admin_id'])) { 
    header("Location: ../index.php");
    exit;
}

// Check if payment ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Invalid payment ID.";
    header("Location: payments.php");
    exit;
}

$payment_id = $_GET['id'];

// Update the payment status to "Paid"
$query = "UPDATE payments SET status = 'Paid' WHERE id = ?";
$stmt = $pdo->prepare($query);
if ($stmt->execute([$payment_id])) {
    $_SESSION['success'] = "Payment marked as Paid successfully.";
} else {
    $_SESSION['error'] = "Failed to update payment status.";
}

header("Location: payments.php");
exit;
?>
