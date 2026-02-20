<?php
session_start();
require 'db.php'; // Database connection
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';
require 'admin/config.php'; // Secure credentials file

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$errors = [];
$success_message = "";

// Disable error reporting in production
error_reporting(0);
ini_set('display_errors', 0);

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firstname = trim($_POST['firstname'] ?? '');
    $middlename = trim($_POST['middlename'] ?? '');
    $lastname = trim($_POST['lastname'] ?? '');
    $generation_title = $_POST['generation_title'] ?? null;
    $sex = trim($_POST['sex'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $membership_type = trim($_POST['membership_type'] ?? '');
    $terms_accepted = isset($_POST['terms']) && $_POST['terms'] === 'on';
    $verification_code = sprintf("%06d", rand(0, 999999)); // Ensures 6 digits with leading zeros

    // Validation
    if (empty($firstname)) {
        $errors['firstname'] = "First name is required.";
    }
    if (empty($lastname)) {
        $errors['lastname'] = "Last name is required.";
    }
    if (empty($sex)) {
        $errors['sex'] = "Sex is required.";
    }
    if (empty($membership_type)) {
        $errors['membership_type'] = "Membership type is required.";
    }
    if (!$terms_accepted) {
        $errors['terms'] = "You must accept the Terms and Conditions.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '@gmail.com')) {
        $errors['email'] = "A valid Gmail address is required.";
    }

    // Check for duplicate email
    if (empty($errors['email'])) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM members WHERE email = :email");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $errors['email'] = "This email is already registered.";
            }
        } catch (PDOException $e) {
            $errors['database'] = "Database connection error: " . $e->getMessage();
        }
    }

    if (!preg_match('/^09\d{2}-\d{3}-\d{4}$/', $phone)) {
        $errors['phone'] = "Phone number must be in the format: 0912-345-6789";
    }

    if (strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[!@#$%^&*]/', $password)) {
        $errors['password'] = "Password must be at least 8 characters long and include an uppercase letter, lowercase letter, number, and special character.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    }

    // Proceed if no errors
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Insert new member
            $stmt = $pdo->prepare("INSERT INTO members (
                firstname, middlename, lastname, generation_title, sex, email,
                phone, membership_type, password, verification_code, is_verified,
                terms_accepted_at
            ) VALUES (
                :firstname, :middlename, :lastname, :generation_title, :sex, :email,
                :phone, :membership_type, :password, :verification_code, 0, NOW()
            )");
            $stmt->execute([
                ':firstname' => $firstname,
                ':middlename' => $middlename ?: null, // Convert empty string to NULL
                ':lastname' => $lastname,
                ':generation_title' => $generation_title,
                ':sex' => $sex,
                ':email' => $email,
                ':phone' => $phone,
                ':membership_type' => $membership_type,
                ':password' => $hashed_password,
                ':verification_code' => $verification_code
            ]);

            $member_id = $pdo->lastInsertId();

            // Log activity
            $stmt = $pdo->prepare("INSERT INTO activity_logs (member_id, action, details)
                VALUES (:member_id, 'Registration', :details)");
            $stmt->execute([
                ':member_id' => $member_id,
                ':details' => "New member registered: $email with Terms accepted"
            ]);

            $pdo->commit();

            // Send verification email
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = SMTP_HOST;
                $mail->SMTPAuth = true;
                $mail->Username = SMTP_USER;
                $mail->Password = SMTP_PASS;
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom(SMTP_USER, 'Super Red Metallic Fitness Gym');
                $mail->addAddress($email, "$firstname $lastname");
                $mail->isHTML(true);
                $mail->Subject = 'Email Verification Code';
                $mail->Body = "
                    <h2>Welcome to Super Red Metallic Fitness Gym!</h2>
                    <p>Thank you for accepting our Terms and Conditions.</p>
                    <p>Your verification code is: <strong>$verification_code</strong></p>
                    <p>Please enter this code to verify your email address.</p>
                ";

                if ($mail->send()) {
                    $_SESSION['email_sent'] = $email;
                    $_SESSION['success_message'] = "A verification code has been sent to your email.";
                    header("Location: verify.php?email=" . urlencode($email));
                    exit();
                } else {
                    throw new Exception("Failed to send verification email.");
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors['email'] = "Failed to send verification email: " . $mail->ErrorInfo;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['database'] = "Registration failed: " . $e->getMessage();
        }
    }

    // Store errors and form data in session
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header("Location: register.php");
    exit();
}

// If not a POST request, redirect to registration form
header("Location: register.php");
exit();
?>
