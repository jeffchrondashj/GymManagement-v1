<?php
session_start();
include '../db.php';

if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM equipment WHERE id = ?");
    $stmt->execute([$_GET['id']]);
}

header("Location: equipment.php");
exit;
?>
