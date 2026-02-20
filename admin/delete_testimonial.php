<?php
include 'db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}
if (isset($_GET['id'])) {
    $testimonial_id = $_GET['id'];

    $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
    $stmt->execute([$testimonial_id]);

    header("Location: admin_testimonies.php?message=Deleted");
    exit();
}
?>
