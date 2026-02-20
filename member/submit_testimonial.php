<?php
session_start();
require '../db.php';

if (!isset($_SESSION['member_id']) || empty($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}
$member_id = $_SESSION['member_id'];

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request method");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $text = trim($_POST['text']);
    $star = intval($_POST['star']);
    $image = null;

    // Input validation
    if (empty($text)) die("Testimonial text cannot be empty");
    if ($star < 1 || $star > 5) die("Invalid rating value");

    // Fetch member data
    $stmt = $pdo->prepare("SELECT firstname, middlename, lastname, generation_title FROM members WHERE id = ?");
    if (!$stmt->execute([$member_id])) {
        die("Database error: Unable to fetch member data");
    }
    $member = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$member) die("Member not found.");

    // Image upload
    if (!empty($_FILES["image"]["name"])) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        $max_size = 5 * 1024 * 1024;
        
        $extension = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
        $file_size = $_FILES["image"]["size"];
        $file_tmp = $_FILES["image"]["tmp_name"];

        if (!in_array($extension, $allowed_types)) die("Invalid file type");
        if ($file_size > $max_size) die("File too large");
        if (!getimagesize($file_tmp)) die("Not a valid image");

        $image = time() . "_" . basename($_FILES["image"]["name"]);
        $upload_path = "../uploads/" . $image;
        
        if (!file_exists("../uploads/")) {
            mkdir("../uploads/", 0755, true);
        }
        
        if (!move_uploaded_file($file_tmp, $upload_path)) {
            die("Failed to upload image");
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO testimonials (member_id, firstname, middlename, lastname, generation_title, text, image, star, status, created_at) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $success = $stmt->execute([
            $member_id,
            $member['firstname'],
            $member['middlename'] ?? null,
            $member['lastname'],
            $member['generation_title'] ?? null,
            $text,
            $image,
            $star
        ]);
        
        if ($success) {
            header("Location: member_testimonial.php?success=1");
            exit;
        } else {
            die("Failed to save testimonial");
        }
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}
?>