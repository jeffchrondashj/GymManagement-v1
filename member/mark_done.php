<?php
session_start();
include('../db.php'); // Database connection

if (isset($_GET['id'])) {
    $workout_id = $_GET['id'];

    $query = "UPDATE workouts SET status = 'Completed' WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$workout_id]);

    $_SESSION['success'] = "Workout marked as completed!";
}

header("Location: my_workout.php");
exit();
?>
