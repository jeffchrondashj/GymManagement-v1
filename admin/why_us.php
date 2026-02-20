<?php
session_start();
require 'db.php';

// Ensure admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Initialize message variables
$message = '';
$message_type = ''; // 'success' or 'danger'
$errors = [];

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Function to validate inputs
function validateInput($title, $description, $icon) {
    $errors = [];

    if (empty(trim($title))) {
        $errors['title'] = "Title is required.";
    } elseif (strlen($title) > 100) {
        $errors['title'] = "Title must be less than 100 characters.";
    }

    if (empty(trim($description))) {
        $errors['description'] = "Description is required.";
    } elseif (strlen($description) > 255) {
        $errors['description'] = "Description must be less than 255 characters.";
    }

    if (empty(trim($icon))) {
        $errors['icon'] = "Icon is required.";
    } elseif (!preg_match('/^fa[s|r|l|d|b] fa-\w+$/', trim($icon))) {
        $errors['icon'] = "Invalid FontAwesome icon format (e.g., 'fas fa-star').";
    }

    return $errors;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $message = "Invalid CSRF token!";
        $message_type = "danger";
    } else {
        // Regenerate CSRF token after use
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        
        if (isset($_POST['add'])) {
            // Add new record
            $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_SPECIAL_CHARS);
            $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_SPECIAL_CHARS);
            $icon = filter_input(INPUT_POST, 'icon', FILTER_SANITIZE_SPECIAL_CHARS);
            $errors = validateInput($title, $description, $icon);

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO why_us (title, description, icon) VALUES (?, ?, ?)");
                    $stmt->execute([$title, $description, $icon]);
                    $message = "Item added successfully!";
                    $message_type = "success";
                } catch (PDOException $e) {
                    $message = "Error adding item: " . htmlspecialchars($e->getMessage());
                    $message_type = "danger";
                }
            } else {
                $message = "Please correct the errors below.";
                $message_type = "danger";
            }
        } elseif (isset($_POST['edit_id'])) {
            // Edit record
            $id = intval($_POST['edit_id']);
            $title = filter_input(INPUT_POST, 'edit_title', FILTER_SANITIZE_SPECIAL_CHARS);
            $description = filter_input(INPUT_POST, 'edit_description', FILTER_SANITIZE_SPECIAL_CHARS);
            $icon = filter_input(INPUT_POST, 'edit_icon', FILTER_SANITIZE_SPECIAL_CHARS);
            $errors = validateInput($title, $description, $icon);

            if (empty($errors)) {
                try {
                    $stmt = $pdo->prepare("UPDATE why_us SET title = ?, description = ?, icon = ? WHERE id = ?");
                    $stmt->execute([$title, $description, $icon, $id]);
                    $message = "Item updated successfully!";
                    $message_type = "success";
                } catch (PDOException $e) {
                    $message = "Error updating item: " . htmlspecialchars($e->getMessage());
                    $message_type = "danger";
                }
            } else {
                $message = "Please correct the errors below.";
                $message_type = "danger";
            }
        } elseif (isset($_POST['delete_id'])) {
            // Delete record
            $id = intval($_POST['delete_id']);
            try {
                $stmt = $pdo->prepare("DELETE FROM why_us WHERE id = ?");
                $stmt->execute([$id]);
                $message = "Item deleted successfully!";
                $message_type = "success";
            } catch (PDOException $e) {
                $message = "Error deleting item: " . htmlspecialchars($e->getMessage());
                $message_type = "danger";
            }
        }
    }
}

// Fetch all records
$stmt = $pdo->query("SELECT * FROM why_us ORDER BY id ASC");
$whyUsItems = $stmt->fetchAll();

include 'navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Why Us</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .icon-preview {
            font-size: 1.5rem;
            margin-left: 10px;
            vertical-align: middle;
        }
    </style>
</head>
<body>

