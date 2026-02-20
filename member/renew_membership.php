<?php
session_start();
require '../db.php';

if (!isset($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$message = "";

// Fetch current membership plan options
try {
    $stmt = $pdo->query("SELECT * FROM membership_plans ORDER BY price ASC");
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("❌ Error fetching plans: " . $e->getMessage());
}

// Handle renewal request
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['plan_id'], $_POST['payment_method'])) {
    $plan_id = $_POST['plan_id'];
    $payment_method = $_POST['payment_method'];

    if ($payment_method !== 'cash') {
        $message = "<p class='alert alert-info'>🚧 $payment_method is coming soon. Please select 'Cash Payment'.</p>";
    } else {
        // Check if member already has a pending request
        $stmt = $pdo->prepare("SELECT * FROM membership_requests WHERE member_id = ? AND status = 'Pending'");
        $stmt->execute([$member_id]);

        if ($stmt->fetch()) {
            $message = "<p class='alert alert-warning'>⚠️ You already have a pending renewal request.</p>";
        } else {
            try {
                // Insert renewal request
                $stmt = $pdo->prepare("INSERT INTO membership_requests (member_id, plan_id, payment_method) VALUES (?, ?, ?)");
                $stmt->execute([$member_id, $plan_id, $payment_method]);

                $message = "<p class='alert alert-success'>✅ Renewal request sent successfully! Please wait for admin approval.</p>";
            } catch (PDOException $e) {
                $message = "<p class='alert alert-danger'>❌ Error submitting request: " . $e->getMessage() . "</p>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Renew Membership</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>🔄 Renew/Buy Membership</h2>

    <?= $message ?>

    <form action="" method="post" class="card p-4 shadow">
        <div class="mb-3">
            <label class="form-label">Select a Plan</label>
            <select name="plan_id" class="form-select" required>
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= htmlspecialchars($plan['id']) ?>">
                        <?= htmlspecialchars($plan['name']) ?> - Php <?= number_format($plan['price'], 2) ?> 
                        (<?= ceil($plan['duration']) ?> Days)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Select Payment Method</label>
            <select name="payment_method" class="form-select" required>
                <option value="cash">💵 Cash Payment</option>
                <option value="gcash">📱 GCash (Coming Soon)</option>
                <option value="bank">🏦 Bank Transfer (Coming Soon)</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">📩 Buy / Renewal</button>
        <a href="membership.php" class="btn btn-secondary">🔙 Cancel</a>
    </form>
</div>

<?php include 'script.php';?>
</body>
</html>
