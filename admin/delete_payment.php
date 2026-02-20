<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

if (isset($_GET['id'])) {
    $payment_id = $_GET['id'];

    // Delete payment
    $stmt = $pdo->prepare("DELETE FROM payments WHERE id = ?");
    $stmt->execute([$payment_id]);

    header("Location: payments.php?success=deleted");
    exit;
} else {
    header("Location: payments.php");
    exit;
}
?>
