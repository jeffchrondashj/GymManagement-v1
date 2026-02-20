<?php
session_start();
require 'db.php'; // Database connection

// Check admin authentication
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Pagination setup
$limit = 10;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
$offset = ($page - 1) * $limit;

// Sanitize search parameters
$searchQuery = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING) ?? '';
$startDate = filter_input(INPUT_GET, 'start_date', FILTER_VALIDATE_REGEXP, ['options' => ['regexp' => '/^\d{4}-\d{2}-\d{2}$/']]) ?: '';
$endDate = filter_input(INPUT_GET, 'end_date', FILTER_VALIDATE_REGEXP, ['options' => ['regexp' => '/^\d{4}-\d{2}-\d{2}$/']]) ?: '';

// Build query conditions
$searchCondition = "WHERE 1=1";
$params = [];

if ($searchQuery) {
    $searchCondition .= " AND (a.action LIKE :search OR a.details LIKE :search OR ad.firstname LIKE :search OR ad.lastname LIKE :search OR s.firstname LIKE :search OR s.lastname LIKE :search)";
    $params[':search'] = "%$searchQuery%";
}
if ($startDate) {
    $searchCondition .= " AND a.timestamp >= :start_date";
    $params[':start_date'] = "$startDate 00:00:00";
}
if ($endDate) {
    $searchCondition .= " AND a.timestamp <= :end_date";
    $params[':end_date'] = "$endDate 23:59:59";
}

// Get total records count
$totalSql = "SELECT COUNT(*) FROM activity_logs a LEFT JOIN admin ad ON a.admin_id = ad.id LEFT JOIN staff s ON a.staff_id = s.id $searchCondition";
$stmtTotal = $pdo->prepare($totalSql);
foreach ($params as $key => $value) {
    $stmtTotal->bindValue($key, $value, PDO::PARAM_STR);
}
$stmtTotal->execute();
$totalRecords = $stmtTotal->fetchColumn();
$totalPages = max(1, ceil($totalRecords / $limit));

// Fetch logs with additional details
$sql = "SELECT a.id, a.action, a.details, a.timestamp,
               COALESCE(CONCAT(ad.firstname, ' ', ad.lastname), CONCAT(s.firstname, ' ', s.lastname)) AS performed_by,
               CASE 
                    WHEN ad.id IS NOT NULL THEN 'Admin' 
                    WHEN s.id IS NOT NULL THEN 'Staff' 
                    ELSE 'Unknown' 
               END AS role
        FROM activity_logs a
        LEFT JOIN admin ad ON a.admin_id = ad.id
        LEFT JOIN staff s ON a.staff_id = s.id
        $searchCondition
        ORDER BY a.timestamp DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">
    <title>Activity Logs - Admin Panel</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background-color: #f5f5f5;
            font-size: 0.925rem;
        }
        .card {
            margin: 20px 0;
            border: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .table {
            background: #fff;
        }
        .pagination .page-link {
            color: #007bff;
        }
        .pagination .active .page-link {
            background-color: #007bff;
            border-color: #007bff;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="card p-4">
            <h2 class="text-center mb-4">
                <i class="fas fa-clipboard-list me-2"></i>Activity Logs
            </h2>

            <!-- Search & Filter Form -->
            <form method="GET" class="d-flex flex-wrap gap-3 mb-4">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <div class="input-group" style="max-width: 300px;">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Search logs..." 
                           value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
                <input type="date" name="start_date" class="form-control" 
                       value="<?= htmlspecialchars($startDate) ?>" 
                       style="max-width: 200px;">
                <input type="date" name="end_date" class="form-control" 
                       value="<?= htmlspecialchars($endDate) ?>" 
                       style="max-width: 200px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </form>
            <div class="mb-3 text-end">
    <form method="GET" action="activity_export.php" class="d-inline">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>">
        <input type="hidden" name="start_date" value="<?= htmlspecialchars($startDate) ?>">
        <input type="hidden" name="end_date" value="<?= htmlspecialchars($endDate) ?>">
        <button type="submit" name="export_pdf" value="1" class="btn btn-success btn-lg" title="Export logs to PDF">
            <i class="fas fa-file-pdf me-2"></i>Export to PDF
        </button>
    </form>
</div>
            <!-- Activity Logs Table -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-light">
                        <tr class="text-center">
                            <th scope="col">#</th>
                            <th scope="col">Action</th>
                            <th scope="col">Performed By</th>
                            <th scope="col">Details</th>
                            <th scope="col">Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="fas fa-info-circle me-2"></i>No logs found
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $index => $log): ?>
                                <tr>
                                    <td class="text-center"><?= $index + 1 + $offset ?></td>
                                    <td><?= htmlspecialchars($log['action']) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?= htmlspecialchars($log['performed_by']) ?> (<?= htmlspecialchars($log['role']) ?>)</span>
                                    </td>
                                    <td><?= nl2br(htmlspecialchars($log['details'])) ?></td>
                                    <td class="text-center"><?= date('Y-m-d h:i A', strtotime($log['timestamp'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
