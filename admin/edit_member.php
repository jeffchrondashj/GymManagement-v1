<?php
session_start();
include 'db.php';

// Check if admin is logged in and ID is provided
if (!isset($_SESSION['admin_id']) || !isset($_GET['id'])) {
    header("Location: members.php");
    exit;
}

$id = $_GET['id'];

// Function to fetch member data
function fetchMember($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Function to fetch membership plans
function fetchPlans($pdo) {
    $stmt = $pdo->query("SELECT id, name FROM membership_plans ORDER BY name ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Initial data load
$member = fetchMember($pdo, $id);
if (!$member) {
    header("Location: members.php");
    exit;
}

$plans = fetchPlans($pdo);
if ($plans === false) {
    $error = "❌ Failed to load membership plans!";
    $plans = []; // Fallback to empty array
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $membership_type = $_POST['membership_type'] ?? '';
    $plan_id = !empty($_POST['plan_id']) ? $_POST['plan_id'] : null;
    $status = $_POST['status'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';

    // Validation checks
    if ($end_date < $start_date) {
        $error = "❌ End date cannot be before start date!";
    } else {
        try {
            // Update member record
            $stmt = $pdo->prepare("
                UPDATE members 
                SET membership_type = ?, plan_id = ?, status = ?, 
                    start_date = ?, end_date = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $membership_type,
                $plan_id,
                $status,
                $start_date,
                $end_date,
                $id
            ]);

            // Refresh member data after update
            $member = fetchMember($pdo, $id);
            if (!$member) {
                $error = "❌ Failed to refresh member data after update!";
            } else {
                $success = "✅ Member updated successfully!";
            }
        } catch (PDOException $e) {
            $error = "❌ Error updating member: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Member</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script>
        function validateDates() {
            const start = document.getElementById("start_date").value;
            const end = document.getElementById("end_date").value;
            if (start && end && end < start) {
                alert("❌ End date cannot be before start date!");
                document.getElementById("end_date").value = '';
            }
        }
    </script>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container mt-4">
        <h2>✏️ Edit Member</h2>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Membership Type:</label>
                <select name="membership_type" class="form-control" required>
                    <option value="Student" <?= ($member['membership_type'] ?? '') === 'Student' ? 'selected' : '' ?>>Student</option>
                    <option value="Regular" <?= ($member['membership_type'] ?? '') === 'Regular' ? 'selected' : '' ?>>Regular</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Membership Plan:</label>
                <select name="plan_id" class="form-control">
                    <option value="">-- Select Plan --</option>
                    <?php foreach ($plans as $plan): ?>
                        <option value="<?= $plan['id'] ?>" <?= ($member['plan_id'] ?? null) == $plan['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($plan['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Status:</label>
                <select name="status" class="form-control" required>
                    <option value="Active" <?= ($member['status'] ?? '') === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= ($member['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Start Date:</label>
                <input type="date" id="start_date" name="start_date" 
                       value="<?= htmlspecialchars($member['start_date'] ?? '') ?>" 
                       class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">End Date:</label>
                <input type="date" id="end_date" name="end_date" 
                       value="<?= htmlspecialchars($member['end_date'] ?? '') ?>" 
                       class="form-control" required onblur="validateDates()">
            </div>

            <button type="submit" class="btn btn-primary">💾 Update Member</button>
            <a href="members.php" class="btn btn-secondary">🔙 Back</a>
        </form>
    </div>
</body>
</html>