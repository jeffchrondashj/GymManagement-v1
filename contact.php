<?php
session_start();
include 'db.php';

// Enable error reporting for debugging (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Verify db.php inclusion
if (!file_exists('db.php') || !isset($pdo)) {
    die("Database configuration error. Check db.php file.");
}

// Generate CSRF token if not set
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Rate limiting: Prevent spam submissions (e.g., max 5 submissions per hour per IP)
$ip = $_SERVER['REMOTE_ADDR'];
$submission_key = "submissions_$ip";
if (!isset($_SESSION[$submission_key])) {
    $_SESSION[$submission_key] = ['count' => 0, 'reset' => time() + 3600];
}
if ($_SESSION[$submission_key]['count'] >= 5 && time() < $_SESSION[$submission_key]['reset']) {
    die("Too many submissions. Please try again later.");
}

// Initialize variables
$success = '';
$errors = [];
$field_errors = []; // Array for field-specific errors

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $errors = [];
    $success = '';
    $form_data = $_POST;

    // CSRF check
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Security error: Invalid CSRF token.";
    } else {
        // Sanitize inputs
        $name = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING));
        $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
        $subject = trim(filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING));
        $message = trim(filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING));

        // Validation with field-specific errors
        if (empty($name) || strlen($name) < 3 || strlen($name) > 100) {
            $field_errors['name'] = "Name must be between 3 and 100 characters.";
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@gmail\.com$/i', $email)) {
            $field_errors['email'] = "A valid Gmail address is required.";
        }

        if (empty($subject) || strlen($subject) > 255) {
            $field_errors['subject'] = "Subject is required and must not exceed 255 characters.";
        }

        if (empty($message) || strlen($message) < 10 || strlen($message) > 1000) {
            $field_errors['message'] = "Message must be between 10 and 1000 characters.";
        }

        // If no field errors, process the submission
        if (empty($field_errors)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO contact_us (name, email, subject, message, ip_address, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$name, $email, $subject, $message, $ip]);

                // Increment submission count
                $_SESSION[$submission_key]['count']++;

                // Regenerate CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $_SESSION['success'] = "Message sent successfully! We’ll get back to you soon.";
                header("Location: #contact");
                exit;
            } catch (PDOException $e) {
                $errors[] = "Failed to send message. Please try again later.";
                error_log("Contact form error: " . $e->getMessage() . " | IP: $ip | Name: $name | Email: $email");
            }
        }
    }

    // Store errors and form data in session if there are issues
    if (!empty($errors) || !empty($field_errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['field_errors'] = $field_errors;
        $_SESSION['form_data'] = $_POST;
        header("Location:#contact");
        exit;
    }
}

// Display feedback
$success = $_SESSION['success'] ?? '';
$errors = $_SESSION['errors'] ?? [];
$field_errors = $_SESSION['field_errors'] ?? [];
$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['success'], $_SESSION['errors'], $_SESSION['field_errors'], $_SESSION['form_data']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact Us</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
</head>
<body>
    <div class="container mt-5">
        <h2 class="text-center mb-4">Contact Us</h2>
        <div class="row justify-content-center">
            <div class="col-md-6">
                <form method="POST" action="contact.php" id="contactForm" class="p-4 bg-light rounded shadow-sm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <!-- General errors (e.g., CSRF or database issues) -->
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php foreach ($errors as $err): ?>
                                <p class="mb-0"><?= htmlspecialchars($err) ?></p>
                            <?php endforeach; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Success message -->
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($success) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Name Field -->
                    <div class="mb-3">
                        <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" class="form-control <?= isset($field_errors['name']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($form_data['name'] ?? '') ?>" required>
                        <?php if (isset($field_errors['name'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($field_errors['name']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Email Field -->
                    <div class="mb-3">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" id="email" name="email" class="form-control <?= isset($field_errors['email']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($form_data['email'] ?? '') ?>" required>
                        <?php if (isset($field_errors['email'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($field_errors['email']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Subject Field -->
                    <div class="mb-3">
                        <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                        <input type="text" id="subject" name="subject" class="form-control <?= isset($field_errors['subject']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($form_data['subject'] ?? '') ?>" required>
                        <?php if (isset($field_errors['subject'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($field_errors['subject']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Message Field -->
                    <div class="mb-3">
                        <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                        <textarea id="message" name="message" class="form-control <?= isset($field_errors['message']) ? 'is-invalid' : '' ?>" rows="5" required><?= htmlspecialchars($form_data['message'] ?? '') ?></textarea>
                        <?php if (isset($field_errors['message'])): ?>
                            <div class="invalid-feedback"><?= htmlspecialchars($field_errors['message']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Send Message</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
</body>
</html>
