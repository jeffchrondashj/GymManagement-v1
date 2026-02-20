<?php
session_start();
require_once 'include/db.php'; // Critical dependency

// Enable error reporting for debugging (remove in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Clear login error after retrieval
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);

/**
 * Check if a column exists in a table
 */
function columnExists(PDO $pdo, string $table, string $column): bool {
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $stmt->execute([$column]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("Column exists check error: " . $e->getMessage());
        return false;
    }
}

/**
 * Log activity in the `activity_logs` table
 */
function logActivity(PDO $pdo, ?int $admin_id, ?int $staff_id, ?int $member_id, string $action, string $details): bool {
    try {
        if (strlen($action) > 255) {
            $action = substr($action, 0, 255); // Ensure action fits VARCHAR(255)
        }
        $stmt = $pdo->prepare(
            "INSERT INTO activity_logs (admin_id, staff_id, member_id, action, details, timestamp, created_at)
             VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)"
        );
        $result = $stmt->execute([$admin_id, $staff_id, $member_id, $action, $details]);
        if (!$result) {
            error_log("Failed to insert activity log: No rows affected");
        }
        return $result;
    } catch (PDOException $e) {
        error_log("Activity log error: " . $e->getMessage());
        return false;
    }
}

/**
 * Process login for a given table/role
 */
