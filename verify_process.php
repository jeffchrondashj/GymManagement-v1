<?php
// Set the HTTP header to indicate the response will be in JSON format
header('Content-Type: application/json');

// Include PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// If not using Composer, include PHPMailer manually
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

try {
    // Include the database connection file (assumes it sets up $pdo)
    require 'db.php';

    if (!isset($pdo)) {
        throw new Exception("Database connection failed");
    }

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        throw new Exception("Invalid request method");
    }

    if (!isset($_POST['email']) || !isset($_POST['verification_code'])) {
        throw new Exception("Missing required fields");
    }

    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $verification_code = trim($_POST['verification_code']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Invalid email format");
    }
    if (empty($verification_code)) {
        throw new Exception("Verification code cannot be empty");
    }

    // Check if the verification code and email match a record
    $stmt = $pdo->prepare("SELECT id FROM members WHERE email = :email AND verification_code = :verification_code");
    $stmt->execute([
        ':email' => $email,
        ':verification_code' => $verification_code
    ]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $member_id = $user['id'];

        // Update the member's verification status
        $update = $pdo->prepare("UPDATE members SET is_verified = 1 WHERE id = :id");
        $success = $update->execute([':id' => $member_id]);

        if ($success) {
            // Log the email verification activity
            $log_stmt = $pdo->prepare("INSERT INTO activity_logs (member_id, action, details) VALUES (:member_id, :action, :details)");
            $log_stmt->execute([
                ':member_id' => $member_id,
                ':action' => 'Email Verified',
                ':details' => "Member with email $email has successfully verified their account."
            ]);

            // Initialize PHPMailer
            $mail = new PHPMailer(true);
            
            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com'; // Replace with your SMTP host
                $mail->SMTPAuth = true;
                $mail->Username = 'superredmetallic3@gmail.com'; // Replace with your email
                $mail->Password = 'uwmf oyto ausd nlcf'; // Replace with your app-specific password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                // Recipients
                $mail->setFrom('superredmetallic3@gmail.com', 'Super Red Metallic Fitness Gym');
                $mail->addAddress($email); // Send to user's email

                $mail->isHTML(true);
                $mail->Subject = 'Email Verification Successfully Completed';
                $mail->Body = '
                    <h2>Email Verification Confirmation</h2>
                    <p>Dear Valued Member,</p>
                    <p>We are pleased to inform you that your email address has been successfully verified. You now have full access to your account with Super Red Metallic Fitness Gym.</p>
                    <p>Please proceed to the login page to access your account and begin exploring our services:</p>
                    <p><a href="#">Login to Your Account</a></p>
                    <p>We appreciate your membership and look forward to supporting your fitness journey.</p>
                    <p>Best regards,<br>The Super Red Metallic Fitness Gym Team</p>
                ';
                $mail->AltBody = 'We are pleased to inform you that your email address has been successfully verified. You may now log in to your account with Super Red Metallic Fitness Gym.';
                $mail->send();

                // Return success response
                echo json_encode([
                    'success' => true,
                    'message' => 'Email verified successfully! A confirmation email has been sent. Redirecting to login...'
                ]);
            } catch (Exception $mailError) {
                // Email sending failed, but verification succeeded
                echo json_encode([
                    'success' => true,
                    'message' => 'Email verified successfully! Redirecting to login... (Notification email failed to send)'
                ]);
                error_log("Email sending error: " . $mailError->getMessage());
            }
        } else {
            throw new Exception("Failed to update verification status");
        }
    } else {
        throw new Exception("Invalid email or verification code");
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
    error_log("Database error: " . $e->getMessage());
}

exit();
?>
