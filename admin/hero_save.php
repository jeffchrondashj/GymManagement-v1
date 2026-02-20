<?php
session_start();
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error_message'] = "Invalid CSRF token.";
        header("Location: hero_manage.php");
        exit;
    }

    // Get Form Data
    $id = $_POST['id'] ?? null;
    $title = $_POST['title'];
    $subtitle = $_POST['subtitle'];
    $button_text = $_POST['button_text'];
    $button_link = $_POST['button_link'];

    // Image Upload Handling
    $imagePath = null;
    if (!empty($_FILES['image']['name'])) {
        $targetDir = "../uploads/";
        $fileName = basename($_FILES["image"]["name"]);
        $targetFilePath = $targetDir . time() . "_" . $fileName; // Unique filename

        // Allowed file types
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);

        if (in_array(strtolower($fileType), $allowedTypes)) {
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $targetFilePath)) {
                $imagePath = "uploads/" . time() . "_" . $fileName;
            } else {
                $_SESSION['error_message'] = "Error uploading file.";
                header("Location: hero_manage.php");
                exit;
            }
        } else {
            $_SESSION['error_message'] = "Invalid file type. Only JPG, JPEG, PNG, and GIF allowed.";
            header("Location: hero_manage.php");
            exit;
        }
    }

    try {
        if ($id) {
            // Update Slide
            $stmt = $pdo->prepare("UPDATE hero_carousel SET title=?, subtitle=?, button_text=?, button_link=?, image=COALESCE(?, image) WHERE id=?");
            $stmt->execute([$title, $subtitle, $button_text, $button_link, $imagePath, $id]);
            $_SESSION['success_message'] = "Slide updated successfully!";
        } else {
            // Insert New Slide
            $stmt = $pdo->prepare("INSERT INTO hero_carousel (title, subtitle, button_text, button_link, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $subtitle, $button_text, $button_link, $imagePath]);
            $_SESSION['success_message'] = "Slide added successfully!";
        }
        header("Location: hero_manage.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        header("Location: hero_manage.php");
        exit;
    }
}
?>
