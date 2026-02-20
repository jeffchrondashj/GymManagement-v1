<?php
session_start();
require '../db.php';

if (!isset($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}

$member_id = $_SESSION['member_id'];

try {
    $stmt = $pdo->prepare("SELECT id, checkin_time, checkout_time, status, created_at FROM attendance WHERE member_id = ? ORDER BY created_at DESC");
    $stmt->execute([$member_id]);
    $attendanceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Group records by month and year
    $groupedRecords = [];
    foreach ($attendanceRecords as $record) {
        $date = new DateTime($record['created_at']);
        $monthYear = $date->format('Y-m');
        $groupedRecords[$monthYear][] = $record;
    }
} catch (PDOException $e) {
    die("❌ Error fetching attendance records: " . htmlspecialchars($e->getMessage()));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance</title>
    <!-- Bootstrap CSS with Fallback -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          integrity="sha384-rbsA4hKNJ+7eJ1ua5TfKEqzQlYq0+MSwOU0J1L1ymk6LBQZ7bA7iU3l+zuI5t9CX" crossorigin="anonymous"
          onerror="this.onerror=null;this.href='assets/css/bootstrap.min.css';">
</head>
<body class="bg-light">
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2 class="text-center">📋 My Attendance</h2>

    <!-- Month and Year Filter -->
    <div class="input-group mb-3">
        <input type="month" id="searchMonth" class="form-control" placeholder="📅 Filter by Month">
        <button id="clearFilter" class="btn btn-outline-secondary">Clear</button>
    </div>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Date</th>
                <th>Check-In Time</th>
                <th>Check-Out Time</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody id="attendanceTable">
            <?php if (!empty($groupedRecords)): ?>
                <?php foreach ($groupedRecords as $monthYear => $records): ?>
                    <?php foreach ($records as $record): ?>
                        <tr data-month-year="<?= htmlspecialchars($monthYear) ?>">
                            <td><?= htmlspecialchars(date("Y-m-d", strtotime($record['created_at']))) ?></td>
                            <td><?= $record['checkin_time'] ? htmlspecialchars($record['checkin_time']) : '<span class="text-muted">N/A</span>' ?></td>
                            <td><?= $record['checkout_time'] ? htmlspecialchars($record['checkout_time']) : '<span class="text-muted">N/A</span>' ?></td>
                            <td>
                                <span class="badge <?= $record['status'] === 'Checked In' ? 'bg-success' : 'bg-danger' ?>">
                                    <?= htmlspecialchars($record['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" class="text-center text-muted">No attendance records found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const searchMonth = document.getElementById("searchMonth");
        const clearFilter = document.getElementById("clearFilter");
        const rows = document.querySelectorAll("#attendanceTable tr");

        searchMonth.addEventListener("input", function () {
            const filterMonthYear = this.value;
            rows.forEach(row => {
                row.style.display = row.getAttribute('data-month-year') === filterMonthYear || filterMonthYear === "" ? "" : "none";
            });
        });

        clearFilter.addEventListener("click", function () {
            searchMonth.value = "";
            rows.forEach(row => row.style.display = "");
        });
    });
</script>
<!-- Bootstrap JS with Fallback -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-4oVY+vQGLgFO8zOizYlO4EwLSQwuc6ddlfpUta2lmDY56hOsIu4h+Ph3G7A4U3mS"
        crossorigin="anonymous"
        onerror="this.onerror=null;this.src='assets/js/bootstrap.bundle.min.js';">
</script>
</body>
</html>
