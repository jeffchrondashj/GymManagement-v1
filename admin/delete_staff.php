<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id']) || !isset($_GET['id'])) {
    header("Location: staff.php");
    exit;
}

$id = $_GET['id'];
$stmt = $pdo->prepare("DELETE FROM staff WHERE id = ?");
$stmt->execute([$id]);

header("Location: staff.php?success=deleted");
exit;
?>
