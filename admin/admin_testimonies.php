<?php
include 'db.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Try to fetch testimonials with error handling
try {
    $stmt = $pdo->prepare("SELECT * FROM testimonials ORDER BY created_at DESC");
    $stmt->execute();
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $error_message = "Unable to load testimonials at this time. Please try again later.";
}

include 'navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Testimonials</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .table-responsive { margin: 20px 0; }
        .testimonial-img { max-width: 50px; height: auto; }
        .action-btns { display: flex; gap: 5px; }
        .full-img { max-width: 100%; height: auto; }
    </style>
</head>
<body>
    <div class="container mt-4">
        <h2>Manage Testimonials</h2>

        <!-- Success/Error Alerts -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($error_message) || isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error_message ?? $_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Table with responsive wrapper -->
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="testimonialsTable">
                <thead class="table-dark">
                    <tr>
                        <th>Member</th>
                        <th>Text</th>
                        <th>Image</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($testimonials)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No testimonials found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($testimonials as $testimonial): ?>
                            <tr>
                                <td><?= htmlspecialchars("{$testimonial['firstname']} {$testimonial['lastname']} {$testimonial['generation_title']}"); ?></td>
                                <td class="text-truncate" style="max-width: 200px;" 
                                    data-bs-toggle="tooltip" 
                                    title="<?= htmlspecialchars($testimonial['text']); ?>">
                                    <?= htmlspecialchars(substr($testimonial['text'], 0, 50)); ?>...
                                </td>
                                <td>
                                    <?php if (!empty($testimonial['image'])): ?>
                                        <?php 
                                            $imagePath = "../uploads/" . htmlspecialchars($testimonial['image']);
                                            if (file_exists($imagePath)): 
                                        ?>
                                            <img src="<?= $imagePath ?>" alt="Testimonial" class="testimonial-img" 
                                                 data-bs-toggle="modal" data-bs-target="#imageModal"
                                                 data-img-src="<?= $imagePath ?>"
                                                 onerror="this.style.display='none';">
                                        <?php else: ?>
                                            <span class="text-muted">Image not found</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td><?= str_repeat('⭐', max(0, min(5, (int)$testimonial['star']))); ?></td>
                                <td>
                                    <span class="badge bg-<?= $testimonial['status'] == 'approved' ? 'success' : ($testimonial['status'] == 'pending' ? 'warning' : 'danger'); ?>">
                                        <?= ucfirst(htmlspecialchars($testimonial['status'])); ?>
                                    </span>
                                </td>
                                <td class="action-btns">
                                    <?php if ($testimonial['status'] == 'pending'): ?>
                                        <button class="btn btn-success btn-sm approve-btn" 
                                                data-id="<?= $testimonial['id'] ?>">Approve</button>
                                        <button class="btn btn-danger btn-sm reject-btn" 
                                                data-id="<?= $testimonial['id'] ?>">Reject</button>
                                    <?php endif; ?>
                                    <a href="edit_testimonial.php?id=<?= urlencode($testimonial['id']); ?>" 
                                       class="btn btn-warning btn-sm">Edit</a>
                                    <button class="btn btn-danger btn-sm delete-btn" 
                                            data-id="<?= $testimonial['id'] ?>">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageModalLabel">Testimonial Image</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <img src="" class="full-img" id="modalImage">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Text Modal -->
    <div class="modal fade" id="textModal" tabindex="-1" aria-labelledby="textModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="textModalLabel">Full Testimonial Text</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="modalText"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
   
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>

    <script>
    $(document).ready(function() {
        // Initialize DataTable
        $('#testimonialsTable').DataTable();

        // Initialize tooltips
        $('[data-bs-toggle="tooltip"]').tooltip();

        // Image modal handler
        $('#imageModal').on('show.bs.modal', function(event) {
            const button = $(event.relatedTarget);
            const imageSrc = button.data('img-src');
            $('#modalImage').attr('src', imageSrc);
        });

        // Text modal handler
        $('.text-truncate').on('click', function() {
            const fullText = $(this).data('bs-original-title') || $(this).attr('title');
            $('#modalText').text(fullText);
            $('#textModal').modal('show');
        });

        // Approve testimonial with confirmation
        $('.approve-btn').on('click', function() {
            const testimonialId = $(this).data('id');
            Swal.fire({
                title: 'Approve Testimonial?',
                text: "Are you sure you want to approve this testimonial?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, approve it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `approve_testimonial.php?id=${testimonialId}`;
                }
            });
        });

        // Reject testimonial with confirmation
        $('.reject-btn').on('click', function() {
            const testimonialId = $(this).data('id');
            Swal.fire({
                title: 'Reject Testimonial?',
                text: "Are you sure you want to reject this testimonial?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, reject it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `reject_testimonial.php?id=${testimonialId}`;
                }
            });
        });

        // Delete testimonial with confirmation
        $('.delete-btn').on('click', function() {
            const testimonialId = $(this).data('id');
            Swal.fire({
                title: 'Delete Testimonial?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `delete_testimonial.php?id=${testimonialId}`;
                }
            });
        });
    });
    </script>

    <?php include 'script.php';?>
</body>
</html>