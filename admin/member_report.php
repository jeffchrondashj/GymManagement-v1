<?php
session_start();
include '../db.php';

// Redirect if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Default filters
$status = $_GET['status'] ?? '';
$membership_type = $_GET['membership_type'] ?? '';
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Build SQL Query with Filters
$query = "SELECT * FROM members WHERE 1=1";
$params = [];

if (!empty($status)) {
    $query .= " AND status = :status";
    $params[':status'] = $status;
}
if (!empty($membership_type)) {
    $query .= " AND membership_type = :membership_type";
    $params[':membership_type'] = $membership_type;
}
if (!empty($from_date) && !empty($to_date)) {
    $query .= " AND DATE(created_at) BETWEEN :from_date AND :to_date";
    $params[':from_date'] = $from_date;
    $params[':to_date'] = $to_date;
}

// Get total records
$totalQuery = $pdo->prepare($query);
$totalQuery->execute($params);
$totalMembers = $totalQuery->rowCount();

// Add Pagination
$query .= " LIMIT :limit OFFSET :offset";
$params[':limit'] = $limit;
$params[':offset'] = $offset;

$stmt = $pdo->prepare($query);
foreach ($params as $key => &$value) {
    $stmt->bindParam($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate Total Pages
$totalPages = ceil($totalMembers / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Member Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2 class="mb-3">Member Report</h2>

    <!-- Filter Form -->
    <form method="GET" class="row g-3">
        <div class="col-md-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="">All</option>
                <option value="Active" <?= ($status == 'Active') ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= ($status == 'Inactive') ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Membership Type</label>
            <input type="text" name="membership_type" class="form-control" value="<?= htmlspecialchars($membership_type) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">From Date</label>
            <input type="date" name="from_date" class="form-control" value="<?= htmlspecialchars($from_date) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">To Date</label>
            <input type="date" name="to_date" class="form-control" value="<?= htmlspecialchars($to_date) ?>">
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary mt-4">Filter</button>
        </div>
    </form>

    <!-- Export Buttons -->
    <div class="mt-3">
        <a href="export_member_report.php?format=pdf&<?= http_build_query($_GET) ?>" class="btn btn-danger">Export to PDF</a>
        
    </div>

    <!-- Member Table -->
    <div class="table-responsive mt-3">
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Membership</th>
                    <th>Status</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($members): ?>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><?= $m['id'] ?></td>
                            <td><?= htmlspecialchars($m['name']) ?></td>
                            <td><?= htmlspecialchars($m['email']) ?></td>
                            <td><?= htmlspecialchars($m['phone']) ?></td>
                            <td><?= htmlspecialchars($m['membership_type']) ?></td>
                            <td><?= htmlspecialchars($m['status']) ?></td>
                            <td><?= htmlspecialchars($m['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">No records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <nav>
        <ul class="pagination">
            <?php if ($page > 1): ?>
                <li class="page-item"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Previous</a></li>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            
            <?php if ($page < $totalPages): ?>
                <li class="page-item"><a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next</a></li>
            <?php endif; ?>
        </ul>
    </nav>

</div>
</body>
</html>
