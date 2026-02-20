<?php
session_start();
require 'db.php'; // Include PDO database connection

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Send Email Function
function sendVerificationEmail($email, $name, $code) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com'; // Replace with your SMTP host
        $mail->SMTPAuth = true;
        $mail->Username = 'superredmetallic3@gmail.com'; // Replace with your SMTP username
        $mail->Password = 'uwmf oyto ausd nlcf'; // Replace with your SMTP password
        $mail->SMTPSecure = 'tls'; // or 'ssl'
        $mail->Port = 587; // Replace with your SMTP port

        $mail->setFrom('superredmetallic3@gmail.com', 'Super Red Metallic Fitness Gym');
        $mail->addAddress($email, $name);
        
        $mail->isHTML(true);
        $mail->Subject = 'Your Verification Code';
        $mail->Body = "
            <h3>Dear $name,</h3>
            <p>Thank you for choosing Super Red Metallic Fitness Gym. To complete your registration, please use the following verification code:</p>
            <p><strong>Verification Code: $code</strong></p>
            <p>Please enter this code in the form provided to finalize your registration process. If you did not initiate this request, please disregard this email.</p>
            <p>Should you have any questions or require assistance, feel free to contact our support team.</p>
            <p>Best regards,<br>The Super Red Metallic Fitness Gym Team</p>
        ";
        
        $mail->send();
    } catch (Exception $e) {
        error_log("Email failed: " . $mail->ErrorInfo);
    }
}

