<?php
session_start();
include '../db.php';

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login.php");
    exit;
}

$staff_id = $_SESSION['staff_id']; // Get logged-in staff ID

// Fetch personal attendance history
$query = "SELECT id, check_in_time, check_out_time 
          FROM staff_attendance 
          WHERE staff_id = ? 
          ORDER BY check_in_time DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$staff_id]);
$attendance_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Attendance History</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>My Attendance History</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <!-- Personal Attendance Table -->
    <table class="table table-bordered">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Check-in Time</th>
                <th>Check-out Time</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($attendance_history as $a): ?>
                <tr>
                    <td><?= $a['id'] ?></td>
                    <td><?= htmlspecialchars($a['check_in_time']) ?></td>
                    <td><?= $a['check_out_time'] ?: 'Not Checked Out' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
