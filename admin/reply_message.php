<?php
require_once 'config.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';
require_once 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Check if the admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Get and validate email from URL
$email = filter_input(INPUT_GET, 'email', FILTER_VALIDATE_EMAIL);
if (!$email) {
    header("Location: contact_messages.php?error=Invalid email");
    exit;
}

$success = false;

// If form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($subject) || empty($message)) {
        header("Location: reply_message.php?email=" . urlencode($email) . "&error=Please fill in all fields");
        exit;
    }

    // Initialize PHPMailer
    $mail = new PHPMailer(true);

    try {
        // SMTP Configuration
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;

        // Sender & Recipient
        $mail->setFrom(SMTP_USERNAME, 'Super Red Metallic Fitness Gym');
        $mail->addAddress($email);

        // Email content
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = htmlspecialchars($subject);
        $mail->Body    = nl2br(htmlspecialchars($message));
        $mail->AltBody = strip_tags($message);

        // Send email
        if ($mail->send()) {
            $success = true;
        } else {
            header("Location: reply_message.php?email=" . urlencode($email) . "&error=Failed to send email");
            exit;
        }
    } catch (Exception $e) {
        header("Location: reply_message.php?email=" . urlencode($email) . "&error=Mailer Error: " . $mail->ErrorInfo);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reply to Message</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script>
        function confirmSend() {
            const subject = document.getElementById("subject").value.trim();
            const message = document.getElementById("message").value.trim();

            if (subject === "" || message === "") {
                alert("Please fill in all fields before sending.");
                return false;
            }

            var myModal = new bootstrap.Modal(document.getElementById('confirmModal'));
            myModal.show();
            return false;
        }

        function submitForm() {
            document.getElementById("emailForm").submit();
        }

        function redirectToMessages() {
            window.location.href = "contact_messages.php";
        }
    </script>
</head>
<body>
<div class="container mt-5">
    <h2>Reply to <?php echo htmlspecialchars($email); ?></h2>
    
    <?php if (!empty($_GET['error'])): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>

    <form id="emailForm" action="reply_message.php?email=<?php echo urlencode($email); ?>" method="post">
        <div class="mb-3">
            <label for="subject" class="form-label">Subject:</label>
            <input type="text" name="subject" id="subject" class="form-control" required>
        </div>

        <div class="mb-3">
            <label for="message" class="form-label">Message:</label>
            <textarea name="message" id="message" class="form-control" rows="4" required></textarea>
        </div>

        <button type="button" class="btn btn-success" onclick="confirmSend()">Send</button>
        <a href="contact_messages.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<!-- Confirmation Modal -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="confirmModalLabel">Confirm Send</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to send this email?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" onclick="submitForm()">Yes, Send</button>
      </div>
    </div>
  </div>
</div>

<!-- Success Modal -->
<?php if ($success): ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        var successModal = new bootstrap.Modal(document.getElementById('successModal'));
        successModal.show();
    });
</script>
<div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="successModalLabel">Email Sent Successfully</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        The email has been sent successfully to <?php echo htmlspecialchars($email); ?>.
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-success" onclick="redirectToMessages()">OK</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
