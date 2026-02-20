<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    $_SESSION['error_message'] = "Invalid slide ID";
    header("Location: hero_manage.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    require_once 'hero_add.php'; // Reuse the submission handling
    handleSlideSubmit($pdo, $id);
}

// Fetch existing slide
$stmt = $pdo->prepare("SELECT * FROM hero_carousel WHERE id = ?");
$stmt->execute([$id]);
$slide = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$slide) {
    $_SESSION['error_message'] = "Slide not found";
    header("Location: hero_manage.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Slide</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <h2>Edit Slide</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <div class="mb-3">
                <label for="title" class="form-label">Title *</label>
                <input type="text" class="form-control" id="title" name="title" 
                       value="<?= htmlspecialchars($slide['title']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="subtitle" class="form-label">Subtitle</label>
                <input type="text" class="form-control" id="subtitle" name="subtitle" 
                       value="<?= htmlspecialchars($slide['subtitle'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label for="button_text" class="form-label">Button Text *</label>
                <input type="text" class="form-control" id="button_text" name="button_text" 
                       value="<?= htmlspecialchars($slide['button_text']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="button_link" class="form-label">Button Link *</label>
                <input type="text" class="form-control" id="button_link" name="button_link" 
                       value="<?= htmlspecialchars($slide['button_link']) ?>" required>
            </div>
            <div class="mb-3">
                <label for="image" class="form-label">Image (leave empty to keep current)</label>
                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                <small>Current: <img src="../<?= htmlspecialchars($slide['image']) ?>" style="max-width: 100px;"></small>
            </div>
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="hero_manage.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</body>
</html>