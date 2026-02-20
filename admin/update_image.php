<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id'])) {
    try {
        $id = $_POST['id'];
        $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING);
        $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING) ?: null;
        $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING) ?: null;

        $stmt = $pdo->prepare("UPDATE gym_gallery SET title = :title, category = :category, description = :description WHERE id = :id");
        $stmt->execute([
            ':title' => $title,
            ':category' => $category,
            ':description' => $description,
            ':id' => $id
        ]);

        header("Location: gallery.php?success=Image updated successfully!");
        exit;
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
} else {
    die("Invalid request!");
}
