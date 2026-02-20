<?php
session_start();
include 'db.php';

// Security: Strict session validation
if (!isset($_SESSION['member_id']) || !is_numeric($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}

// Prevent session fixation
session_regenerate_id(true);

// Secure session timeout (30 minutes)
$timeout = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    header("Location: ../index.php");
    exit;
}
$_SESSION['last_activity'] = time();

// Sanitize and validate member_id
$member_id = filter_var($_SESSION['member_id'], FILTER_VALIDATE_INT);
if (!$member_id) {
    session_unset();
    session_destroy();
    header("Location: ../index.php");
    exit;
}

$error_message = '';
$success_message = '';

try {
    $stmt = $pdo->prepare("
        SELECT id, text, image, star, status, created_at 
        FROM testimonials 
        WHERE member_id = :member_id 
        ORDER BY created_at DESC 
        LIMIT 50
    ");
    $stmt->bindParam(':member_id', $member_id, PDO::PARAM_INT);
    $stmt->execute();
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $error_message = "Unable to load testimonials. Please try again later.";
}

include 'navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>My Testimonials</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          integrity="sha384-rbsA4hKNJ+7eJ1ua5TfKEqzQlYq0+MSwOU0J1L1ymk6LBQZ7bA7iU3l+zuI5t9CX" crossorigin="anonymous"
          onerror="this.onerror=null;this.href='assets/css/bootstrap.min.css';">
    <style>
        .testimonial-img {
            max-width: 50px;
            height: auto;
            border-radius: 4px;
            cursor: pointer;
            object-fit: cover;
        }
        .table-responsive {
            margin-top: 20px;
        }
        .text-truncate {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1050;
        }
    </style>
</head>
<body>

<div class="toast-container" aria-live="polite" aria-atomic="true">
    <?php if (!empty($error_message)): ?>
        <div class="toast show" role="alert">
            <div class="toast-header bg-danger text-white">
                <strong class="me-auto">Error</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body"><?= htmlspecialchars($error_message) ?></div>
        </div>
    <?php endif; ?>
    <?php if (!empty($_GET['success'])): ?>
        <div class="toast show" role="alert">
            <div class="toast-header bg-success text-white">
                <strong class="me-auto">Success</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">Testimonial submitted successfully!</div>
        </div>
    <?php endif; ?>
</div>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>My Testimonials</h2>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTestimonialModal">
            <i class="bi bi-plus-circle me-1"></i>Add Testimonial
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th scope="col">Text</th>
                    <th scope="col">Image</th>
                    <th scope="col">Rating</th>
                    <th scope="col">Status</th>
                    <th scope="col">Date</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($testimonials)): ?>
                    <tr><td colspan="6" class="text-center py-4">No testimonials found.</td></tr>
                <?php else: ?>
                    <?php foreach ($testimonials as $testimonial): ?>
                        <tr>
                            <td class="text-truncate" title="<?= htmlspecialchars($testimonial['text']) ?>">
                                <?= nl2br(htmlspecialchars($testimonial['text'])) ?>
                            </td>
                            <td>
                                <?php if (!empty($testimonial['image'])): ?>
                                    <img src="../uploads/<?= htmlspecialchars($testimonial['image']) ?>" 
                                         class="testimonial-img" 
                                         alt="Testimonial preview"
                                         data-bs-toggle="modal" 
                                         data-bs-target="#imageModal<?= $testimonial['id'] ?>"
                                         onerror="this.src='/assets/fallback-image.jpg';">
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= str_repeat('⭐', max(0, min(5, (int) $testimonial['star']))) ?>
                            </td>
                            <td>
                                <span class="badge bg-<?= 
                                    $testimonial['status'] === 'approved' ? 'success' : 
                                    ($testimonial['status'] === 'pending' ? 'warning' : 'danger') ?>">
                                    <?= ucfirst(htmlspecialchars($testimonial['status'])) ?>
                                </span>
                            </td>
                            <td><?= date('M d, Y', strtotime($testimonial['created_at'])) ?></td>
                            <td>
                                <?php if ($testimonial['status'] === 'pending'): ?>
                                    <div class="btn-group">
                                        <a href="edit_testimonial.php?id=<?= urlencode($testimonial['id']) ?>" 
                                           class="btn btn-warning btn-sm">Edit</a>
                                        <a href="delete_testimonial.php?id=<?= urlencode($testimonial['id']) ?>" 
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Are you sure?')">Delete</a>
                                    </div>
                                <?php else: ?>
                                    <small class="text-muted">Not Editable</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<!-- Add Testimonial Modal -->
<div class="modal fade" id="addTestimonialModal" tabindex="-1" aria-labelledby="addTestimonialModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addTestimonialModalLabel">Add Testimonial</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="submit_testimonial.php" method="post" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="testimonialText" class="form-label">Testimonial</label>
                        <textarea class="form-control" id="testimonialText" name="text" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="testimonialImage" class="form-label">Upload Image (Optional)</label>
                        <input type="file" class="form-control" id="testimonialImage" name="image" accept="image/*">
                    </div>
                    <div class="mb-3">
                        <label for="testimonialStar" class="form-label">Rating</label>
                        <select class="form-select" id="testimonialStar" name="star" required>
                            <option value="5">⭐⭐⭐⭐⭐ (5 Stars)</option>
                            <option value="4">⭐⭐⭐⭐ (4 Stars)</option>
                            <option value="3">⭐⭐⭐ (3 Stars)</option>
                            <option value="2">⭐⭐ (2 Stars)</option>
                            <option value="1">⭐ (1 Star)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Submit Testimonial</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-4oVY+vQGLgFO8zOizYlO4EwLSQwuc6ddlfpUta2lmDY56hOsIu4h+Ph3G7A4U3mS" 
        crossorigin="anonymous"
        onerror="this.onerror=null;this.src='assets/js/bootstrap.bundle.min.js';">
</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.toast').forEach(toast => {
            new bootstrap.Toast(toast, { delay: 5000 }).show();
        });
    });
</script>

</body>
</html>
