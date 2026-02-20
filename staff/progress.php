<?php
session_start();
include '../db.php';

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login.php");
    exit;
}

// Get selected member ID safely
$selected_member_id = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;

$progressRecords = [];
$memberFullName = "";

try {
    if ($selected_member_id > 0) {
        // Fetch progress records for selected member
        $stmt = $pdo->prepare("SELECT * FROM progress WHERE member_id = ? ORDER BY recorded_at DESC");
        $stmt->execute([$selected_member_id]);
        $progressRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get the selected member's full name with generation_title
        $stmt = $pdo->prepare("SELECT firstname, lastname, generation_title FROM members WHERE id = ?");
        $stmt->execute([$selected_member_id]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($member) {
            $memberFullName = trim($member['firstname'] . ' ' . $member['lastname'] . ' ' . ($member['generation_title'] ?? ''));
        } else {
            $memberFullName = "Unknown Member";
        }
    }

    // Handle new progress entry
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_progress'])) {
        $member_id = (int)$_POST['member_id'];
        $weight = (float)$_POST['weight'];
        $bmi = (float)$_POST['bmi'];
        $workout_hours = (float)$_POST['workout_hours'];

        // Validate input
        if ($member_id > 0 && $weight > 0 && $bmi >= 0 && $workout_hours >= 0) {
            $stmt = $pdo->prepare("INSERT INTO progress (member_id, weight, bmi, workout_hours, recorded_at) 
                                   VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$member_id, $weight, $bmi, $workout_hours]);

            // Redirect after successful insert
            header("Location: progress.php?member_id=" . $member_id);
            exit;
        } else {
            $error = "Invalid input. Please ensure all values are valid.";
        }
    }
} catch (PDOException $e) {
    die("<div class='alert alert-danger'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</div>");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Progress</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .table th, .table td { vertical-align: middle; }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>👥 Member Progress</h2>

    <!-- Display Errors -->
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Member Selection -->
    <form method="GET" class="mb-4">
        <div class="row align-items-end">
            <div class="col-md-6">
                <label for="member-search" class="form-label">Select Member:</label>
                <select name="member_id" id="member-search" class="form-select">
                    <?php if ($selected_member_id): ?>
                        <option value="<?= $selected_member_id ?>" selected><?= htmlspecialchars($memberFullName) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">View Progress</button>
            </div>
        </div>
    </form>

    <?php if ($selected_member_id > 0): ?>
        <h4>Progress Data for <?= htmlspecialchars($memberFullName) ?></h4>

        <!-- Progress Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>Date</th>
                        <th>Weight (kg)</th>
                        <th>BMI</th>
                        <th>Workout Hours</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($progressRecords)): ?>
                        <tr><td colspan="4" class="text-center">No progress records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($progressRecords as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['recorded_at']) ?></td>
                                <td><?= htmlspecialchars($p['weight']) ?: 'N/A' ?></td>
                                <td><?= htmlspecialchars($p['bmi']) ?: 'N/A' ?></td>
                                <td><?= htmlspecialchars($p['workout_hours']) ?: 'N/A' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Progress Chart -->
        <canvas id="progressChart" class="mt-4"></canvas>

        <script>
            var ctx = document.getElementById('progressChart').getContext('2d');
            var chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_column($progressRecords, 'recorded_at')) ?>,
                    datasets: [
                        {
                            label: "Weight (kg)",
                            data: <?= json_encode(array_column($progressRecords, 'weight')) ?>,
                            borderColor: "blue",
                            fill: false
                        },
                        {
                            label: "BMI",
                            data: <?= json_encode(array_column($progressRecords, 'bmi')) ?>,
                            borderColor: "green",
                            fill: false
                        },
                        {
                            label: "Workout Hours",
                            data: <?= json_encode(array_column($progressRecords, 'workout_hours')) ?>,
                            borderColor: "red",
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    scales: {
                        x: { title: { display: true, text: 'Date' } },
                        y: { title: { display: true, text: 'Value' } }
                    }
                }
            });
        </script>

        <!-- Add Progress Button -->
        <button class="btn btn-success mt-3" data-bs-toggle="modal" data-bs-target="#addProgressModal">➕ Add New Progress</button>

        <!-- Add Progress Modal -->
        <div class="modal fade" id="addProgressModal" tabindex="-1" aria-labelledby="addProgressModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addProgressModalLabel">Add New Progress for <?= htmlspecialchars($memberFullName) ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body">
                            <input type="hidden" name="member_id" value="<?= $selected_member_id ?>">

                            <div class="mb-3">
                                <label for="weight" class="form-label">Weight (kg):</label>
                                <input type="number" step="0.1" name="weight" id="weight" class="form-control" min="0" required>
                            </div>
                            <div class="mb-3">
                                <label for="bmi" class="form-label">BMI:</label>
                                <input type="number" step="0.1" name="bmi" id="bmi" class="form-control" min="0">
                            </div>
                            <div class="mb-3">
                                <label for="workout_hours" class="form-label">Workout Hours:</label>
                                <input type="number" step="0.1" name="workout_hours" id="workout_hours" class="form-control" min="0">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="add_progress" class="btn btn-success">Save Progress</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php else: ?>
        <p class="text-muted">Please select a member to view their progress.</p>
    <?php endif; ?>
</div>

<script>
$(document).ready(function() {
    $('#member-search').select2({
        placeholder: 'Search for a member...',
        allowClear: true,
        ajax: {
            url: 'fetch_members.php',
            dataType: 'json',
            delay: 250,
            data: function(params) { return { search: params.term }; },
            processResults: function(data) { return { results: data }; },
            cache: true
        }
    });
});
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>