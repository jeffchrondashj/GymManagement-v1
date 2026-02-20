<?php
require 'db.php'; // Database connection
session_start();

header('Content-Type: application/json'); // Ensure JSON response

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }

    // Validate input
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $question = isset($_POST['question']) ? trim($_POST['question']) : '';
    $answer = isset($_POST['answer']) ? trim($_POST['answer']) : '';

    if ($id <= 0 || empty($question) || empty($answer)) {
        echo json_encode(['success' => false, 'message' => 'Invalid input data']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE faqs SET question = :question, answer = :answer WHERE id = :id");
        $stmt->execute([
            ':question' => $question,
            ':answer' => $answer,
            ':id' => $id
        ]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'FAQ updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No changes were made']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating FAQ: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
