<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$selected_member_id = isset($_GET['member_id']) ? (int) $_GET['member_id'] : 0;

// Fetch all members
$stmt = $pdo->query("SELECT id, firstname, lastname, generation_title FROM members ORDER BY firstname ASC");
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch progress records and member info if a member is selected
$progressRecords = [];
$memberName = "";
if ($selected_member_id) {
    $stmt = $pdo->prepare("SELECT * FROM progress WHERE member_id = ? ORDER BY recorded_at DESC");
    $stmt->execute([$selected_member_id]);
    $progressRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT firstname, lastname, generation_title FROM members WHERE id = ?");
    $stmt->execute([$selected_member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($member) {
        $memberName = htmlspecialchars($member['firstname'] . ' ' . $member['lastname']);
        if (!empty($member['generation_title'])) {
            $memberName .= ' (' . htmlspecialchars($member['generation_title']) . ')';
        }
    } else {
        $memberName = "Unknown Member";
    }
}

// Handle new progress entry
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_progress'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed.");
    }

    $member_id = (int) $_POST['member_id'];
    $weight = filter_var($_POST['weight'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $bmi = filter_var($_POST['bmi'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $workout_hours = filter_var($_POST['workout_hours'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);

    $stmt = $pdo->prepare("INSERT INTO progress (member_id, weight, bmi, workout_hours, recorded_at)
                          VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$member_id, $weight, $bmi, $workout_hours]);

    header("Location: progress.php?member_id=" . $member_id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Member Progress</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2 class="mb-4">Member Progress</h2>

    <!-- Select Member -->
    <form method="GET" class="mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-8">
                <label for="memberSelect" class="form-label">Select Member:</label>
                <select name="member_id" id="memberSelect" class="form-select">
                    <option value="">-- Select Member --</option>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= ($m['id'] == $selected_member_id) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['firstname'] . ' ' . $m['lastname'] .
                                (!empty($m['generation_title']) ? ' (' . $m['generation_title'] . ')' : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">View Progress</button>
            </div>
        </div>
    </form>

    <?php if ($selected_member_id): ?>
        <h4 class="mb-3">Progress Data for <?= htmlspecialchars($memberName) ?></h4>

        <!-- Progress Table -->
        <div class="table-responsive mb-4">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Date</th>
                        <th>Weight (kg)</th>
                        <th>BMI</th>
                        <th>Workout Hours</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($progressRecords) > 0): ?>
                        <?php foreach ($progressRecords as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($p['recorded_at']))) ?></td>
                                <td><?= htmlspecialchars($p['weight'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($p['bmi'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($p['workout_hours'] ?? 'N/A') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center text-muted">No progress records found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Bar Chart -->
        <?php if (count($progressRecords) > 0): ?>
            <div class="card">
                <div class="card-body">
                    <canvas id="progressChart"></canvas>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="alert alert-info" role="alert">
            Please select a member to view their progress data.
        </div>
    <?php endif; ?>
</div>

<script>
$(document).ready(function() {
    $('#memberSelect').select2({
        placeholder: "Search for a member...",
        allowClear: true,
        width: '100%',
        dropdownAutoWidth: true,
        minimumResultsForSearch: 1,
        theme: 'bootstrap4',
        language: {
            noResults: function() {
                return "No members found";
            }
        }
    });

    <?php if ($selected_member_id): ?>
        $('#memberSelect').val(<?= $selected_member_id ?>).trigger('change');
    <?php endif; ?>

    <?php if (count($progressRecords) > 0): ?>
        const ctx = document.getElementById('progressChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [<?= implode(',', array_map(fn($p) => '"'.addslashes($p['recorded_at']).'"', $progressRecords)) ?>],
                datasets: [
                    {
                        label: 'Weight (kg)',
                        data: [<?= implode(',', array_map(fn($p) => $p['weight'] ?? 'null', $progressRecords)) ?>],
                        backgroundColor: 'rgba(54, 162, 235, 0.6)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1
                    },
                    {
                        label: 'BMI',
                        data: [<?= implode(',', array_map(fn($p) => $p['bmi'] ?? 'null', $progressRecords)) ?>],
                        backgroundColor: 'rgba(75, 192, 192, 0.6)',
                        borderColor: 'rgba(75, 192, 192, 1)',
                        borderWidth: 1
                    },
                    {
                        label: 'Workout Hours',
                        data: [<?= implode(',', array_map(fn($p) => $p['workout_hours'] ?? 'null', $progressRecords)) ?>],
                        backgroundColor: 'rgba(255, 99, 132, 0.6)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true },
                    x: { ticks: { maxRotation: 45, minRotation: 45 } }
                },
                plugins: {
                    legend: { position: 'top' }
                }
            }
        });
    <?php endif; ?>
});
</script>


<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>