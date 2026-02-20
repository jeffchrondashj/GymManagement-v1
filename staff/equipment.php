<?php
session_start();
include 'db.php';

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../index.php");
    exit;
}

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch equipment with pagination and search filter
$query = "SELECT * FROM equipment WHERE name LIKE :search LIMIT :start, :limit";
$stmt = $pdo->prepare($query);
$stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
$stmt->bindValue(':start', $start, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$equipment = $stmt->fetchAll();

// Count total records for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM equipment WHERE name LIKE :search");
$countStmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
$countStmt->execute();
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Equipment</title>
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
            max-width: 1200px;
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
            background-color: rgba(255, 189, 89, 0.05); /* Very light golden tint */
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
            margin-right: 5px;
        }

        .btn-success:hover {
            background-color: #e6a94e;
            border-color: #e6a94e;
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

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: var(--matte-black);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-primary:hover {
            background-color: #e6a94e;
            border-color: #e6a94e;
            color: var(--matte-black);
        }

        .alert {
            border-radius: 5px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .table th, .table td {
                padding: 10px;
            }

            .btn-sm {
                width: 100%;
                margin: 5px 0;
            }

            .container {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
<?php include "navbar.php"; ?>

<div class="container mt-4">
    <h2>🏋️ Gym Equipment</h2>

    <!-- Search Bar -->
    <form class="mb-3 d-flex" method="GET">
        <input type="text" name="search" class="form-control me-2" placeholder="Search equipment..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-primary">🔍 Search</button>
    </form>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Category</th>
                <th>Availability</th>
                <th>Last Maintenance</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($equipment): ?>
                <?php foreach ($equipment as $eq): ?>
                    <tr>
                        <td><?= $eq['id'] ?></td>
                        <td><?= htmlspecialchars($eq['name']) ?></td>
                        <td><?= htmlspecialchars($eq['category']) ?></td>
                        <td>
                            <span class="badge bg-<?= $eq['available'] ? 'success' : 'danger' ?>">
                                <?= $eq['available'] ? 'Available' : 'In Use' ?>
                            </span>
                        </td>
                        <td><?= date("F d, Y", strtotime($eq['last_maintenance'])) ?></td>
                        <td>
                            <button class="btn btn-info btn-sm viewHistory" data-id="<?= $eq['id'] ?>" data-name="<?= htmlspecialchars($eq['name']) ?>" data-bs-toggle="modal" data-bs-target="#maintenanceModal">📜 History</button>
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addMaintenanceModal<?= $eq['id'] ?>">🛠 Add Maintenance</button>
                        </td>
                    </tr>

                    <!-- Add Maintenance Modal -->
                    <div class="modal fade" id="addMaintenanceModal<?= $eq['id'] ?>" tabindex="-1" aria-labelledby="addMaintLabel<?= $eq['id'] ?>" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form action="add_maintenance.php" method="POST">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="addMaintLabel<?= $eq['id'] ?>">🛠 Add Maintenance - <?= htmlspecialchars($eq['name']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="equipment_id" value="<?= $eq['id'] ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Date</label>
                                            <input type="date" class="form-control" name="date" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Performed By</label>
                                            <input type="text" class="form-control" name="performed_by" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Details</label>
                                            <textarea class="form-control" name="details" rows="3" required></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-primary">Save Maintenance</button>
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" class="text-center text-muted">No equipment found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Maintenance History Modal -->
<div class="modal fade" id="maintenanceModal" tabindex="-1" aria-labelledby="maintenanceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="maintenanceModalLabel">🛠 Maintenance History</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h6 id="equipmentName"></h6>
                <div id="maintenanceContent" class="text-muted">Loading history...</div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/5.3.1/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    $(".viewHistory").click(function() {
        var equipmentId = $(this).data("id");
        var equipmentName = $(this).data("name");

        $("#equipmentName").text(equipmentName + " - Maintenance History");
        $("#maintenanceContent").html("<p class='text-muted'>Loading history...</p>");

        $.ajax({
            url: "fetch_maintenance.php",
            type: "GET",
            data: { equipment_id: equipmentId },
            success: function(data) {
                $("#maintenanceContent").html(data);
            }
        });
    });
});
</script>

</body>
</html>
