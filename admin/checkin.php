<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch members
$stmt = $pdo->query("SELECT * FROM members ORDER BY name");
$members = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $member_id = $_POST['member_id'];
    $stmt = $pdo->prepare("INSERT INTO attendance (member_id, checkin_time, status) VALUES (?, NOW(), 'Checked In')");
    $stmt->execute([$member_id]);

    header("Location: attendance.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Check-In Member</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>Check-In Member</h2>
    <form method="POST">
        <div class="mb-3">
            <label>Select Member:</label>
            <select name="member_id" class="form-control" required>
                <option value="">-- Select Member --</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?= $member['id'] ?>"><?= $member['name'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-success">✅ Check-In</button>
        <a href="attendance.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>
</body>
</html>
