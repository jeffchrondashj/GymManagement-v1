<?php
session_start();
include 'db.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || !is_numeric($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
// Fetch current admin details
try {
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        die("❌ admin not found.");
    }
} catch (PDOException $e) {
    die("❌ Error fetching profile: " . $e->getMessage());
}

// Set default values to prevent undefined key warnings
$firstname = $admin['firstname'] ?? 'N/A';
$middlename = $admin['middlename'] ?? 'N/A';
$lastname = $admin['lastname'] ?? 'N/A';
$gentitle = $admin['generation_title'] ?? 'N/A';
$email = $admin['email'] ?? 'N/A';
$phone = $admin['phone'] ?? 'N/A';
$address = $admin['address'] ?? 'N/A';
$date_of_birth = $admin['date_of_birth'] ?? 'N/A';
$sex = $admin['sex'] ?? 'N/A';
$adminship_type = $admin['adminship_type'] ?? 'N/A';
$photo = $admin['photo'] ?? 'default.jpg';

// Calculate age if DOB exists
$age = "N/A";
if (!empty($date_of_birth) && $date_of_birth !== "N/A") {
    $dob = DateTime::createFromFormat('Y-m-d', $date_of_birth);
    $today = new DateTime();
    if ($dob) {
        $age = $dob->diff($today)->y;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .profile-img {
            width: 150px;
            height: 150px;
            object-fit: cover;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>👤 My Profile</h2>

    <div class="card p-4 shadow">
        <div class="row">
            <div class="col-md-4 text-center">
                <img src="../uploads/<?= htmlspecialchars($photo) ?>" class="img-fluid rounded-circle mb-3" width="150">
                <h5><?= htmlspecialchars($firstname).' '. ($lastname) ?></h5>
                <p class="text-muted"> Administrator</p>
                <a href="edit_profile.php" class="btn btn-primary mb-2">✏️ Edit Profile</a>
                <!-- Change Password Button -->
                <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#changePasswordModal">🔑 Change Password</button>
            </div>
            <div class="col-md-8">
                <table class="table table-striped">
                <tr><th>First Name:</th><td><?= htmlspecialchars($firstname) ?></td></tr>
                    <tr><th>Middle Name:</th><td><?= htmlspecialchars($middlename) ?></td></tr>
                    <tr><th>Last Name:</th><td><?= htmlspecialchars($lastname) ?></td></tr>
                    <tr><th>Gen. Title:</th><td><?= htmlspecialchars($gentitle) ?></td></tr>
                    <tr><th>Email:</th><td><?= htmlspecialchars($email) ?></td></tr>
                    <tr><th>Phone:</th><td><?= htmlspecialchars($phone) ?></td></tr>
                    <tr><th>Address:</th><td><?= htmlspecialchars($address) ?></td></tr>
                    <tr><th>Date of Birth:</th><td><?= htmlspecialchars($date_of_birth) ?></td></tr>
                    <tr><th>Age:</th><td><?= htmlspecialchars($age) ?></td></tr>
                    <tr><th>Gender:</th><td><?= htmlspecialchars($sex) ?></td></tr>
                    <tr><th>adminship Type:</th><td><?= htmlspecialchars($adminship_type) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">🔑 Change Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="change_password.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="admin_id" value="<?= $admin_id; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Current Password:</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password:</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password:</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="change_password" class="btn btn-warning">Change Password</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
