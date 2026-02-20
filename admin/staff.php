<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1); // Remove in production

// Database connection
try {
    include 'db.php';
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Security check
if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Helper function for XSS prevention
function safe($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Get session messages
$toastMessage = isset($_SESSION['toast_message']) ? $_SESSION['toast_message'] : null;
unset($_SESSION['toast_message']);

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchQuery = $search ? "WHERE id LIKE :search OR firstname LIKE :search OR lastname LIKE :search OR email LIKE :search OR role LIKE :search OR status LIKE :search" : "";

// Fetch staff members
try {
    $stmt = $pdo->prepare("SELECT * FROM staff $searchQuery ORDER BY lastname, firstname");
    if ($search) {
        $stmt->bindValue(':search', "%" . $search . "%", PDO::PARAM_STR);
    }
    $stmt->execute();
    $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Staff fetch error: " . $e->getMessage());
    $staff = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        :root {
            --primary-color: #FFBD59;
            --matte-white: #F5F5F5;
            --matte-black: #2D2D2D;
        }

        body {
            background-color: var(--matte-white);
            color: var(--matte-black);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
            max-width: 1300px;
            margin-top: 30px;
            padding: 20px;
        }

        h2 {
            color: var(--matte-black);
            font-weight: 600;
            border-bottom: 3px solid var(--primary-color);
            padding-bottom: 10px;
            margin-bottom: 25px;
        }

        .table {
            background-color: #FFFFFF;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(45, 45, 45, 0.1);
        }

        .table th {
            background-color: var(--matte-black);
            color: var(--matte-white);
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <h2>👨‍💼 Staff Management</h2>
            <a href="staff_attendance.php" class="btn btn-primary">📅 Staff Attendance</a>
        </div>

        <form method="GET" class="my-4">
            <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="🔍 Search by name, email, role, or status" value="<?= safe($search); ?>">
                <button class="btn btn-primary" type="submit">Search</button>
                <?php if ($search): ?>
                    <a href="staff.php" class="btn btn-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (empty($staff) && $search): ?>
            <div class="alert alert-info">No staff found matching your search criteria.</div>
        <?php endif; ?>

        <table class="table table-bordered table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Salary</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($staff as $s): ?>
                    <tr>
                        <td><?= safe($s['id']); ?></td>
                        <td><?= safe($s['lastname']) . ', ' . safe($s['firstname']) . ' ' . safe($s['middlename']) . ' ' . safe($s['generation_title']); ?></td>
                        <td><?= safe($s['email']); ?></td>
                        <td><?= safe($s['phone']); ?></td>
                        <td><?= safe($s['role']); ?></td>
                        <td>₱<?= number_format(floatval($s['salary']), 2); ?></td>
                        <td>
                            <span class="badge bg-<?= $s['status'] === 'Active' ? 'success' : 'secondary'; ?>">
                                <?= safe($s['status']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="edit_staff.php?id=<?= safe($s['id']); ?>" class="btn btn-info btn-sm">✏️ Edit</a>
                            <button class="btn btn-danger btn-sm" onclick="showDeleteModal(<?= safe($s['id']); ?>, '<?= safe($s['firstname']) . ' ' . safe($s['lastname']); ?>')">🗑️ Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($staff) && !$search): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">No staff records available.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete <strong id="deleteName"></strong>?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a id="confirmDelete" class="btn btn-danger">Delete</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <?php if ($toastMessage): ?>
        <div class="position-fixed bottom-0 end-0 p-3">
            <div class="toast show bg-success text-white">
                <div class="toast-body"><?= $toastMessage; ?></div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        function showDeleteModal(id, name) {
            document.getElementById('deleteName').textContent = name;
            document.getElementById('confirmDelete').href = "delete_staff.php?id=" + id;
            new bootstrap.Modal(document.getElementById('deleteModal')).show();
        }
    </script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
