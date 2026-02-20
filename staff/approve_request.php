<?php
session_start();
require '../db.php';

if (!isset($_SESSION['staff_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch pending renewal requests
$query = "SELECT r.id, m.name AS member_name, p.name AS plan_name, p.price 
          FROM membership_requests r
          JOIN members m ON r.member_id = m.id
          JOIN membership_plans p ON r.plan_id = p.id
          WHERE r.status = 'Pending'";

$stmt = $pdo->prepare($query);
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle Approve/Reject actions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $request_id = $_POST['request_id'];
    $action = $_POST['action'];

    if ($action == "Approve") {
        // Update status to Approved
        $stmt = $pdo->prepare("UPDATE membership_requests SET status = 'Approved' WHERE id = ?");
        $stmt->execute([$request_id]);

        $_SESSION['success'] = "✅ Membership renewal approved. Proceed to payment.";
    } elseif ($action == "Reject") {
        // Update status to Rejected
        $stmt = $pdo->prepare("UPDATE membership_requests SET status = 'Rejected' WHERE id = ?");
        $stmt->execute([$request_id]);

        $_SESSION['error'] = "❌ Membership renewal request rejected.";
    }

    header("Location: approve_requests.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Approve Renewal Requests</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>📩 Pending Membership Renewals</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php elseif (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <table class="table table-hover">
        <thead class="table-dark">
            <tr>
                <th>Member</th>
                <th>Plan</th>
                <th>Price</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['member_name']) ?></td>
                    <td><?= htmlspecialchars($r['plan_name']) ?></td>
                    <td>₱<?= number_format($r['price'], 2) ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                            <button type="submit" name="action" value="Approve" class="btn btn-success btn-sm">✅ Approve</button>
                            <button type="submit" name="action" value="Reject" class="btn btn-danger btn-sm">❌ Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>
