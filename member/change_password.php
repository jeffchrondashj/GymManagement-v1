<?php
session_start();
session_regenerate_id(true);
include '../include/db.php';

// Check if member is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: ../login.php");
    exit;
}

$error = '';
$success = '';

// CSRF token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid CSRF token!";
    } else {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Validate passwords
        if ($new_password !== $confirm_password) {
            $error = "New passwords don't match";
        } elseif (strlen($new_password) < 8) {
            $error = "Password must be at least 8 characters long";
        } elseif (!preg_match('/[A-Z]/', $new_password)) {
            $error = "Password must contain at least one uppercase letter";
        } elseif (!preg_match('/[a-z]/', $new_password)) {
            $error = "Password must contain at least one lowercase letter";
        } elseif (!preg_match('/\d/', $new_password)) {
            $error = "Password must contain at least one number";
        } elseif (!preg_match('/[\W_]/', $new_password)) {
            $error = "Password must contain at least one special character (e.g., !@#$%^&*)";
        } else {
            // Get current member's password hash
            $stmt = $pdo->prepare("SELECT password, email FROM members WHERE id = ?");
            $stmt->execute([$_SESSION['member_id']]);
            $member = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($member && password_verify($current_password, $member['password'])) {
                // Update password
                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $pdo->prepare("UPDATE members SET password = ? WHERE id = ?");
                
                if ($update_stmt->execute([$new_password_hash, $_SESSION['member_id']])) {
                    $success = "Password updated successfully";
                    $pdo->prepare("DELETE FROM password_resets WHERE email = ? AND role = 'members'")->execute([$member['email']]);
                    unset($_SESSION['csrf_token']);
                } else {
                    $error = "Failed to update password";
                }
            } else {
                $error = "Current password is incorrect";
            }
        }
    }
}

// Store messages in session to persist across reloads
$_SESSION['error'] = $error ?? '';
$_SESSION['success'] = $success ?? '';

if ($success) {
    header("Location: change-password.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - Member</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .password-requirement { font-size: 14px; color: red; }
        .valid { color: green; }
    </style>
</head>
<body>
<div class="container mt-5">
    <h2>Change Password</h2>

    <!-- Bootstrap Toast Notifications -->
    <div class="toast-container position-fixed top-0 end-0 p-3">
        <?php if (!empty($_SESSION['error'])): ?>
            <div class="toast align-items-center text-white bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <?php echo htmlspecialchars($_SESSION['error']); ?>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (!empty($_SESSION['success'])): ?>
            <div class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <?php echo htmlspecialchars($_SESSION['success']); ?>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
    </div>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <div class="mb-3">
            <label>Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>New Password</label>
            <input type="password" name="new_password" id="new_password" class="form-control" required>
            <small class="text-muted">Password must include:</small>
            <ul>
                <li id="length" class="password-requirement">At least 8 characters</li>
                <li id="uppercase" class="password-requirement">At least one uppercase letter</li>
                <li id="lowercase" class="password-requirement">At least one lowercase letter</li>
                <li id="number" class="password-requirement">At least one number</li>
                <li id="special" class="password-requirement">At least one special character (!@#$%^&*)</li>
            </ul>
        </div>

        <div class="mb-3">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-primary">Change Password</button>
        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<script>
    // Show Bootstrap toast notifications
    document.addEventListener("DOMContentLoaded", function () {
        const toastList = document.querySelectorAll('.toast');
        toastList.forEach(toast => new bootstrap.Toast(toast).show());
    });

    // Live Password Validation
    document.getElementById("new_password").addEventListener("input", function () {
        const value = this.value;
        document.getElementById("length").classList.toggle("valid", value.length >= 8);
        document.getElementById("uppercase").classList.toggle("valid", /[A-Z]/.test(value));
        document.getElementById("lowercase").classList.toggle("valid", /[a-z]/.test(value));
        document.getElementById("number").classList.toggle("valid", /\d/.test(value));
        document.getElementById("special").classList.toggle("valid", /[\W_]/.test(value));
    });
</script>

</body>
</html>
