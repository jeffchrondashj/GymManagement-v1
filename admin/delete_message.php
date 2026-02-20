<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM contact_us WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        header("Location: messages.php?success=Message deleted");
    } catch (PDOException $e) {
        header("Location: messages.php?error=Delete failed");
    }
    exit;
}

header("Location: messages.php");
exit;