<?php
include 'db.php';

if (isset($_GET['equipment_id'])) {
    $equipment_id = intval($_GET['equipment_id']); // Ensure it's an integer

    $stmt = $pdo->prepare("SELECT * FROM maintenance WHERE equipment_id = ? ORDER BY date DESC");

    if ($stmt->execute([$equipment_id])) {
        $history = $stmt->fetchAll();

        if ($history) {
            foreach ($history as $record) {
                $date = date("F d, Y", strtotime($record['date']));
                $performed_by = htmlspecialchars($record['performed_by'], ENT_QUOTES, 'UTF-8');
                $details = htmlspecialchars($record['details'], ENT_QUOTES, 'UTF-8');

                echo "<p><strong>{$date}:</strong> {$performed_by} - {$details}</p>";
            }
        } else {
            echo "<p class='text-muted'>No maintenance records found.</p>";
        }
    } else {
        echo "<p class='text-danger'>Error fetching maintenance records.</p>";
    }
}
?>

