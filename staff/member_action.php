<?php
session_start();
require '../db.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
require '../PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Enable error logging (not visible in JSON)
ini_set('log_errors', 1);
ini_set('error_log', 'error.log');

header('Content-Type: application/json'); // Force JSON response

// Ensure only staff can access
if (!isset($_SESSION['staff_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized access"]);
    exit;
}

// Validate request method and parameters
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['staff_id'], $_POST['action'], $_POST['csrf_token'])) {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

// Validate CSRF token
if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    echo json_encode(["status" => "error", "message" => "Invalid CSRF token"]);
    exit;
}

// Ensure database connection exists
if (!isset($pdo)) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

$staff_id = $_POST['staff_id'];
$action = $_POST['action'];
$logged_in_staff_id = $_SESSION['staff_id']; // Staff performing the action

try {
    // Fetch staff details
    $stmt = $pdo->prepare("SELECT email, firstname FROM staff WHERE id = ?");
    $stmt->execute([$staff_id]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$staff) {
        echo json_encode(["status" => "error", "message" => "Staff not found"]);
        exit;
    }

    $email = $staff['email'];
    $name = $staff['firstname'];

    switch ($action) {
        case "activate":
            $pdo->prepare("UPDATE staff SET status = 'Active' WHERE id = ?")->execute([$staff_id]);
            $pdo->prepare("INSERT INTO activity_logs (staff_id, action, details) VALUES (?, ?, ?)")
                ->execute([$logged_in_staff_id, "activate", "Activated staff $name (ID: $staff_id)"]);
            echo json_encode(["status" => "success", "new_status" => "Active", "message" => "✅ Staff activated successfully."]);
            break;

        case "deactivate":
            $pdo->prepare("UPDATE staff SET status = 'Inactive' WHERE id = ?")->execute([$staff_id]);
            $pdo->prepare("INSERT INTO activity_logs (staff_id, action, details) VALUES (?, ?, ?)")
                ->execute([$logged_in_staff_id, "deactivate", "Deactivated staff $name (ID: $staff_id)"]);

            // Send email notification
            $mail = new PHPMailer(true);
            try {
                $config = require 'config.php'; // Ensure config is loaded
                $mail->isSMTP();
                $mail->Host = $config['smtp_host'];
                $mail->SMTPAuth = true;
                $mail->Username = $config['smtp_user'];
                $mail->Password = $config['smtp_pass'];
                $mail->SMTPSecure = $config['smtp_secure'];
                $mail->Port = $config['smtp_port'];

                $mail->setFrom($config['smtp_user'], 'Super Red Metallic Fitness Gym');
                $mail->addAddress($email, $name);
                $mail->Subject = 'Account Deactivation Notice';
                $mail->isHTML(true);
                $mail->Body = "<p>Dear $name,</p>
                               <p>Your staff account at <strong>Super Red Metallic Fitness Gym</strong> has been deactivated. If you believe this was a mistake, please contact us.</p>
                               <p>Best regards,</p>
                               <p><strong>Super Red Metallic Fitness Gym</strong></p>";
                $mail->send();
            } catch (Exception $e) {
                error_log("Email could not be sent. Error: {$mail->ErrorInfo}");
            }

            echo json_encode(["status" => "success", "new_status" => "Inactive", "message" => "⛔ Staff deactivated and notified."]);
            break;

        case "delete":
            $stmt = $pdo->prepare("DELETE FROM staff WHERE id = ?");
            $stmt->execute([$staff_id]);
            $pdo->prepare("INSERT INTO activity_logs (staff_id, action, details) VALUES (?, ?, ?)")
                ->execute([$logged_in_staff_id, "delete", "Deleted staff $name (ID: $staff_id)"]);

            echo json_encode(["status" => "success", "deleted" => true, "message" => "🗑️ Staff deleted successfully."]);
            break;

        default:
            echo json_encode(["status" => "error", "message" => "Invalid action"]);
    }
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "❌ Database error: " . htmlspecialchars($e->getMessage())]);
}
?>
