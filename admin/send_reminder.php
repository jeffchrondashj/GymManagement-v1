<?php
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'config.php'; // Include your SMTP configuration

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST['email'];
    $name = $_POST['name'];
    $end_date = $_POST['end_date'];

    $mail = new PHPMailer(true);

    try {
        // SMTP Configuration (from config.php)
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port = SMTP_PORT;

        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = "Membership Expiration Notice – Action Required";
        $mail->Body = "
            <p>Dear $name,</p>
            <p>We hope you are enjoying your membership at <strong>Super Red Metallic Fitness Gym</strong>. This is a courtesy reminder that your membership is set to expire on <strong>$end_date</strong>.</p>
            <p>To ensure uninterrupted access to our facilities and services, we encourage you to renew your membership at your earliest convenience.</p>
            <p>If you have any questions or need assistance with the renewal process, please do not hesitate to contact us.</p>
            <p>Thank you for being a valued member. We look forward to continuing to support your fitness journey.</p>
            <p>Best regards,<br>
            <strong>Super Red Metallic Fitness Gym</strong></p>
        ";

        $mail->send();
        $message = "Reminder sent successfully to $email";
        $type = "success";
    } catch (Exception $e) {
        $message = "Email could not be sent. Error: {$mail->ErrorInfo}";
        $type = "error";
    }
} else {
    $message = "Invalid request.";
    $type = "error";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Send Reminder</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <!-- Modal -->
    <div class="modal fade" id="resultModal" tabindex="-1" aria-labelledby="resultModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="resultModalLabel"><?php echo ucfirst($type); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modalBody">
                    <?php echo $message; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const resultModal = new bootstrap.Modal(document.getElementById('resultModal'));
            resultModal.show();
            setTimeout(() => window.history.back(), 3000); // Redirect back after 3 seconds
        });
    </script>
</body>
</html>
