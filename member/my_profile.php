<?php
session_start();
require '../db.php'; // Ensure correct database connection

if (!isset($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}

$member_id = $_SESSION['member_id'];

// Fetch current member details
try {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$member) {
        die("❌ Member not found.");
    }
} catch (PDOException $e) {
    die("❌ Error fetching profile: " . $e->getMessage());
}

// Set default values to prevent undefined key warnings
$firstname = $member['firstname'] ?? 'N/A';
$middlename = $member['middlename'] ?? 'N/A';
$lastname = $member['lastname'] ?? 'N/A';
$gentitle = $member['generation_title'] ?? 'N/A';
$email = $member['email'] ?? 'N/A';
$phone = $member['phone'] ?? 'N/A';
$address = $member['address'] ?? 'N/A';
$date_of_birth = $member['date_of_birth'] ?? 'N/A';
$sex = $member['sex'] ?? 'N/A';
$membership_type = $member['membership_type'] ?? 'N/A';
$photo = $member['photo'] ?? 'default.jpg';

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
    <title>My Profile</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>👤 My Profile</h2>

    <div class="card p-4 shadow">
        <div class="row">
            <div class="col-md-4 text-center">
                <img src="../uploads/<?= htmlspecialchars($photo) ?>" class="img-fluid rounded-circle mb-3" width="150">
                <h5><?= htmlspecialchars($firstname) . ' ' . htmlspecialchars($lastname) ?></h5>
                <p class="text-muted"><?= htmlspecialchars($membership_type) ?> Member</p>
                <a href="edit_profile.php" class="btn btn-primary mb-2">✏️ Edit Profile</a>
                <a href="change_password.php" class="btn btn-warning">🔑 Change Password</a>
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
                    <tr><th>Membership Type:</th><td><?= htmlspecialchars($membership_type) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'script.php';?>
</body>
</html>
