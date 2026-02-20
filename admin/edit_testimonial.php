<?php
include 'db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}
if (isset($_GET['id'])) {
    $testimonial_id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM testimonials WHERE id = ?");
    $stmt->execute([$testimonial_id]);
    $testimonial = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$testimonial) {
        die("Testimonial not found.");
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $text = trim($_POST['text']);
    $star = intval($_POST['star']);

    $stmt = $pdo->prepare("UPDATE testimonials SET text = ?, star = ? WHERE id = ?");
    $stmt->execute([$text, $star, $testimonial_id]);

    header("Location: admin_testimonies.php?message=Updated");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Testimonial</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-5">
    <h2>Edit Testimonial</h2>
    <form action="edit_testimonial.php?id=<?= $testimonial_id; ?>" method="POST" class="shadow p-4 rounded bg-light">
        <div class="mb-3">
            <textarea class="form-control" name="text" required><?= htmlspecialchars($testimonial['text']); ?></textarea>
        </div>
        <div class="mb-3">
            <label for="star">Rating:</label>
            <select class="form-select" name="star" required>
                <option value="5" <?= $testimonial['star'] == 5 ? 'selected' : ''; ?>>⭐⭐⭐⭐⭐</option>
                <option value="4" <?= $testimonial['star'] == 4 ? 'selected' : ''; ?>>⭐⭐⭐⭐</option>
                <option value="3" <?= $testimonial['star'] == 3 ? 'selected' : ''; ?>>⭐⭐⭐</option>
                <option value="2" <?= $testimonial['star'] == 2 ? 'selected' : ''; ?>>⭐⭐</option>
                <option value="1" <?= $testimonial['star'] == 1 ? 'selected' : ''; ?>>⭐</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</body>
</html>
