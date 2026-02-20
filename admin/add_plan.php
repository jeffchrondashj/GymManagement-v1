<?php
session_start();
require '../db.php'; // Ensure correct database connection

// Redirect if the admin is not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Initialize messages
$successMsg = $errorMsg = "";

// Allowed duration values
$validDurations = [30, 90, 365];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize inputs
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $duration = filter_input(INPUT_POST, 'duration', FILTER_VALIDATE_INT);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $benefits = filter_input(INPUT_POST, 'benefits', FILTER_SANITIZE_STRING);

    // Server-side validation
    $errors = [];

    // Validate name
    if (empty($name)) {
        $errors[] = "❌ Plan name is required.";
    } elseif (strlen($name) > 100) {
        $errors[] = "❌ Plan name must not exceed 100 characters.";
    }

    // Validate duration
    if (!$duration || !in_array($duration, $validDurations)) {
        $errors[] = "❌ Invalid duration selected.";
    }

    // Validate price
    if ($price === false || $price === null) {
        $errors[] = "❌ Price must be a valid number.";
    } elseif ($price < 1) {
        $errors[] = "❌ Price must be at least ₱1.";
    } elseif ($price > 999999.99) {
        $errors[] = "❌ Price must not exceed ₱999,999.99.";
    }

    // Validate benefits
    if (empty($benefits)) {
        $errors[] = "❌ Benefits description is required.";
    } elseif (strlen($benefits) > 1000) {
        $errors[] = "❌ Benefits must not exceed 1000 characters.";
    }

    // Check if plan name already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM membership_plans WHERE name = ?");
    $stmt->execute([$name]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "❌ A plan with this name already exists.";
    }

    // If no errors, proceed with insertion
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO membership_plans (name, duration, price, benefits) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $duration, $price, $benefits]);
            $successMsg = "✅ Membership plan added successfully!";
            
            // Clear form data after successful submission
            $_POST = array();
        } catch (PDOException $e) {
            $errors[] = "❌ Database error: " . $e->getMessage();
        }
    }

    // Combine errors into single message
    if (!empty($errors)) {
        $errorMsg = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Membership Plan</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>➕ Add New Membership Plan</h2>

    <!-- Success / Error Messages -->
    <?php if (!empty($successMsg)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($successMsg); ?></div>
    <?php elseif (!empty($errorMsg)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMsg); ?></div>
    <?php endif; ?>

    <form method="POST" id="membershipForm">
        <div class="mb-3">
            <label class="form-label">Plan Name:</label>
            <input type="text" name="name" id="name" class="form-control" 
                   value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>" 
                   maxlength="100" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Duration (Days):</label>
            <select name="duration" id="duration" class="form-control" required>
                <option value="30" <?= isset($_POST['duration']) && $_POST['duration'] == 30 ? 'selected' : '' ?>>30 Days (1 Month)</option>
                <option value="90" <?= isset($_POST['duration']) && $_POST['duration'] == 90 ? 'selected' : '' ?>>90 Days (3 Months)</option>
                <option value="365" <?= isset($_POST['duration']) && $_POST['duration'] == 365 ? 'selected' : '' ?>>365 Days (Annual)</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Price (₱):</label>
            <input type="number" step="0.01" name="price" id="price" class="form-control" 
                   value="<?= isset($_POST['price']) ? htmlspecialchars($_POST['price']) : '' ?>" 
                   min="1" max="999999.99" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Benefits:</label>
            <textarea name="benefits" id="benefits" class="form-control" 
                      maxlength="1000" required><?= isset($_POST['benefits']) ? htmlspecialchars($_POST['benefits']) : '' ?></textarea>
        </div>
        <button type="submit" class="btn btn-success">✅ Add Plan</button>
        <a href="plans.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Client-side validation remains unchanged
document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("membershipForm").addEventListener("submit", function (e) {
        let name = document.getElementById("name").value.trim();
        let duration = document.getElementById("duration").value;
        let price = document.getElementById("price").value.trim();
        let benefits = document.getElementById("benefits").value.trim();

        if (name === "" || duration === "" || price === "" || benefits === "") {
            alert("❌ All fields are required.");
            e.preventDefault();
            return;
        }

        if (isNaN(price) || parseFloat(price) < 1) {
            alert("❌ Price must be a valid number greater than or equal to ₱1.");
            e.preventDefault();
            return;
        }
    });
});
</script>

</body>
</html>