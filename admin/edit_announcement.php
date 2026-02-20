<?php
session_start(); // Start the session to manage user authentication and CSRF tokens
include '../db.php'; // Include the database connection file (assumes PDO is set up here)

if (!isset($_SESSION['admin_id'])) { // Check if the user is logged in as an admin
    header("Location: ../index.php"); // Redirect to login page if not authenticated
    exit; // Stop script execution after redirect
}

// Check if announcement ID is provided in the URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid announcement ID.");
}

$announcementId = $_GET['id'];

try {
    // Fetch the announcement details from the database
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id = ?");
    $stmt->execute([$announcementId]);
    $announcement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$announcement) {
        die("Announcement not found.");
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") { // Handle form submission
    // CSRF Protection: Verify the token to prevent cross-site request forgery
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed."); // Terminate if token is missing or invalid
    }

    // Sanitize and validate inputs to prevent XSS and ensure data integrity
    $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING); // Remove harmful characters from title
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING); // Sanitize message content
    $audience = filter_input(INPUT_POST, 'audience', FILTER_SANITIZE_STRING); // Sanitize audience selection
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING); // Sanitize status selection
    $date = !empty($_POST['date']) ? $_POST['date'] : null; // Set date to null if empty
    $posted_by = $_SESSION['admin_id']; // Get the admin ID from session

    // Additional server-side validation
    if (empty($title) || strlen($title) > 100) { // Ensure title is not empty and within length limit
        die("Title is required and must be less than 100 characters.");
    }
    if (empty($message)) { // Ensure message is provided
        die("Message is required.");
    }
    if (!in_array($audience, ['staff', 'members'])) { // Validate audience against allowed values
        die("Invalid audience selected.");
    }
    if (!in_array($status, ['published', 'scheduled', 'draft'])) { // Validate status against allowed values
        die("Invalid status selected.");
    }
    if ($status === 'scheduled' && empty($date)) { // Require date for scheduled status
        die("Date is required for scheduled announcements.");
    }
    if ($date && !DateTime::createFromFormat('Y-m-d', $date)) { // Validate date format
        die("Invalid date format.");
    }

    try {
        // Start transaction for atomicity
        $pdo->beginTransaction();

        // Prepare and execute SQL query to update announcement in the database
        $stmt = $pdo->prepare("UPDATE announcements SET title = ?, message = ?, audience = ?, status = ?, date = ? WHERE id = ?");
        $stmt->execute([$title, $message, $audience, $status, $date, $announcementId]); // Execute with sanitized data

        // Log activity
        $logStmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, action, details) VALUES (?, 'Updated Announcement', ?)");
        $logStmt->execute([$posted_by, "Updated announcement: '$title' (ID: $announcementId)"]);

        // Commit transaction
        $pdo->commit();

        // Redirect on success
        $_SESSION['success'] = "Announcement updated successfully.";
        header("Location: announcements.php");
        exit; // Stop script execution after redirect
    } catch (Exception $e) {
        $pdo->rollBack(); // Rollback changes in case of failure
        die("Error: " . $e->getMessage()); // Display error message
    }
}

// Generate a new CSRF token for the form
$_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Secure random token for CSRF protection
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"> <!-- Set character encoding to UTF-8 -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Ensure responsive design -->
    <title>Edit Announcement</title> <!-- Page title -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- Bootstrap CSS for styling -->
</head>
<body>
<?php include 'navbar.php'; ?> <!-- Include navigation bar -->
<div class="container mt-5"> <!-- Main content container with top margin -->
    <h2>Edit Announcement</h2> <!-- Section heading -->
    <form method="POST" id="announcementForm" novalidate> <!-- Form with POST method, no default HTML validation -->
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"> <!-- Hidden CSRF token field -->

        <div class="mb-3"> <!-- Margin-bottom div for spacing -->
            <label class="form-label">Title</label> <!-- Label for title input -->
            <input type="text" name="title" class="form-control" required maxlength="100" value="<?= htmlspecialchars($announcement['title']) ?>"> <!-- Title input with max length and pre-filled value -->
            <div class="invalid-feedback">Title is required and must be less than 100 characters.</div> <!-- Feedback for invalid input -->
        </div>
        <div class="mb-3">
            <label class="form-label">Message</label>
            <textarea name="message" class="form-control" required><?= htmlspecialchars($announcement['message']) ?></textarea> <!-- Message textarea with pre-filled value -->
            <div class="invalid-feedback">Message is required.</div>
        </div>
        <div class="mb-3">
            <label class="form-label">Audience</label>
            <select name="audience" class="form-control" required> <!-- Audience dropdown -->
                <option value="staff" <?= $announcement['audience'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                <option value="members" <?= $announcement['audience'] === 'members' ? 'selected' : '' ?>>Members</option>
            </select>
            <div class="invalid-feedback">Please select an audience.</div>
        </div>
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-control" required> <!-- Status dropdown -->
                <option value="published" <?= $announcement['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                <option value="scheduled" <?= $announcement['status'] === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                <option value="draft" <?= $announcement['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
            </select>
            <div class="invalid-feedback">Please select a status.</div>
        </div>
        <div class="mb-3">
            <label class="form-label">Date</label>
            <input type="date" name="date" class="form-control" id="dateField" value="<?= htmlspecialchars($announcement['date']) ?>"> <!-- Date input with pre-filled value -->
            <div class="invalid-feedback">Date is required for scheduled announcements.</div>
        </div>
        <button type="submit" class="btn btn-success">Save Changes</button> <!-- Submit button -->
    </form>
</div>

<script>
(() => {
    'use strict'; // Use strict mode for better error handling in JS
    const form = document.getElementById('announcementForm'); // Get the form element
    form.addEventListener('submit', (event) => { // Add submit event listener
        if (!form.checkValidity()) { // Check HTML5 validation
            event.preventDefault(); // Prevent submission if invalid
            event.stopPropagation(); // Stop event bubbling
        }

        const status = form.querySelector('[name="status"]').value; // Get status value
        const date = form.querySelector('[name="date"]').value; // Get date value
        if (status === 'scheduled' && !date) { // Custom validation for scheduled status
            event.preventDefault();
            form.querySelector('#dateField').classList.add('is-invalid'); // Mark date as invalid
        }

        form.classList.add('was-validated'); // Add Bootstrap validation class
    }, false);
})();
</script>
</body>
</html>
