<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch site settings
$stmt = $pdo->query("SELECT * FROM site_settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

$success = false;
$errors = [];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $site_name = trim($_POST['site_name'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');
    $contact_phone = trim($_POST['contact_phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $facebook = trim($_POST['facebook'] ?? '');
    $twitter = trim($_POST['twitter'] ?? '');
    $instagram = trim($_POST['instagram'] ?? '');
    $linkedin = trim($_POST['linkedin'] ?? '');
    $about_us = trim($_POST['about_us'] ?? '');

    if (empty($site_name)) {
        $errors['site_name'] = "Site name is required";
    } elseif (strlen($site_name) > 100) {
        $errors['site_name'] = "Site name must be less than 100 characters";
    }

    if (empty($contact_email) || !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
        $errors['contact_email'] = "Valid contact email is required";
    }

    if (empty($contact_phone) || !preg_match("/^[0-9+\-\(\)\s]{8,20}$/", $contact_phone)) {
        $errors['contact_phone'] = "Invalid phone number format";
    }

    if (empty($address)) {
        $errors['address'] = "Address is required";
    }

    if (!empty($facebook) && !filter_var($facebook, FILTER_VALIDATE_URL)) {
        $errors['facebook'] = "Invalid Facebook URL";
    }

    if (!empty($twitter) && !filter_var($twitter, FILTER_VALIDATE_URL)) {
        $errors['twitter'] = "Invalid Twitter URL";
    }

    if (!empty($instagram) && !filter_var($instagram, FILTER_VALIDATE_URL)) {
        $errors['instagram'] = "Invalid Instagram URL";
    }

    if (!empty($linkedin) && !filter_var($linkedin, FILTER_VALIDATE_URL)) {
        $errors['linkedin'] = "Invalid LinkedIn URL";
    }

    if (empty($about_us)) {
        $errors['about_us'] = "About us is required";
    }

    if (empty($errors)) {
        $sql = "UPDATE site_settings SET 
                site_name=?, contact_email=?, contact_phone=?, address=?, 
                facebook=?, twitter=?, instagram=?, linkedin=?, about_us=?, updated_at=NOW()";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $site_name, $contact_email, $contact_phone, $address,
            $facebook, $twitter, $instagram, $linkedin, $about_us
        ]);

        $success = true;
    }
}

include 'navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Site Settings</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>

<div class="container mt-5">
    <h2 class="text-center mb-4">Manage Site Settings</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm p-4">
        <form method="post">
            
            <div class="mb-3">
                <label class="form-label">Site Name</label>
                <input type="text" name="site_name" class="form-control" 
                       value="<?= htmlspecialchars($settings['site_name']) ?>" required maxlength="100">
            </div>

            <div class="mb-3">
                <label class="form-label">Contact Email</label>
                <input type="email" name="contact_email" class="form-control" 
                       value="<?= htmlspecialchars($settings['contact_email']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Contact Phone</label>
                <input type="text" name="contact_phone" class="form-control" 
                       value="<?= htmlspecialchars($settings['contact_phone']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" required><?= htmlspecialchars($settings['address']) ?></textarea>
            </div>

            <h4 class="mt-4">Social Media Links</h4>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Facebook</label>
                    <input type="url" name="facebook" class="form-control" 
                           value="<?= htmlspecialchars($settings['facebook']) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Twitter</label>
                    <input type="url" name="twitter" class="form-control" 
                           value="<?= htmlspecialchars($settings['twitter']) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Instagram</label>
                    <input type="url" name="instagram" class="form-control" 
                           value="<?= htmlspecialchars($settings['instagram']) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">LinkedIn</label>
                    <input type="url" name="linkedin" class="form-control" 
                           value="<?= htmlspecialchars($settings['linkedin']) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">About Us</label>
                <textarea name="about_us" class="form-control" required><?= htmlspecialchars($settings['about_us']) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary w-100">Save Changes</button>
        </form>
    </div>
</div>

<?php include 'script.php';?>
</body>
</html>
