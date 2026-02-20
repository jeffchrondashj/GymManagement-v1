<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Get date filters (default: current month)
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Count total records for pagination
$count_query = "SELECT COUNT(*) FROM staff_attendance WHERE DATE(check_in_time) BETWEEN :start_date AND :end_date";
$stmt = $pdo->prepare($count_query);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->execute();
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Fetch staff attendance data
$sql = "SELECT sa.id, s.firstname, s.middlename, s.lastname, s.generation_title, s.role, 
               sa.check_in_time, sa.check_out_time 
        FROM staff_attendance sa 
        JOIN staff s ON sa.staff_id = s.id
        WHERE DATE(sa.check_in_time) BETWEEN :start_date AND :end_date 
        ORDER BY sa.check_in_time DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':start_date', $start_date);
$stmt->bindParam(':end_date', $end_date);
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$attendance = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Attendance Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2 class="mb-3">Staff Attendance Report</h2>

    <!-- Filter Form -->
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
            <label class="form-label">Start Date:</label>
            <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label">End Date:</label>
            <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" class="form-control">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100">Filter</button>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <a href="export_staff_attendance.php?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn btn-success w-100">
                Export to PDF
            </a>
        </div>
    </form>

    <!-- Attendance Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Staff Name</th>
                    <th>Role</th>
                    <th>Check-in Time</th>
                    <th>Check-out Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($attendance)): ?>
                    <?php foreach ($attendance as $a): ?>
                        <tr>
                            <td><?= $a['id'] ?></td>
                            <td>
                                <?= htmlspecialchars($a['firstname']) ?>
                                <?= $a['middlename'] ? htmlspecialchars(' ' . $a['middlename']) : '' ?>
                                <?= htmlspecialchars(' ' . $a['lastname']) ?>
                                <?= $a['generation_title'] ? htmlspecialchars(' ' . $a['generation_title']) : '' ?>
                            </td>
                            <td><?= htmlspecialchars($a['role']) ?></td>
                            <td><?= $a['check_in_time'] ?></td>
                            <td><?= $a['check_out_time'] ?: '<span class="text-danger">Not Checked Out</span>' ?></td>
                            <td>
                                <span class="badge bg-<?= $a['check_out_time'] ? 'success' : 'warning' ?>">
                                    <?= $a['check_out_time'] ? 'Checked-out' : 'Checked-in' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No records found for the selected date range.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <nav>
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&page=<?= $i ?>">
                        <?= $i ?>
                    </a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
