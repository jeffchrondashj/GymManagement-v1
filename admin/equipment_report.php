<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Retrieve filter values securely
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

// Pagination settings
$recordsPerPage = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $recordsPerPage;

// Fetch distinct equipment categories
$categoryStmt = $pdo->query("SELECT DISTINCT category FROM equipment ORDER BY category ASC");
$categories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch total record count (for pagination)
$countSql = "SELECT COUNT(*) FROM equipment e WHERE 1=1";
$params = [];

if (!empty($category)) {
    $countSql .= " AND e.category = ?";
    $params[] = $category;
}

if (!empty($status)) {
    $countSql .= " AND e.status = ?";
    $params[] = $status;
}

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $recordsPerPage);

// Fetch equipment records with filters and pagination
$sql = "SELECT e.*, 
               m.date AS last_maintenance_date, 
               m.performed_by, 
               m.details 
        FROM equipment e 
        LEFT JOIN maintenance m ON e.id = m.equipment_id 
        WHERE 1=1";

if (!empty($category)) {
    $sql .= " AND e.category = ?";
}

if (!empty($status)) {
    $sql .= " AND e.status = ?";
}

$sql .= " ORDER BY e.last_maintenance DESC, e.name ASC LIMIT $offset, $recordsPerPage";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Equipment & Maintenance Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2 class="mb-4">Equipment & Maintenance Report</h2>

    <!-- Filter Form -->
    <form method="GET" class="row g-3 mb-3">
        <div class="col-md-4">
            <label class="form-label">Category:</label>
            <select name="category" class="form-select">
                <option value="">All</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= htmlspecialchars($c) ?>" <?= ($category === $c) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Status:</label>
            <select name="status" class="form-select">
                <option value="">All</option>
                <option value="Operational" <?= ($status === 'Operational') ? 'selected' : '' ?>>Operational</option>
                <option value="Damaged" <?= ($status === 'Damaged') ? 'selected' : '' ?>>Damaged</option>
                <option value="Under Maintenance" <?= ($status === 'Under Maintenance') ? 'selected' : '' ?>>Under Maintenance</option>
            </select>
        </div>

        <div class="col-md-4 d-flex align-items-end">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="equipment_report.php" class="btn btn-secondary ms-2">Reset</a>
        </div>
    </form>

    <!-- Equipment Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Usage Count</th>
                    <th>Last Maintenance</th>
                    <th>Performed By</th>
                    <th>Maintenance Details</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($equipment)): ?>
                    <?php foreach ($equipment as $eq): ?>
                        <tr>
                            <td><?= htmlspecialchars($eq['id']) ?></td>
                            <td><?= htmlspecialchars($eq['name']) ?></td>
                            <td><?= htmlspecialchars($eq['category']) ?></td>
                            <td>
                                <span class="badge bg-<?= ($eq['status'] === 'Damaged') ? 'danger' : (($eq['status'] === 'Under Maintenance') ? 'warning' : 'success') ?>">
                                    <?= htmlspecialchars($eq['status']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($eq['usage_count']) ?></td>
                            <td><?= $eq['last_maintenance_date'] ? htmlspecialchars($eq['last_maintenance_date']) : '<span class="text-muted">Never Maintained</span>' ?></td>
                            <td><?= $eq['performed_by'] ? htmlspecialchars($eq['performed_by']) : '<span class="text-muted">N/A</span>' ?></td>
                            <td><?= $eq['details'] ? nl2br(htmlspecialchars($eq['details'])) : '<span class="text-muted">No records</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">No equipment found.</td>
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
                    <a class="page-link" href="?category=<?= urlencode($category) ?>&status=<?= urlencode($status) ?>&page=<?= $page - 1 ?>">Previous</a>
                </li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?category=<?= urlencode($category) ?>&status=<?= urlencode($status) ?>&page=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="?category=<?= urlencode($category) ?>&status=<?= urlencode($status) ?>&page=<?= $page + 1 ?>">Next</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- Export Options -->
    <form action="export_equipment_report.php" method="POST" class="mt-3 text-end">
        <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
        <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
      
        <button type="submit" name="export" value="pdf" class="btn btn-danger">Export to PDF</button>
    </form>
</div>
</body>
</html>