<div class="container mt-5">
    <h2 class="text-center">Manage "Why Us" Section</h2>

    <!-- Add Item Button -->
    <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addModal">Add New Item</button>

    <!-- Display Table -->
    <table class="table table-bordered">
        <thead class="table-dark">
            <tr>
                <th>Icon</th>
                <th>Title</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($whyUsItems as $item): ?>
                <tr>
                    <td><i class="<?php echo htmlspecialchars($item['icon']); ?>"></i></td>
                    <td><?php echo htmlspecialchars($item['title']); ?></td>
                    <td><?php echo htmlspecialchars($item['description']); ?></td>
                    <td>
                        <button class="btn btn-warning btn-sm" 
                                data-bs-toggle="modal" 
                                data-bs-target="#editModal<?php echo $item['id']; ?>">
                            Edit
                        </button>
                        <button class="btn btn-danger btn-sm delete-btn" 
                                data-id="<?php echo $item['id']; ?>"
                                data-bs-toggle="modal" 
                                data-bs-target="#confirmDeleteModal">
                            Delete
                        </button>
                    </td>
                </tr>
                
                <!-- Edit Modal for each item -->
                <div class="modal fade" id="editModal<?php echo $item['id']; ?>" tabindex="-1" aria-labelledby="editModalLabel<?php echo $item['id']; ?>" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="editModalLabel<?php echo $item['id']; ?>">Edit Item</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form method="POST">
                                <div class="modal-body">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="edit_id" value="<?php echo $item['id']; ?>">
                                    
                                    <div class="mb-3">
                                        <label for="edit_title<?php echo $item['id']; ?>" class="form-label">Title</label>
                                        <input type="text" class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>" 
                                               id="edit_title<?php echo $item['id']; ?>" name="edit_title" 
                                               value="<?php echo htmlspecialchars($item['title']); ?>" required>
                                        <?php if (isset($errors['title'])): ?>
                                            <div class="invalid-feedback"><?php echo htmlspecialchars($errors['title']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="edit_description<?php echo $item['id']; ?>" class="form-label">Description</label>
                                        <textarea class="form-control <?php echo isset($errors['description']) ? 'is-invalid' : ''; ?>" 
                                                  id="edit_description<?php echo $item['id']; ?>" name="edit_description" 
                                                  rows="3" required><?php echo htmlspecialchars($item['description']); ?></textarea>
                                        <?php if (isset($errors['description'])): ?>
                                            <div class="invalid-feedback"><?php echo htmlspecialchars($errors['description']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="edit_icon<?php echo $item['id']; ?>" class="form-label">Icon (FontAwesome class)</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control <?php echo isset($errors['icon']) ? 'is-invalid' : ''; ?>" 
                                                   id="edit_icon<?php echo $item['id']; ?>" name="edit_icon" 
                                                   value="<?php echo htmlspecialchars($item['icon']); ?>" required>
                                            <span class="input-group-text"><i class="<?php echo htmlspecialchars($item['icon']); ?> icon-preview"></i></span>
                                        </div>
                                        <small class="text-muted">Example: fas fa-star, far fa-heart</small>
                                        <?php if (isset($errors['icon'])): ?>
                                            <div class="invalid-feedback"><?php echo htmlspecialchars($errors['icon']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="submit" class="btn btn-primary">Save changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addModalLabel">Add New Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>" 
                               id="title" name="title" required>
                        <?php if (isset($errors['title'])): ?>
                            <div class="invalid-feedback"><?php echo htmlspecialchars($errors['title']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control <?php echo isset($errors['description']) ? 'is-invalid' : ''; ?>" 
                                  id="description" name="description" rows="3" required></textarea>
                        <?php if (isset($errors['description'])): ?>
                            <div class="invalid-feedback"><?php echo htmlspecialchars($errors['description']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="icon" class="form-label">Icon (FontAwesome class)</label>
                        <div class="input-group">
                            <input type="text" class="form-control <?php echo isset($errors['icon']) ? 'is-invalid' : ''; ?>" 
                                   id="icon" name="icon" required>
                            <span class="input-group-text"><i id="iconPreview" class="fas fa-question icon-preview"></i></span>
                        </div>
                        <small class="text-muted">Example: fas fa-star, far fa-heart</small>
                        <?php if (isset($errors['icon'])): ?>
                            <div class="invalid-feedback"><?php echo htmlspecialchars($errors['icon']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add" class="btn btn-primary">Add Item</button>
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
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete this item? This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteForm" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="delete_id" id="deleteId" value="">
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
                <h5 class="modal-title" id="messageModalLabel">Notification</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="messageModalBody">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($message_type); ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>
<?php include 'script.php';?>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Show message modal if there's a message
        <?php if ($message): ?>
            var messageModal = new bootstrap.Modal(document.getElementById('messageModal'));
            messageModal.show();
        <?php endif; ?>

        // Handle delete button clicks
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.addEventListener('click', function() {
                document.getElementById('deleteId').value = this.getAttribute('data-id');
            });
        });

        // Live icon preview for add modal
        document.getElementById('icon').addEventListener('input', function() {
            const preview = document.getElementById('iconPreview');
            const classes = this.value.trim();
            preview.className = classes + ' icon-preview';
        });

        // Live icon preview for edit modals
        document.querySelectorAll('[id^="edit_icon"]').forEach(input => {
            input.addEventListener('input', function() {
                const preview = this.parentElement.querySelector('.icon-preview');
                const classes = this.value.trim();
                preview.className = classes + ' icon-preview';
            });
        });
    });
</script>
</body>
</html>