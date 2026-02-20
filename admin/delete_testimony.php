<?php
include 'db.php';
$id = $_GET['id'];
$pdo->prepare("DELETE FROM testimonies WHERE id=?")->execute([$id]);
header("Location: admin_testimonies.php");
?>
