<?php
require 'db.php'; // Include database connection

$seven_days_from_now = date('Y-m-d', strtotime('+7 days'));

$query = "SELECT id, email FROM members WHERE end_date = ?";
$stmt = $pdo->prepare($query);
$stmt->execute([$seven_days_from_now]);

while ($member = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $msg = "Your membership expires on " . $seven_days_from_now . ". Please renew.";

    // Insert into notifications table
    $notify = $pdo->prepare("INSERT INTO notifications (user_id, user_role, message) VALUES (?, 'member', ?)");
    $notify->execute([$member['id'], $msg]);

    // Send email notification
    mail($member['email'], "Membership Expiry Reminder", $msg);
}
?>
