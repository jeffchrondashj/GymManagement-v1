<?php
session_start();
include 'db.php';

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../index.php");
    exit;
}

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchQuery = $search ? "WHERE id LIKE :search OR name LIKE :search OR email LIKE :search OR role LIKE :search OR status LIKE :search" : "";

// Fetch staff members with search filter
try {
    $stmt = $pdo->prepare("SELECT * FROM staff $searchQuery ORDER BY name");
    if ($search) {
        $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
    }
    $stmt->execute();
    $staff = $stmt->fetchAll();
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/5.3.1/css/bootstrap.min.css">
    <style>
        :root {
            --primary-color: #FFBD59; /* Golden yellow */
            --matte-white: #F5F5F5;   /* Light gray as matte white */
            --matte-black: #2D2D2D;   /* Dark gray as matte black */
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

        .d-flex {
            gap: 15px;
        }

        .table {
            background-color: #FFFFFF;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(45, 45, 45, 0.1);
            overflow: hidden;
        }

        .table th {
            background-color: var(--matte-black);
            color: var(--matte-white);
            border: none;
            padding: 15px;
        }

        .table td {
            vertical-align: middle;
            padding: 15px;
            border-color: var(--matte-white);
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(255, 189, 89, 0.05);
        }

        .table-hover tbody tr:hover {
            background-color: rgba(255, 189, 89, 0.1);
            transition: background-color 0.3s ease;
        }

        .btn {
            border-radius: 5px;
            padding: 6px 12px;
            transition: all 0.3s ease;
        }

        .btn-success {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: var(--matte-black);
        }

        .btn-success:hover {
            background-color: #e6a94e;
            border-color: #e6a94e;
            color: var(--matte-black);
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: var(--matte-black);
        }

        .btn-primary:hover {
            background-color: #e6a94e;
            border-color: #e6a94e;
            color: var(--matte-black);
        }

        .btn-info {
            background-color: var(--matte-white);
            border-color: var(--primary-color);
            color: var(--matte-black);
        }

        .btn-info:hover {
            background-color: var(--primary-color);
            color: var(--matte-black);
        }

        .btn-danger {
            background-color: var(--matte-black);
            border-color: var(--matte-black);
            color: var(--matte-white);
        }

        .btn-danger:hover {
            background-color: #404040;
            border-color: #404040;
        }

        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
            color: var(--matte-white);
        }

        .btn-secondary:hover {
            background-color: #5c636a;
            border-color: #5c636a;
        }

        .input-group .form-control {
            border: 1px solid var(--primary-color);
            border-radius: 5px 0 0 5px;
            box-shadow: none;
            transition: border-color 0.3s ease;
        }

        .input-group .form-control:focus {
            border-color: #e6a94e;
            box-shadow: 0 0 5px rgba(255, 189, 89, 0.5);
        }

        .input-group .btn-primary {
            border-radius: 0 5px 5px 0;
        }

        .badge.bg-success {
            background-color: var(--primary-color) !important;
            color: var(--matte-black);
        }

        .badge.bg-secondary {
            background-color: var(--matte-black) !important;
            color: var(--matte-white);
        }

        .text-muted {
            color: #6c757d !important;
        }

        @media (max-width: 768px) {
            .d-flex {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .table th, .table td {
                padding: 10px;
            }

            .btn {
                width: 100%;
                margin: 5px 0;
            }

            .input-group {
                flex-direction: column;
            }

            .input-group .form-control,
            .input-group .btn {
                border-radius: 5px;
                width: 100%;
                margin: 5px 0;
            }
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center">
        <h2>👨‍💼 Staff Management</h2>
        <div>
            <a href="add_staff.php" class="btn btn-success">➕ Add Staff</a>
            <a href="staff_attendance.php" class="btn btn-primary">📅 Staff Attendance</a>
        </div>
    </div>

    <!-- Search Form -->
    <form class="my-4" method="GET" action="">
        <div class="input-group">
            <input type="text" name="search" class="form-control"
                   placeholder="🔍 Search by name, email, role, or status"
                   value="<?= htmlspecialchars($search ?? '') ?>">
            <button class="btn btn-primary" type="submit">Search</button>
            <?php if ($search): ?>
                <a href="staff.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <table class="table table-bordered table-striped">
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
                    <td><?= htmlspecialchars($s['id']) ?></td>
                    <td><?= htmlspecialchars($s['name']) ?></td>
                    <td><?= htmlspecialchars($s['email']) ?></td>
                    <td><?= htmlspecialchars($s['phone']) ?></td>
                    <td><?= htmlspecialchars($s['role']) ?></td>
                    <td>₱<?= number_format($s['salary'], 2) ?></td>
                    <td>
                        <span class="badge bg-<?= $s['status'] === 'Active' ? 'success' : 'secondary' ?>">
                            <?= htmlspecialchars($s['status']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="edit_staff.php?id=<?= $s['id'] ?>" class="btn btn-info btn-sm">✏️ Edit</a>
                        <a href="delete_staff.php?id=<?= $s['id'] ?>" class="btn btn-danger btn-sm"
                           onclick="return confirm('Are you sure you want to delete this staff member?')">🗑️ Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($staff)): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted">No staff found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/5.3.1/js/bootstrap.bundle.min.js"></script>
</body>
</html>
