<?php
session_start();
require '../db.php';

if (!isset($_SESSION['member_id'])) {
    header("Location: ../login.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Fetch progress records
$query = "SELECT * FROM progress WHERE member_id = ? ";
$params = [$member_id];

if (!empty($start_date) && !empty($end_date)) {
    $query .= "AND DATE(recorded_at) BETWEEN ? AND ? ";
    $params[] = $start_date;
    $params[] = $end_date;
}

$query .= " ORDER BY recorded_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$progressRecords = $stmt->fetchAll();

// Handle Progress Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_progress'])) {
    $weight = $_POST['weight'];
    $bmi = $_POST['bmi'];
    $workout_hours = $_POST['workout_hours'];
    $recorded_at = date('Y-m-d H:i:s');

    if (!empty($weight) && !empty($bmi) && !empty($workout_hours)) {
        $insert = $pdo->prepare("INSERT INTO progress (member_id, weight, bmi, workout_hours, recorded_at) VALUES (?, ?, ?, ?, ?)");
        $insert->execute([$member_id, $weight, $bmi, $workout_hours, $recorded_at]);

        $_SESSION['success'] = "✅ Progress added successfully!";
        header("Location: my_progress.php");
        exit;
    } else {
        $_SESSION['error'] = "⚠️ Please fill all fields!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Progress</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          integrity="sha384-rbsA4hKNJ+7eJ1ua5TfKEqzQlYq0+MSwOU0J1L1ymk6LBQZ7bA7iU3l+zuI5t9CX" crossorigin="anonymous"
          onerror="this.onerror=null;this.href='assets/css/bootstrap.min.css';">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>My Progress</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <!-- Add Progress Button -->
    <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addProgressModal">➕ Add Progress</button>

    <!-- Date Filter -->
    <form method="GET" class="row mb-3">
        <div class="col-md-5">
            <label>Start Date:</label>
            <input type="date" name="start_date" class="form-control" value="<?= $start_date ?>">
        </div>
        <div class="col-md-5">
            <label>End Date:</label>
            <input type="date" name="end_date" class="form-control" value="<?= $end_date ?>">
        </div>
        <div class="col-md-2 mt-4">
            <button type="submit" class="btn btn-primary">Filter</button>
        </div>
    </form>

    <?php if ($progressRecords): ?>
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
                        <td><?= $p['weight'] ?? 'N/A' ?></td>
                        <td><?= $p['bmi'] ?? 'N/A' ?></td>
                        <td><?= $p['workout_hours'] ?? 'N/A' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Progress Chart -->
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
                            data: [<?php foreach ($progressRecords as $p) { echo $p['weight'] ?? '0,'; } ?>],
                            borderColor: "blue",
                            fill: false
                        },
                        {
                            label: "BMI",
                            data: [<?php foreach ($progressRecords as $p) { echo $p['bmi'] ?? '0,'; } ?>],
                            borderColor: "green",
                            fill: false
                        },
                        {
                            label: "Workout Hours",
                            data: [<?php foreach ($progressRecords as $p) { echo $p['workout_hours'] ?? '0,'; } ?>],
                            borderColor: "red",
                            fill: false
                        }
                    ]
                }
            });
        </script>

    <?php else: ?>
        <p>No progress records found. Start tracking your fitness journey!</p>
    <?php endif; ?>

</div>

<!-- Add Progress Modal -->
<div class="modal fade" id="addProgressModal" tabindex="-1" aria-labelledby="addProgressModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addProgressModalLabel">➕ Add Progress</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Weight (kg)</label>
                        <input type="number" step="0.1" name="weight" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>BMI</label>
                        <input type="number" step="0.1" name="bmi" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Workout Hours</label>
                        <input type="number" step="0.1" name="workout_hours" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_progress" class="btn btn-primary">Save Progress</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Bootstrap JS with Fallback -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-4oVY+vQGLgFO8zOizYlO4EwLSQwuc6ddlfpUta2lmDY56hOsIu4h+Ph3G7A4U3mS" 
            crossorigin="anonymous"
            onerror="this.onerror=null;this.src='assets/js/bootstrap.bundle.min.js';">
    </script>
</body>
</html>
