<?php
session_start();
require 'db.php'; // Include database connection

// Fetch admin details (Assuming logged-in admin's ID is stored in session)
$admin_id = $_SESSION['admin_id'];
$query = "SELECT * FROM admin WHERE id = :id";
$stmt = $pdo->prepare($query);
$stmt->execute(['id' => $admin_id]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firstname = trim($_POST['firstname']);
    $middlename = trim($_POST['middlename']);
    $lastname = trim($_POST['lastname']);
    $dob = $_POST['dob'];
    $address = trim($_POST['address']);

    // Profile Image Upload Handling
    $profile_image = $admin['profile_image']; // Keep old image if no new upload
    if (!empty($_FILES['profile_image']['name'])) {
        $target_dir = "../uploads/";
        $profile_image = $target_dir . basename($_FILES["profile_image"]["name"]);
        move_uploaded_file($_FILES["profile_image"]["tmp_name"], $profile_image);
    }

    // Update database
    $update_query = "UPDATE admin SET firstname = :firstname, middlename = :middlename, 
                     lastname = :lastname, dob = :dob, address = :address, 
                     profile_image = :profile_image WHERE id = :id";

    $stmt = $pdo->prepare($update_query);
    $stmt->execute([
        'firstname' => $firstname,
        'middlename' => $middlename,
        'lastname' => $lastname,
        'dob' => $dob,
        'address' => $address,
        'profile_image' => $profile_image,
        'id' => $admin_id
    ]);

    $_SESSION['success'] = "Profile updated successfully!";
    header("Location: edit_profile.php");
    exit();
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
<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="text-center">Edit Profile</h4>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" name="firstname" class="form-control" value="<?= htmlspecialchars($admin['firstname']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Middle Name</label>
                            <input type="text" name="middlename" class="form-control" value="<?= htmlspecialchars($admin['middlename']) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="lastname" class="form-control" value="<?= htmlspecialchars($admin['lastname']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">dob</label>
                            <input type="date" name="dob" class="form-control" value="<?= $admin['dob'] ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" required><?= htmlspecialchars($admin['address']) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Profile Picture</label>
                            <input type="file" name="profile_image" class="form-control">
                            <?php if (!empty($admin['profile_image'])): ?>
                                <img src="<?= htmlspecialchars($admin['profile_image']) ?>" class="mt-2 rounded-circle" width="100">
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="btn btn-success w-100">Update Profile</button>
                        <a href="dashboard.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
