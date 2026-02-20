<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM gallery_images WHERE id = ?");
    $stmt->execute([$id]);
    $image = $stmt->fetch();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'];
    $description = $_POST['description'];

    $stmt = $pdo->prepare("UPDATE gallery_images SET description = ? WHERE id = ?");
    $stmt->execute([$description, $id]);

    header("Location: admin_gallery.php");
}
?>

<form method="post">
    <input type="hidden" name="id" value="<?= $image['id'] ?>">
    <label>Description:</label>
    <input type="text" name="description" value="<?= $image['description'] ?>">
    <button type="submit">Update</button>
</form>
