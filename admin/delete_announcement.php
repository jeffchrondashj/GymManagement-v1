<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Fetch the deleted announcement for logging
    $stmt = $pdo->prepare("SELECT title FROM announcements WHERE id = ?");
    $stmt->execute([$id]);
    $announcement = $stmt->fetch();

    if ($announcement) {
        // Delete announcement
        $deleteStmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
        $deleteStmt->execute([$id]);

        // Log activity
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, action, details) VALUES (?, 'Deleted Announcement', ?)");
        $logStmt->execute([$_SESSION['admin_id'], "Deleted announcement: " . $announcement['title']]);

        $_SESSION['success'] = "Announcement deleted successfully.";
    }
}

header("Location: manage_announcements.php");
exit;
?>
