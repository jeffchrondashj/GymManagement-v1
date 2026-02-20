<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch members for selection
$members = $pdo->query("SELECT * FROM members ORDER BY name ASC")->fetchAll();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $member_id = $_POST['member_id'];
    $check_in = $_POST['check_in'] ?? null;
    $check_out = $_POST['check_out'] ?? null;

    if ($check_in) {
        $stmt = $pdo->prepare("INSERT INTO attendance (member_id, check_in_time) VALUES (?, NOW())");
        $stmt->execute([$member_id]);
        echo "<script>alert('Check-in recorded successfully!'); window.location='attendance.php';</script>";
    } elseif ($check_out) {
        $stmt = $pdo->prepare("UPDATE attendance SET check_out_time = NOW() WHERE member_id = ? AND check_out_time IS NULL ORDER BY id DESC LIMIT 1");
        $stmt->execute([$member_id]);
        echo "<script>alert('Check-out recorded successfully!'); window.location='attendance.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Log Attendance</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <h2>Log Member Attendance</h2>
    <form method="post">
        <select name="member_id" class="form-control mb-2" required>
            <option value="">Select Member</option>
            <?php foreach ($members as $member) : ?>
                <option value="<?= $member['id'] ?>"><?= htmlspecialchars($member['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" name="check_in" class="btn btn-primary">Check-in</button>
        <button type="submit" name="check_out" class="btn btn-warning">Check-out</button>
        <a href="attendance.php" class="btn btn-secondary">Back</a>
    </form>
</div>
</body>
</html>
