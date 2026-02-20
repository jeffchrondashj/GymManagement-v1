<?php
session_start();
require 'db.php'; // Include PDO database connection

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch Users
function getUsers($pdo, $table) {
    $stmt = $pdo->prepare("SELECT * FROM $table ORDER BY id DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle User Deletion
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_user'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("CSRF validation failed.");
    }

    $user_id = $_POST['user_id'];
    $user_type = $_POST['user_type'];
    $stmt = $pdo->prepare("DELETE FROM $user_type WHERE id = ?");
    $stmt->execute([$user_id]);

    $_SESSION['message'] = "User deleted successfully!";
    header("Location: manage_user.php");
    exit();
}

// Fetch users
$admins = getUsers($pdo, 'admin');
$staffs = getUsers($pdo, 'staff');
$members = getUsers($pdo, 'members');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  
        <style>
        :root {
            --primary-color: #FFBD59;
            --hover-color: #FFA502;
            --accent-color: #FF8C42;
            --matte-black: #1F1F1F;
            --matte-white: #F9F9F9;
            --border-radius: 8px;
            --transition-speed: 0.3s;
        }

        .container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: 0px 4px 15px rgba(0, 0, 0, 0.1);
            padding: 25px;
            transition: transform var(--transition-speed);
        }

        .container:hover {
            transform: scale(1.01);
        }

        h2 {
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
            padding-bottom: 10px;
            font-weight: 600;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            font-weight: bold;
            padding: 10px 15px;
            transition: background var(--transition-speed), transform var(--transition-speed);
        }

        .btn-primary:hover {
            background: var(--hover-color);
            transform: translateY(-2px);
            color: var(--matte-white);
        }

        .btn-danger {
            background-color: #E63946;
            border: none;
            font-weight: bold;
            transition: background var(--transition-speed), transform var(--transition-speed);
        }

        .btn-danger:hover {
            background-color: #C51D34;
            transform: scale(1.05);
        }

        .nav-tabs {
            border-bottom: 2px solid var(--primary-color);
        }

        .nav-tabs .nav-item .nav-link {
            background: var(--matte-white);
            color: var(--matte-black);
            font-weight: 500;
            transition: background var(--transition-speed), color var(--transition-speed);
            border: 1px solid var(--primary-color);
            border-bottom: none;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
            padding: 10px 20px;
        }

        .nav-tabs .nav-item .nav-link.active {
            background: var(--primary-color);
            color: var(--matte-white);
            border-bottom: 2px solid var(--primary-color);
        }

        .table {
            border-collapse: separate;
            border-spacing: 0 10px;
        }

        .table thead {
            background: var(--primary-color);
            color: var(--matte-white);
            font-weight: bold;
        }

        .table tbody tr {
            background: white;
            transition: transform var(--transition-speed);
        }

        .table tbody tr:hover {
            transform: scale(1.02);
        }

        .toast {
            background-color: var(--matte-black);
            color: var(--matte-white);
            border-radius: var(--border-radius);
            padding: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .toast-header {
            background-color: var(--primary-color);
            color: var(--matte-white);
            font-weight: bold;
        }
    </style>
    
</head>
<body>
    <?php include 'navbar.php'; ?>
    <div class="container mt-5">
        <h2>Manage Users</h2>

        <!-- Toast Container -->
        <div class="toast-container" id="toastContainer"></div>

        <a href="add_user.php" class="btn btn-primary mb-3">Add User</a>

        <ul class="nav nav-tabs">
            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#admins">Admins</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#staffs">Staff</a></li>
            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#members">Members</a></li>
        </ul>

        <div class="tab-content mt-3">
            <?php foreach (['admins' => $admins, 'staffs' => $staffs, 'members' => $members] as $type => $users): ?>
                <div class="tab-pane fade <?= ($type == 'admins') ? 'show active' : '' ?>" id="<?= htmlspecialchars($type) ?>">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="thead-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($user['id']); ?></td>
                                        <td><?= htmlspecialchars("{$user['firstname']} {$user['middlename']} {$user['lastname']}"); ?></td>
                                        <td><?= htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <button type="button" class="btn btn-danger btn-sm delete-btn" 
                                                    data-user-id="<?= htmlspecialchars($user['id']); ?>"
                                                    data-user-type="<?= htmlspecialchars(substr($type, 0, -1)); ?>"
                                                    data-bs-toggle="modal" data-bs-target="#deleteModal">
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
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
                    Are you sure you want to delete this user? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <form method="POST" id="deleteForm">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="user_id" id="deleteUserId">
                        <input type="hidden" name="user_type" id="deleteUserType">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="delete_user" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <script>
        $(document).ready(function() {
            // Show toast message
            function showToast(message, type = 'success') {
                const toastContainer = $('#toastContainer');
                const toast = $(`
                    <div class="toast align-items-center text-white bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="d-flex">
                            <div class="toast-body">${message}</div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                    </div>
                `);
                toastContainer.append(toast);
                toast.toast('show');
            }

            <?php if (isset($_SESSION['message'])): ?>
                showToast('<?= $_SESSION['message']; ?>', 'success');
                <?php unset($_SESSION['message']); ?>
            <?php endif; ?>

            // Handle delete button click
            $('.delete-btn').click(function() {
                const userId = $(this).data('user-id');
                const userType = $(this).data('user-type');
                
                $('#deleteUserId').val(userId);
                $('#deleteUserType').val(userType);
            });
        });
    </script>
    <?php include 'script.php';?>
</body>
</html>