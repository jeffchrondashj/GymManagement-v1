<?php
include('../config/db_connect.php');

if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $workout_name = $_POST['workout_name'];
    $workout_type = $_POST['workout_type'];
    $duration = $_POST['duration'];
    $schedule_date = $_POST['schedule_date'];
    $status = $_POST['status'];
    $notes = $_POST['notes'];

    // Update the workout details
    $query = "UPDATE workouts SET workout_name=?, workout_type=?, duration=?, schedule_date=?, status=?, notes=? WHERE id=?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssisssi", $workout_name, $workout_type, $duration, $schedule_date, $status, $notes, $id);

    if ($stmt->execute()) {
        header("Location: members_workout.php?success=1");
        exit();
    } else {
        echo "Update failed.";
    }
}
?>
