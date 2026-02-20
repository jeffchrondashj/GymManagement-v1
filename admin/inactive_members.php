<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch inactive members (no attendance in the last 30 days)
$inactive_members = $pdo->query("
    SELECT members.*, MAX(attendance.created_at) AS last_check_in 
    FROM members 
    LEFT JOIN attendance ON members.id = attendance.member_id 
    GROUP BY members.id 
    HAVING last_check_in IS NULL OR last_check_in < NOW() - INTERVAL 30 DAY
")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Inactive Members</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <h2>Inactive Members (No check-in for 30+ days)</h2>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Member Name</th>
                <th>Last Check-in</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inactive_members as $member) : ?>
                <tr>
                    <td><?= htmlspecialchars($member['name']) ?></td>
                    <td><?= $member['last_check_in'] ?: 'Never Checked-in' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
