<?php
session_start();
include('../db.php'); // Database connection

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_workout'])) {
    $member_id = $_POST['member_id'];
    $workout_name = trim($_POST['workout_name']);
    $workout_type = $_POST['workout_type'];
    $duration = intval($_POST['duration']);
    $schedule_date = $_POST['schedule_date'];
    $notes = trim($_POST['notes']);
    $status = "Pending"; // Default status

    // Validate input
    if (empty($workout_name) || empty($workout_type) || $duration < 1 || empty($schedule_date)) {
        $_SESSION['error'] = "Please fill in all required fields!";
        header("Location: my_workouts.php");
        exit();
    }

    try {
        $query = "INSERT INTO workouts (member_id, workout_name, workout_type, duration, schedule_date, status, notes) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$member_id, $workout_name, $workout_type, $duration, $schedule_date, $status, $notes]);

        $_SESSION['success'] = "Workout added successfully!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
}

header("Location: my_workout.php");
exit();
?>
