<?php
session_start();
include '../db.php';

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "Announcement ID is required.";
    header("Location: announcements.php");
    exit;
}

$announcementId = $_GET['id'];

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch existing announcement
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id=?");
    $stmt->execute([$announcementId]);
    $announcement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$announcement) {
        $_SESSION['error'] = "Announcement not found.";
        header("Location: announcements.php");
        exit;
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: announcements.php");
    exit;
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed.");
    }

    // Input sanitization
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $audience = trim($_POST['audience']);
    $status = trim($_POST['status']);
    $date = !empty($_POST['date']) ? $_POST['date'] : null;

    // Validation
    if (empty($title) || strlen($title) > 100 || empty($message) ||
        !in_array($audience, ['staff', 'members']) ||
        !in_array($status, ['published', 'scheduled', 'draft']) ||
        ($status === 'scheduled' && empty($date))) {
        $_SESSION['error'] = "Invalid input data. Please check your fields.";
        header("Location: edit_announcement.php?id=$announcementId");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Update announcement
        $stmt = $pdo->prepare("UPDATE announcements SET title=?, message=?, audience=?, status=?, date=? WHERE id=?");
        $stmt->execute([$title, $message, $audience, $status, $date, $announcementId]);

        // Log activity (Removed IP address)
        $stmt = $pdo->prepare("INSERT INTO activity_logs (staff_id, action, details, timestamp) VALUES (?, ?, ?, NOW())");
        $stmt->execute([
            $_SESSION['staff_id'],
            'Updated Announcement',
            "Updated announcement ID: $announcementId"
        ]);

        $pdo->commit();

        $_SESSION['success'] = "Announcement updated successfully.";
        header("Location: announcements.php");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header("Location: edit_announcement.php?id=$announcementId");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Announcement</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script>
        function showLoading() {
            document.getElementById("updateBtn").innerHTML = "Updating...";
            document.getElementById("updateBtn").disabled = true;
        }
    </script>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-5">
    <h2>Edit Announcement</h2>

    <!-- Bootstrap Toast Messages -->
    <?php if (isset($_SESSION['success']) || isset($_SESSION['error'])): ?>
        <div class="toast show position-fixed bottom-0 end-0 m-3" role="alert">
            <div class="toast-header">
                <strong class="me-auto"><?= isset($_SESSION['success']) ? 'Success' : 'Error' ?></strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">
                <?= $_SESSION['success'] ?? $_SESSION['error']; ?>
            </div>
        </div>
        <?php unset($_SESSION['success'], $_SESSION['error']); ?>
    <?php endif; ?>

    <form method="POST" onsubmit="showLoading()">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($announcement['title']) ?>" required maxlength="100">
        </div>

        <div class="mb-3">
            <label class="form-label">Message</label>
            <textarea name="message" class="form-control" required><?= htmlspecialchars($announcement['message']) ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Audience</label>
            <select name="audience" class="form-control">
                <option value="staff" <?= $announcement['audience'] == 'staff' ? 'selected' : '' ?>>Staff</option>
                <option value="members" <?= $announcement['audience'] == 'members' ? 'selected' : '' ?>>Members</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="published" <?= $announcement['status'] == 'published' ? 'selected' : '' ?>>Published</option>
                <option value="scheduled" <?= $announcement['status'] == 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                <option value="draft" <?= $announcement['status'] == 'draft' ? 'selected' : '' ?>>Draft</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Date (only for scheduled)</label>
            <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($announcement['date']) ?>">
        </div>

        <button type="submit" id="updateBtn" class="btn btn-primary">Update Announcement</button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
