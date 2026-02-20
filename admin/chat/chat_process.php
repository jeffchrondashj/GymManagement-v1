<?php
session_start();
include 'db.php';

$message = $_POST['message'];
$guest_email = $_POST['guest_email'] ?? null;

if (!$message) {
    die("Empty message");
}

// Determine sender role
if (isset($_SESSION['admin_id'])) {
    $sender_id = $_SESSION['admin_id'];
    $role = 'admin';
} elseif (isset($_SESSION['staff_id'])) {
    $sender_id = $_SESSION['staff_id'];
    $role = 'staff';
} else {
    $sender_id = null;
    $role = 'guest';
}

// Save chat message
$stmt = $pdo->prepare("INSERT INTO chats (sender_id, sender_role, guest_email, message) VALUES (?, ?, ?, ?)");
$stmt->execute([$sender_id, $role, $guest_email, $message]);

echo "Message Sent!";
?>
