<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Get all members for dropdown selection
$members = $pdo->query("SELECT id, name FROM members ORDER BY name ASC")->fetchAll();

// Get selected member ID
$selected_member_id = isset($_GET['member_id']) ? $_GET['member_id'] : 0;

// Fetch progress records for selected member
if ($selected_member_id) {
    $stmt = $pdo->prepare("SELECT * FROM progress WHERE member_id = ? ORDER BY recorded_at DESC");
    $stmt->execute([$selected_member_id]);
    $progressRecords = $stmt->fetchAll();
} else {
    $progressRecords = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member Progress Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>Member Progress Report</h2>

    <!-- Filter by Member -->
    <form method="GET" class="mb-3">
        <label>Select Member:</label>
        <select name="member_id" class="form-select w-25 d-inline-block">
            <option value="0">-- Select Member --</option>
            <?php foreach ($members as $m): ?>
                <option value="<?= $m['id'] ?>" <?= $selected_member_id == $m['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($m['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">View Report</button>
    </form>

    <?php if ($selected_member_id): ?>
        <h4>Progress Data for <?= htmlspecialchars($members[array_search($selected_member_id, array_column($members, 'id'))]['name']) ?></h4>

        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Date</th>
                    <th>Weight (kg)</th>
                    <th>BMI</th>
                    <th>Workout Hours</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($progressRecords as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['recorded_at']) ?></td>
                        <td><?= isset($p['weight']) ? $p['weight'] : 'N/A' ?></td>
                        <td><?= isset($p['bmi']) ? $p['bmi'] : 'N/A' ?></td>
                        <td><?= isset($p['workout_hours']) ? $p['workout_hours'] : 'N/A' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Chart -->
        <canvas id="progressChart"></canvas>

        <script>
            var ctx = document.getElementById('progressChart').getContext('2d');
            var chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [<?php foreach ($progressRecords as $p) { echo '"' . $p['recorded_at'] . '",'; } ?>],
                    datasets: [
                        {
                            label: "Weight (kg)",
                            data: [<?php foreach ($progressRecords as $p) { echo isset($p['weight']) ? $p['weight'] . ',' : '0,'; } ?>],
                            borderColor: "blue",
                            fill: false
                        },
                        {
                            label: "BMI",
                            data: [<?php foreach ($progressRecords as $p) { echo isset($p['bmi']) ? $p['bmi'] . ',' : '0,'; } ?>],
                            borderColor: "green",
                            fill: false
                        },
                        {
                            label: "Workout Hours",
                            data: [<?php foreach ($progressRecords as $p) { echo isset($p['workout_hours']) ? $p['workout_hours'] . ',' : '0,'; } ?>],
                            borderColor: "red",
                            fill: false
                        }
                    ]
                }
            });
        </script>

    <?php else: ?>
        <p>Please select a member to view progress.</p>
    <?php endif; ?>

</div>
</body>
</html>
        