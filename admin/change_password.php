<?php
session_start();
include 'db.php';

// Ensure the user is logged in as an admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Password validation pattern
    $password_pattern = '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';

    if ($new_password !== $confirm_password) {
        $error = "New passwords don't match.";
    } elseif (!preg_match($password_pattern, $new_password)) {
        $error = "Password must be at least 8 characters long and include at least one uppercase letter, one lowercase letter, one special character, and one number.";
    } else {
        // Get the admin's current password from the database
        $stmt = $pdo->prepare("SELECT password FROM admin WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($current_password, $admin['password'])) {
            // Update password
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE id = ?");
            if ($update_stmt->execute([$new_password_hash, $_SESSION['admin_id']])) {
                $success = "Password updated successfully.";
            } else {
                $error = "Failed to update password.";
            }
        } else {
            $error = "Current password is incorrect.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .valid { color: green; }
        .invalid { color: red; }
    </style>
    <script>
        function validatePassword() {
            let newPassword = document.getElementById("new_password").value;
            let confirmPassword = document.getElementById("confirm_password").value;
            let lengthCheck = document.getElementById("lengthCheck");
            let uppercaseCheck = document.getElementById("uppercaseCheck");
            let lowercaseCheck = document.getElementById("lowercaseCheck");
            let numberCheck = document.getElementById("numberCheck");
            let specialCharCheck = document.getElementById("specialCharCheck");
            let matchCheck = document.getElementById("matchCheck");

            let lengthValid = newPassword.length >= 8;
            let uppercaseValid = /[A-Z]/.test(newPassword);
            let lowercaseValid = /[a-z]/.test(newPassword);
            let numberValid = /\d/.test(newPassword);
            let specialCharValid = /[@$!%*?&]/.test(newPassword);
            let matchValid = newPassword === confirmPassword && confirmPassword !== "";

            lengthCheck.className = lengthValid ? "valid" : "invalid";
            uppercaseCheck.className = uppercaseValid ? "valid" : "invalid";
            lowercaseCheck.className = lowercaseValid ? "valid" : "invalid";
            numberCheck.className = numberValid ? "valid" : "invalid";
            specialCharCheck.className = specialCharValid ? "valid" : "invalid";
            matchCheck.className = matchValid ? "valid" : "invalid";

            return lengthValid && uppercaseValid && lowercaseValid && numberValid && specialCharValid && matchValid;
        }

        function checkForm(e) {
            if (!validatePassword()) {
                e.preventDefault();
            }
        }
    </script>
</head>
<body>
<div class="container mt-5">
    <h2>Change Password</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="post" onsubmit="checkForm(event)">
        <div class="mb-3">
            <label>Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>New Password</label>
            <input type="password" name="new_password" id="new_password" class="form-control" required onkeyup="validatePassword()">
        </div>
        <div class="mb-3">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required onkeyup="validatePassword()">
        </div>
        
        <div class="mb-3">
            <ul class="list-unstyled">
                <li id="lengthCheck" class="invalid">✔️ At least 8 characters</li>
                <li id="uppercaseCheck" class="invalid">✔️ At least 1 uppercase letter</li>
                <li id="lowercaseCheck" class="invalid">✔️ At least 1 lowercase letter</li>
                <li id="numberCheck" class="invalid">✔️ At least 1 number</li>
                <li id="specialCharCheck" class="invalid">✔️ At least 1 special character (@$!%*?&)</li>
                <li id="matchCheck" class="invalid">✔️ Passwords match</li>
            </ul>
        </div>

        <button type="submit" class="btn btn-primary">Change Password</button>
        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>
