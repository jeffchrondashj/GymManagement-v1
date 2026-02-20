<?php
session_start();
include '../db.php';

// Ensure user is logged in (Admin or Staff)
if (!isset($_SESSION['staff_id']) && !isset($_SESSION['admin_id'])) { 
    header("Location: ../index.php");
    exit;
}

// Check if payment ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Invalid payment ID.";
    header("Location: payments.php");
    exit;
}

$payment_id = $_GET['id'];

// Handle receipt upload
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["receipt"])) {
    $file = $_FILES["receipt"];

    // Check if the file is valid
    if ($file["error"] == 0) {
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];
        $file_ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

        if (in_array($file_ext, $allowed_extensions)) {
            $new_filename = "receipt_" . time() . "_" . $payment_id . "." . $file_ext;
            $upload_path = "../receipts/" . $new_filename;

            if (move_uploaded_file($file["tmp_name"], $upload_path)) {
                // Update database with the receipt filename
                $query = "UPDATE payments SET receipt = ? WHERE id = ?";
                $stmt = $pdo->prepare($query);
                if ($stmt->execute([$new_filename, $payment_id])) {
                    $_SESSION['success'] = "Receipt uploaded successfully.";
                } else {
                    $_SESSION['error'] = "Database update failed.";
                }
            } else {
                $_SESSION['error'] = "File upload failed.";
            }
        } else {
            $_SESSION['error'] = "Invalid file type. Only JPG, PNG, and PDF allowed.";
        }
    } else {
        $_SESSION['error'] = "Error uploading file.";
    }

    header("Location: payments.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Upload Receipt</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h4>📤 Upload Receipt</h4>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="receipt" class="form-label">Select Receipt File (JPG, PNG, PDF)</label>
                    <input type="file" name="receipt" class="form-control" accept=".jpg, .jpeg, .png, .pdf" required>
                </div>
                <button type="submit" class="btn btn-success">📤 Upload</button>
                <a href="payments.php" class="btn btn-secondary">🔙 Back</a>
            </form>
        </div>
    </div>
</div>

</body>
</html>
