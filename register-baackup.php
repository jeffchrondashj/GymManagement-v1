<?php
// Start a PHP session to manage user data across pages
session_start();
// Include the database connection file (assumes it sets up $pdo)
include 'include/db.php';

// Check if the request method is POST (form submission)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve and sanitize form data
    $name = $_POST['name']; // User's full name
    $email = $_POST['email']; // User's email
    // Hash the password using the default algorithm (e.g., bcrypt)
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role']; // User's role: 'admin', 'staff', or 'member'

    // Handle registration based on selected role
    if ($role == "admin") {
        // Prepare an SQL statement to insert admin data
        $stmt = $pdo->prepare("INSERT INTO admin (username, email, password) VALUES (?, ?, ?)");
        // Execute the statement with admin-specific data
        $stmt->execute([$name, $email, $password]);
    } elseif ($role == "staff") {
        // Prepare an SQL statement to insert staff data
        $stmt = $pdo->prepare("INSERT INTO staff (name, email, phone, role, password) VALUES (?, ?, ?, 'Staff', ?)");
        // Execute the statement with staff-specific data, including phone
        $stmt->execute([$name, $email, $_POST['phone'], $password]);
    } elseif ($role == "member") {
        // Prepare an SQL statement to insert member data
        $stmt = $pdo->prepare("INSERT INTO members (name, email, phone, membership_type, start_date, end_date, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
        // Execute the statement with member-specific data, including membership details
        $stmt->execute([$name, $email, $_POST['phone'], $_POST['membership_type'], $_POST['start_date'], $_POST['end_date'], $password]);
    }

    // Output JavaScript to alert the user and redirect to the login page
    echo "<script>alert('Registration successful! Please log in.'); window.location='index.php';</script>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <!-- Set the page title -->
    <title>Register</title>
    <!-- Include Bootstrap CSS for styling -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <!-- Main container for the registration form, with top margin -->
    <div class="container mt-5">
        <!-- Form heading -->
        <h2>Gym Management - Register</h2>
        
        <!-- Registration form with POST method -->
        <form method="post">
            <!-- Dropdown to select user role -->
            <select name="role" class="form-control mb-2" required>
                <option value="">Select Role</option>
                <option value="admin">Admin</option>
                <option value="staff">Staff</option>
                <option value="member">Member</option>
            </select>
            
            <!-- Input field for full name -->
            <input type="text" name="name" placeholder="Full Name" required class="form-control mb-2">
            <!-- Input field for email -->
            <input type="email" name="email" placeholder="Email" required class="form-control mb-2">
            <!-- Input field for phone number (optional) -->
            <input type="text" name="phone" placeholder="Phone (Optional)" class="form-control mb-2">
            <!-- Input field for password -->
            <input type="password" name="password" placeholder="Password" required class="form-control mb-2">

            <!-- Container for member-specific fields, hidden by default -->
            <div id="memberFields" style="display: none;">
                <!-- Input field for membership type -->
                <input type="text" name="membership_type" placeholder="Membership Type" class="form-control mb-2">
                <!-- Label and input for membership start date -->
                <label>Start Date:</label>
                <input type="date" name="start_date" class="form-control mb-2">
                <!-- Label and input for membership end date -->
                <label>End Date:</label>
                <input type="date" name="end_date" class="form-control mb-2">
            </div>

            <!-- Submit button to register -->
            <button type="submit" class="btn btn-success">Register</button>
            <!-- Link button to redirect to login page -->
            <a href="index.php" class="btn btn-primary">Login</a>
        </form>
    </div>

    <script>
        // Add event listener to the role dropdown
        document.querySelector("select[name='role']").addEventListener("change", function() {
            // Check if the selected role is 'member'
            if (this.value === "member") {
                // Show member-specific fields if 'member' is selected
                document.getElementById("memberFields").style.display = "block";
            } else {
                // Hide member-specific fields for other roles
                document.getElementById("memberFields").style.display = "none";
            }
        });
    </script>

</body>
</html>