<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index
    .php");
    exit;
}
// Pagination setup
$limit = 10; // Announcements per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter conditions
$conditions = [];
$params = [];

if (!empty($_GET['status'])) {
    $conditions[] = "status = ?";
    $params[] = $_GET['status'];
}
if (!empty($_GET['audience'])) {
    $conditions[] = "audience = ?";
    $params[] = $_GET['audience'];
}

$whereClause = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";

// Fetch announcements with pagination
$stmt = $pdo->prepare("SELECT * FROM announcements $whereClause ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count total announcements for pagination
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM announcements $whereClause");
$totalStmt->execute($params);
$totalAnnouncements = $totalStmt->fetchColumn();
$totalPages = ceil($totalAnnouncements / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'navbar.php';?>
<div class="container mt-5">
    <h2>Manage Announcements</h2>

    <!-- Filter Form -->
    <form method="GET" class="mb-3 row">
        <div class="col-md-3">
            <select name="status" class="form-control">
                <option value="">All Status</option>
                <option value="published" <?= isset($_GET['status']) && $_GET['status'] == 'published' ? 'selected' : '' ?>>Published</option>
                <option value="scheduled" <?= isset($_GET['status']) && $_GET['status'] == 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                <option value="draft" <?= isset($_GET['status']) && $_GET['status'] == 'draft' ? 'selected' : '' ?>>Draft</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="audience" class="form-control">
                <option value="">All Audiences</option>
                <option value="staff" <?= isset($_GET['audience']) && $_GET['audience'] == 'staff' ? 'selected' : '' ?>>Staff</option>
                <option value="members" <?= isset($_GET['audience']) && $_GET['audience'] == 'members' ? 'selected' : '' ?>>Members</option>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="manage_announcements.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <a href="add_announcement.php" class="btn btn-success mb-3">Add Announcement</a>

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Audience</th>
                <th>Date</th>
                <th>Status</th>
                <th>Posted By</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($announcements as $row): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= $row['audience'] ?></td>
                    <td><?= $row['date'] ?></td>
                    <td><?= ucfirst($row['status']) ?></td>
                    <td><?= $row['posted_by'] ?></td>
                    <td>
                        <a href="edit_announcement.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                        <a href="delete_announcement.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <nav>
        <ul class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&status=<?= $_GET['status'] ?? '' ?>&audience=<?= $_GET['audience'] ?? '' ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
</div>
</body>
</html>
