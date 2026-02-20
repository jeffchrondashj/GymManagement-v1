<?php
require_once 'db.php';
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(["status" => "error", "message" => "Invalid CSRF token"]);
    exit;
}

// Validate ID
if (!isset($_POST['delete_id']) || !is_numeric($_POST['delete_id'])) {
    echo json_encode(["status" => "error", "message" => "Invalid ID"]);
    exit;
}

$id = $_POST['delete_id'];

try {
    $stmt = $pdo->prepare("DELETE FROM landing_membership_plans WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(["status" => "success", "message" => "Plan deleted successfully"]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
}
?>
