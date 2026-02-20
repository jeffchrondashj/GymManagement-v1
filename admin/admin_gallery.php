<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Configuration
$uploadDir = "../uploads/";
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
$maxFileSize = 5 * 1024 * 1024; // 5MB

$errors = [];

// Handle Upload
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["image"])) {
    $title = trim(filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING));
    $category = trim(filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING)) ?: null;
    $description = trim(filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING)) ?: null;

    if (empty($title)) $errors['title'] = "Title is required";
    elseif (strlen($title) < 3) $errors['title'] = "Title must be at least 3 characters long";
    elseif (strlen($title) > 100) $errors['title'] = "Title must not exceed 100 characters";

    if ($category && strlen($category) > 50) $errors['category'] = "Category must not exceed 50 characters";
    if ($description && strlen($description) > 500) $errors['description'] = "Description must not exceed 500 characters";

    $file = $_FILES["image"];
    if ($file["error"] === UPLOAD_ERR_NO_FILE) $errors['image'] = "Please select an image to upload";
    elseif ($file["error"] !== UPLOAD_ERR_OK) $errors['image'] = "Upload error occurred";
    else {
        if (!is_uploaded_file($file['tmp_name'])) $errors['image'] = "Security error: Invalid upload attempt";
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, $allowedTypes)) $errors['image'] = "Invalid file type. Only JPG, PNG, and GIF allowed";
        if ($file['size'] > $maxFileSize) $errors['image'] = "File too large. Maximum size is 5MB";
        if (!getimagesize($file['tmp_name'])) $errors['image'] = "File is not a valid image";
    }

    if (empty($errors)) {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $imageName = bin2hex(random_bytes(8)) . '.' . $extension;
        $targetPath = $uploadDir . $imageName;
        if (move_uploaded_file($file["tmp_name"], $targetPath)) {
            $stmt = $pdo->prepare("INSERT INTO gym_gallery (title, image, category, description) VALUES (:title, :image, :category, :description)");
            $stmt->execute([':title' => $title, ':image' => $imageName, ':category' => $category, ':description' => $description]);
            $_SESSION['success'] = "Image uploaded successfully!";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $errors['image'] = "Failed to move uploaded file. Check folder permissions";
        }
    }
}

