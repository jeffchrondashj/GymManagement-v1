<?php
session_start();
require '../db.php'; // Ensure correct DB connection

// Redirect if not logged in
if (!isset($_SESSION['staff_id'])) {
    header("Location: ../index.php");
    exit;
}

$staff_id = $_SESSION['staff_id'];
$message = "";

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

// Set default values with null coalescing
$fields = [
    'name' => $staff['name'] ?? '',
    'email' => $staff['email'] ?? '',
    'phone' => $staff['phone'] ?? '',
    'address' => $staff['address'] ?? '',
    'date_of_birth' => $staff['date_of_birth'] ?? '',
    'sex' => $staff['sex'] ?? 'Male',
    'photo' => $staff['photo'] ?? 'default.jpg'
];

// Calculate age
$age = "N/A";
if (!empty($fields['date_of_birth'])) {
    $dob = DateTime::createFromFormat('Y-m-d', $fields['date_of_birth']);
    if ($dob) {
        $age = $dob->diff(new DateTime())->y;
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Sanitize and validate input
    $fields['name'] = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING) ?? '';
    $fields['email'] = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';
    $fields['phone'] = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING) ?? '';
    $fields['address'] = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_STRING) ?? '';
    $fields['date_of_birth'] = $_POST['date_of_birth'] ?? '';
    $fields['sex'] = in_array($_POST['sex'] ?? 'Male', ['Male', 'Female']) ? $_POST['sex'] : 'Male';

    // Basic input validation
    if (empty($fields['name']) || empty($fields['email'])) {
        $message = "<p class='text-danger'>❌ Name and email are required.</p>";
    } elseif (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
        $message = "<p class='text-danger'>❌ Invalid email format.</p>";
    } else {
        // Check email uniqueness
        $stmt = $pdo->prepare("SELECT id FROM staff WHERE email = ? AND id != ?");
        $stmt->execute([$fields['email'], $staff_id]);
        if ($stmt->fetch()) {
            $message = "<p class='text-danger'>❌ Email is already in use.</p>";
        } else {
            try {
                // Handle photo upload with validation
                if (!empty($_FILES["photo"]["name"])) {
                    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                    $file_type = mime_content_type($_FILES["photo"]["tmp_name"]);
                    
                    if (!in_array($file_type, $allowed_types)) {
                        $message = "<p class='text-danger'>❌ Only JPEG, PNG, and GIF files are allowed.</p>";
                    } elseif ($_FILES["photo"]["size"] > 5000000) { // 5MB limit
                        $message = "<p class='text-danger'>❌ File size exceeds 5MB limit.</p>";
                    } else {
                        $target_dir = "../uploads/";
                        $fields['photo'] = time() . "_" . basename($_FILES["photo"]["name"]);
                        $target_file = $target_dir . $fields['photo'];

                        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
                            if ($staff['photo'] && $staff['photo'] !== 'default.jpg' && file_exists("../uploads/" . $staff['photo'])) {
                                unlink("../uploads/" . $staff['photo']);
                            }
                        } else {
                            $message = "<p class='text-danger'>❌ Failed to upload image.</p>";
                            $fields['photo'] = $staff['photo']; // Revert to old photo on failure
                        }
                    }
                }

                if (empty($message)) {
                    // Update database
                    $stmt = $pdo->prepare("
                        UPDATE staff 
                        SET name = ?, email = ?, phone = ?, address = ?, 
                            date_of_birth = ?, sex = ?, photo = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $fields['name'], $fields['email'], $fields['phone'], 
                        $fields['address'], $fields['date_of_birth'], 
                        $fields['sex'], $fields['photo'], $staff_id
                    ]);

                    $message = "<p class='text-success'>✅ Profile updated successfully!</p>";
                }
            } catch (PDOException $e) {
                $message = "<p class='text-danger'>❌ Update failed: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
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

    <?php echo $message; ?>

    <form action="" method="post" enctype="multipart/form-data" class="card p-4 shadow">
        <div class="row">
            <div class="col-md-4 text-center">
                <img src="../uploads/<?php echo htmlspecialchars($fields['photo']); ?>" 
                     class="img-fluid rounded-circle mb-2" 
                     alt="Profile Picture" 
                     width="150">
                <input type="file" name="photo" class="form-control mt-2" accept="image/*">
            </div>
            <div class="col-md-8">
                <div class="mb-3">
                    <label class="form-label">Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" 
                           value="<?php echo htmlspecialchars($fields['name']); ?>" 
                           class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" 
                           value="<?php echo htmlspecialchars($fields['email']); ?>" 
                           class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="tel" name="phone" 
                           value="<?php echo htmlspecialchars($fields['phone']); ?>" 
                           class="form-control" 
                           pattern="[0-9]{10,15}">
                </div>

                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" 
                           value="<?php echo htmlspecialchars($fields['address']); ?>" 
                           class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Date of Birth</label>
                    <input type="date" name="date_of_birth" 
                           id="date_of_birth" 
                           value="<?php echo htmlspecialchars($fields['date_of_birth']); ?>" 
                           class="form-control"
                           max="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Age</label>
                    <input type="text" id="age" 
                           value="<?php echo htmlspecialchars($age); ?>" 
                           class="form-control" 
                           readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label">Gender</label>
                    <select name="sex" class="form-select">
                        <option value="Male" <?php echo $fields['sex'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo $fields['sex'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                <a href="profile.php" class="btn btn-secondary">🔙 Cancel</a>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const dobInput = document.getElementById("date_of_birth");
    const ageField = document.getElementById("age");

    function calculateAge() {
        if (dobInput.value) {
            const dob = new Date(dobInput.value);
            const today = new Date();
            let age = today.getFullYear() - dob.getFullYear();
            const monthDiff = today.getMonth() - dob.getMonth();
            const dayDiff = today.getDate() - dob.getDate();
            
            if (monthDiff < 0 || (monthDiff === 0 && dayDiff < 0)) {
                age--;
            }
            ageField.value = age;
        } else {
            ageField.value = "N/A";
        }
    }

    dobInput.addEventListener("input", calculateAge);
    calculateAge(); // Initial calculation
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>