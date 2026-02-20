<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['member_id'])) {
    die("Invalid request.");
}

$member_id = $_GET['member_id'];

// Fetch member details
$member_stmt = $pdo->prepare("SELECT name FROM members WHERE id = ?");
$member_stmt->execute([$member_id]);
$member = $member_stmt->fetch();

if (!$member) {
    die("Member not found.");
}

// Fetch progress records
$stmt = $pdo->prepare("SELECT * FROM progress WHERE member_id = ? ORDER BY recorded_at ASC");
$stmt->execute([$member_id]);
$progressRecords = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title><?= htmlspecialchars($member['name']) ?>'s Progress</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="container mt-4">
    <h2>📊 Progress for <?= htmlspecialchars($member['name']) ?></h2>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Date</th>
                <th>Weight (kg)</th>
                <th>Body Fat (%)</th>
                <th>Muscle Mass (%)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($progressRecords as $progress): ?>
                <tr>
                    <td><?= date("F d, Y", strtotime($progress['recorded_at'])) ?></td>
                    <td><?= htmlspecialchars($progress['weight']) ?></td>
                    <td><?= htmlspecialchars($progress['body_fat']) ?></td>
                    <td><?= htmlspecialchars($progress['muscle_mass']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Chart.js Progress Chart -->
    <canvas id="progressChart"></canvas>

    <script>
        var ctx = document.getElementById('progressChart').getContext('2d');
        var progressChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [<?php foreach ($progressRecords as $p) { echo '"' . date("M d", strtotime($p['recorded_at'])) . '",'; } ?>],
                datasets: [
                    {
                        label: 'Weight (kg)',
                        data: [<?php foreach ($progressRecords as $p) { echo $p['weight'] . ','; } ?>],
                        borderColor: 'blue',
                        fill: false
                    },
                    {
                        label: 'Body Fat (%)',
                        data: [<?php foreach ($progressRecords as $p) { echo $p['body_fat'] . ','; } ?>],
                        borderColor: 'red',
                        fill: false
                    },
                    {
                        label: 'Muscle Mass (%)',
                        data: [<?php foreach ($progressRecords as $p) { echo $p['muscle_mass'] . ','; } ?>],
                        borderColor: 'green',
                        fill: false
                    }
                ]
            }
        });
    </script>

    <a href="progress.php" class="btn btn-secondary mt-3">🔙 Back</a>
</div>

</body>
</html>
