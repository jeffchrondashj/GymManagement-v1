<?php
include 'db.php';

$search = $_GET['q'] ?? '';

$stmt = $pdo->prepare("SELECT id, name FROM members WHERE name LIKE ? LIMIT 10");
$stmt->execute(["%$search%"]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($members);
?>
