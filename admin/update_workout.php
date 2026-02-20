<?php
include('../config/db_connect.php');

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $query = "SELECT * FROM workouts WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $workout = $result->fetch_assoc();
} else {
    echo "Invalid request.";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Workout</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <h2>Edit Workout Plan</h2>
    <form action="update_workout_process.php" method="POST">
        <input type="hidden" name="id" value="<?php echo $workout['id']; ?>">
        
        <label>Workout Name:</label>
        <input type="text" name="workout_name" value="<?php echo $workout['workout_name']; ?>" required>

        <label>Workout Type:</label>
        <select name="workout_type">
            <option value="Cardio" <?php if ($workout['workout_type'] == 'Cardio') echo 'selected'; ?>>Cardio</option>
            <option value="Strength" <?php if ($workout['workout_type'] == 'Strength') echo 'selected'; ?>>Strength</option>
            <option value="Flexibility" <?php if ($workout['workout_type'] == 'Flexibility') echo 'selected'; ?>>Flexibility</option>
            <option value="Balance" <?php if ($workout['workout_type'] == 'Balance') echo 'selected'; ?>>Balance</option>
        </select>

        <label>Duration (min):</label>
        <input type="number" name="duration" value="<?php echo $workout['duration']; ?>" required>

        <label>Schedule Date:</label>
        <input type="date" name="schedule_date" value="<?php echo $workout['schedule_date']; ?>" required>

        <label>Status:</label>
        <select name="status">
            <option value="Pending" <?php if ($workout['status'] == 'Pending') echo 'selected'; ?>>Pending</option>
            <option value="Completed" <?php if ($workout['status'] == 'Completed') echo 'selected'; ?>>Completed</option>
        </select>

        <label>Notes:</label>
        <textarea name="notes"><?php echo $workout['notes']; ?></textarea>

        <button type="submit" name="update">Update</button>
    </form>
</body>
</html>
