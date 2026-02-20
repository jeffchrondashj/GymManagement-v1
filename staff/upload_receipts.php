<?php
session_start();
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['payment_id']) && isset($_FILES['receipt'])) {
    $payment_id = $_POST['payment_id'];

    // File upload settings
    $upload_dir = "receipts/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $file_name = basename($_FILES["receipt"]["name"]);
    $file_tmp = $_FILES["receipt"]["tmp_name"];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $allowed_exts = ["jpg", "jpeg", "png", "pdf"];
    $new_file_name = "receipt_" . time() . "_$payment_id.$file_ext";
    $file_path = $upload_dir . $new_file_name;

    if (in_array($file_ext, $allowed_exts)) {
        if (move_uploaded_file($file_tmp, $file_path)) {
            // Update payment status to 'Paid' and store receipt path
            $stmt = $pdo->prepare("UPDATE payments SET status = 'Paid', receipt_path = ? WHERE id = ?");
            if ($stmt->execute([$file_path, $payment_id])) {
                $_SESSION['success'] = "Receipt uploaded successfully. Payment marked as Paid.";
            } else {
                $_SESSION['error'] = "Database update failed.";
            }
        } else {
            $_SESSION['error'] = "File upload failed.";
        }
    } else {
        $_SESSION['error'] = "Invalid file format. Allowed formats: JPG, PNG, PDF.";
    }
}

header("Location: payments.php");
exit;
    