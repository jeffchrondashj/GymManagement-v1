<?php
session_start();

// Database connection (example - should be in db.php)
include 'db.php';
// Redirect if not authenticated
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Initialize variables
$errors = [];
$form_data = ['title' => '', 'desc' => ''];

// File upload function
function uploadFile($fileInput, $existingFile = null) {
    global $errors;
    
    if (empty($_FILES[$fileInput]['name'])) {
        return $existingFile;
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'docx'];
    $maxFileSize = 5 * 1024 * 1024; // 5MB
    $fileName = basename($_FILES[$fileInput]['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $fileSize = $_FILES[$fileInput]['size'];
    $fileType = mime_content_type($_FILES[$fileInput]['tmp_name']);

    if (!in_array($fileExt, $allowedExtensions) || !preg_match('/^(image|application)\//', $fileType)) {
        $errors['file'] = "Invalid file type. Allowed: " . implode(", ", $allowedExtensions);
        return $existingFile;
    }
    if ($fileSize > $maxFileSize) {
        $errors['file'] = "File too large. Max 5MB";
        return $existingFile;
    }

    $uploadDir = "../uploads/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    
    $newFileName = uniqid() . "_" . $fileName;
    $targetFile = $uploadDir . $newFileName;

    if (move_uploaded_file($_FILES[$fileInput]['tmp_name'], $targetFile)) {
        if ($existingFile && file_exists($uploadDir . $existingFile)) {
            unlink($uploadDir . $existingFile);
        }
        return $newFileName;
    }
    $errors['file'] = "Upload failed.";
    return $existingFile;
}

// Add Service
if (isset($_POST['add'])) {
    $form_data['title'] = filter_input(INPUT_POST, 'service_title', FILTER_SANITIZE_STRING);
    $form_data['desc'] = filter_input(INPUT_POST, 'service_desc', FILTER_SANITIZE_STRING);

    if (empty($form_data['title'])) $errors['title'] = "Title is required";
    elseif (strlen($form_data['title']) > 100) $errors['title'] = "Title must be less than 100 characters";

    if (empty($form_data['desc'])) $errors['desc'] = "Description is required";
    elseif (strlen($form_data['desc']) > 500) $errors['desc'] = "Description must be less than 500 characters";

    $ufile = uploadFile('ufile');
    if (empty($ufile) && empty($_FILES['ufile']['name'])) $errors['file'] = "File is required";

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO service (service_title, service_desc, ufile) VALUES (:title, :desc, :ufile)");
        $stmt->execute(['title' => $form_data['title'], 'desc' => $form_data['desc'], 'ufile' => $ufile]);
        $_SESSION['success'] = "Service added successfully!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $form_data;
    $_SESSION['show_add_modal'] = true;
}

// Edit Service
if (isset($_POST['edit'])) {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $form_data['title'] = filter_input(INPUT_POST, 'service_title', FILTER_SANITIZE_STRING);
    $form_data['desc'] = filter_input(INPUT_POST, 'service_desc', FILTER_SANITIZE_STRING);
    $existingFile = filter_input(INPUT_POST, 'existing_ufile', FILTER_SANITIZE_STRING);

    if (!$id) $errors['id'] = "Invalid service ID";
    if (empty($form_data['title'])) $errors['title'] = "Title is required";
    elseif (strlen($form_data['title']) > 100) $errors['title'] = "Title must be less than 100 characters";
    if (empty($form_data['desc'])) $errors['desc'] = "Description is required";
    elseif (strlen($form_data['desc']) > 500) $errors['desc'] = "Description must be less than 500 characters";

    $ufile = uploadFile('ufile', $existingFile);

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE service SET service_title = :title, service_desc = :desc, ufile = :ufile WHERE id = :id");
        $stmt->execute(['title' => $form_data['title'], 'desc' => $form_data['desc'], 'ufile' => $ufile, 'id' => $id]);
        $_SESSION['success'] = "Service updated successfully!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $form_data;
    $_SESSION['edit_id'] = $id;
    $_SESSION['existing_ufile'] = $existingFile;
    $_SESSION['show_edit_modal'] = true;
}

// Delete Service
if (isset($_GET['delete'])) {
    $id = filter_input(INPUT_GET, 'delete', FILTER_VALIDATE_INT);
    if ($id) {
        $stmt = $pdo->prepare("SELECT ufile FROM service WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $file = $stmt->fetchColumn();

        $stmt = $pdo->prepare("DELETE FROM service WHERE id = :id");
        $stmt->execute(['id' => $id]);

        if ($file && file_exists("../uploads/" . $file)) {
            unlink("../uploads/" . $file);
        }
        $_SESSION['success'] = "Service deleted successfully!";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Fetch services
$stmt = $pdo->query("SELECT * FROM service ORDER BY id DESC");
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

$errors = $_SESSION['errors'] ?? [];
$form_data = $_SESSION['form_data'] ?? ['title' => '', 'desc' => ''];
$edit_id = $_SESSION['edit_id'] ?? null;
$existing_ufile = $_SESSION['existing_ufile'] ?? '';
$show_add_modal = $_SESSION['show_add_modal'] ?? false;
$show_edit_modal = $_SESSION['show_edit_modal'] ?? false;
unset($_SESSION['errors'], $_SESSION['form_data'], $_SESSION['edit_id'], $_SESSION['existing_ufile'], $_SESSION['show_add_modal'], $_SESSION['show_edit_modal']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Manage Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">
    <style>
        .error-message { color: #dc3545; font-size: 0.875em; margin-top: 0.25rem; }
        .preview-img { max-width: 100px; height: auto; }
        .success-message { position: fixed; top: 10px; right: 10px; z-index: 1000; }
    </style>
</head>
<body>
    <?php include 'navbar.php';?>
    <div class="container mt-5">
        <h2 class="text-center mb-4">Manage Services</h2>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success success-message" role="alert">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addModal">Add New Service</button>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>File</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $service): ?>
                    <tr>
                        <td><?php echo $service['id']; ?></td>
                        <td><?php echo htmlspecialchars($service['service_title']); ?></td>
                        <td><?php echo htmlspecialchars($service['service_desc']); ?></td>
                        <td>
                            <?php
                            $ext = pathinfo($service['ufile'], PATHINFO_EXTENSION);
                            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                <img src="../uploads/<?php echo htmlspecialchars($service['ufile']); ?>" alt="Service Image" class="preview-img">
                            <?php else: ?>
                                <a href="../uploads/<?php echo htmlspecialchars($service['ufile']); ?>" target="_blank">View File</a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-warning btn-sm edit-btn" data-bs-toggle="modal" data-bs-target="#editModal"
                                data-id="<?php echo $service['id']; ?>"
                                data-title="<?php echo htmlspecialchars($service['service_title']); ?>"
                                data-desc="<?php echo htmlspecialchars($service['service_desc']); ?>"
                                data-file="<?php echo htmlspecialchars($service['ufile']); ?>">Edit</button>
                            <button class="btn btn-danger btn-sm delete-btn" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                data-id="<?php echo $service['id']; ?>">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Service Modal -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="" method="POST" enctype="multipart/form-data" id="addServiceForm" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="addModalLabel">Add New Service</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="service_title" class="form-label">Service Title</label>
                            <input type="text" class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>"
                                   id="service_title" name="service_title" value="<?php echo htmlspecialchars($form_data['title']); ?>"
                                   maxlength="100" required>
                            <?php if (isset($errors['title'])): ?>
                                <div class="error-message"><?php echo $errors['title']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="service_desc" class="form-label">Service Description</label>
                            <textarea class="form-control <?php echo isset($errors['desc']) ? 'is-invalid' : ''; ?>"
                                      id="service_desc" name="service_desc" rows="3" maxlength="500" required><?php echo htmlspecialchars($form_data['desc']); ?></textarea>
                            <?php if (isset($errors['desc'])): ?>
                                <div class="error-message"><?php echo $errors['desc']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="ufile" class="form-label">Upload File</label>
                            <input type="file" class="form-control <?php echo isset($errors['file']) ? 'is-invalid' : ''; ?>"
                                   id="ufile" name="ufile" accept=".jpg,.jpeg,.png,.gif,.pdf,.docx" required>
                            <?php if (isset($errors['file'])): ?>
                                <div class="error-message"><?php echo $errors['file']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="add" class="btn btn-primary">Add Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Service Modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="" method="POST" enctype="multipart/form-data" id="editServiceForm" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">Edit Service</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id" value="<?php echo htmlspecialchars($edit_id); ?>">
                        <input type="hidden" id="existing_ufile" name="existing_ufile" value="<?php echo htmlspecialchars($existing_ufile); ?>">
                        <div class="mb-3">
                            <label for="edit_service_title" class="form-label">Service Title</label>
                            <input type="text" class="form-control <?php echo isset($errors['title']) ? 'is-invalid' : ''; ?>"
                                   id="edit_service_title" name="service_title" value="<?php echo htmlspecialchars($form_data['title']); ?>"
                                   maxlength="100" required>
                            <?php if (isset($errors['title'])): ?>
                                <div class="error-message"><?php echo $errors['title']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="edit_service_desc" class="form-label">Service Description</label>
                            <textarea class="form-control <?php echo isset($errors['desc']) ? 'is-invalid' : ''; ?>"
                                      id="edit_service_desc" name="service_desc" rows="3" maxlength="500" required><?php echo htmlspecialchars($form_data['desc']); ?></textarea>
                            <?php if (isset($errors['desc'])): ?>
                                <div class="error-message"><?php echo $errors['desc']; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="edit_ufile" class="form-label">Upload File (optional)</label>
                            <input type="file" class="form-control <?php echo isset($errors['file']) ? 'is-invalid' : ''; ?>"
                                   id="edit_ufile" name="ufile" accept=".jpg,.jpeg,.png,.gif,.pdf,.docx">
                            <?php if (isset($errors['file'])): ?>
                                <div class="error-message"><?php echo $errors['file']; ?></div>
                            <?php endif; ?>
                            <div id="edit_image_preview" class="mt-2"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="edit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this service?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="" id="confirmDelete" class="btn btn-danger">Delete</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<?php include 'script.php';?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script>
        $(document).ready(function() {
            // Add Service Form Validation
            $('#addServiceForm').on('submit', function(e) {
                let isValid = true;
                const title = $('#service_title').val().trim();
                const desc = $('#service_desc').val().trim();
                const file = $('#ufile')[0].files[0];

                if (!title || title.length > 100) {
                    $('#service_title').addClass('is-invalid');
                    isValid = false;
                } else {
                    $('#service_title').removeClass('is-invalid');
                }

                if (!desc || desc.length > 500) {
                    $('#service_desc').addClass('is-invalid');
                    isValid = false;
                } else {
                    $('#service_desc').removeClass('is-invalid');
                }

                if (!file) {
                    $('#ufile').addClass('is-invalid');
                    isValid = false;
                } else {
                    const allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'docx'];
                    const maxSize = 5 * 1024 * 1024;
                    const ext = file.name.split('.').pop().toLowerCase();
                    if (!allowedExt.includes(ext) || file.size > maxSize) {
                        $('#ufile').addClass('is-invalid');
                        isValid = false;
                    } else {
                        $('#ufile').removeClass('is-invalid');
                    }
                }

                if (!isValid) e.preventDefault();
            });

            // Edit Service Form Validation
            $('#editServiceForm').on('submit', function(e) {
                let isValid = true;
                const title = $('#edit_service_title').val().trim();
                const desc = $('#edit_service_desc').val().trim();

                if (!title || title.length > 100) {
                    $('#edit_service_title').addClass('is-invalid');
                    isValid = false;
                } else {
                    $('#edit_service_title').removeClass('is-invalid');
                }

                if (!desc || desc.length > 500) {
                    $('#edit_service_desc').addClass('is-invalid');
                    isValid = false;
                } else {
                    $('#edit_service_desc').removeClass('is-invalid');
                }

                const file = $('#edit_ufile')[0].files[0];
                if (file) {
                    const allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'docx'];
                    const maxSize = 5 * 1024 * 1024;
                    const ext = file.name.split('.').pop().toLowerCase();
                    if (!allowedExt.includes(ext) || file.size > maxSize) {
                        $('#edit_ufile').addClass('is-invalid');
                        isValid = false;
                    } else {
                        $('#edit_ufile').removeClass('is-invalid');
                    }
                }

                if (!isValid) e.preventDefault();
            });

            // Populate Edit Modal
            $('.edit-btn').on('click', function() {
                const id = $(this).data('id');
                const title = $(this).data('title');
                const desc = $(this).data('desc');
                const file = $(this).data('file');
                const ext = file.split('.').pop().toLowerCase();

                $('#edit_id').val(id);
                $('#edit_service_title').val(title);
                $('#edit_service_desc').val(desc);
                $('#existing_ufile').val(file);

                const preview = $('#edit_image_preview');
                preview.empty();
                if (['jpg', 'jpeg', 'png', 'gif'].includes(ext)) {
                    preview.append(`<img src="../uploads/${file}" class="preview-img" alt="Preview">`);
                } else {
                    preview.append(`<a href="../uploads/${file}" target="_blank">View Current File</a>`);
                }
            });

            // Delete Confirmation Modal
            $('.delete-btn').on('click', function() {
                const id = $(this).data('id');
                $('#confirmDelete').attr('href', `?delete=${id}`);
            });

            // Auto-dismiss success message
            setTimeout(() => $('.alert-success').fadeOut(), 3000);

            // Show modals if flagged
            <?php if ($show_add_modal): ?>
                $('#addModal').modal('show');
            <?php endif; ?>
            <?php if ($show_edit_modal): ?>
                $('#editModal').modal('show');
                const ext = '<?php echo pathinfo($existing_ufile, PATHINFO_EXTENSION); ?>'.toLowerCase();
                const preview = $('#edit_image_preview');
                preview.empty();
                if (['jpg', 'jpeg', 'png', 'gif'].includes(ext)) {
                    preview.append(`<img src="../uploads/<?php echo htmlspecialchars($existing_ufile); ?>" class="preview-img" alt="Preview">`);
                } else {
                    preview.append(`<a href="../uploads/<?php echo htmlspecialchars($existing_ufile); ?>" target="_blank">View Current File</a>`);
                }
            <?php endif; ?>

            // Toastr configuration
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-right",
                "timeOut": "3000"
            };
        });
    </script>
</body>
</html>