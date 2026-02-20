<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: hero_manage.php");
    exit;
}

if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['error_message'] = "Invalid CSRF token";
    header("Location: hero_manage.php");
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['error_message'] = "Invalid slide ID";
    header("Location: hero_manage.php");
    exit;
}

try {
    // Get image path to delete file
    $stmt = $pdo->prepare("SELECT image FROM hero_carousel WHERE id = ?");
    $stmt->execute([$id]);
    $slide = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Delete from database
    $stmt = $pdo->prepare("DELETE FROM hero_carousel WHERE id = ?");
    if ($stmt->execute([$id]) && $stmt->rowCount() > 0) {
        // Delete image file if exists
        if ($slide && !empty($slide['image']) && file_exists("../" . $slide['image'])) {
            unlink("../" . $slide['image']);
        }
        $_SESSION['success_message'] = "Slide deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Slide not found";
    }
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Failed to delete slide: " . $e->getMessage();
}

header("Location: hero_manage.php");
exit;