// Validate Input Function
function validateInput($data) {
    $errors = [];

    $requiredFields = ['firstname', 'lastname', 'email', 'password', 'user_type'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            $errors[] = ucfirst($field) . " is required.";
        }
    }

    if ($data['user_type'] === 'staff' && empty($data['role'])) {
        $errors[] = "Role is required for staff.";
    }

    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || substr(strrchr($data['email'], "@"), 1) !== 'gmail.com') {
        $errors[] = "Invalid email format. Only Gmail accounts are allowed.";
    }

    if (strlen($data['password']) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }

    return $errors;
}

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("CSRF validation failed.");
    }

    if (isset($_POST['request_verification'])) {
        $errors = validateInput($_POST);
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            header("Location: add_user.php");
            exit();
        }

        $_SESSION['verification_code'] = rand(100000, 999999);
        $_SESSION['temp_user_data'] = $_POST;

        sendVerificationEmail($_POST['email'], $_POST['firstname'], $_SESSION['verification_code']);
        $_SESSION['message'] = "Verification code sent to {$_POST['email']}.";
        header("Location: add_user.php");
        exit();
    } elseif (isset($_POST['add_user'])) {
        if ($_POST['verification_code'] == $_SESSION['verification_code']) {
            $data = $_SESSION['temp_user_data'];
            $table = $data['user_type'];
            
            // Base fields for all tables
            $fields = "firstname, middlename, lastname, email, password, is_verified";
            $placeholders = "?, ?, ?, ?, ?, ?";
            $values = [
                $data['firstname'],
                $data['middlename'],
                $data['lastname'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                1
            ];

            // Add role field only for staff table
            if ($table === 'staff') {
                $fields .= ", role";
                $placeholders .= ", ?";
                $values[] = $data['role'];
            }

            $stmt = $pdo->prepare("INSERT INTO $table ($fields) VALUES ($placeholders)");
            $stmt->execute($values);

            unset($_SESSION['verification_code'], $_SESSION['temp_user_data']);
            $_SESSION['message'] = "User added successfully!";
        } else {
            $_SESSION['message'] = "Incorrect verification code!";
        }
        header("Location: add_user.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add User</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        :root {
            --primary-color: #FFBD59;
            --hover-color: #FFA502;
            --accent-color: #FF8C42;
            --matte-black: #1F1F1F;
            --matte-white: #F9F9F9;
            --border-radius: 8px;
            --transition-speed: 0.3s;
        }

        .container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: 0px 4px 15px rgba(0, 0, 0, 0.1);
            padding: 25px;
            transition: transform var(--transition-speed);
            max-width: 600px;
            margin-top: 50px;
        }

        .container:hover {
            transform: scale(1.01);
        }

        h2 {
            color: var(--primary-color);
            border-bottom: 3px solid var(--primary-color);
            padding-bottom: 10px;
            font-weight: 600;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border: none;
            font-weight: bold;
            padding: 10px 15px;
            transition: background var(--transition-speed), transform var(--transition-speed);
        }

        .btn-primary:hover {
            background: var(--hover-color);
            transform: translateY(-2px);
            color: var(--matte-white);
        }

        .btn-warning {
            background-color: #FFA502;
            border: none;
            font-weight: bold;
            transition: background var(--transition-speed), transform var(--transition-speed);
        }

        .btn-warning:hover {
            background-color: #FF8C42;
            transform: translateY(-2px);
        }

        .form-control {
            border: 2px solid var(--matte-black);
            border-radius: var(--border-radius);
            padding: 10px;
            transition: border-color var(--transition-speed), box-shadow var(--transition-speed);
            margin-bottom: 15px;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 10px rgba(255, 189, 89, 0.5);
        }

        .error {
            color: #E63946;
            font-size: 0.9em;
            margin-top: 5px;
        }

        .toast {
            background-color: var(--matte-black);
            color: var(--matte-white);
            border-radius: var(--border-radius);
            padding: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .disabled-btn {
            opacity: 0.6;
            cursor: not-allowed;
        }

        #countdown {
            display: inline-block;
            margin-left: 10px;
            color: var(--accent-color);
            font-weight: bold;
        }

        .hidden {
            display: none;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <div class="container">
        <h2>Add User</h2>
        <a href="manage_user.php" class="btn btn-secondary mb-3">Back</a>

        <!-- Toast Container -->
        <div class="toast-container" id="toastContainer"></div>

        <form id="addUserForm" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">

            <input type="text" name="firstname" placeholder="First Name" required class="form-control">
            <div class="error" id="firstnameError"></div>

            <input type="text" name="middlename" placeholder="Middle Name" class="form-control">

            <input type="text" name="lastname" placeholder="Last Name" required class="form-control">
            <div class="error" id="lastnameError"></div>

            <input type="email" name="email" placeholder="Email" required class="form-control">
            <div class="error" id="emailError"></div>

            <input type="password" name="password" placeholder="Password" required class="form-control">
            <div class="error" id="passwordError"></div>

            <select name="user_type" required class="form-control" id="userType">
                <option value="" disabled selected>Select User Type</option>
                <option value="admin">Admin</option>
                <option value="staff">Staff</option>
                <option value="members">Member</option>
            </select>

            <div id="roleContainer" class="hidden">
                <select name="role" class="form-control" id="roleSelect">
                    <option value="" disabled selected>Select Role</option>
                    <option value="manager">Manager</option>
                    <option value="trainer">Trainer</option>
                    <option value="receptionist">Receptionist</option>
                </select>
                <div class="error" id="roleError"></div>
            </div>

            <button type="button" id="requestVerificationBtn" class="btn btn-warning mt-3">
                Send Verification Code
                <span id="countdown"></span>
            </button>

            <input type="text" name="verification_code" placeholder="Enter Verification Code" required class="form-control mt-3">
            <div>
                <button type="submit" name="add_user" class="btn btn-primary mt-3">Add User</button>
            </div>
            
            <div>
                <a href="manage_user.php" class="btn btn-secondary mb-3">Back</a>
            </div>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <?php include 'script.php';?>
    <script>
        $(document).ready(function() {
            let countdownTimer;
            const cooldownTime = 60; // 60 seconds cooldown
            
            // Check cooldown status on page load
            checkCooldownStatus();

            // Show/hide role field based on user type
            $('#userType').change(function() {
                const userType = $(this).val();
                if (userType === 'staff') {
                    $('#roleContainer').removeClass('hidden');
                    $('#roleSelect').prop('required', true);
                } else {
                    $('#roleContainer').addClass('hidden');
                    $('#roleSelect').prop('required', false);
                    $('#roleSelect').val('');
                }
            });

            $('#requestVerificationBtn').click(function() {
                if (!$(this).hasClass('disabled-btn') && validateForm()) {
                    sendVerificationCode();
                    startCooldown();
                }
            });

            $('#addUserForm').submit(function(event) {
                if (!validateForm()) {
                    event.preventDefault();
                }
            });

            function validateForm() {
                let isValid = true;
                $('.error').text('');

                const requiredFields = ['firstname', 'lastname', 'email', 'password', 'user_type'];
                requiredFields.forEach(field => {
                    if (!$(`[name=${field}]`).val()) {
                        $(`#${field}Error`).text(`${field.charAt(0).toUpperCase() + field.slice(1)} is required.`);
                        isValid = false;
                    }
                });

                if ($('#userType').val() === 'staff' && !$('#roleSelect').val()) {
                    $('#roleError').text('Role is required for staff.');
                    isValid = false;
                }

                const email = $('[name=email]').val();
                const emailPattern = /^[^\s@]+@gmail\.com$/;
                if (!emailPattern.test(email)) {
                    $('#emailError').text('Invalid email format. Only Gmail accounts are allowed.');
                    isValid = false;
                }

                const password = $('[name=password]').val();
                if (password.length < 8) {
                    $('#passwordError').text('Password must be at least 8 characters long.');
                    isValid = false;
                }

                return isValid;
            }

            function sendVerificationCode() {
                const formData = $('#addUserForm').serialize() + '&request_verification=1';
                
                $.ajax({
                    url: window.location.href,
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        showToast('Verification code sent successfully', 'success');
                    },
                    error: function(xhr, status, error) {
                        showToast('Failed to send verification code', 'danger');
                    }
                });
            }

            function startCooldown() {
                let timeLeft = cooldownTime;
                const button = $('#requestVerificationBtn');
                
                button.addClass('disabled-btn').prop('disabled', true);
                localStorage.setItem('verificationCooldown', Date.now());
                
                countdownTimer = setInterval(() => {
                    if (timeLeft > 0) {
                        $('#countdown').text(`(${timeLeft}s)`);
                        timeLeft--;
                    } else {
                        clearInterval(countdownTimer);
                        enableButton();
                    }
                }, 1000);
            }

            function checkCooldownStatus() {
                const lastClick = localStorage.getItem('verificationCooldown');
                if (lastClick) {
                    const timePassed = Math.floor((Date.now() - lastClick) / 1000);
                    let timeLeft = cooldownTime - timePassed;
                    
                    if (timeLeft > 0) {
                        const button = $('#requestVerificationBtn');
                        button.addClass('disabled-btn').prop('disabled', true);
                        
                        countdownTimer = setInterval(() => {
                            if (timeLeft > 0) {
                                $('#countdown').text(`(${timeLeft}s)`);
                                timeLeft--;
                            } else {
                                clearInterval(countdownTimer);
                                enableButton();
                            }
                        }, 1000);
                    } else {
                        localStorage.removeItem('verificationCooldown');
                    }
                }
            }

            function enableButton() {
                const button = $('#requestVerificationBtn');
                button.removeClass('disabled-btn').prop('disabled', false);
                $('#countdown').text('');
                localStorage.removeItem('verificationCooldown');
            }

            function showToast(message, type = 'success') {
                const toastContainer = $('#toastContainer');
                const toast = $(`
                    <div class="toast align-items-center text-white bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                        <div class="d-flex">
                            <div class="toast-body">${message}</div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                        </div>
                    </div>
                `);
                toastContainer.append(toast);
                toast.toast('show');
            }

            <?php if (isset($_SESSION['message'])): ?>
                showToast('<?= $_SESSION['message']; ?>', 'success');
                <?php unset($_SESSION['message']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['errors'])): ?>
                <?php foreach ($_SESSION['errors'] as $error): ?>
                    showToast('<?= $error; ?>', 'danger');
                <?php endforeach; ?>
                <?php unset($_SESSION['errors']); ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>