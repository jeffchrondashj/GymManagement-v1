<?php
session_start();
require_once 'include/db.php';

// Manually include PHPMailer files
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Logs actions into the `activity_logs` table.
 */
function logActivity(PDO $pdo, string $email, string $action, string $details) {
    $roles = ['admin', 'staff', 'members'];
    $user_id = null;
    $user_role = null;

    foreach ($roles as $role) {
        $stmt = $pdo->prepare("SELECT id FROM `$role` WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $user_id = $row['id'];
            $user_role = $role;
            break;
        }
    }

    if ($user_id && $user_role) {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (admin_id, staff_id, member_id, action, details) 
            VALUES (:admin_id, :staff_id, :member_id, :action, :details)
        ");
        $stmt->execute([
            ':admin_id' => $user_role === 'admin' ? $user_id : null,
            ':staff_id' => $user_role === 'staff' ? $user_id : null,
            ':member_id' => $user_role === 'members' ? $user_id : null,
            ':action' => $action,
            ':details' => $details
        ]);
    }
}

/**
 * Sends an email using PHPMailer.
 */
function sendEmail($email, $tempPassword) {
    $mail = new PHPMailer(true);

    try {
        // SMTP Configuration
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // Change if using another provider
        $mail->SMTPAuth   = true;
        $mail->Username   = 'superredmetallic3@gmail.com'; // Your email
        $mail->Password   = 'uwmf oyto ausd nlcf'; // Your email password or app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

       // Sender & Recipient
$mail->setFrom('superredmetallic3@gmail.com', 'Super Red Metallic Fitness Gym');
$mail->addAddress($email);

// Email Content
$mail->isHTML(true);
$mail->Subject = "Password Reset - Temporary Credentials Provided";
$mail->Body    = "
    <p>Dear Valued Member,</p>
    <p>We have received a request to reset your password. Below are your temporary login credentials:</p>
    <p><strong>Temporary Password:</strong> <span style='color: red;'>$tempPassword</span></p>
    <p><strong>Note:</strong> This password is valid for <strong>12 hours</strong> only. Please log in and update your password immediately to secure your account.</p>
    <p>If you did not request this reset, please disregard this email or contact our support team immediately.</p>
    <p>Best regards,<br><strong>Super Red Metallic Fitness Gym Team</strong></p>
";


        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

// Process password reset request
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@gmail\.com$/', $email)) {
        $error = "Invalid email format! Only Gmail addresses are allowed.";
    } else {
        try {
            $roles = ['admin', 'staff', 'members'];
            $role_found = null;

            foreach ($roles as $role) {
                $stmt = $pdo->prepare("SELECT id FROM `$role` WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);

                if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                    $role_found = $role;
                    break;
                }
            }

            if ($role_found) {
                // Generate a temporary password (8 characters)
                $tempPassword = bin2hex(random_bytes(4)); 
                $hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);

                // Update the password in the database
                $stmt = $pdo->prepare("UPDATE `$role_found` SET password = ? WHERE email = ?");
                $stmt->execute([$hashedPassword, $email]);

                // Send email
                if (sendEmail($email, $tempPassword)) {
                    logActivity($pdo, $email, "Password Reset", "Temporary password sent via email.");
                    $message = "A temporary password has been sent to your email.";
                } else {
                    $error = "Failed to send email. Please try again.";
                }
            } else {
                $error = "Email not found!";
            }
        } catch (PDOException $e) {
            $error = "Database error occurred. Please try again.";
            error_log("Database error in forgot_password.php: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background-color: #000; color: #fff; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .container { margin-top: 0; }
        .card { background-color: #000; border: 2px solid #FFBD59; box-shadow: 0 0 10px rgba(255, 189, 89, 0.5); }
        h2, h4 { color: #FFBD59; }
        .form-control { background-color: #fff; color: #000; border: 1px solid #FFBD59; }
        .btn-primary { background-color: #FFBD59; border-color: #FFBD59; color: #000; }
        .btn-primary:hover { background-color: #e6a44d; border-color: #e6a44d; }
        a { color: #FFBD59; }
        a:hover { color: #e6a44d; text-decoration: underline; }
        .alert-success { background-color: rgba(255, 189, 89, 0.2); color: #fff; border-color: #FFBD59; }
        .alert-danger { background-color: rgba(255, 0, 0, 0.2); color: #fff; border-color: #FF0000; }
    </style>
</head>
<body>
    <div class="container">
        <div class="col-md-4 offset-md-4">
            <h2 class="text-center">Forgot Password</h2>
            <div class="card p-4">
                <h4 class="text-center">Reset Password Request</h4>
                <?php if (isset($message)): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                <?php elseif (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="post">
                    <div class="mb-3">
                        <input type="email" name="email" placeholder="Enter your email" required class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Submit Request</button>
                    <div class="text-center mt-2">
                        <a href="login.php">Back to Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
