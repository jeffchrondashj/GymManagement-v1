<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Get date filters with defaults
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Pagination settings
$limit = 10; 
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

try {
    // Fetch revenue summary
    $stmt = $pdo->prepare("SELECT 
            SUM(amount) AS total_revenue, 
            SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END) AS paid_amount, 
            SUM(CASE WHEN status = 'Pending' THEN amount ELSE 0 END) AS pending_amount
        FROM payments
        WHERE payment_date BETWEEN ? AND ?");
    $stmt->execute([$start_date, $end_date]);
    $revenue = $stmt->fetch(PDO::FETCH_ASSOC);

    $total_revenue = $revenue['total_revenue'] ?? 0;
    $paid_amount = $revenue['paid_amount'] ?? 0;
    $pending_amount = $revenue['pending_amount'] ?? 0;

    // Fetch paginated payment records
    $stmt = $pdo->prepare("SELECT p.*, 
            CONCAT(m.firstname, ' ', 
                   COALESCE(CONCAT(m.middlename, ' '), ''), 
                   m.lastname, 
                   COALESCE(CONCAT(' ', m.generation_title), '')) AS full_name,
            m.sex
        FROM payments p 
        JOIN members m ON p.member_id = m.id
        WHERE p.payment_date BETWEEN ? AND ? 
        ORDER BY p.payment_date DESC
        LIMIT $limit OFFSET $offset");
    $stmt->execute([$start_date, $end_date]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get total records for pagination
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE payment_date BETWEEN ? AND ?");
    $stmt->execute([$start_date, $end_date]);
    $total_records = $stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Revenue Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2 class="mb-4">Revenue Report</h2>

    <!-- Filter Form -->
    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-4">
            <label class="form-label">Start Date:</label>
            <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label">End Date:</label>
            <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" class="form-control">
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <button type="submit" class="btn btn-primary me-2">Filter</button>
            <a href="revenue_report.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <!-- Revenue Summary -->
    <div class="alert alert-info text-center">
        <strong>Total Revenue:</strong> P<?= number_format($total_revenue, 2) ?> &nbsp; | &nbsp;
        <strong>Paid:</strong> P<?= number_format($paid_amount, 2) ?> &nbsp; | &nbsp;
        <strong>Pending:</strong> P<?= number_format($pending_amount, 2) ?>
    </div>

    <!-- Revenue Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Member Name</th>
                    <th>Sex</th>
                    <th>Amount (P)</th>
                    <th>Payment Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($payments)): ?>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['id']) ?></td>
                            <td><?= htmlspecialchars($p['full_name']) ?></td>
                            <td><?= htmlspecialchars($p['sex']) ?></td>
                            <td><?= number_format($p['amount'], 2) ?></td>
                            <td><?= htmlspecialchars($p['payment_date']) ?></td>
                            <td>
                                <span class="badge bg-<?= $p['status'] === 'Paid' ? 'success' : 'warning' ?>">
                                    <?= htmlspecialchars($p['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <nav>
            <ul class="pagination justify-content-center">
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?start_date=<?= htmlspecialchars($start_date) ?>&end_date=<?= htmlspecialchars($end_date) ?>&page=<?= $page - 1 ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                        <a class="page-link" href="?start_date=<?= htmlspecialchars($start_date) ?>&end_date=<?= htmlspecialchars($end_date) ?>&page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                    <a class="page-link" href="?start_date=<?= htmlspecialchars($start_date) ?>&end_date=<?= htmlspecialchars($end_date) ?>&page=<?= $page + 1 ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>

    <!-- Export Options -->
    <form action="export_revenue_report.php" method="POST" class="text-end mt-3">
        <input type="hidden" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
        <input type="hidden" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
        <button type="submit" name="export" value="pdf" class="btn btn-danger">Export to PDF</button>
    </form>
</div>
</body>
</html>
