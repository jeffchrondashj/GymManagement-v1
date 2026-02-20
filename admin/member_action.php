<?php
session_start();
require '../db.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
require '../PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Load SMTP configuration
$config = require 'config.php';

// Ensure only admin can access
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized access"]);
    exit;
}

// Validate request method and CSRF token
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['member_id'], $_POST['action'], $_POST['csrf_token'])) {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    echo json_encode(["status" => "error", "message" => "Invalid CSRF token"]);
    exit;
}

// Sanitize inputs
$member_id = filter_var($_POST['member_id'], FILTER_SANITIZE_NUMBER_INT);
$action = filter_var($_POST['action'], FILTER_SANITIZE_STRING);
$admin_id = $_SESSION['admin_id']; // Logged-in admin

try {
    // Fetch member details
    $stmt = $pdo->prepare("SELECT email, firstname FROM members WHERE id = ?");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$member) {
        echo json_encode(["status" => "error", "message" => "Member not found"]);
        exit;
    }

    $email = $member['email'];
    $name = htmlspecialchars($member['firstname'], ENT_QUOTES, 'UTF-8');

    // Function to send email
    function sendEmail($recipientEmail, $recipientName, $subject, $body) {
        global $config;
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $config['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['smtp_user'];
            $mail->Password = $config['smtp_pass'];
            $mail->SMTPSecure = $config['smtp_secure'];
            $mail->Port = $config['smtp_port'];

            $mail->setFrom($config['smtp_user'], 'Super Red Metallic Fitness Gym');
            $mail->addAddress($recipientEmail, $recipientName);
            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body = $body;

            return $mail->send();
        } catch (Exception $e) {
            error_log("Email error: {$mail->ErrorInfo}");
            return false;
        }
    }

    // Process actions
    switch ($action) {
        case "activate":
            $pdo->prepare("UPDATE members SET status = 'Active' WHERE id = ?")->execute([$member_id]);
            $pdo->prepare("INSERT INTO activity_logs (admin_id, member_id, action, details) VALUES (?, ?, ?, ?)")
                ->execute([$admin_id, $member_id, "activate", "Activated member $name (ID: $member_id)"]);

            echo json_encode(["status" => "success", "new_status" => "Active", "message" => "✅ Member activated successfully."]);
            break;

        case "deactivate":
            $pdo->prepare("UPDATE members SET status = 'Inactive' WHERE id = ?")->execute([$member_id]);
            $pdo->prepare("INSERT INTO activity_logs (admin_id, member_id, action, details) VALUES (?, ?, ?, ?)")
                ->execute([$admin_id, $member_id, "deactivate", "Deactivated member $name (ID: $member_id)"]);

            // Send deactivation email
            $emailSent = sendEmail(
                $email, 
                $name, 
                "Account Deactivation Notice", 
                "<p>Dear $name,</p>
                 <p>Your membership at <strong>Super Red Metallic Fitness Gym</strong> has been deactivated. If you believe this was a mistake, please contact us.</p>
                 <p>Best regards,</p>
                 <p><strong>Super Red Metallic Fitness Gym</strong></p>"
            );

            echo json_encode([
                "status" => "success",
                "new_status" => "Inactive",
                "message" => $emailSent ? "⛔ Member deactivated and notified." : "⛔ Member deactivated. Email notification failed."
            ]);
            break;

        case "delete":
            // Log the deletion before deleting the member
            $pdo->prepare("INSERT INTO activity_logs (admin_id, member_id, action, details) VALUES (?, ?, ?, ?)")
                ->execute([$admin_id, $member_id, "delete", "Deleted member $name (ID: $member_id)"]);

            // Send deletion email
            $emailSent = sendEmail(
                $email, 
                $name, 
                "Account Deletion Notice", 
                "<p>Dear $name,</p>
                 <p>We regret to inform you that your membership at <strong>Super Red Metallic Fitness Gym</strong> has been permanently deleted. If you have any questions, please contact us.</p>
                 <p>Best regards,</p>
                 <p><strong>Super Red Metallic Fitness Gym</strong></p>"
            );

            // Now safely delete the member
            $pdo->prepare("DELETE FROM members WHERE id = ?")->execute([$member_id]);

            echo json_encode([
                "status" => "success",
                "deleted" => true,
                "message" => $emailSent ? "🗑️ Member deleted and notified." : "🗑️ Member deleted. Email notification failed."
            ]);
            break;

        default:
            echo json_encode(["status" => "error", "message" => "Invalid action!"]);
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "❌ A database error occurred."]);
}
?>
