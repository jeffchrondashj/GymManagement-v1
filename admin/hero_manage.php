<?php
session_start();
require 'db.php';

// Redirect if not logged in as admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CSRF Token Generation
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve and clear session messages
$successMessage = $_SESSION['success_message'] ?? '';
$errorMessage = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$errorFields = $_SESSION['error_fields'] ?? [];
$oldInput = $_SESSION['old_input'] ?? [];
unset($_SESSION['error_fields'], $_SESSION['old_input']);

// Fetch existing slides
try {
    $stmt = $pdo->prepare("SELECT * FROM hero_carousel ORDER BY id DESC");
    $stmt->execute();
    $slides = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Failed to fetch slides: " . $e->getMessage();
    $slides = [];
}

// Include navigation
include 'navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Hero Carousel</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .carousel-img {
            width: 100px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }
    </style>
</head>
<body>

<div class="container mt-4">
    <h2 class="mb-4">Manage Hero Carousel</h2>

    <!-- Add Slide Button -->
    <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#slideModal">Add New Slide</button>

    <!-- Slides Table -->
    <table class="table table-bordered table-hover">
        <thead class="table-dark">
            <tr>
                <th>Image</th>
                <th>Title</th>
                <th>Subtitle</th>
                <th>Button Text</th>
                <th>Button Link</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($slides as $slide): ?>
                <tr>
                    <td>
                        <img src="<?= !empty($slide['image']) ? "../" . htmlspecialchars($slide['image']) : 'default-placeholder.png' ?>"
                             class="carousel-img img-thumbnail"
                             onerror="this.src='default-placeholder.png'">
                    </td>
                    <td><?= htmlspecialchars($slide['title']) ?></td>
                    <td><?= htmlspecialchars($slide['subtitle']) ?></td>
                    <td><?= htmlspecialchars($slide['button_text']) ?></td>
                    <td><a href="<?= htmlspecialchars($slide['button_link']) ?>" target="_blank"><?= htmlspecialchars($slide['button_link']) ?></a></td>
                    <td>
                        <button class="btn btn-warning btn-sm edit-btn"
                                data-id="<?= $slide['id'] ?>"
                                data-title="<?= htmlspecialchars($slide['title']) ?>"
                                data-subtitle="<?= htmlspecialchars($slide['subtitle']) ?>"
                                data-button-text="<?= htmlspecialchars($slide['button_text']) ?>"
                                data-button-link="<?= htmlspecialchars($slide['button_link']) ?>"
                                data-bs-toggle="modal" data-bs-target="#slideModal">Edit</button>

                        <button class="btn btn-danger btn-sm delete-btn" 
                                data-id="<?= $slide['id'] ?>"
                                data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">Delete</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal for Adding/Editing Slide -->
<div class="modal fade" id="slideModal" tabindex="-1" aria-labelledby="slideModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="slideForm" action="hero_save.php" method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="slideModalLabel">Add New Slide</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="slideId" value="">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars($oldInput['title'] ?? '') ?>" required>
                        <?php if (isset($errorFields['title'])): ?>
                            <div class="text-danger"><?= htmlspecialchars($errorFields['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="subtitle" class="form-label">Subtitle</label>
                        <input type="text" class="form-control" id="subtitle" name="subtitle" value="<?= htmlspecialchars($oldInput['subtitle'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label for="button_text" class="form-label">Button Text</label>
                        <input type="text" class="form-control" id="button_text" name="button_text" value="<?= htmlspecialchars($oldInput['button_text'] ?? '') ?>" required>
                        <?php if (isset($errorFields['button_text'])): ?>
                            <div class="text-danger"><?= htmlspecialchars($errorFields['button_text']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="button_link" class="form-label">Button Link</label>
                        <input type="url" class="form-control" id="button_link" name="button_link" value="<?= htmlspecialchars($oldInput['button_link'] ?? '') ?>">
                        <?php if (isset($errorFields['button_link'])): ?>
                            <div class="text-danger"><?= htmlspecialchars($errorFields['button_link']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="image" class="form-label">Image</label>
                        <input type="file" class="form-control" id="image" name="image">
                        <?php if (isset($errorFields['image'])): ?>
                            <div class="text-danger"><?= htmlspecialchars($errorFields['image']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Slide</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmDeleteModalLabel">Confirm Deletion</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this slide?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteForm" action="hero_delete.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="id" id="deleteId" value="">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Message Modal -->
<div class="modal fade" id="messageModal" tabindex="-1" aria-labelledby="messageModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="messageModalLabel">Message</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="messageModalBody">
                <!-- Message content will be inserted here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<?php include 'script.php';?>
<script>
    $(document).ready(function() {
        // Show success/error messages in modal if they exist
        <?php if ($successMessage): ?>
            $('#messageModalBody').html('<?= addslashes($successMessage) ?>');
            $('#messageModal').modal('show');
        <?php endif; ?>
        
        <?php if ($errorMessage): ?>
            $('#messageModalBody').html('<?= addslashes($errorMessage) ?>');
            $('#messageModal').modal('show');
        <?php endif; ?>

        // Handle edit button clicks
        $('.edit-btn').on('click', function() {
            var id = $(this).data('id');
            var title = $(this).data('title');
            var subtitle = $(this).data('subtitle');
            var buttonText = $(this).data('button-text');
            var buttonLink = $(this).data('button-link');

            $('#slideId').val(id);
            $('#title').val(title);
            $('#subtitle').val(subtitle);
            $('#button_text').val(buttonText);
            $('#button_link').val(buttonLink);
            
            // Update modal title
            $('#slideModalLabel').text('Edit Slide');
        });

        // Handle delete button clicks
        $('.delete-btn').on('click', function() {
            var id = $(this).data('id');
            $('#deleteId').val(id);
        });

        // Reset modal title when add button is clicked
        $('[data-bs-target="#slideModal"]').on('click', function() {
            if (!$(this).hasClass('edit-btn')) {
                $('#slideModalLabel').text('Add New Slide');
                $('#slideForm')[0].reset();
                $('#slideId').val('');
            }
        });

        // Form validation
        $('#slideForm').on('submit', function(event) {
            var title = $('#title').val().trim();
            var buttonText = $('#button_text').val().trim();
            var buttonLink = $('#button_link').val().trim();

            if (title === '') {
                $('#messageModalBody').html('Title is required.');
                $('#messageModal').modal('show');
                event.preventDefault();
                return;
            }

            if (buttonText === '') {
                $('#messageModalBody').html('Button text is required.');
                $('#messageModal').modal('show');
                event.preventDefault();
                return;
            }

            if (buttonLink !== '' && !isValidURL(buttonLink)) {
                $('#messageModalBody').html('Invalid URL format.');
                $('#messageModal').modal('show');
                event.preventDefault();
                return;
            }
        });

        function isValidURL(url) {
            var pattern = new RegExp('^(https?:\\/\\/)?'+ // protocol
                '((([a-z\\d]([a-z\\d-]*[a-z\\d])*)\\.?)+[a-z]{2,}|'+ // domain name
                '((\\d{1,3}\\.){3}\\d{1,3}))'+ // OR ip (v4) address
                '(\\:\\d+)?(\\/[-a-z\\d%_.~+]*)*'+ // port and path
                '(\\?[;&a-z\\d%_.~+=-]*)?'+ // query string
                '(\\#[-a-z\\d_]*)?$','i'); // fragment locator
            return !!pattern.test(url);
        }
    });
</script>

</body>
</html>