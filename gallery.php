<?php
require_once 'db.php';

function getGalleryData($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM gym_gallery ORDER BY created_at DESC");
        $stmt->execute();
        $images = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $categoryStmt = $pdo->prepare("SELECT DISTINCT category 
                                     FROM gym_gallery 
                                     WHERE category IS NOT NULL 
                                     AND category != '' 
                                     ORDER BY category ASC");
        $categoryStmt->execute();
        $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'images' => $images,
            'categories' => $categories,
            'error' => null
        ];
    } catch (PDOException $e) {
        return [
            'images' => [],
            'categories' => [],
            'error' => 'Database error: ' . $e->getMessage()
        ];
    }
}

$data = getGalleryData($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gym Gallery</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/isotope-layout@3/dist/isotope.pkgd.min.js"></script>
    <style>
        body {
            background-color: #f5f5f5;
            font-family: 'Arial', sans-serif;
        }

        .navbar {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .gallery-item {
            transition: all 0.3s ease;
        }

        .gallery-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .card {
            border: none;
            border-radius: 10px;
            overflow: hidden;
            background-color: white;
        }

        .card-img-top {
            height: 250px;
            object-fit: cover;
            transition: opacity 0.3s ease;
        }

        .card-img-top:hover {
            opacity: 0.9;
        }

        .card-body {
            padding: 1.25rem;
        }

        .card-title {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .category-text {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 0.75rem;
        }

        .description-text {
            font-size: 0.85rem;
            color: #666;
            line-height: 1.4;
            max-height: 80px;
            overflow-y: auto;
            background-color: #f8f9fa;
            padding: 0.5rem;
            border-radius: 5px;
        }

        .filter-btn {
            margin: 0.25rem;
            border-radius: 20px;
            padding: 0.5rem 1.25rem;
            text-transform: uppercase;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .filter-btn.active,
        .filter-btn:hover {
            background-color: #FFBD59;
            color: black;
            box-shadow: 0 2px 5px rgba(182, 194, 19, 0.1);
        }

        h2 {
            color: black;
            font-weight: 700;
            margin-bottom: 2rem;
        }

        @media (max-width: 768px) {
            .card-img-top {
                height: 200px;
            }
            
            .filter-btn {
                padding: 0.4rem 1rem;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="assets/img/Gymlogoin.png" alt="Logo" height="70" width="70">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>

                    <li class="nav-item"><a class="nav-link active" href="gallery.php">Gallery</a></li>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link btn btn-warning text-dark ms-2" href="register.php">Sign Up</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <h2 class="text-center">Gym Gallery Showcase</h2>

        <?php if ($data['error']): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($data['error']); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($data['categories'])): ?>
            <div class="text-center mb-4">
                <button class="btn filter-btn active" data-filter="*">Show All</button>
                <?php foreach ($data['categories'] as $category): ?>
                    <?php if (!empty($category['category'])): ?>
                        <button class="btn filter-btn" 
                                data-filter=".<?php echo htmlspecialchars(strtolower(str_replace(' ', '-', $category['category']))); ?>">
                            <?php echo htmlspecialchars($category['category']); ?>
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="row" id="gallery">
            <?php foreach ($data['images'] as $image): ?>
                <?php 
                $categoryClass = $image['category'] 
                    ? strtolower(str_replace(' ', '-', $image['category'])) 
                    : 'uncategorized';
                $imagePath = "uploads/" . htmlspecialchars($image['image']);
                ?>
                <div class="col-md-4 col-sm-6 mb-4 gallery-item <?php echo htmlspecialchars($categoryClass); ?>">
                    <div class="card h-100">
                        <a href="<?php echo $imagePath; ?>" 
                           data-fancybox="gallery" 
                           data-caption="<?php echo htmlspecialchars($image['title'] . ' - ' . $image['description']); ?>">
                            <img src="<?php echo $imagePath; ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($image['title']); ?>"
                                 loading="lazy">
                        </a>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-center"><?php echo htmlspecialchars($image['title']); ?></h5>
                            <p class="category-text text-center">
                                <?php echo htmlspecialchars($image['category'] ?: 'N/A'); ?>
                            </p>
                            <?php if (!empty($image['description'])): ?>
                                <div class="description-text mt-auto">
                                    <?php echo htmlspecialchars($image['description']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($data['images'])): ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted lead">No images found in the gallery.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.umd.js"></script>
    <script>
        Fancybox.bind("[data-fancybox='gallery']", {
            Toolbar: true,
            Thumbs: { autoStart: true },
        });

        $(document).ready(function() {
            var $grid = $('#gallery').isotope({
                itemSelector: '.gallery-item',
                layoutMode: 'fitRows'
            });

            $('.filter-btn').on('click', function() {
                var filterValue = $(this).attr('data-filter');
                $grid.isotope({ filter: filterValue });
                $('.filter-btn').removeClass('active');
                $(this).addClass('active');
            });
        });
    </script>
</body>
</html>