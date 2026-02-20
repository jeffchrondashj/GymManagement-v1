<?php
require_once 'db.php';
session_start();
header('Content-Type: application/json');

// Ensure the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

// Validate CSRF token to prevent cross-site request forgery
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(["status" => "error", "message" => "Invalid CSRF token"]);
    exit;
}

// Trim and validate inputs
$plan_name = trim($_POST['plan_name'] ?? '');
$price = trim($_POST['price'] ?? '');
$description = trim($_POST['description'] ?? '');
$status = trim($_POST['status'] ?? '');

// Ensure all required fields are filled
if ($plan_name === '' || $price === '' || $description === '' || $status === '') {
    echo json_encode(["status" => "error", "message" => "All fields are required"]);
    exit;
}

// Ensure price is a valid positive number
if (!is_numeric($price) || floatval($price) <= 0) {
    echo json_encode(["status" => "error", "message" => "Price must be a valid positive number"]);
    exit;
}

try {
    // Prepare and execute the insert statement securely
    $stmt = $pdo->prepare("INSERT INTO landing_membership_plans (plan_name, price, description, status, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$plan_name, $price, $description, $status]);

    echo json_encode(["status" => "success", "message" => "Plan added successfully"]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database error: " . htmlspecialchars($e->getMessage())]);
}
?>
