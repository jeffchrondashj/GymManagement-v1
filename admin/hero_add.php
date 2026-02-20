<?php
session_start();
require 'db.php';

// Redirect if not logged in as admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Generate CSRF token if not set
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Initialize variables
$errors = [];
$success = '';

// Handle POST request
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors['csrf'] = "Invalid CSRF token.";
    } else {
        try {
            // Sanitize and validate text inputs
            $title = htmlspecialchars(trim($_POST['title'] ?? ''), ENT_QUOTES, 'UTF-8');
            $subtitle = htmlspecialchars(trim($_POST['subtitle'] ?? ''), ENT_QUOTES, 'UTF-8');
            $button_text = htmlspecialchars(trim($_POST['button_text'] ?? ''), ENT_QUOTES, 'UTF-8');
            $button_link = filter_var(trim($_POST['button_link'] ?? ''), FILTER_SANITIZE_URL);

            // Validation rules
            if (empty($title)) $errors['title'] = "Title is required.";
            elseif (strlen($title) > 100) $errors['title'] = "Title must not exceed 100 characters.";

            if (strlen($subtitle) > 200) $errors['subtitle'] = "Subtitle must not exceed 200 characters.";

            if (empty($button_text)) $errors['button_text'] = "Button text is required.";
            elseif (strlen($button_text) > 50) $errors['button_text'] = "Button text must not exceed 50 characters.";

            if (empty($button_link)) $errors['button_link'] = "Button URL is required.";
            elseif (!filter_var($button_link, FILTER_VALIDATE_URL)) $errors['button_link'] = "A valid URL is required.";

            // Check for duplicate titles
            $checkStmt = $pdo->prepare("SELECT id FROM hero_carousel WHERE title = ?");
            $checkStmt->execute([$title]);
            if ($checkStmt->fetch()) {
                $errors['title'] = "A slide with this title already exists.";
            }

            // Handle image upload
            if (empty($_FILES['image']['name'])) {
                $errors['image'] = "Image is required.";
            } else {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                $maxFileSize = 5 * 1024 * 1024; // 5MB
                $fileType = mime_content_type($_FILES['image']['tmp_name']);
                $fileSize = $_FILES['image']['size'];

                if (!in_array($fileType, $allowedTypes)) {
                    $errors['image'] = "Invalid image type (JPEG, PNG, GIF only).";
                } elseif ($fileSize > $maxFileSize) {
                    $errors['image'] = "Image size must not exceed 5MB.";
                } else {
                    list($width, $height) = getimagesize($_FILES['image']['tmp_name']);
                    if ($width < 800 || $height < 400) {
                        $errors['image'] = "Image must be at least 800x400 pixels.";
                    }
                }
            }

            // If no errors, proceed with upload and database insertion
            if (empty($errors)) {
                $uploadDir = "../uploads/";
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                $imageName = time() . "_" . basename($_FILES['image']['name']);
                $target = $uploadDir . $imageName;

                if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                    $errors['image'] = "Failed to upload image.";
                } else {
                    $imagePath = 'uploads/' . $imageName;

                    // Insert into database
                    $stmt = $pdo->prepare("INSERT INTO hero_carousel (title, subtitle, button_text, button_link, image) VALUES (?, ?, ?, ?, ?)");
                    if ($stmt->execute([$title, $subtitle, $button_text, $button_link, $imagePath])) {
                        $success = "Slide successfully added!";
                        header("Location: hero_manage.php");
                        exit();
                    } else {
                        $errors['db'] = "Database error: " . implode(", ", $stmt->errorInfo());
                    }
                }
            }
        } catch (Exception $e) {
            $errors['general'] = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Slide</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .invalid-feedback { display: none; }
        .is-invalid .invalid-feedback { display: block; }
    </style>
</head>
<body class="container mt-5">
    <h2>Add New Hero Slide</h2>

    <?php if (!empty($errors['general']) || !empty($errors['csrf']) || !empty($errors['db'])): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($errors['general'] ?? $errors['csrf'] ?? $errors['db'] ?? '') ?>
        </div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="slideForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        
        <div class="mb-3">
            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
            <input type="text" name="title" id="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" 
                   value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" maxlength="100" required>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['title'] ?? 'Title is required and must not exceed 100 characters.') ?></div>
            <small class="form-text text-muted">Max 100 characters.</small>
        </div>

        <div class="mb-3">
            <label for="subtitle" class="form-label">Subtitle</label>
            <input type="text" name="subtitle" id="subtitle" class="form-control <?= isset($errors['subtitle']) ? 'is-invalid' : '' ?>" 
                   value="<?= htmlspecialchars($_POST['subtitle'] ?? '') ?>" maxlength="200">
            <div class="invalid-feedback"><?= htmlspecialchars($errors['subtitle'] ?? 'Subtitle must not exceed 200 characters.') ?></div>
            <small class="form-text text-muted">Max 200 characters.</small>
        </div>

        <div class="mb-3">
            <label for="button_text" class="form-label">Button Text <span class="text-danger">*</span></label>
            <input type="text" name="button_text" id="button_text" class="form-control <?= isset($errors['button_text']) ? 'is-invalid' : '' ?>" 
                   value="<?= htmlspecialchars($_POST['button_text'] ?? '') ?>" maxlength="50" required>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['button_text'] ?? 'Button text is required and must not exceed 50 characters.') ?></div>
            <small class="form-text text-muted">Max 50 characters.</small>
        </div>

        <div class="mb-3">
            <label for="button_link" class="form-label">Button Link <span class="text-danger">*</span></label>
            <input type="url" name="button_link" id="button_link" class="form-control <?= isset($errors['button_link']) ? 'is-invalid' : '' ?>" 
                   value="<?= htmlspecialchars($_POST['button_link'] ?? '') ?>" required>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['button_link'] ?? 'A valid URL is required (e.g., https://example.com).') ?></div>
            <small class="form-text text-muted">Enter a valid URL.</small>
        </div>

        <div class="mb-3">
            <label for="image" class="form-label">Upload Image <span class="text-danger">*</span></label>
            <input type="file" name="image" id="image" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>" 
                   accept="image/jpeg,image/png,image/gif" required>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['image'] ?? 'Image is required (JPEG, PNG, GIF only, max 5MB, min 800x400 pixels).') ?></div>
            <small class="form-text text-muted">JPEG, PNG, or GIF. Max 5MB. Min 800x400 pixels.</small>
        </div>

        <button type="submit" class="btn btn-success">Add Slide</button>
        <button><a href="hero_manage.php" class="btn btn-secondary">Cancel</a></button>
    </form>

    <script>
      /*  document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('slideForm');
            const title = document.getElementById('title');
            const subtitle = document.getElementById('subtitle');
            const buttonText = document.getElementById('button_text');
            const buttonLink = document.getElementById('button_link');
            const image = document.getElementById('image');

            // Real-time validation
            function validateField(field, maxLength, required, customMessage) {
                field.addEventListener('input', function() {
                    let isValid = true;
                    let message = customMessage || field.nextElementSibling.textContent;

                    if (required && !field.value.trim()) {
                        isValid = false;
                    } else if (maxLength && field.value.length > maxLength) {
                        isValid = false;
                    }

                    field.classList.toggle('is-invalid', !isValid);
                    field.classList.toggle('is-valid', isValid);
                });
            }

            // URL validation
            function validateURL(field) {
                field.addEventListener('input', function() {
                    const urlPattern = /^(https?:\/\/)?([\da-z.-]+)\.([a-z.]{2,6})([/\w .-]*)*\/?$/;
                    const isValid = field.value.trim() && urlPattern.test(field.value);
                    field.classList.toggle('is-invalid', !isValid);
                    field.classList.toggle('is-valid', isValid);
                });
            }

            // Image validation
            function validateImage(field) {
                field.addEventListener('change', function() {
                    const file = field.files[0];
                    const feedback = document.getElementById('imageFeedback');
                    if (!file) {
                        field.classList.add('is-invalid');
                        feedback.textContent = "Image is required.";
                        return;
                    }

                    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                    const maxSize = 5 * 1024 * 1024; // 5MB

                    if (!allowedTypes.includes(file.type)) {
                        field.classList.add('is-invalid');
                        feedback.textContent = "Invalid image type (JPEG, PNG, GIF only).";
                        return;
                    }
                    if (file.size > maxSize) {
                        field.classList.add('is-invalid');
                        feedback.textContent = "Image size must not exceed 5MB.";
                        return;
                    }

                    const img = new Image();
                    img.onload = function() {
                        if (img.width < 800 || img.height < 400) {
                            field.classList.add('is-invalid');
                            feedback.textContent = "Image must be at least 800x400 pixels.";
                        } else {
                            field.classList.remove('is-invalid');
                            field.classList.add('is-valid');
                            feedback.textContent = "Image is required (JPEG, PNG, GIF only, max 5MB, min 800x400 pixels).";
                        }
                    };
                    img.src = URL.createObjectURL(file);
                });
            }

            // Apply validations
            validateField(title, 100, true);
            validateField(subtitle, 200, false);
            validateField(buttonText, 50, true);
            validateURL(buttonLink);
            validateImage(image);

            // Form submission handler
            form.addEventListener('submit', function(e) {
                let isValid = true;

                if (!title.value.trim()) {
                    title.classList.add('is-invalid');
                    isValid = false;
                }
                if (title.value.length > 100) {
                    title.classList.add('is-invalid');
                    isValid = false;
                }
                if (subtitle.value.length > 200) {
                    subtitle.classList.add('is-invalid');
                    isValid = false;
                }
                if (!buttonText.value.trim()) {
                    buttonText.classList.add('is-invalid');
                    isValid = false;
                }
                if (buttonText.value.length > 50) {
                    buttonText.classList.add('is-invalid');
                    isValid = false;
                }
                if (!buttonLink.value.trim() || !/^(https?:\/\/)?([\da-z.-]+)\.([a-z.]{2,6})([/\w .-]*)*\/?$/.test(buttonLink.value)) {
                    buttonLink.classList.add('is-invalid');
                    isValid = false;
                }
                if (!image.files.length) {
                    image.classList.add('is-invalid');
                    isValid = false;
                }

                if (!isValid) {
                    e.preventDefault();
                }
            });
        });*/
    </script>
</body>
</html>