<?php
session_start();
require '../db.php'; // Ensure database connection

if (!isset($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}

$member_id = $_SESSION['member_id'];

// Fetch member and membership details
try {
    $stmt = $pdo->prepare("
        SELECT m.*, p.name AS plan_name, p.duration, p.price 
        FROM members m
        LEFT JOIN membership_plans p ON m.plan_id = p.id
        WHERE m.id = ?
    ");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$member) {
        die("❌ Membership details not found.");
    }
} catch (PDOException $e) {
    die("❌ Error fetching membership details: " . $e->getMessage());
}

// Set default values
$plan_name = $member['plan_name'] ?? 'N/A';
$start_date = $member['start_date'] ?? 'N/A';
$end_date = $member['end_date'] ?? 'N/A';
$status = $member['status'] ?? 'Inactive';
$method = $member['method'] ?? 'N/A';
$membership_type = $member['membership_type'] ?? 'N/A';
$price = $member['price'] ?? 'N/A';

// Calculate remaining days
$remaining_days = "N/A";
if ($end_date !== "N/A") {
    $today = new DateTime();
    $expiry = new DateTime($end_date);
    $diff = $today->diff($expiry);
    $remaining_days = ($expiry >= $today) ? $diff->days . " days left" : "Expired";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Membership</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>🏋️‍♂️ My Membership</h2>

    <div class="card p-4 shadow">
        <table class="table table-bordered">
            <tr>
                <th>Membership Type:</th>
                <td><?= htmlspecialchars($membership_type) ?></td>
            </tr>
            <tr>
                <th>Plan:</th>
                <td><?= htmlspecialchars($plan_name) ?></td>
            </tr>
            <tr>
                <th>Start Date:</th>
                <td><?= htmlspecialchars($start_date) ?></td>
            </tr>
            <tr>
                <th>End Date:</th>
                <td><?= htmlspecialchars($end_date) ?></td>
            </tr>
            <tr>
                <th>Status:</th>
                <td>
                    <span class="badge <?= ($status == 'Active') ? 'bg-success' : 'bg-danger' ?>">
                        <?= htmlspecialchars($status) ?>
                    </span>
                </td>
            </tr>
            <tr>
                <th>Remaining Days:</th>
                <td><?= htmlspecialchars($remaining_days) ?></td>
            </tr>
          
            <tr>
                <th>Price:</th>
                <td>Php<?= htmlspecialchars($price) ?></td>
            </tr>
        </table>

        <div class="mt-3">
            <a href="renew_membership.php" class="btn btn-primary">🔄 Renew Membership</a>
            <a href="my_profile.php" class="btn btn-secondary">👤 Back to Profile</a>
        </div>
    </div>
</div>

<?php include 'script.php';?>
</body>
</html>
