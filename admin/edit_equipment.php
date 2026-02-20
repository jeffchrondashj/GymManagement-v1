<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id']) || !isset($_GET['id'])) {
    header("Location: equipment.php");
    exit;
}

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM equipment WHERE id = ?");
$stmt->execute([$id]);
$equipment = $stmt->fetch();

if (!$equipment) {
    header("Location: equipment.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $category = $_POST['category'];
    $available = isset($_POST['available']) ? 1 : 0;
    $last_maintenance = $_POST['last_maintenance'];

    $stmt = $pdo->prepare("UPDATE equipment SET name=?, category=?, available=?, last_maintenance=? WHERE id=?");
    $stmt->execute([$name, $category, $available, $last_maintenance, $id]);

    header("Location: equipment.php?success=updated");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Equipment</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>Edit Equipment</h2>
    <form method="POST">
        <div class="mb-3">
            <label>Equipment Name:</label>
            <input type="text" name="name" value="<?= htmlspecialchars($equipment['name']) ?>" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Category:</label>
            <input type="text" name="category" value="<?= htmlspecialchars($equipment['category']) ?>" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Last Maintenance Date:</label>
            <input type="date" name="last_maintenance" value="<?= htmlspecialchars($equipment['last_maintenance']) ?>" class="form-control" required>
        </div>
        <div class="mb-3 form-check">
            <input type="checkbox" name="available" class="form-check-input" <?= ($equipment['available'] == 1) ? 'checked' : '' ?>>
            <label class="form-check-label">Available</label>
        </div>
        <button type="submit" class="btn btn-primary">💾 Update Equipment</button>
        <a href="equipment.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>
</body>
</html>
