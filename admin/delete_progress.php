<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Invalid request.");
}

$progress_id = $_GET['id'];

// Delete the progress record
$stmt = $pdo->prepare("DELETE FROM progress WHERE id = ?");
$stmt->execute([$progress_id]);

header("Location: progress.php");
exit;
?>
