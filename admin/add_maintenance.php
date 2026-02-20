<?php
session_start(); // Start the session to manage user data and success messages
include 'db.php'; // Include the database connection file (assumes PDO is configured)

if ($_SERVER["REQUEST_METHOD"] == "POST") { // Check if the request is a POST submission
    // Sanitize and validate inputs
    $equipment_id = filter_input(INPUT_POST, 'equipment_id', FILTER_VALIDATE_INT); // Ensure equipment_id is an integer
    $date = !empty($_POST['date']) ? trim($_POST['date']) : null; // Trim date and set to null if empty
    $performed_by = filter_input(INPUT_POST, 'performed_by', FILTER_SANITIZE_STRING); // Sanitize performed_by
    $details = filter_input(INPUT_POST, 'details', FILTER_SANITIZE_STRING); // Sanitize details

    // Server-side validation
    if ($equipment_id === false || $equipment_id <= 0) { // Check if equipment_id is a valid positive integer
        $_SESSION['error'] = "Invalid equipment ID.";
        header("Location: equipment.php"); // Redirect back with error
        exit;
    }

    if (empty($date) || !DateTime::createFromFormat('Y-m-d', $date)) { // Validate date format (Y-m-d)
        $_SESSION['error'] = "A valid maintenance date is required.";
        header("Location: equipment.php");
        exit;
    }

    if (empty($performed_by) || strlen($performed_by) > 100) { // Ensure performed_by is provided and not too long
        $_SESSION['error'] = "Performed by is required and must be less than 100 characters.";
        header("Location: equipment.php");
        exit;
    }

    if (empty($details) || strlen($details) > 1000) { // Ensure details are provided and within reasonable length
        $_SESSION['error'] = "Details are required and must be less than 1000 characters.";
        header("Location: equipment.php");
        exit;
    }

    // Check if equipment_id exists in the equipment table
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM equipment WHERE id = ?");
    $checkStmt->execute([$equipment_id]);
    if ($checkStmt->fetchColumn() == 0) { // If no matching equipment found
        $_SESSION['error'] = "Equipment ID does not exist.";
        header("Location: equipment.php");
        exit;
    }

    try {
        // Insert maintenance record into the maintenance table
        $stmt = $pdo->prepare("INSERT INTO maintenance (equipment_id, date, performed_by, details) VALUES (?, ?, ?, ?)");
        $stmt->execute([$equipment_id, $date, $performed_by, $details]);

        // Update the last_maintenance date in the equipment table
        $updateStmt = $pdo->prepare("UPDATE equipment SET last_maintenance = ? WHERE id = ?");
        $updateStmt->execute([$date, $equipment_id]);

        $_SESSION['success'] = "Maintenance record added successfully!"; // Set success message in session
        header("Location: equipment.php"); // Redirect to equipment page
        exit;
    } catch (PDOException $e) { // Catch database-related errors
        $_SESSION['error'] = "Database error: " . $e->getMessage(); // Store error message
        header("Location: equipment.php");
        exit;
    }
}
?>