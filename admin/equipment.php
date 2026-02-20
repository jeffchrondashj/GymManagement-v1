<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) && $_GET['page'] > 0 ? intval($_GET['page']) : 1;
$start = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchParam = "%" . htmlspecialchars($search, ENT_QUOTES, 'UTF-8') . "%";

// Fetch equipment with pagination and search filter
$query = "SELECT * FROM equipment WHERE name LIKE :search LIMIT :start, :limit";
$stmt = $pdo->prepare($query);
$stmt->bindValue(':search', $searchParam, PDO::PARAM_STR);
$stmt->bindValue(':start', $start, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count total records for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM equipment WHERE name LIKE :search");
$countStmt->bindValue(':search', $searchParam, PDO::PARAM_STR);
$countStmt->execute();
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Gym Equipment</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include "navbar.php"; ?>

<div class="container mt-4">
    <h2>🏋️ Gym Equipment</h2>

    <!-- Search Bar -->
    <form class="mb-3 d-flex" method="GET">
        <input type="text" name="search" class="form-control me-2" placeholder="Search equipment..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-primary">🔍 Search</button>
        <button type="button" class="btn btn-success ms-2" data-bs-toggle="modal" data-bs-target="#addEquipmentModal">➕ Add Equipment</button>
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
            <?php if (!empty($equipment)): ?>
                <?php foreach ($equipment as $eq): ?>
                    <tr>
                        <td><?= htmlspecialchars($eq['id']) ?></td>
                        <td><?= htmlspecialchars($eq['name']) ?></td>
                        <td><?= htmlspecialchars($eq['category']) ?></td>
                        <td>
                            <span class="badge bg-<?= $eq['available'] ? 'success' : 'danger' ?>">
                                <?= $eq['available'] ? 'Available' : 'In Use' ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars(date("F d, Y", strtotime($eq['last_maintenance']))) ?></td>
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

<!-- Add Equipment Modal -->
<div class="modal fade" id="addEquipmentModal" tabindex="-1" aria-labelledby="addEquipmentLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="add_equipment.php" method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="addEquipmentLabel">➕ Add Equipment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Equipment Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <input type="text" class="form-control" name="category" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Availability</label>
                        <select class="form-control" name="available" required>
                            <option value="1">Available</option>
                            <option value="0">In Use</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Add Equipment</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $(".viewHistory").click(function() {
        var equipmentId = $(this).data("id");
        var equipmentName = $(this).data("name");

        $("#equipmentName").text("Maintenance History for " + equipmentName);
        $("#maintenanceContent").html("<p class='text-muted'>Loading history...</p>");

        $.ajax({
            url: "fetch_maintenance.php",
            type: "GET",
            data: { equipment_id: equipmentId },
            success: function(response) {
                $("#maintenanceContent").html(response);
            },
            error: function() {
                $("#maintenanceContent").html("<p class='text-danger'>Failed to load history.</p>");
            }
        });
    });
});
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