// Handle Edit
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_id'])) {
    $id = filter_input(INPUT_POST, 'edit_id', FILTER_SANITIZE_NUMBER_INT);
    $title = trim(filter_input(INPUT_POST, 'edit_title', FILTER_SANITIZE_STRING));
    $category = trim(filter_input(INPUT_POST, 'edit_category', FILTER_SANITIZE_STRING)) ?: null;
    $description = trim(filter_input(INPUT_POST, 'edit_description', FILTER_SANITIZE_STRING)) ?: null;

    if (empty($title)) $errors['edit_title'] = "Title is required";
    elseif (strlen($title) < 3) $errors['edit_title'] = "Title must be at least 3 characters long";
    elseif (strlen($title) > 100) $errors['edit_title'] = "Title must not exceed 100 characters";

    if ($category && strlen($category) > 50) $errors['edit_category'] = "Category must not exceed 50 characters";
    if ($description && strlen($description) > 500) $errors['edit_description'] = "Description must not exceed 500 characters";

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE gym_gallery SET title = :title, category = :category, description = :description WHERE id = :id");
        $stmt->execute([':title' => $title, ':category' => $category, ':description' => $description, ':id' => $id]);
        $_SESSION['success'] = "Image details updated successfully!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Handle Delete
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_id'])) {
    $id = filter_input(INPUT_POST, 'delete_id', FILTER_SANITIZE_NUMBER_INT);
    $stmt = $pdo->prepare("SELECT image FROM gym_gallery WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $image = $stmt->fetchColumn();

    if ($image) {
        $filePath = $uploadDir . $image;
        if (file_exists($filePath)) unlink($filePath);
        $stmt = $pdo->prepare("DELETE FROM gym_gallery WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['success'] = "Image deleted successfully!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get unique categories for filter
$categories = $pdo->query("SELECT DISTINCT category FROM gym_gallery WHERE category IS NOT NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

// Handle category filter
$selectedCategory = isset($_GET['category']) ? $_GET['category'] : '';
$query = "SELECT * FROM gym_gallery";
if ($selectedCategory) {
    $query .= " WHERE category = :category";
}
$query .= " ORDER BY id DESC";

$stmt = $pdo->prepare($query);
if ($selectedCategory) {
    $stmt->execute([':category' => $selectedCategory]);
} else {
    $stmt->execute();
}
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gym Gallery Management</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.css">
    <style>
        .thumbnail { max-width: 100px; max-height: 100px; object-fit: cover; }
        .description-cell { max-width: 200px; word-wrap: break-word; }
        .table-responsive { margin-top: 20px; }
        .invalid-feedback { display: block; }
        .modal-body .form-control.is-invalid { margin-bottom: 0; }
        .filter-container { margin-bottom: 20px; }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>
<div class="container mt-4">
    <h2 class="text-center">Gym Gallery Management</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col-md-6 filter-container">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-auto">
                    <label for="categoryFilter" class="col-form-label">Filter by Category:</label>
                </div>
                <div class="col-auto">
                    <select name="category" id="categoryFilter" class="form-select" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo htmlspecialchars($category); ?>" 
                                <?php echo $selectedCategory === $category ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
        <div class="col-md-6 text-md-end">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                Upload New Image
            </button>
        </div>
    </div>

    <!-- Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="uploadModalLabel">Upload Image</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" enctype="multipart/form-data" id="uploadForm" novalidate>
                        <div class="mb-3">
                            <label for="title" class="form-label">Image Title</label>
                            <input type="text" name="title" id="title" class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                            <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['title']); ?></div><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="category" class="form-label">Category (optional)</label>
                            <input type="text" name="category" id="category" class="form-control <?php echo isset($errors['category']) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($_POST['category'] ?? ''); ?>">
                            <?php if (isset($errors['category'])): ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['category']); ?></div><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description (optional)</label>
                            <textarea name="description" id="description" class="form-control <?php echo isset($errors['description']) ? 'is-invalid' : ''; ?>" rows="3"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['description']); ?></div><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="image" class="form-label">Select Image</label>
                            <input type="file" name="image" id="image" class="form-control <?php echo isset($errors['image']) ? 'is-invalid' : ''; ?>" accept="image/jpeg,image/png,image/gif" required>
                            <?php if (isset($errors['image'])): ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['image']); ?></div><?php endif; ?>
                            <small class="text-muted">Max 5MB, JPG/PNG/GIF only</small>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Upload Image</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Image</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="editForm" novalidate>
                        <input type="hidden" name="edit_id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_title" class="form-label">Image Title</label>
                            <input type="text" name="edit_title" id="edit_title" class="form-control <?php echo isset($errors['edit_title']) ? 'is-invalid' : ''; ?>" required>
                            <?php if (isset($errors['edit_title'])): ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['edit_title']); ?></div><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="edit_category" class="form-label">Category (optional)</label>
                            <input type="text" name="edit_category" id="edit_category" class="form-control <?php echo isset($errors['edit_category']) ? 'is-invalid' : ''; ?>">
                            <?php if (isset($errors['edit_category'])): ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['edit_category']); ?></div><?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description (optional)</label>
                            <textarea name="edit_description" id="edit_description" class="form-control <?php echo isset($errors['edit_description']) ? 'is-invalid' : ''; ?>" rows="3"></textarea>
                            <?php if (isset($errors['edit_description'])): ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['edit_description']); ?></div><?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Save Changes</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this image?
                </div>
                <div class="modal-footer">
                    <form method="POST">
                        <input type="hidden" name="delete_id" id="delete_id">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Display -->
    <div class="table-responsive">
        <?php if (empty($images)): ?>
            <div class="text-center">
                <p class="text-muted">No images found<?php echo $selectedCategory ? ' in category "' . htmlspecialchars($selectedCategory) . '"' : ''; ?>.</p>
            </div>
        <?php else: ?>
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Image</th>
                        <th scope="col">Title</th>
                        <th scope="col">Category</th>
                        <th scope="col">Description</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($images as $index => $row): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td>
                                <a href="<?php echo $uploadDir . htmlspecialchars($row['image']); ?>" 
                                   data-fancybox="gallery" 
                                   data-caption="<?php echo htmlspecialchars($row['title'] . ' - ' . ($row['description'] ?: '')); ?>">
                                    <img src="<?php echo $uploadDir . htmlspecialchars($row['image']); ?>" 
                                         class="thumbnail" 
                                         alt="<?php echo htmlspecialchars($row['title']); ?>"
                                         loading="lazy">
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                            <td><?php echo htmlspecialchars($row['category'] ?: 'N/A'); ?></td>
                            <td class="description-cell"><?php echo htmlspecialchars($row['description'] ?: 'N/A'); ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning edit-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editModal"
                                        data-id="<?php echo $row['id']; ?>"
                                        data-title="<?php echo htmlspecialchars($row['title']); ?>"
                                        data-category="<?php echo htmlspecialchars($row['category'] ?: ''); ?>"
                                        data-description="<?php echo htmlspecialchars($row['description'] ?: ''); ?>">
                                    Edit
                                </button>
                                <button class="btn btn-sm btn-danger delete-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deleteModal"
                                        data-id="<?php echo $row['id']; ?>">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
