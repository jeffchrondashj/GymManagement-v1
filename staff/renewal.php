<?php
session_start();
require '../db.php';

// Ensure staff is logged in
if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch pending renewal requests
$query = "SELECT r.id, m.name AS member_name, m.email, m.phone, p.name AS plan_name, p.duration 
          FROM membership_requests r
          JOIN members m ON r.member_id = m.id
          JOIN membership_plans p ON r.plan_id = p.id
          WHERE r.status = 'Pending'";

$stmt = $pdo->prepare($query);
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Approve Renewal Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve'])) {
    $request_id = $_POST['request_id'];

    // Fetch request details
    $stmt = $pdo->prepare("SELECT member_id, plan_id, duration FROM membership_requests 
                           JOIN membership_plans ON membership_requests.plan_id = membership_plans.id 
                           WHERE membership_requests.id = ?");
    $stmt->execute([$request_id]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($request) {
        $member_id = $request['member_id'];
        $plan_id = $request['plan_id'];
        $duration = (int)$request['duration'];

        // Calculate new end date based on plan duration
        $new_end_date = date('Y-m-d', strtotime("+$duration months"));

        // Update member's membership
        $updateStmt = $pdo->prepare("UPDATE members SET plan_id = ?, start_date = CURDATE(), end_date = ?, status = 'Active' WHERE id = ?");
        $updateStmt->execute([$plan_id, $new_end_date, $member_id]);

        // Mark request as approved
        $deleteStmt = $pdo->prepare("DELETE FROM membership_requests WHERE id = ?");
        $deleteStmt->execute([$request_id]);

        $_SESSION['success'] = "✅ Membership renewal approved!";
        header("Location: staff_approve_renewal.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Membership Renewals</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .container {
            margin-top: 40px;
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container">
    <h2 class="mb-3">✅ Approve Membership Renewals</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <table class="table table-hover table-bordered">
        <thead class="table-dark">
            <tr>
                <th>Member Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Requested Plan</th>
                <th>Approve</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($requests)): ?>
                <?php foreach ($requests as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['member_name']) ?></td>
                    <td><?= htmlspecialchars($r['email']) ?></td>
                    <td><?= htmlspecialchars($r['phone']) ?></td>
                    <td><?= htmlspecialchars($r['plan_name']) ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                            <button type="submit" name="approve" class="btn btn-success btn-sm">✔ Approve</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center">No pending renewal requests.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
