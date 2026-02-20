<?php
require_once 'db.php';
session_start();
header('Content-Type: application/json');

// Allow only POST requests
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
if (!isset($_POST['edit_id']) || !filter_var($_POST['edit_id'], FILTER_VALIDATE_INT)) {
    echo json_encode(["status" => "error", "message" => "Invalid ID"]);
    exit;
}

// Sanitize and validate inputs
$id = intval($_POST['edit_id']);
$plan_name = trim($_POST['plan_name']);
$price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);
$description = trim($_POST['description']);
$status = trim($_POST['status']);

// Check if required fields are provided
if (empty($plan_name) || $price === false || empty($description) || !in_array($status, ['active', 'inactive'])) {
    echo json_encode(["status" => "error", "message" => "All fields are required and must be valid"]);
    exit;
}

try {
    // Prepare update statement
    $stmt = $pdo->prepare("UPDATE landing_membership_plans SET plan_name = ?, price = ?, description = ?, status = ? WHERE id = ?");
    $stmt->execute([$plan_name, $price, $description, $status, $id]);

    // Check if the update was successful
    if ($stmt->rowCount() > 0) {
        echo json_encode(["status" => "success", "message" => "Plan updated successfully"]);
    } else {
        echo json_encode(["status" => "error", "message" => "No changes made or plan not found"]);
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage()); // Log error for debugging
    echo json_encode(["status" => "error", "message" => "Database error, please try again"]);
}
?>
