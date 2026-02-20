<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch all hero slides
$stmt = $pdo->prepare("SELECT * FROM hero_carousel ORDER BY id DESC");
$stmt->execute();
$slides = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    $title = $_POST['title'] ?? '';
    $subtitle = $_POST['subtitle'] ?? '';
    $button_text = $_POST['button_text'] ?? '';
    $button_link = $_POST['button_link'] ?? '';
    $id = $_POST['id'] ?? null;

    // Handle Image Upload
    if (!empty($_FILES['image']['name'])) {
        $image = basename($_FILES['image']['name']);
        $target = "../uploads/" . $image;
        move_uploaded_file($_FILES['image']['tmp_name'], $target);
        $imagePath = 'uploads/' . $image;
    } else {
        $imagePath = null;
    }

    if ($id) {
        // Update existing slide
        $query = "UPDATE hero_carousel SET title=?, subtitle=?, button_text=?, button_link=?";
        $params = [$title, $subtitle, $button_text, $button_link];

        if ($imagePath) {
            $query .= ", image=?";
            $params[] = $imagePath;
        }

        $query .= " WHERE id=?";
        $params[] = $id;
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
    } else {
        // Insert new slide
        $stmt = $pdo->prepare("INSERT INTO hero_carousel (title, subtitle, button_text, button_link, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $subtitle, $button_text, $button_link, $imagePath]);
    }

    header("Location: hero_manage.php");
    exit();
}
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
<body class="container mt-5">

    <?php include 'navbar.php'; ?>

    <h2 class="mb-4">Manage Hero Carousel</h2>

    <!-- Button to Open Modal for Adding Slide -->
    <button type="button" class="btn btn-success mb-3" onclick="openModal()">
        Add New Slide
    </button>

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
            <?php if (!empty($slides)) : ?>
                <?php foreach ($slides as $slide): ?>
                    <tr>
                        <td>
                            <?php 
                                $imagePath = !empty($slide['image']) ? "../" . htmlspecialchars($slide['image'], ENT_QUOTES, 'UTF-8') : 'default-placeholder.png'; 
                            ?>
                            <img src="<?= $imagePath; ?>" class="carousel-img img-thumbnail">
                        </td>
                        <td><?= htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($slide['subtitle'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?= htmlspecialchars($slide['button_text'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><a href="<?= htmlspecialchars($slide['button_link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank">Link</a></td>
                        <td>
                            <button type="button" class="btn btn-warning btn-sm" onclick="openModal(<?= $slide['id']; ?>, '<?= htmlspecialchars($slide['title']); ?>', '<?= htmlspecialchars($slide['subtitle']); ?>', '<?= htmlspecialchars($slide['button_text']); ?>', '<?= htmlspecialchars($slide['button_link']); ?>')">
                                Edit
                            </button>

                            <!-- Delete Button -->
                            <form method="POST" action="hero_delete.php" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                                <input type="hidden" name="id" value="<?= $slide['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="6" class="text-center">No slides available</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Add/Edit Slide Modal -->
    <div class="modal fade" id="heroModal" tabindex="-1" aria-labelledby="heroModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="heroModalLabel">Add New Slide</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="id" id="slideId">

                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" name="title" id="title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subtitle</label>
                            <input type="text" name="subtitle" id="subtitle" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Button Text</label>
                            <input type="text" name="button_text" id="button_text" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Button Link</label>
                            <input type="text" name="button_link" id="button_link" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Image</label>
                            <input type="file" name="image" class="form-control">
                        </div>

                        <button type="submit" class="btn btn-primary w-100" id="modalSubmitBtn">Add Slide</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function openModal(id = '', title = '', subtitle = '', button_text = '', button_link = '') {
        document.getElementById('slideId').value = id;
        document.getElementById('title').value = title;
        document.getElementById('subtitle').value = subtitle;
        document.getElementById('button_text').value = button_text;
        document.getElementById('button_link').value = button_link;

        document.getElementById('heroModalLabel').innerText = id ? "Edit Slide" : "Add New Slide";
        document.getElementById('modalSubmitBtn').innerText = id ? "Update Slide" : "Add Slide";

        new bootstrap.Modal(document.getElementById('heroModal')).show();
    }
</script>

</body>
</html>
