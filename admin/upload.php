<?php
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $category_id = $_POST['category_id'];
    $description = $_POST['description'];
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image_name = time() . '_' . $_FILES['image']['name'];
        $image_path = "../uploads/" . $image_name;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
            $stmt = $pdo->prepare("INSERT INTO gallery_images (category_id, image_path, description) VALUES (?, ?, ?)");
            $stmt->execute([$category_id, $image_path, $description]);
            echo "Image uploaded successfully!";
        } else {
            echo "Failed to upload image.";
        }
    } else {
        echo "Please select an image.";
    }
}
?>
