<?php
session_start();
include 'include/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role']; // Can be 'admin', 'staff', or 'member'

    if ($role == "admin") {
        $stmt = $pdo->prepare("INSERT INTO admin (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $password]);
    } elseif ($role == "staff") {
        $stmt = $pdo->prepare("INSERT INTO staff (name, email, phone, role, password) VALUES (?, ?, ?, 'Staff', ?)");
        $stmt->execute([$name, $email, $_POST['phone'], $password]);
    } elseif ($role == "member") {
        $stmt = $pdo->prepare("INSERT INTO members (name, email, phone, membership_type, start_date, end_date, password) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $_POST['phone'], $_POST['membership_type'], $_POST['start_date'], $_POST['end_date'], $password]);
    }

    echo "<script>alert('Registration successful! Please log in.'); window.location='index.php';</script>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
    <h2>Gym Management - Register</h2>
    <form method="post">
        <select name="role" class="form-control mb-2" required>
            <option value="">Select Role</option>
            <option value="admin">Admin</option>
            <option value="staff">Staff</option>
            <option value="member">Member</option>
        </select>
        <input type="text" name="name" placeholder="Full Name" required class="form-control mb-2">
        <input type="email" name="email" placeholder="Email" required class="form-control mb-2">
        <input type="text" name="phone" placeholder="Phone (Optional)" class="form-control mb-2">
        <input type="password" name="password" placeholder="Password" required class="form-control mb-2">

        <!-- Extra fields for Members -->
        <div id="memberFields" style="display: none;">
            <input type="text" name="membership_type" placeholder="Membership Type" class="form-control mb-2">
            <label>Start Date:</label>
            <input type="date" name="start_date" class="form-control mb-2">
            <label>End Date:</label>
            <input type="date" name="end_date" class="form-control mb-2">
        </div>

        <button type="submit" class="btn btn-success">Register</button>
        <a href="index.php" class="btn btn-primary">Login</a>
    </form>
</div>

<script>
    document.querySelector("select[name='role']").addEventListener("change", function() {
        if (this.value === "member") {
            document.getElementById("memberFields").style.display = "block";
        } else {
            document.getElementById("memberFields").style.display = "none";
        }
    });
</script>

</body>
</html>
