<?php
require 'db.php';

if (isset($_POST['id']) && isset($_POST['file'])) {
    $id = $_POST['id'];
    $file = $_POST['file'];
    $file_path = "backups/" . $file;

    if (file_exists($file_path)) {
        unlink($file_path);
    }

    $stmt = $connect->prepare("DELETE FROM backup_logs WHERE id = ?");
    $stmt->execute([$id]);
}
?>
