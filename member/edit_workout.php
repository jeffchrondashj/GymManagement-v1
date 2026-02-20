<?php
session_start();
include('../db.php'); // Database connection

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_workout'])) {
    $workout_id = $_POST['workout_id'];
    $workout_name = trim($_POST['workout_name']);
    $workout_type = $_POST['workout_type'];
    $duration = intval($_POST['duration']);
    $schedule_date = $_POST['schedule_date'];
    $notes = trim($_POST['notes']);

    $query = "UPDATE workouts SET workout_name = ?, workout_type = ?, duration = ?, schedule_date = ?, notes = ? WHERE id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$workout_name, $workout_type, $duration, $schedule_date, $notes, $workout_id]);

    $_SESSION['success'] = "Workout updated successfully!";
}

header("Location: my_workout.php");
exit();
?>
