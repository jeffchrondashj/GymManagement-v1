<?php
session_start();
include('../db.php'); // Database connection

// Fetch members with workout plans
$query = "SELECT w.id, m.name AS member_name, w.workout_name, w.workout_type, w.duration, w.schedule_date, w.status, w.notes 
          FROM workouts w
          JOIN members m ON w.member_id = m.id
          ORDER BY w.schedule_date ASC";

$stmt = $conn->prepare($query);
$stmt->execute();
$workouts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Members' Workout Plans</title>
    <link rel="stylesheet" href="../assets/css/style.css"> <!-- Adjust CSS path -->
</head>
<body>
    <h2>Members' Workout Plans</h2>
    <table border="1">
        <tr>
            <th>Member</th>
            <th>Workout</th>
            <th>Type</th>
            <th>Duration (min)</th>
            <th>Schedule Date</th>
            <th>Status</th>
            <th>Notes</th>
            <th>Actions</th>
        </tr>
        <?php if (!empty($workouts)): ?>
            <?php foreach ($workouts as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['member_name']); ?></td>
                    <td><?= htmlspecialchars($row['workout_name']); ?></td>
                    <td><?= htmlspecialchars($row['workout_type']); ?></td>
                    <td><?= htmlspecialchars($row['duration']); ?></td>
                    <td><?= date("M d, Y", strtotime($row['schedule_date'])); ?></td>
                    <td><?= htmlspecialchars($row['status']); ?></td>
                    <td><?= htmlspecialchars($row['notes']); ?></td>
                    <td>
                        <a href="update_workout.php?id=<?= $row['id']; ?>">Edit</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="8">No workout plans available.</td></tr>
        <?php endif; ?>
    </table>
</body>
</html>