// Upload Form Validation
document.getElementById('uploadForm').addEventListener('submit', function(e) {
    let isValid = true;
    const title = document.getElementById('title');
    const category = document.getElementById('category');
    const description = document.getElementById('description');
    const image = document.getElementById('image');
    const maxFileSize = 5 * 1024 * 1024;

    [title, category, description, image].forEach(field => {
        field.classList.remove('is-invalid');
        const feedback = field.nextElementSibling;
        if (feedback && feedback.classList.contains('invalid-feedback')) feedback.textContent = '';
    });

    if (!title.value.trim()) { isValid = false; title.classList.add('is-invalid'); title.nextElementSibling.textContent = 'Title is required'; }
    else if (title.value.length < 3) { isValid = false; title.classList.add('is-invalid'); title.nextElementSibling.textContent = 'Title must be at least 3 characters long'; }
    else if (title.value.length > 100) { isValid = false; title.classList.add('is-invalid'); title.nextElementSibling.textContent = 'Title must not exceed 100 characters'; }

    if (category.value && category.value.length > 50) { isValid = false; category.classList.add('is-invalid'); category.nextElementSibling.textContent = 'Category must not exceed 50 characters'; }
    if (description.value && description.value.length > 500) { isValid = false; description.classList.add('is-invalid'); description.nextElementSibling.textContent = 'Description must not exceed 500 characters'; }

    if (!image.files.length) { isValid = false; image.classList.add('is-invalid'); image.nextElementSibling.nextElementSibling.textContent = 'Please select an image'; }
    else {
        const file = image.files[0];
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!allowedTypes.includes(file.type)) { isValid = false; image.classList.add('is-invalid'); image.nextElementSibling.nextElementSibling.textContent = 'Only JPG, PNG, and GIF allowed'; }
        else if (file.size > maxFileSize) { isValid = false; image.classList.add('is-invalid'); image.nextElementSibling.nextElementSibling.textContent = 'File must not exceed 5MB'; }
    }

    if (!isValid) e.preventDefault();
});

// Edit Form Validation
document.getElementById('editForm').addEventListener('submit', function(e) {
    let isValid = true;
    const title = document.getElementById('edit_title');
    const category = document.getElementById('edit_category');
    const description = document.getElementById('edit_description');

    [title, category, description].forEach(field => {
        field.classList.remove('is-invalid');
        const feedback = field.nextElementSibling;
        if (feedback && feedback.classList.contains('invalid-feedback')) feedback.textContent = '';
    });

    if (!title.value.trim()) { isValid = false; title.classList.add('is-invalid'); title.nextElementSibling.textContent = 'Title is required'; }
    else if (title.value.length < 3) { isValid = false; title.classList.add('is-invalid'); title.nextElementSibling.textContent = 'Title must be at least 3 characters long'; }
    else if (title.value.length > 100) { isValid = false; title.classList.add('is-invalid'); title.nextElementSibling.textContent = 'Title must not exceed 100 characters'; }

    if (category.value && category.value.length > 50) { isValid = false; category.classList.add('is-invalid'); category.nextElementSibling.textContent = 'Category must not exceed 50 characters'; }
    if (description.value && description.value.length > 500) { isValid = false; description.classList.add('is-invalid'); description.nextElementSibling.textContent = 'Description must not exceed 500 characters'; }

    if (!isValid) e.preventDefault();
});

// Populate Edit Modal
document.querySelectorAll('.edit-btn').forEach(button => {
    button.addEventListener('click', function() {
        document.getElementById('edit_id').value = this.dataset.id;
        document.getElementById('edit_title').value = this.dataset.title;
        document.getElementById('edit_category').value = this.dataset.category;
        document.getElementById('edit_description').value = this.dataset.description;
    });
});

// Populate Delete Modal
document.querySelectorAll('.delete-btn').forEach(button => {
    button.addEventListener('click', function() {
        document.getElementById('delete_id').value = this.dataset.id;
    });
});

// Fancybox initialization
Fancybox.bind("[data-fancybox='gallery']", {
    Toolbar: true,
    Thumbs: { autoStart: true },
});

// Show modal with errors if validation failed
<?php if (!empty($errors)): ?>
    const modalId = <?php echo isset($_POST['edit_id']) ? "'editModal'" : "'uploadModal'"; ?>;
    const modal = new bootstrap.Modal(document.getElementById(modalId));
    modal.show();
<?php endif; ?>
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>