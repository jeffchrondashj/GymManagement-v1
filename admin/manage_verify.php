<?php
session_start();
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST['email'];
    $code = $_POST['verification_code'];
    $table = $_POST['user_type'];

    $stmt = $pdo->prepare("SELECT * FROM $table WHERE email=? AND verification_code=? AND is_verified=0");
    $stmt->execute([$email, $code]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $stmt = $pdo->prepare("UPDATE $table SET is_verified=1 WHERE email=?");
        $stmt->execute([$email]);

        $_SESSION['message'] = "Your email has been verified!";
        header("Location: login.php");
        exit();
    } else {
        $_SESSION['message'] = "Invalid verification code or email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Email Verification</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <h2>Email Verification</h2>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-warning"><?= $_SESSION['message']; unset($_SESSION['message']); ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Email:</label>
        <input type="email" name="email" required class="form-control">

        <label>Verification Code:</label>
        <input type="text" name="verification_code" required class="form-control">

        <label>User Type:</label>
        <select name="user_type" required class="form-control">
            <option value="admin">Admin</option>
            <option value="staff">Staff</option>
            <option value="members">Member</option>
        </select>

        <button type="submit" class="btn btn-success mt-3">Verify</button>
    </form>
</div>
</body>
</html>
