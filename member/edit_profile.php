<?php
session_start();
require '../db.php'; // Ensure correct DB connection

if (!isset($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}

$member_id = $_SESSION['member_id'];
$message = "";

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
$name = $member['name'] ?? '';
$email = $member['email'] ?? '';
$phone = $member['phone'] ?? '';
$address = $member['address'] ?? '';
$date_of_birth = $member['date_of_birth'] ?? '';
$sex = $member['sex'] ?? 'Male'; // Default to Male
$membership_type = $member['membership_type'] ?? 'Regular'; // Default to Regular
$photo = $member['photo'] ?? 'default.jpg'; // Default profile picture

// Calculate age if DOB exists
$age = "N/A";
if (!empty($date_of_birth)) {
    $dob = DateTime::createFromFormat('Y-m-d', $date_of_birth);
    $today = new DateTime();
    if ($dob) {
        $age = $dob->diff($today)->y;
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $sex = $_POST['sex'] ?? 'Male';
    $membership_type = $_POST['membership_type'] ?? 'Regular';

    // Validate email uniqueness
    $stmt = $pdo->prepare("SELECT id FROM members WHERE email = ? AND id != ?");
    $stmt->execute([$email, $member_id]);
    if ($stmt->fetch()) {
        $message = "<p class='text-danger'>❌ Email is already in use.</p>";
    } else {
        try {
            // Handle profile photo upload
            if (!empty($_FILES["photo"]["name"])) {
                $target_dir = "../uploads/";
                $photo = time() . "_" . basename($_FILES["photo"]["name"]);
                $target_file = $target_dir . $photo;

                if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
                    // Remove old photo if exists
                    if ($member['photo'] && file_exists("../uploads/" . $member['photo']) && $member['photo'] !== 'default.jpg') {
                        unlink("../uploads/" . $member['photo']);
                    }
                } else {
                    $message = "<p class='text-danger'>❌ Failed to upload image.</p>";
                }
            }

            // Update member details
            $stmt = $pdo->prepare("
                UPDATE members 
                SET name = ?, email = ?, phone = ?, address = ?, date_of_birth = ?, sex = ?, membership_type = ?, photo = ? 
                WHERE id = ?
            ");
            $stmt->execute([$name, $email, $phone, $address, $date_of_birth, $sex, $membership_type, $photo, $member_id]);

            $message = "<p class='text-success'>✅ Profile updated successfully!</p>";
        } catch (PDOException $e) {
            $message = "<p class='text-danger'>❌ Error updating profile: " . $e->getMessage() . "</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>✏️ Edit Profile</h2>

    <?= $message ?>

    <form action="" method="post" enctype="multipart/form-data" class="card p-4 shadow">
        <div class="row">
            <div class="col-md-4 text-center">
                <img src="../uploads/<?= htmlspecialchars($photo) ?>" class="img-fluid rounded-circle mb-2" width="150">
                <input type="file" name="photo" class="form-control mt-2">
            </div>
            <div class="col-md-8">
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($name) ?>" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($phone) ?>" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" value="<?= htmlspecialchars($address) ?>" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Date of Birth</label>
                    <input type="date" name="date_of_birth" id="date_of_birth" value="<?= htmlspecialchars($date_of_birth) ?>" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Age</label>
                    <input type="text" id="age" value="<?= htmlspecialchars($age) ?>" class="form-control" readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label">Gender</label>
                    <select name="sex" class="form-select">
                        <option value="Male" <?= ($sex == 'Male') ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($sex == 'Female') ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Membership Type</label>
                    <select name="membership_type" class="form-select">
                        <option value="Student" <?= ($membership_type == 'Student') ? 'selected' : '' ?>>Student</option>
                        <option value="Regular" <?= ($membership_type == 'Regular') ? 'selected' : '' ?>>Regular</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                <a href="my_profile.php" class="btn btn-secondary">🔙 Cancel</a>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    function calculateAge() {
        let dobInput = document.getElementById("date_of_birth").value;
        let ageField = document.getElementById("age");

        if (dobInput) {
            let dob = new Date(dobInput);
            let today = new Date();
            let age = today.getFullYear() - dob.getFullYear();

            // Adjust age if birthday hasn't occurred this year yet
            let monthDiff = today.getMonth() - dob.getMonth();
            let dayDiff = today.getDate() - dob.getDate();
            if (monthDiff < 0 || (monthDiff === 0 && dayDiff < 0)) {
                age--;
            }

            ageField.value = age;
        } else {
            ageField.value = "N/A";
        }
    }

    // Calculate age on page load
    calculateAge();

    // Update age when date of birth changes
    document.getElementById("date_of_birth").addEventListener("input", calculateAge);
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
    