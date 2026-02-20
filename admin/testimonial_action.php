<?php
require 'db.php'; // Database connection
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}
if (!isset($_GET['id']) || !isset($_GET['action'])) {
    die("Invalid request.");
}

$id = intval($_GET['id']);
$action = $_GET['action'];
$admin_id = $_SESSION['admin_id']; // Assuming admin ID is stored in session

try {
    if ($action == 'approve') {
        $stmt = $pdo->prepare("UPDATE testimonials SET status = 'approved', approved_by = ? WHERE id = ?");
        $stmt->execute([$admin_id, $id]);
    } elseif ($action == 'reject') {
        $stmt = $pdo->prepare("UPDATE testimonials SET status = 'rejected', approved_by = ? WHERE id = ?");
        $stmt->execute([$admin_id, $id]);
    } elseif ($action == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
        $stmt->execute([$id]);
    } else {
        die("Invalid action.");
    }
    header("Location: admin_testimonials.php");
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
