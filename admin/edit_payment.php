<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: payments.php");
    exit;
}

$payment_id = $_GET['id'];

// Fetch payment details
$stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch();

if (!$payment) {
    header("Location: payments.php");
    exit;
}

// Fetch members & plans for dropdowns
$members = $pdo->query("SELECT id, name FROM members")->fetchAll();
$plans = $pdo->query("SELECT id, name, price FROM membership_plans")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $member_id = $_POST['member_id'];
    $plan_id = $_POST['plan_id'];
    $amount = $_POST['amount'];
    $payment_date = $_POST['payment_date'];
    $status = $_POST['status'];
    $receipt = $payment['receipt'];

    // Handle receipt upload
    if (!empty($_FILES['receipt']['name'])) {
        $target_dir = "../uploads/";
        $receipt = time() . "_" . basename($_FILES["receipt"]["name"]);
        $target_file = $target_dir . $receipt;
        move_uploaded_file($_FILES["receipt"]["tmp_name"], $target_file);
    }

    $stmt = $pdo->prepare("UPDATE payments SET member_id = ?, plan_id = ?, amount = ?, payment_date = ?, status = ?, receipt = ? WHERE id = ?");
    $stmt->execute([$member_id, $plan_id, $amount, $payment_date, $status, $receipt, $payment_id]);

    header("Location: payments.php?success=updated");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Payment</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>Edit Payment</h2>
    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label>Member:</label>
            <select name="member_id" class="form-control" required>
                <?php foreach ($members as $member): ?>
                    <option value="<?= $member['id'] ?>" <?= $member['id'] == $payment['member_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($member['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Plan:</label>
            <select name="plan_id" class="form-control" required>
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= $plan['id'] ?>" <?= $plan['id'] == $payment['plan_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($plan['name']) ?> (P<?= number_format($plan['price'], 2) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Amount (PHP):</label>
            <input type="number" step="0.01" name="amount" class="form-control" value="<?= $payment['amount'] ?>" required>
        </div>
        <div class="mb-3">
            <label>Payment Date:</label>
            <input type="date" name="payment_date" class="form-control" value="<?= $payment['payment_date'] ?>" required>
        </div>
        <div class="mb-3">
            <label>Status:</label>
            <select name="status" class="form-control">
                <option value="Pending" <?= $payment['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="Paid" <?= $payment['status'] == 'Paid' ? 'selected' : '' ?>>Paid</option>
                <option value="Overdue" <?= $payment['status'] == 'Overdue' ? 'selected' : '' ?>>Overdue</option>
            </select>
        </div>
        <div class="mb-3">
            <label>Upload Receipt (Optional):</label>
            <input type="file" name="receipt" class="form-control">
            <?php if ($payment['receipt']): ?>
                <p>Current Receipt: <a href="../uploads/<?= htmlspecialchars($payment['receipt']) ?>" target="_blank">📄 View</a></p>
            <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-success">✅ Update Payment</button>
        <a href="payments.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>
</body>
</html>
