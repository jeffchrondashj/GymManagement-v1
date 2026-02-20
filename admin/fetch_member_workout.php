<?php
include('../db.php');

if (!isset($_GET['member_id'])) {
    die("Invalid request.");
}

$member_id = $_GET['member_id'];

$query = "SELECT workout_name, workout_type, duration, schedule_date, status, notes 
          FROM workouts 
          WHERE member_id = ? 
          ORDER BY schedule_date ASC";

$stmt = $pdo->prepare($query);
$stmt->execute([$member_id]);
$workouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$workouts) {
    echo "<p class='text-center'>No workout plan found.</p>";
    exit();
}
?>

<table class="table table-bordered">
    <thead>
        <tr>
            <th>Workout Name</th>
            <th>Type</th>
            <th>Duration</th>
            <th>Date</th>
            <th>Status</th>
            <th>Notes</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($workouts as $workout): ?>
        <tr>
            <td><?= htmlspecialchars($workout['workout_name']); ?></td>
            <td><?= htmlspecialchars($workout['workout_type']); ?></td>
            <td><?= htmlspecialchars($workout['duration']); ?> mins</td>
            <td><?= htmlspecialchars($workout['schedule_date']); ?></td>
            <td><?= htmlspecialchars($workout['status']); ?></td>
            <td><?= htmlspecialchars($workout['notes']); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
