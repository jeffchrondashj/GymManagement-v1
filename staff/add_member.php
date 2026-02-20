<?php
session_start();
include '../db.php';

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch membership plans
$stmt = $pdo->query("SELECT * FROM membership_plans ORDER BY name ASC");
$plans = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $dob = $_POST['dob'];
    $plan_id = $_POST['plan_id'];
    $start_date = $_POST['start_date'];
    $end_date = date('Y-m-d', strtotime("+1 month", strtotime($start_date))); // Default: 1 month
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Get duration and calculate end date based on selected plan
    $stmt = $pdo->prepare("SELECT duration FROM membership_plans WHERE id = ?");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch();
    
    if ($plan['duration'] == 'Quarterly') {
        $end_date = date('Y-m-d', strtotime("+3 months", strtotime($start_date)));
    } elseif ($plan['duration'] == 'Annual') {
        $end_date = date('Y-m-d', strtotime("+1 year", strtotime($start_date)));
    }

    $stmt = $pdo->prepare("INSERT INTO members (name, email, phone, dob, plan_id, start_date, end_date, password) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $phone, $dob, $plan_id, $start_date, $end_date, $password]);

    header("Location: members.php?success=added");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Member</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>


<div class="container mt-4">
    <h2>Add New Member</h2>
    <form method="POST">
        <div class="mb-3">
            <label>Name:</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Email:</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Phone:</label>
            <input type="text" name="phone" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Date of Birth:</label>
            <input type="date" name="dob" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Membership Plan:</label>
            <select name="plan_id" class="form-control" required>
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= $plan['id'] ?>">
                        <?= htmlspecialchars($plan['name']) ?> (<?= htmlspecialchars($plan['duration']) ?> - $<?= htmlspecialchars($plan['price']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Start Date:</label>
            <input type="date" name="start_date" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Password:</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-success">✅ Add Member</button>
        <a href="members.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>
</body>
</html>
