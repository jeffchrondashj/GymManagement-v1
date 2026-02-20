<?php
session_start();
include '../db.php';

// Redirect if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch members for dropdown filter
$members = $pdo->query("SELECT id, name FROM members ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Get filter values
$selected_member_id = isset($_GET['member_id']) ? (int) $_GET['member_id'] : 0;
$payment_status = $_GET['status'] ?? '';

// Pagination setup
$limit = 10; // Payments per page
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Build SQL Query
$sql = "SELECT p.*, m.name FROM payments p 
        JOIN members m ON p.member_id = m.id";
$conditions = [];
$params = [];

// Apply filters
if ($selected_member_id > 0) {
    $conditions[] = "p.member_id = ?";
    $params[] = $selected_member_id;
}
if (!empty($payment_status)) {
    $conditions[] = "p.status = ?";
    $params[] = $payment_status;
}
if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

// Count total records for pagination
$count_sql = str_replace("p.*, m.name", "COUNT(*) AS total", $sql);
$total_stmt = $pdo->prepare($count_sql);
$total_stmt->execute($params);
$total_records = $total_stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Apply limit and offset
$sql .= " ORDER BY p.payment_date DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate payment totals
$totals_query = $pdo->query("
    SELECT 
        SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END) AS total_paid,
        SUM(CASE WHEN status = 'Pending' THEN amount ELSE 0 END) AS total_pending,
        SUM(CASE WHEN status = 'Overdue' THEN amount ELSE 0 END) AS total_overdue
    FROM payments
");
$totals = $totals_query->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2 class="mb-3">Payment Report</h2>

    <!-- Export Button Moved Here -->
    <form action="export_payment_report.php" method="POST" class="mb-3">
        <input type="hidden" name="member_id" value="<?= $selected_member_id ?>">
        <input type="hidden" name="status" value="<?= htmlspecialchars($payment_status) ?>">
        <button type="submit" name="export" value="pdf" class="btn btn-danger">
            Export to PDF
        </button>
    </form>

    <!-- Filter Section -->
    <form method="GET" class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Select Member:</label>
            <select name="member_id" class="form-select">
                <option value="0">-- All Members --</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?= htmlspecialchars($m['id']) ?>" <?= ($selected_member_id == $m['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($m['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Status:</label>
            <select name="status" class="form-select">
                <option value="">-- All --</option>
                <option value="Paid" <?= ($payment_status === 'Paid') ? 'selected' : '' ?>>Paid</option>
                <option value="Pending" <?= ($payment_status === 'Pending') ? 'selected' : '' ?>>Pending</option>
                <option value="Overdue" <?= ($payment_status === 'Overdue') ? 'selected' : '' ?>>Overdue</option>
            </select>
        </div>

        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary">Filter</button>
        </div>
    </form>

    <!-- Payment Summary -->
    <div class="alert alert-info mt-3">
        <strong>Total Paid:</strong> $<?= number_format($totals['total_paid'], 2) ?> &nbsp; | &nbsp;
        <strong>Total Pending:</strong> $<?= number_format($totals['total_pending'], 2) ?> &nbsp; | &nbsp;
        <strong>Total Overdue:</strong> $<?= number_format($totals['total_overdue'], 2) ?>
    </div>

    <!-- Payment Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>no</th>
                    <th>Member Name</th>
                    <th>Amount ($)</th>
                    <th>Payment Date</th>
                    <th>Status</th>
                    <th>Receipt</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($payments): ?>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['id']) ?></td>
                            <td><?= htmlspecialchars($p['name']) ?></td>
                            <td><?= number_format($p['amount'], 2) ?></td>
                            <td><?= htmlspecialchars($p['payment_date']) ?></td>
                            <td>
                                <span class="badge bg-<?= ($p['status'] === 'Paid') ? 'success' : (($p['status'] === 'Overdue') ? 'danger' : 'warning') ?>">
                                    <?= htmlspecialchars($p['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($p['receipt'])): ?>
                                    <a href="../uploads/receipts/<?= htmlspecialchars($p['receipt']) ?>" target="_blank" class="btn btn-sm btn-secondary">
                                        View Receipt
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">No Receipt</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No payment records found.</td>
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
                    <a class="page-link" href="?member_id=<?= $selected_member_id ?>&status=<?= htmlspecialchars($payment_status) ?>&page=<?= $page - 1 ?>">Previous</a>
                </li>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?member_id=<?= $selected_member_id ?>&status=<?= htmlspecialchars($payment_status) ?>&page=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?member_id=<?= $selected_member_id ?>&status=<?= htmlspecialchars($payment_status) ?>&page=<?= $page + 1 ?>">Next</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</div>
</body>
</html>
