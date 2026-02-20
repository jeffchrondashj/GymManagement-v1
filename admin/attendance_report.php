<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Default date range (last 7 days)
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Pagination setup
$limit = 10; // Records per page
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// Fetch total records for pagination
$count_sql = "SELECT COUNT(*) FROM attendance WHERE DATE(checkin_time) BETWEEN ? AND ?";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute([$start_date, $end_date]);
$total_records = $count_stmt->fetchColumn();
$total_pages = max(1, ceil($total_records / $limit));

// Fetch attendance records with formatted name
$sql = "SELECT a.id, 
               CONCAT(m.firstname, ' ', 
                      COALESCE(CONCAT(m.middlename, ' '), ''), 
                      m.lastname, 
                      COALESCE(CONCAT(' ', m.generation_title), '')) AS member_name, 
               a.checkin_time, 
               a.checkout_time 
        FROM attendance a 
        JOIN members m ON a.member_id = m.id
        WHERE DATE(a.checkin_time) BETWEEN ? AND ?
        ORDER BY a.checkin_time DESC
        LIMIT ? OFFSET ?";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(1, $start_date);
$stmt->bindValue(2, $end_date);
$stmt->bindValue(3, (int) $limit, PDO::PARAM_INT);
$stmt->bindValue(4, (int) $offset, PDO::PARAM_INT);
$stmt->execute();
$attendance_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2 class="mb-3">Attendance Report</h2>

    <!-- Filter Section -->
    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-4">
            <label for="start_date" class="form-label">Start Date:</label>
            <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($start_date) ?>" class="form-control">
        </div>
        <div class="col-md-4">
            <label for="end_date" class="form-label">End Date:</label>
            <input type="date" name="end_date" id="end_date" value="<?= htmlspecialchars($end_date) ?>" class="form-control">
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <button type="submit" class="btn btn-primary">Filter</button>
        </div>
    </form>

    <!-- Attendance Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Member Name</th>
                    <th>Check-in Time</th>
                    <th>Check-out Time</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($attendance_records): ?>
                    <?php foreach ($attendance_records as $record): ?>
                        <tr>
                            <td><?= htmlspecialchars($record['id']) ?></td>
                            <td><?= htmlspecialchars($record['member_name']) ?></td>
                            <td><?= htmlspecialchars($record['checkin_time']) ?></td>
                            <td><?= $record['checkout_time'] ? htmlspecialchars($record['checkout_time']) : '<span class="text-danger">Not Checked Out</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">No attendance records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <nav>
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>">Previous</a>
                </li>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>">Next</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- Export Buttons -->
    <div class="d-flex justify-content-end mt-3">
        <form action="export_attendance_report.php" method="POST">
            <input type="hidden" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
            <input type="hidden" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
            <button type="submit" name="export" value="pdf" class="btn btn-danger">
                Export to PDF
            </button>
        </form>
    </div>
</div>

</body>
</html>
