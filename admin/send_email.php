<?php
error_reporting(E_ALL);
ini_set('display_errors', DEBUG_MODE ? 1 : 0); // Enable errors only in debug mode

require_once 'config.php'; // Load centralized settings
require_once '../db.php';
require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendErrorResponse('Invalid request method', 405);
}

// CSRF Protection
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    sendErrorResponse('Invalid CSRF token');
}

// Authentication check
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php", true, 303);
    exit;
}

// Constants
const MIN_MESSAGE_LENGTH = 10;
const MAX_MESSAGE_LENGTH = 1000;

try {
    // Validate and sanitize input
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format.');
    }

    $message = trim($message);
    $messageLength = mb_strlen($message);

    if ($messageLength < MIN_MESSAGE_LENGTH || $messageLength > MAX_MESSAGE_LENGTH) {
        throw new Exception("Message length must be between " . MIN_MESSAGE_LENGTH . " and " . MAX_MESSAGE_LENGTH . " characters.");
    }

    // Start database transaction
    $pdo->beginTransaction();

    // Setup PHPMailer
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = SMTP_ENCRYPTION;
    $mail->Port = SMTP_PORT;

    // Email settings
    $mail->setFrom(SMTP_USERNAME, 'Super Red Metallic Fitness Gym Admin');
    $mail->addAddress($email);
    $mail->addReplyTo(SMTP_USERNAME, 'Support Team');
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Subject = 'Response to Your Inquiry - ' . date('Y-m-d');
    $mail->Body = nl2br(htmlspecialchars($message));
    $mail->AltBody = strip_tags($message);

    // Enable debug mode if needed
    if (DEBUG_MODE) {
        $mail->SMTPDebug = 2;
        ob_start();
    }

    if (!$mail->send()) {
        throw new Exception('Failed to send email.');
    }

    // Debug logging
    if (DEBUG_MODE) {
        file_put_contents(
            __DIR__ . '/logs/phpmailer_debug_' . date('Y-m-d') . '.log',
            date('[Y-m-d H:i:s] ') . ob_get_clean() . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    // Store reply in the database
    $stmt = $pdo->prepare(
        "INSERT INTO replies (contact_email, message, admin_id, created_at) 
        VALUES (:email, :message, :admin_id, NOW())"
    );
    
    $stmt->execute([
        'email' => $email,
        'message' => $message,
        'admin_id' => (int)$_SESSION['admin_id']
    ]);

    $pdo->commit();

    sendSuccessResponse('Reply sent successfully');

} catch (Exception $e) {
    $pdo->rollBack();
    
    // Log detailed error
    error_log(sprintf(
        "[%s] Error: %s | File: %s | Line: %d",
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    sendErrorResponse(DEBUG_MODE ? $e->getMessage() : 'An error occurred. Please try again later.');
}

/**
 * Send JSON success response
 * @param string $message
 * @param int $statusCode
 */
function sendSuccessResponse($message, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => $message,
        'timestamp' => date('c')
    ]);
    exit;
}

/**
 * Send JSON error response
 * @param string $message
 * @param int $statusCode
 */
function sendErrorResponse($message, $statusCode = 400) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $message,
        'timestamp' => date('c')
    ]);
    exit;
}
