<?php
session_start();
include '../db.php';

// Ensure the user is an admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Check if payment ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid Payment ID.");
}

$payment_id = $_GET['id'];

// Handle file upload
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_FILES["receipt"]) && $_FILES["receipt"]["error"] == 0) {
        $target_dir = "../receipts/";
        $file_name = basename($_FILES["receipt"]["name"]);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_exts = ["jpg", "jpeg", "png", "pdf"];
        
        if (!in_array($file_ext, $allowed_exts)) {
            $error = "Invalid file type. Only JPG, PNG, and PDF files are allowed.";
        } else {
            $new_filename = "receipt_" . $payment_id . "_" . time() . "." . $file_ext;
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($_FILES["receipt"]["tmp_name"], $target_file)) {
                // Update the payment record with the receipt filename
                $stmt = $pdo->prepare("UPDATE payments SET receipt = ? WHERE id = ?");
                $stmt->execute([$new_filename, $payment_id]);

                $_SESSION['success'] = "Receipt uploaded successfully.";
                header("Location: payments.php");
                exit;
            } else {
                $error = "Failed to upload the file.";
            }
        }
    } else {
        $error = "No file uploaded or an error occurred.";
    }
}

// Get payment details
$stmt = $pdo->prepare("SELECT p.*, m.name AS member_name FROM payments p JOIN members m ON p.member_id = m.id WHERE p.id = ?");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payment) {
    die("Payment not found.");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Upload Receipt</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>📤 Upload Receipt for <?= htmlspecialchars($payment['member_name']) ?></h2>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="receipt" class="form-label">Select Receipt File (JPG, PNG, PDF)</label>
            <input type="file" name="receipt" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-success">📤 Upload</button>
        <a href="payments.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>

</body>
</html>
