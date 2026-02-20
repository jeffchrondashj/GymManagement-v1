<?php
session_start();
include 'db.php';

// Redirect if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Validate and get plan ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid plan ID.");
}

$id = $_GET['id'];

// Fetch membership plan from database
$stmt = $pdo->prepare("SELECT * FROM membership_plans WHERE id = ?");
$stmt->execute([$id]);
$plan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$plan) {
    die("Membership plan not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $duration = trim($_POST['duration']);
    $price = trim($_POST['price']);
    $benefits = trim($_POST['benefits']);

    // Validate inputs
    if (empty($name) || empty($duration) || empty($price) || empty($benefits)) {
        $error = "All fields are required.";
    } elseif (!is_numeric($price) || $price <= 0) {
        $error = "Invalid price value.";
    } elseif (!is_numeric($duration) || $duration <= 0) {
        $error = "Invalid duration value.";
    } else {
        // Update the membership plan
        $stmt = $pdo->prepare("UPDATE membership_plans SET name=?, duration=?, price=?, benefits=? WHERE id=?");
        $stmt->execute([$name, $duration, $price, $benefits, $id]);

        header("Location: plans.php?success=updated");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Membership Plan</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>Edit Membership Plan</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label>Plan Name:</label>
            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($plan['name']) ?>" required>
        </div>

        <div class="mb-3">
            <label>Duration (Days):</label>
            <input type="number" name="duration" class="form-control" value="<?= htmlspecialchars($plan['duration']) ?>" required>
        </div>

        <div class="mb-3">
            <label>Price (Php):</label>
            <input type="number" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars($plan['price']) ?>" required>
        </div>

        <div class="mb-3">
            <label>Benefits:</label>
            <textarea name="benefits" class="form-control" required><?= htmlspecialchars($plan['benefits']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-success">✅ Update Plan</button>
        <a href="plans.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>

</body>
</html>
