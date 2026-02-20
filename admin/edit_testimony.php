<?php
session_start();
include 'db.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}
$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM testimonies WHERE id = ?");
$stmt->execute([$id]);
$testimony = $stmt->fetch();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customer_name = $_POST['customer_name'];
    $message = $_POST['message'];
    $rating = $_POST['rating'];
    $image = $testimony['image'];

    if (!empty($_FILES['image']['name'])) {
        $target_dir = "uploads/";
        $image = $target_dir . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $image);
    }

    $stmt = $pdo->prepare("UPDATE testimonies SET customer_name=?, message=?, rating=?, image=? WHERE id=?");
    $stmt->execute([$customer_name, $message, $rating, $image, $id]);

    header("Location: admin_testimonies.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Testimonial</title>
</head>
<body>
<div class="container mt-4">
    <h2>Edit Testimonial</h2>
    <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $testimony['id']; ?>">
        <div class="mb-3">
            <label>Customer Name</label>
            <input type="text" name="customer_name" class="form-control" value="<?= $testimony['customer_name']; ?>" required>
        </div>
        <div class="mb-3">
            <label>Message</label>
            <textarea name="message" class="form-control" required><?= $testimony['message']; ?></textarea>
        </div>
        <div class="mb-3">
            <label>Rating (1-5)</label>
            <input type="number" name="rating" class="form-control" value="<?= $testimony['rating']; ?>" min="1" max="5" required>
        </div>
        <button type="submit" class="btn btn-success">Update Testimonial</button>
    </form>
</div>
</body>
</html>
