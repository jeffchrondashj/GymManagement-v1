<?php
include 'db.php'; // Include your database connection

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id']) && isset($_POST['image'])) {
    $id = $_POST['id'];
    $imageName = $_POST['image'];
    $filePath = "../uploads/" . $imageName;

    try {
        // Prepare and execute the delete query
        $stmt = $pdo->prepare("DELETE FROM gym_gallery WHERE id = :id");
        $stmt->execute([':id' => $id]);

        // Check if the file exists and delete it
        if (file_exists($filePath)) {
            if (unlink($filePath)) {
                // Redirect back with success message
                header("Location: admin_gallery.php?message=Image deleted successfully");
                exit();
            } else {
                // Redirect back with file deletion error
                header("Location: admin_gallery.php?error=Failed to delete image file");
                exit();
            }
        } else {
            // Redirect back if file doesn’t exist (still deleted from DB)
            header("Location: admin_gallery.php?message=Image deleted from database, but file not found");
            exit();
        }
    } catch (PDOException $e) {
        // Redirect back with database error
        header("Location: admin_gallery.php?error=Database error: " . $e->getMessage());
        exit();
    }
} else {
    // Redirect back if no valid POST data
    header("Location: admin_gallery.php?error=Invalid request");
    exit();
}
?>