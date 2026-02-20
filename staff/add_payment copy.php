<?php
session_start();
include 'db.php';

// Redirect if admin is not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch members and plans
$members = $pdo->query("SELECT id, firstname, lastname, generation_title FROM members")->fetchAll();
$plans = $pdo->query("SELECT id, name, price FROM membership_plans")->fetchAll();

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];

    // Sanitize & validate inputs
    $member_id = filter_input(INPUT_POST, 'member_id', FILTER_VALIDATE_INT);
    $plan_id = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $payment_date = $_POST['payment_date'];
    $status = $_POST['status'];

    if (!$member_id) $errors[] = "Invalid member selection.";
    if (!$plan_id) $errors[] = "Invalid plan selection.";
    if (!$amount || $amount <= 0) $errors[] = "Amount must be a positive number.";
    if (empty($payment_date)) $errors[] = "Payment date is required.";
    if (!in_array($status, ['Pending', 'Paid', 'Overdue'])) $errors[] = "Invalid payment status.";

    // Handle receipt upload
    $receipt = null;
    if (!empty($_FILES['receipt']['name'])) {
        $upload_dir = "../uploads/";
        $file_ext = strtolower(pathinfo($_FILES["receipt"]["name"], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];

        if (!in_array($file_ext, $allowed_ext)) {
            $errors[] = "Invalid file type. Allowed: JPG, PNG, PDF.";
        } elseif ($_FILES['receipt']['size'] > 5000000) {
            $errors[] = "File too large. Maximum 5MB.";
        } else {
            $receipt = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES["receipt"]["name"]);
            if (!move_uploaded_file($_FILES["receipt"]["tmp_name"], $upload_dir . $receipt)) {
                $errors[] = "Failed to upload receipt.";
            }
        }
    }

    // Insert into database if no errors
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO payments (member_id, plan_id, amount, payment_date, status, receipt) 
                                   VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$member_id, $plan_id, $amount, $payment_date, $status, $receipt]);
            header("Location: payments.php?success=added");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Add Payment</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css">
    <style>
        .error { color: red; font-size: 0.9em; }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>Add New Payment</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p class="error"><?= htmlspecialchars($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="paymentForm" onsubmit="return validateForm()">
        <div class="mb-3">
            <label>Member:</label>
            <select name="member_id" class="form-control select2" required>
                <option value="">Select Member</option>
                <?php foreach ($members as $member): ?>
                    <?php 
                    $fullName = htmlspecialchars($member['firstname'] . ' ' . $member['lastname']);
                    if (!empty($member['generation_title'])) {
                        $fullName .= ' ' . htmlspecialchars($member['generation_title']);
                    }
                    ?>
                    <option value="<?= $member['id'] ?>"><?= $fullName ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="mb-3">
            <label>Plan:</label>
            <select name="plan_id" class="form-control select2" required>
                <option value="">Select Plan</option>
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= $plan['id'] ?>" data-price="<?= $plan['price'] ?>">
                        <?= htmlspecialchars($plan['name']) ?> (P<?= number_format($plan['price'], 2) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Amount (PHP):</label>
            <input type="number" step="0.01" name="amount" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Payment Date:</label>
            <input type="date" name="payment_date" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Status:</label>
            <select name="status" class="form-control">
                <option value="Pending">Pending</option>
                <option value="Paid">Paid</option>
                <option value="Overdue">Overdue</option>
            </select>
        </div>

        <div class="mb-3">
            <label>Upload Receipt (Optional):</label>
            <input type="file" name="receipt" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
        </div>

        <button type="submit" class="btn btn-success">✅ Add Payment</button>
        <a href="payments.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>

<!-- JS & Select2 -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('.select2').select2({ width: '100%' });
    });

    function validateForm() {
        let isValid = true;
        const amount = document.querySelector('input[name="amount"]');
        const paymentDate = document.querySelector('input[name="payment_date"]');
        const receipt = document.querySelector('input[name="receipt"]');

        // Reset previous error messages
        document.querySelectorAll('.error-text').forEach(e => e.remove());

        if (!amount.value || parseFloat(amount.value) <= 0) {
            amount.insertAdjacentHTML('afterend', '<span class="error-text error">Amount must be greater than 0</span>');
            isValid = false;
        }

        if (!paymentDate.value) {
            paymentDate.insertAdjacentHTML('afterend', '<span class="error-text error">Please select a payment date</span>');
            isValid = false;
        }

        if (receipt.files.length > 0) {
            const fileExt = receipt.files[0].name.split('.').pop().toLowerCase();
            const allowedExt = ['jpg', 'jpeg', 'png', 'pdf'];
            if (!allowedExt.includes(fileExt)) {
                receipt.insertAdjacentHTML('afterend', '<span class="error-text error">Invalid file type</span>');
                isValid = false;
            }
        }

        return isValid;
    }
</script>

</body>
</html>
