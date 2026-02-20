<?php
include 'db.php';

$stmt = $pdo->query("SELECT * FROM chats ORDER BY timestamp ASC");
$chats = $stmt->fetchAll();

foreach ($chats as $chat) {
    $sender = ($chat['sender_role'] === 'guest') ? "Guest ({$chat['guest_email']})" : ucfirst($chat['sender_role']);
    $message = htmlspecialchars($chat['message']);
    
    echo "<p><b>$sender:</b> $message</p>";
}
?>
