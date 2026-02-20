<?php
session_start(); // Start session to manage admin authentication and messages
include '../db.php'; // Include database connection file (assumes PDO setup)

if (!isset($_SESSION['admin_id'])) { // Check if admin is logged in
    header("Location: ../login.php"); // Redirect to login page if not authenticated
    exit; // Stop execution after redirect
}

// Fetch membership plans from database
$stmt = $pdo->query("SELECT * FROM membership_plans ORDER BY name ASC");
$plans = $stmt->fetchAll(); // Store all plans in an array

if ($_SERVER['REQUEST_METHOD'] == 'POST') { // Handle form submission
    // Sanitize and validate inputs
    $firstname = filter_input(INPUT_POST, 'firstname', FILTER_SANITIZE_STRING); // Sanitize firstname
    $middlename = filter_input(INPUT_POST, 'middlename', FILTER_SANITIZE_STRING) ?: null; // Optional middlename
    $lastname = filter_input(INPUT_POST, 'lastname', FILTER_SANITIZE_STRING); // Sanitize lastname
    $generation_title = filter_input(INPUT_POST, 'generation_title', FILTER_SANITIZE_STRING) ?: null; // Optional generation title
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL); // Validate email format
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING); // Sanitize phone
    $dob = !empty($_POST['dob']) ? trim($_POST['dob']) : null; // Trim date of birth
    $sex = filter_input(INPUT_POST, 'sex', FILTER_SANITIZE_STRING); // Sanitize sex
    $membership_type = filter_input(INPUT_POST, 'membership_type', FILTER_SANITIZE_STRING); // Sanitize membership type
    $plan_id = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT); // Validate plan_id as integer
    $start_date = !empty($_POST['start_date']) ? trim($_POST['start_date']) : null; // Trim start date
    $password = $_POST['password']; // Raw password for hashing

    // Server-side validation
    if (empty($firstname) || strlen($firstname) > 50) { // Check firstname constraints
        $_SESSION['error'] = "First name is required and must be less than 50 characters.";
        header("Location: add_member.php");
        exit;
    }
    if ($middlename && strlen($middlename) > 50) { // Check optional middlename length
        $_SESSION['error'] = "Middle name must be less than 50 characters.";
        header("Location: add_member.php");
        exit;
    }
    if (empty($lastname) || strlen($lastname) > 50) { // Check lastname constraints
        $_SESSION['error'] = "Last name is required and must be less than 50 characters.";
        header("Location: add_member.php");
        exit;
    }
    if ($generation_title && !in_array($generation_title, ['Jr', 'Sr', 'II', 'III', 'IV'])) { // Validate generation title
        $_SESSION['error'] = "Invalid generation title. Use Jr, Sr, II, III, or IV.";
        header("Location: add_member.php");
        exit;
    }
    if (!$email) { // Check if email is valid
        $_SESSION['error'] = "A valid email is required.";
        header("Location: add_member.php");
        exit;
    }
    if (empty($phone) || !preg_match('/^[0-9]{10,15}$/', $phone)) { // Basic phone number validation
        $_SESSION['error'] = "Phone number is required and must be 10-15 digits.";
        header("Location: add_member.php");
        exit;
    }
    if (empty($dob) || !DateTime::createFromFormat('Y-m-d', $dob)) { // Validate date of birth
        $_SESSION['error'] = "A valid date of birth is required.";
        header("Location: add_member.php");
        exit;
    }
    if (!in_array($sex, ['Male', 'Female'])) { // Validate sex options
        $_SESSION['error'] = "Sex must be Male or Female.";
        header("Location: add_member.php");
        exit;
    }
    if (!in_array($membership_type, ['Student', 'Regular'])) { // Validate membership type
        $_SESSION['error'] = "Membership type must be Student or Regular.";
        header("Location: add_member.php");
        exit;
    }
    if ($plan_id === false || $plan_id <= 0) { // Validate plan_id
        $_SESSION['error'] = "A valid membership plan is required.";
        header("Location: add_member.php");
        exit;
    }
    if (empty($start_date) || !DateTime::createFromFormat('Y-m-d', $start_date)) { // Validate start date
        $_SESSION['error'] = "A valid start date is required.";
        header("Location: add_member.php");
        exit;
    }
    if (empty($password) || strlen($password) < 8) { // Check password length
        $_SESSION['error'] = "Password is required and must be at least 8 characters.";
        header("Location: add_member.php");
        exit;
    }

    // Calculate age from date of birth
    $age = date_diff(date_create($dob), date_create('today'))->y;

    // Check if plan_id exists and calculate end_date based on plan duration
    $stmt = $pdo->prepare("SELECT duration FROM membership_plans WHERE id = ?");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch();
    if (!$plan) { // Validate plan existence
        $_SESSION['error'] = "Selected membership plan does not exist.";
        header("Location: add_member.php");
        exit;
    }

    // Set end_date based on plan duration
    $end_date = date('Y-m-d', strtotime("+1 month", strtotime($start_date))); // Default: 1 month
    if ($plan['duration'] == 'Quarterly') {
        $end_date = date('Y-m-d', strtotime("+3 months", strtotime($start_date)));
    } elseif ($plan['duration'] == 'Annual') {
        $end_date = date('Y-m-d', strtotime("+1 year", strtotime($start_date)));
    }

    // Hash password for security
    $password = password_hash($password, PASSWORD_DEFAULT);

    try {
        // Insert member into database
        $stmt = $pdo->prepare("INSERT INTO members (firstname, middlename, lastname, generation_title, email, phone, dob, sex, membership_type, age, plan_id, start_date, end_date, password) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$firstname, $middlename, $lastname, $generation_title, $email, $phone, $dob, $sex, $membership_type, $age, $plan_id, $start_date, $end_date, $password]);

        header("Location: members.php?success=added"); // Redirect on success
        exit;
    } catch (PDOException $e) { // Catch database errors
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        header("Location: add_member.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"> <!-- Set character encoding -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Responsive viewport -->
    <title>Add Member</title> <!-- Page title -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- Bootstrap CSS -->
    <script>
        // Calculate age dynamically based on date of birth
        function calculateAge() {
            let dob = document.getElementById("dob").value;
            if (dob) {
                let birthDate = new Date(dob);
                let today = new Date();
                let age = today.getFullYear() - birthDate.getFullYear();
                let monthDiff = today.getMonth() - birthDate.getMonth();
                if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                    age--;
                }
                document.getElementById("age").value = age;
            }
        }
    </script>
</head>
<body>
<div class="container mt-4"> <!-- Main container with top margin -->
    <h2>Add New Member</h2> <!-- Section heading -->
    <form method="POST" id="memberForm" novalidate> <!-- Form with POST method, no default validation -->
        <div class="mb-3">
            <label>First Name:</label>
            <input type="text" name="firstname" class="form-control" required maxlength="50"> <!-- First name input -->
            <div class="invalid-feedback">First name is required and must be less than 50 characters.</div>
        </div>
        <div class="mb-3">
            <label>Middle Name (Optional):</label>
            <input type="text" name="middlename" class="form-control" maxlength="50"> <!-- Optional middle name -->
            <div class="invalid-feedback">Middle name must be less than 50 characters.</div>
        </div>
        <div class="mb-3">
            <label>Last Name:</label>
            <input type="text" name="lastname" class="form-control" required maxlength="50"> <!-- Last name input -->
            <div class="invalid-feedback">Last name is required and must be less than 50 characters.</div>
        </div>
        <div class="mb-3">
            <label>Generation Title (Optional):</label>
            <select name="generation_title" class="form-control"> <!-- Optional generation title dropdown -->
                <option value="">None</option>
                <option value="Jr">Jr</option>
                <option value="Sr">Sr</option>
                <option value="II">II</option>
                <option value="III">III</option>
                <option value="IV">IV</option>
            </select>
            <div class="invalid-feedback">Invalid generation title.</div>
        </div>
        <div class="mb-3">
            <label>Email:</label>
            <input type="email" name="email" class="form-control" required> <!-- Email input -->
            <div class="invalid-feedback">A valid email is required.</div>
        </div>
        <div class="mb-3">
            <label>Phone:</label>
            <input type="text" name="phone" class="form-control" required pattern="[0-9]{10,15}"> <!-- Phone input -->
            <div class="invalid-feedback">Phone must be 10-15 digits.</div>
        </div>
        <div class="mb-3">
            <label>Date of Birth:</label>
            <input type="date" id="dob" name="dob" class="form-control" required onchange="calculateAge()"> <!-- DOB input -->
            <div class="invalid-feedback">A valid date of birth is required.</div>
        </div>
        <div class="mb-3">
            <label>Age:</label>
            <input type="text" id="age" name="age" class="form-control" readonly> <!-- Read-only age field -->
        </div>
        <div class="mb-3">
            <label>Sex:</label>
            <select name="sex" class="form-control" required> <!-- Sex dropdown -->
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
            <div class="invalid-feedback">Please select Male or Female.</div>
        </div>
        <div class="mb-3">
            <label>Membership Type:</label><br>
            <input type="radio" name="membership_type" value="Student" required> Student <!-- Radio for Student -->
            <input type="radio" name="membership_type" value="Regular" required> Regular <!-- Radio for Regular -->
            <div class="invalid-feedback">Please select a membership type.</div>
        </div>
        <div class="mb-3">
            <label>Membership Plan:</label>
            <select name="plan_id" class="form-control" required> <!-- Plan dropdown -->
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= $plan['id'] ?>">
                        <?= htmlspecialchars($plan['name']) ?> (<?= htmlspecialchars($plan['duration']) ?> Days - Php <?= htmlspecialchars($plan['price']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback">Please select a membership plan.</div>
        </div>
        <div class="mb-3">
            <label>Start Date:</label>
            <input type="date" name="start_date" class="form-control" required> <!-- Start date input -->
            <div class="invalid-feedback">A valid start date is required.</div>
        </div>
        <div class="mb-3">
            <label>Password:</label>
            <input type="password" name="password" class="form-control" required minlength="8"> <!-- Password input -->
            <div class="invalid-feedback">Password must be at least 8 characters.</div>
        </div>
        <button type="submit" class="btn btn-success">✅ Add Member</button> <!-- Submit button -->
        <a href="members.php" class="btn btn-secondary">🔙 Back</a> <!-- Back button -->
    </form>
</div>

<script>
(() => {
    'use strict'; // Enable strict mode for better JS error handling
    const form = document.getElementById('memberForm'); // Get form element
    form.addEventListener('submit', (event) => { // Add submit event listener
        if (!form.checkValidity()) { // Check HTML5 validation
            event.preventDefault(); // Prevent submission if invalid
            event.stopPropagation(); // Stop event bubbling
        }

        // Custom client-side validation
        const firstname = form.querySelector('[name="firstname"]').value;
        const middlename = form.querySelector('[name="middlename"]').value;
        const lastname = form.querySelector('[name="lastname"]').value;
        const generationTitle = form.querySelector('[name="generation_title"]').value;
        const phone = form.querySelector('[name="phone"]').value;

        if (firstname.length > 50) {
            event.preventDefault();
            form.querySelector('[name="firstname"]').classList.add('is-invalid');
        }
        if (middlename && middlename.length > 50) {
            event.preventDefault();
            form.querySelector('[name="middlename"]').classList.add('is-invalid');
        }
        if (lastname.length > 50) {
            event.preventDefault();
            form.querySelector('[name="lastname"]').classList.add('is-invalid');
        }
        if (generationTitle && !['Jr', 'Sr', 'II', 'III', 'IV'].includes(generationTitle)) {
            event.preventDefault();
            form.querySelector('[name="generation_title"]').classList.add('is-invalid');
        }
        if (!/^[0-9]{10,15}$/.test(phone)) {
            event.preventDefault();
            form.querySelector('[name="phone"]').classList.add('is-invalid');
        }

        form.classList.add('was-validated'); // Apply Bootstrap validation styling
    }, false);
})();
</script>
</body>
</html>