<?php
require '../config.php';
session_start();
require 'member_auth_check.php'; // Ensure only logged-in members can access

if (!isset($_GET['id'])) {
    die("Invalid request.");
}

$id = intval($_GET['id']);
$member_id = $_SESSION['member_id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM testimonials WHERE id = ? AND member_id = ? AND status = 'pending'");
    $stmt->execute([$id, $member_id]);
    $testimonial = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$testimonial) {
        die("You can only edit pending testimonials.");
    }
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $text = trim($_POST['text']);
    $star = intval($_POST['star']);

    try {
        $stmt = $pdo->prepare("UPDATE testimonials SET text = ?, star = ? WHERE id = ?");
        $stmt->execute([$text, $star, $id]);
        header("Location: member_testimonials.php?updated=1");
    } catch (PDOException $e) {
        die("Error: " . $e->getMessage());
    }
}
?>

<form method="POST">
    <label>Your Testimonial</label>
    <textarea name="text" required><?php echo htmlspecialchars($testimonial['text']); ?></textarea>
    
    <label>Rating</label>
    <select name="star">
        <option value="5" <?php if ($testimonial['star'] == 5) echo "selected"; ?>>⭐⭐⭐⭐⭐</option>
        <option value="4" <?php if ($testimonial['star'] == 4) echo "selected"; ?>>⭐⭐⭐⭐</option>
        <option value="3" <?php if ($testimonial['star'] == 3) echo "selected"; ?>>⭐⭐⭐</option>
        <option value="2" <?php if ($testimonial['star'] == 2) echo "selected"; ?>>⭐⭐</option>
        <option value="1" <?php if ($testimonial['star'] == 1) echo "selected"; ?>>⭐</option>
    </select>
    
    <button type="submit">Update</button>
</form>