function processLogin(PDO $pdo, string $table, string $email, string $password, string $session_key, string $redirect, bool $remember_me): string|bool {
    try {
        $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE email = ? LIMIT 1");
        if (!$stmt || !$stmt->execute([$email])) {
            error_log("Query failed for $table: " . implode(", ", $pdo->errorInfo()));
            $_SESSION['login_error'] = '<div class="alert alert-danger">Database error occurred. Please try again later.</div>';
            return false;
        }

        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user || !password_verify($password, $user['password'])) {
            logActivity($pdo, null, null, null, 'Failed Login', "Invalid email or password for email: $email from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
            $_SESSION['login_error'] = '<div class="alert alert-danger">Invalid email or password.</div>';
            return false;
        }

        // Check account status
        if (columnExists($pdo, $table, 'status')) {
            if (!isset($user['status']) || strtolower(trim($user['status'])) === 'inactive') {
                $_SESSION['login_error'] = '<div class="alert alert-danger">' .
                    ($table === 'members' ? 'Your membership is inactive. Please contact the administrator to reactivate your account.' :
                                            'Your account is inactive. Please contact the administrator.') .
                    '</div>';
                logActivity($pdo, $table === 'admin' ? $user['id'] : null, $table === 'staff' ? $user['id'] : null, $table === 'members' ? $user['id'] : null,
                    'Failed Login', "Inactive account for email: $email from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
                return false;
            }
        }

        // Staff-specific checks
        if ($table === 'staff') {
            $valid_roles = ['trainer', 'manager', 'receptionist'];
            $staff_role = strtolower(trim($user['role'] ?? ''));
            if (!in_array($staff_role, $valid_roles)) {
                $_SESSION['login_error'] = '<div class="alert alert-danger">Invalid staff role assigned. Please contact the administrator.</div>';
                logActivity($pdo, null, $user['id'], null, 'Failed Login', "Invalid staff role for email: $email from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
                return false;
            }

            if (columnExists($pdo, 'staff', 'last_login') &&
                isset($user['last_login']) &&
                strtotime($user['last_login']) < strtotime('-90 days')) {
                $_SESSION['login_error'] = '<div class="alert alert-warning">Your account hasn’t been accessed in over 90 days. Please reset your password.</div>';
                $_SESSION['force_reset'] = true;
                $_SESSION['staff_id'] = $user['id'];
                logActivity($pdo, null, $user['id'], null, 'Login Attempt', "Forced password reset due to inactivity for email: $email from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
                return 'staff/change_password.php';
            }
        }

        // Successful login
        $_SESSION["{$session_key}_id"] = $user['id'];
        if ($table === 'staff') {
            $_SESSION['role'] = strtolower(trim($user['role'] ?? ''));
            if (columnExists($pdo, 'staff', 'last_login')) {
                $stmt = $pdo->prepare("UPDATE staff SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);
            }
        }

        session_regenerate_id(true);

        // Log successful login
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        logActivity(
            $pdo,
            $table === 'admin' ? $user['id'] : null,
            $table === 'staff' ? $user['id'] : null,
            $table === 'members' ? $user['id'] : null,
            'Login',
            "User logged in successfully from IP: $ip_address."
        );

        return $redirect;
    } catch (PDOException $e) {
        error_log("Login error for $table: " . $e->getMessage());
        $_SESSION['login_error'] = '<div class="alert alert-danger">An unexpected error occurred. Please try again later.</div>';
        logActivity($pdo, null, null, null, 'Login Error', "Exception for email: $email from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . ": " . $e->getMessage());
        return false;
    }
}

// Handle POST request
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = trim($_POST['password'] ?? '');
    $remember_me = isset($_POST['remember_me']);

    $validation_errors = [];

    if (empty($email)) {
        $validation_errors[] = "Please enter your email";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $validation_errors[] = "Please enter a valid email address";
    } elseif (strlen($email) > 255) {
        $validation_errors[] = "Email address is too long";
    }

    if (empty($password)) {
        $validation_errors[] = "Please enter your password";
    } elseif (strlen($password) < 8) {
        $validation_errors[] = "Password must be at least 8 characters long";
    }

    if (empty($validation_errors)) {
        $login_attempts = [
            ['table' => 'admin', 'session_key' => 'admin', 'redirect' => 'admin/dashboard.php'],
            ['table' => 'staff', 'session_key' => 'staff', 'redirect' => 'staff/dashboard.php'],
            ['table' => 'members', 'session_key' => 'member', 'redirect' => 'member/dashboard.php']
        ];

        foreach ($login_attempts as $attempt) {
            $result = processLogin($pdo, $attempt['table'], $email, $password, $attempt['session_key'], $attempt['redirect'], $remember_me);
            if ($result) {
                header("Location: $result");
                exit;
            }
        }

        $_SESSION['login_error'] = '<div class="alert alert-danger">Invalid email or password. Please try again.</div>';
    } else {
        $_SESSION['login_error'] = '<ul class="error-list">' .
            implode('', array_map(fn($err) => "<li>$err</li>", $validation_errors)) .
            '</ul>';
        logActivity($pdo, null, null, null, 'Login Validation Failed', "Validation errors for email: $email: " . implode(', ', $validation_errors));
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Login - Gym Management System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/login_style.css">
    <style>
        .error-list {
            list-style-type: none;
            padding: 0;
            margin: 0;
        }
        .error-list li {
            padding: 5px 0;
        }
    </style>
    <style>
.password-requirements {
    font-size: 0.9em;
    color: #666;
}

.requirement {
    transition: opacity 0.3s ease;
}

.requirement.met {
    opacity: 0.3;
}

.check {
    color: #28a745;
    margin-right: 5px;
    display: none;
}

.requirement.met .check {
    display: inline;
}
</style>
</head>
<body>
<div class="login-container">
    <div class="logo-container">
        <img src="assets/img/logo.png" alt="Gym Logo">
    </div>
    
    <h2 class="text-center">Super Red Metallic Fitness Gym</h2>
    
    <div class="card p-4 bg-transparent border-0">
        <h4 class="text-center">Login</h4>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="post" novalidate>
            <div class="mb-3">
                <input type="email" 
                       name="email" 
                       placeholder="example@gmail.com" 
                       value="<?php echo isset($_COOKIE['user_email']) ? htmlspecialchars($_COOKIE['user_email']) : ''; ?>"
                       required 
                       class="form-control">
                <small class="form-text text-muted">Please use a Gmail account</small>
            </div>
            
            <div class="mb-3 position-relative">
    <input type="password" 
           id="password" 
           name="password" 
           placeholder="Password" 
           required 
           class="form-control">
    <div id="password-requirements" class="password-requirements mt-2" style="display: none;">
        <div class="requirement uppercase">
            <span class="check">✓</span> At least 1 uppercase letter
        </div>
        <div class="requirement lowercase">
            <span class="check">✓</span> At least 1 lowercase letter
        </div>
        <div class="requirement number">
            <span class="check">✓</span> At least 1 number
        </div>
        <div class="requirement special">
            <span class="check">✓</span> At least 1 special character
        </div>
    </div>
</div>
            
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="show-password-container">
                    <input type="checkbox" id="show-password">
                    <label for="show-password">Show Password</label>
                </div>
                
                <div class="remember-me-container">
                    <input type="checkbox" 
                           id="remember-me" 
                           name="remember_me"
                           <?php echo isset($_COOKIE['user_email']) ? 'checked' : ''; ?>>
                    <label for="remember-me">Remember Me</label>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary w-100">Login</button>
            
            <div class="text-center mt-2">
                <a href="forgot_password.php">Forgot Password?</a>
            </div>
            
            <div class="text-center mt-2">
                <a href="register.php" class="btn btn-danger w-100">Register</a>
            </div>
            <div class="text-center mt-2">
                <a href="index.php" class="btn btn-danger w-100"> Go Back</a>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('password');
    const requirementsDiv = document.getElementById('password-requirements');
    
    passwordInput.addEventListener('input', function() {
        const value = this.value;
        
        // Show requirements when typing starts
        requirementsDiv.style.display = 'block';
        
        // Check requirements
        const hasUppercase = /[A-Z]/.test(value);
        const hasLowercase = /[a-z]/.test(value);
        const hasNumber = /\d/.test(value);
        const hasSpecial = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(value);
        
        // Update uppercase requirement
        const uppercaseReq = requirementsDiv.querySelector('.uppercase');
        uppercaseReq.classList.toggle('met', hasUppercase);
        
        // Update lowercase requirement
        const lowercaseReq = requirementsDiv.querySelector('.lowercase');
        lowercaseReq.classList.toggle('met', hasLowercase);
        
        // Update number requirement
        const numberReq = requirementsDiv.querySelector('.number');
        numberReq.classList.toggle('met', hasNumber);
        
        // Update special character requirement
        const specialReq = requirementsDiv.querySelector('.special');
        specialReq.classList.toggle('met', hasSpecial);
        
        // Hide requirements if all are met
        if (hasUppercase && hasLowercase && hasNumber && hasSpecial) {
            setTimeout(() => {
                requirementsDiv.style.transition = 'opacity 0.3s ease';
                requirementsDiv.style.opacity = '0';
                setTimeout(() => {
                    requirementsDiv.style.display = 'none';
                    requirementsDiv.style.opacity = '1'; // Reset for next time
                }, 300);
            }, 1000); // Delay before hiding
        }
    });
    
    // Hide requirements when input is empty and loses focus
    passwordInput.addEventListener('blur', function() {
        if (!this.value) {
            requirementsDiv.style.display = 'none';
        }
    });
});
</script>
<script>
    document.getElementById("show-password").addEventListener("change", function() {
        let passwordInput = document.getElementById("password");
        passwordInput.type = this.checked ? "text" : "password";
    });

    /*document.querySelector('form').addEventListener('submit', function(e) {
        let email = document.querySelector('input[name="email"]').value;
        let password = document.querySelector('input[name="password"]').value;
        
        if (!email || !password) {
            e.preventDefault();
            alert('Please fill in both email and password fields');
            return false;
        }
        
        if (!email.endsWith('@gmail.com')) {
            e.preventDefault();
            alert('Please use a Gmail account');
            return false;
        }
    });*/
</script>

<script src="assets/js/bootstrap.min.js"></script>
</body>
</html>