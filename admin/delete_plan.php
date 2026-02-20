<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Check if plan ID is provided
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $plan_id = $_GET['id'];

    try {
        // Check if the plan exists
        $stmt = $pdo->prepare("SELECT * FROM membership_plans WHERE id = ?");
        $stmt->execute([$plan_id]);
        $plan = $stmt->fetch();

        if ($plan) {
            // Delete the plan
            $stmt = $pdo->prepare("DELETE FROM membership_plans WHERE id = ?");
            $stmt->execute([$plan_id]);

            // Redirect with success message
            header("Location: plans.php?success=deleted");
            exit;
        } else {
            // Redirect with error if plan not found
            header("Location: plans.php?error=notfound");
            exit;
        }
    } catch (PDOException $e) {
        die("Error deleting plan: " . $e->getMessage());
    }
} else {
    // Redirect if ID is invalid
    header("Location: plans.php?error=invalid");
    exit;
}
?>
