<?php
include 'db.php';

if (isset($_GET['equipment_id'])) {
    $equipment_id = $_GET['equipment_id'];

    $stmt = $pdo->prepare("SELECT * FROM maintenance WHERE equipment_id = ? ORDER BY date DESC");
    $stmt->execute([$equipment_id]);
    $history = $stmt->fetchAll();

    if ($history) {
        foreach ($history as $record) {
            echo "<p><strong>" . date("F d, Y", strtotime($record['date'])) . ":</strong> " . htmlspecialchars($record['performed_by']) . " - " . htmlspecialchars($record['details']) . "</p>";
        }
    } else {
        echo "<p class='text-muted'>No maintenance records found.</p>";
    }
}
?>
