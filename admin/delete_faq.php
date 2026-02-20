<?php
require 'db.php'; // Database connection
session_start();

header('Content-Type: application/json'); // Ensure JSON response

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }

    // Validate and sanitize input
    $faq_id = isset($_POST['id']) ? intval($_POST['id']) : 0;

    if ($faq_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid FAQ ID']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM faqs WHERE id = :id");
        $stmt->execute([':id' => $faq_id]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'FAQ deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'FAQ not found or already deleted']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error deleting FAQ: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
