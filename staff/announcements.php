<?php
session_start();
include 'db.php';

// Ensure user is logged in
if (!isset($_SESSION['staff_id'])) {
    header("Location: ../index.php");
    exit;
}

// Pagination setup
$limit = 10; // Announcements per page
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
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

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-5">
    <h2>Manage Announcements</h2>

    <!-- Success/Error Toast -->
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
        <div id="toastMessage" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="toastBody">Action completed successfully!</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <!-- Filter Form -->
    <form method="GET" class="mb-3 row">
        <div class="col-md-3">
            <select name="status" class="form-control">
                <option value="">All Status</option>
                <option value="published" <?= (isset($_GET['status']) && $_GET['status'] == 'published') ? 'selected' : '' ?>>Published</option>
                <option value="scheduled" <?= (isset($_GET['status']) && $_GET['status'] == 'scheduled') ? 'selected' : '' ?>>Scheduled</option>
                <option value="draft" <?= (isset($_GET['status']) && $_GET['status'] == 'draft') ? 'selected' : '' ?>>Draft</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="audience" class="form-control">
                <option value="">All Audiences</option>
                <option value="staff" <?= (isset($_GET['audience']) && $_GET['audience'] == 'staff') ? 'selected' : '' ?>>Staff</option>
                <option value="members" <?= (isset($_GET['audience']) && $_GET['audience'] == 'members') ? 'selected' : '' ?>>Members</option>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="announcements.php" class="btn btn-secondary">Reset</a>
        </div>
    </form>

    <a href="add_announcement.php" class="btn btn-success mb-3">Add Announcement</a>

    <!-- Announcements Table -->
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
                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal" onclick="setDeleteId(<?= $row['id'] ?>)">Delete</button>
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

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this announcement?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
    function setDeleteId(id) {
        let deleteUrl = `delete_announcement.php?id=${id}&csrf_token=<?= $csrf_token ?>`;
        document.getElementById('confirmDeleteBtn').setAttribute('href', deleteUrl);
    }

    function showToast(message, isSuccess = true) {
        let toastElement = document.getElementById('toastMessage');
        let toastBody = document.getElementById('toastBody');
        toastBody.textContent = message;
        toastElement.classList.remove('text-bg-success', 'text-bg-danger');
        toastElement.classList.add(isSuccess ? 'text-bg-success' : 'text-bg-danger');
        new bootstrap.Toast(toastElement).show();
    }

    <?php if (isset($_SESSION['toast_message'])): ?>
        showToast("<?= $_SESSION['toast_message'] ?>", <?= $_SESSION['toast_success'] ? 'true' : 'false' ?>);
        <?php unset($_SESSION['toast_message'], $_SESSION['toast_success']); ?>
    <?php endif; ?>
</script>

</body>
</html>
