<?php
session_start();
require '../db.php'; // Ensure correct database connection

if (!isset($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m'); // Default to the current month

// Fetch payment records for the logged-in member, filtered by selected month
try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.payment_date, p.amount, p.status, p.receipt, mp.name AS plan_name
        FROM payments p
        LEFT JOIN membership_plans mp ON p.plan_id = mp.id
        WHERE p.member_id = ? AND DATE_FORMAT(p.payment_date, '%Y-%m') = ?
        ORDER BY p.payment_date DESC
    ");
    $stmt->execute([$member_id, $selected_month]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("❌ Error fetching payment records: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Payments</title>
    <!-- Bootstrap CSS with Fallback -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          integrity="sha384-rbsA4hKNJ+7eJ1ua5TfKEqzQlYq0+MSwOU0J1L1ymk6LBQZ7bA7iU3l+zuI5t9CX" crossorigin="anonymous"
          onerror="this.onerror=null;this.href='assets/css/bootstrap.min.css';">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>💳 My Payments</h2>

    <!-- Month Filter -->
    <form method="GET" class="mb-3">
        <label for="month" class="form-label">Filter by Month:</label>
        <input type="month" id="month" name="month" class="form-control w-auto d-inline-block"
               value="<?= htmlspecialchars($selected_month) ?>" required>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Date</th>
                <th>Membership Plan</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Receipt</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($payments) > 0): ?>
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><?= htmlspecialchars($payment['payment_date']) ?></td>
                        <td><?= htmlspecialchars($payment['plan_name'] ?? 'N/A') ?></td>
                        <td>₱<?= number_format($payment['amount'], 2) ?></td>
                        <td>
                            <span class="badge 
                                <?= $payment['status'] == 'Paid' ? 'bg-success' : 
                                    ($payment['status'] == 'Pending' ? 'bg-warning' : 'bg-danger') ?>">
                                <?= htmlspecialchars($payment['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($payment['receipt']): ?>
                                <a href="../uploads/receipts/<?= htmlspecialchars($payment['receipt']) ?>" target="_blank" class="btn btn-primary btn-sm">
                                    📄 Download
                                </a>
                            <?php else: ?>
                                <span class="text-muted">No receipt</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5" class="text-center">No payment records found for this month.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Bootstrap JS with Fallback -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-4oVY+vQGLgFO8zOizYlO4EwLSQwuc6ddlfpUta2lmDY56hOsIu4h+Ph3G7A4U3mS" 
        crossorigin="anonymous"
        onerror="this.onerror=null;this.src='assets/js/bootstrap.bundle.min.js';">
</script>
</body>
</html>
