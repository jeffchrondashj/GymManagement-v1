<?php
session_start();
include 'db.php';

// Check if staff is logged in
if (!isset($_SESSION['staff_id']) || !is_numeric($_SESSION['staff_id'])) {
    header("Location: ../index.php");
    exit;
}

$staff_id = (int)$_SESSION['staff_id']; // Cast to integer for safety

// Fetch staff details with error handling
try {
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
    $stmt->execute([$staff_id]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$staff) {
        die("❌ Staff record not found.");
    }
} catch (PDOException $e) {
    die("❌ Database error: " . htmlspecialchars($e->getMessage()));
}

// Organize staff data into an array with defaults
$fields = [
    'firstname' => $staff['firstname'] ?? 'N/A',
    'middlename' => $staff['middlename'] ?? 'N/A',
    'lastname' => $staff['lastname'] ?? 'N/A',
    'generation_title' => $staff['generation_title'] ?? 'N/A',
    'email' => $staff['email'] ?? 'N/A',
    'phone' => $staff['phone'] ?? 'N/A',
    'address' => $staff['address'] ?? 'N/A',
    'date_of_birth' => $staff['date_of_birth'] ?? 'N/A',
    'sex' => $staff['sex'] ?? 'N/A',
    'role' => $staff['role'] ?? 'N/A',
    'photo' => $staff['photo'] ?? 'default.jpg'
];

// Calculate age if DOB exists
$age = "N/A";
if (!empty($fields['date_of_birth']) && $fields['date_of_birth'] !== 'N/A') {
    $dob = DateTime::createFromFormat('Y-m-d', $fields['date_of_birth']);
    if ($dob) {
        $age = $dob->diff(new DateTime())->y;
    }
}

// Full name for display
$full_name = trim("{$fields['firstname']} {$fields['middlename']} {$fields['lastname']}");
if (empty($full_name)) {
    $full_name = "N/A";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Profile</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .profile-img {
            width: 150px;
            height: 150px;
            object-fit: cover;
        }
        .table th {
            width: 30%;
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
                <img src="../uploads/<?php echo htmlspecialchars($fields['photo']); ?>?t=<?php echo time(); ?>" 
                     class="profile-img rounded-circle mb-3" 
                     alt="Profile Picture" 
                     onerror="this.src='../uploads/default.jpg';">
                <h5><?php echo htmlspecialchars($full_name); ?></h5>
                <p class="text-muted"><?php echo htmlspecialchars($fields['role']); ?></p>
                <a href="edit_profile.php" class="btn btn-primary mb-2">✏️ Edit Profile</a>
                <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#changePasswordModal">🔑 Change Password</button>
            </div>
            <div class="col-md-8">
                <table class="table table-striped">
                    <tr><th>First Name</th><td><?php echo htmlspecialchars($fields['firstname']); ?></td></tr>
                    <tr><th>Middle Name</th><td><?php echo htmlspecialchars($fields['middlename']); ?></td></tr>
                    <tr><th>Last Name</th><td><?php echo htmlspecialchars($fields['lastname']); ?></td></tr>
                    <tr><th>Gen. Title</th><td><?php echo htmlspecialchars($fields['generation_title']); ?></td></tr>
                    <tr><th>Email</th><td><?php echo htmlspecialchars($fields['email']); ?></td></tr>
                    <tr><th>Phone</th><td><?php echo htmlspecialchars($fields['phone']); ?></td></tr>
                    <tr><th>Address</th><td><?php echo htmlspecialchars($fields['address']); ?></td></tr>
                    <tr><th>Date of Birth</th><td><?php echo htmlspecialchars($fields['date_of_birth']); ?></td></tr>
                    <tr><th>Age</th><td><?php echo htmlspecialchars($age); ?></td></tr>
                    <tr><th>Gender</th><td><?php echo htmlspecialchars($fields['sex']); ?></td></tr>
                    <!-- Uncomment if you want to display role here too -->
                    <!-- <tr><th>Role</th><td><?php echo htmlspecialchars($fields['role']); ?></td></tr> -->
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
                <h5 class="modal-title" id="changePasswordModalLabel">🔑 Change Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="change_password.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="staff_id" value="<?php echo htmlspecialchars($staff_id); ?>">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" name="current_password" id="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" name="new_password" id="new_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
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
<script>
    // Optional: Add client-side password match validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const newPass = document.getElementById('new_password').value;
        const confirmPass = document.getElementById('confirm_password').value;
        if (newPass !== confirmPass) {
            e.preventDefault();
            alert('New password and confirmation do not match!');
        }
    });
</script>
</body>
</html>