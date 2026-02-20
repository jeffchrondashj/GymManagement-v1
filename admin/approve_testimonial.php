<?php
include 'db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}
if (isset($_GET['id'])) {
    $testimonial_id = $_GET['id'];
    $admin_id = $_SESSION['admin_id'];

    $stmt = $pdo->prepare("UPDATE testimonials SET status = 'approved', approved_by = ? WHERE id = ?");
    $stmt->execute([$admin_id, $testimonial_id]);

    header("Location: admin_testimonies.php?message=Approved");
    exit();
}
?>
