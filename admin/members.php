<?php
session_start();
require '../db.php';

// Ensure only admin can access
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Generate CSRF Token if not already set
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch members with search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$whereClause = "";
$params = [];

if ($search) {
    $whereClause = "WHERE m.id LIKE :search OR m.firstname LIKE :search OR m.email LIKE :search OR 
                           m.status LIKE :search OR p.name LIKE :search";
    $params[':search'] = "%$search%";
}

try {
    $query = "
        SELECT m.id, m.photo, m.generation_title, m.firstname, m.middlename, m.lastname,
               m.email, m.phone, m.status, m.start_date, m.end_date, p.name AS plan_name
        FROM members m
        LEFT JOIN membership_plans p ON m.plan_id = p.id
        $whereClause
        ORDER BY m.created_at DESC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_message'] = "❌ Error fetching members: " . $e->getMessage();
    header("Location: error.php"); // Redirect to a proper error page
    exit;
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Members</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
            margin-top: 30px;
            max-width: 1200px;
        }
        .table {
            background-color: #FFF;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(45, 45, 45, 0.1);
        }
        .profile-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
        }
        .btn {
            transition: all 0.3s ease;
        }
        .badge.bg-success {
            background-color: var(--primary-color) !important;
            color: var(--matte-black);
        }
        .badge.bg-secondary {
            background-color: var(--matte-black) !important;
            color: var(--matte-white);
        }
        .message-container .alert {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <!-- Header Section -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>👥 Manage Members</h2>
            <div>
                
                <a href="expiring_member.php" class="btn btn-outline-primary">⏳ Expiring Members</a>
            </div>
        </div>

        <!-- Search Bar -->
        <form method="GET" class="mb-4">
            <div class="input-group">
                <input type="text" name="search" class="form-control" 
                       placeholder="🔍 Search by name, email, status, or plan" 
                       value="<?= isset($search) ? htmlspecialchars($search) : '' ?>" 
                       aria-label="Search members">
                <button class="btn btn-primary" type="submit">Search</button>
            </div>
        </form>

        <!-- Messages Container -->
        <div class="message-container"></div>

        <!-- Members Table -->
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th scope="col">Photo</th>
                        <th scope="col">First Name</th>
                        <th scope="col">Middle Name</th>
                        <th scope="col">Last Name</th>
                        <th scope="col">Gen. Title</th>
                        <th scope="col">Email</th>
                        <th scope="col">Phone</th>
                        <th scope="col">Plan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Start Date</th>
                        <th scope="col">End Date</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if (empty($members)) {
                        echo '<tr><td colspan="12" class="text-center">No members found.</td></tr>';
                    } else {
                        foreach ($members as $member): 
                    ?>
                        <tr id="row-<?= htmlspecialchars($member['id']) ?>">
                            <td>
                                <img src="<?= htmlspecialchars($member['photo'] ?: '../assets/default.png') ?>" 
                                     class="profile-photo" 
                                     alt="Profile photo of <?= htmlspecialchars($member['firstname']) ?>">
                            </td>
                            <td><?= htmlspecialchars($member['firstname']) ?></td>
                            <td><?= htmlspecialchars($member['middlename'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($member['lastname']) ?></td>
                            <td><?= htmlspecialchars($member['generation_title'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($member['email']) ?></td>
                            <td><?= htmlspecialchars($member['phone']) ?></td>
                            <td><?= htmlspecialchars($member['plan_name'] ?? 'No Plan') ?></td>
                            <td>
                                <span class="badge status-badge <?= $member['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= htmlspecialchars($member['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?= htmlspecialchars($member['start_date'] ?? 'Not Set') ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($member['end_date'] ?? 'Not Set') ?>
                            </td>
                            <td>
                                <button class="btn btn-sm member-action btn-<?= $member['status'] === 'Active' ? 'warning' : 'success' ?>"
                                        data-id="<?= htmlspecialchars($member['id']) ?>"
                                        data-action="<?= $member['status'] === 'Active' ? 'deactivate' : 'activate' ?>">
                                    <?= $member['status'] === 'Active' ? '⛔ Deactivate' : '✅ Activate' ?>
                                </button>
                                <a href="edit_member.php?id=<?= htmlspecialchars($member['id']) ?>" 
                                   class="btn btn-info btn-sm">✏️ Edit</a>
                                <button class="btn btn-danger btn-sm member-action" 
                                        data-id="<?= htmlspecialchars($member['id']) ?>" 
                                        data-action="delete">🗑️ Delete</button>
                            </td>
                        </tr>
                    <?php 
                        endforeach; 
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    $(document).ready(function () {
        // Handle member actions (activate/deactivate/delete)
        $(".member-action").on("click", function () {
            const button = $(this);
            const memberId = button.data("id");
            const action = button.data("action");
            const csrfToken = "<?= isset($_SESSION['csrf_token']) ? htmlspecialchars($_SESSION['csrf_token']) : '' ?>";
            const row = $("#row-" + memberId);

            if (!csrfToken) {
                $(".message-container").html('<div class="alert alert-danger">❌ CSRF token missing.</div>');
                return;
            }

            $.ajax({
                url: "member_action.php",
                type: "POST",
                data: { 
                    member_id: memberId, 
                    action: action, 
                    csrf_token: csrfToken 
                },
                dataType: "json",
                beforeSend: function () {
                    button.prop("disabled", true).addClass('disabled');
                },
                success: function (response) {
                    const alertClass = response.status === 'success' ? 'success' : 'danger';
                    $(".message-container").html(`<div class="alert alert-${alertClass}">${response.message}</div>`);

                    if (response.deleted) {
                        row.fadeOut("slow", function () { $(this).remove(); });
                    } else if (response.status === 'success') {
                        const newStatus = response.new_status;
                        row.find(".status-badge")
                           .removeClass("bg-success bg-secondary")
                           .addClass(newStatus === "Active" ? "bg-success" : "bg-secondary")
                           .text(newStatus);
                        button.text(newStatus === "Active" ? "⛔ Deactivate" : "✅ Activate")
                              .removeClass("btn-warning btn-success")
                              .addClass(newStatus === "Active" ? "btn-warning" : "btn-success")
                              .data("action", newStatus === "Active" ? "deactivate" : "activate");
                    }
                },
                error: function (xhr, status, error) {
                    $(".message-container").html(`<div class="alert alert-danger">❌ An error occurred: ${error}</div>`);
                },
                complete: function () {
                    button.prop("disabled", false).removeClass('disabled');
                }
            });
        });
    });
    </script>
</body>
</html>