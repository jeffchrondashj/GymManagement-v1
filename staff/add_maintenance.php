<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $equipment_id = $_POST['equipment_id'];
    $date = $_POST['date'];
    $performed_by = $_POST['performed_by'];
    $details = $_POST['details'];

    $stmt = $pdo->prepare("INSERT INTO maintenance (equipment_id, date, performed_by, details) VALUES (?, ?, ?, ?)");
    $stmt->execute([$equipment_id, $date, $performed_by, $details]);

    // Update last maintenance date in equipment table
    $updateStmt = $pdo->prepare("UPDATE equipment SET last_maintenance = ? WHERE id = ?");
    $updateStmt->execute([$date, $equipment_id]);

    $_SESSION['success'] = "Maintenance record added successfully!";
    header("Location: equipment.php");
    exit;
}
?>
