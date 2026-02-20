<?php
session_start();
include 'db.php';

// Enable error reporting for debugging (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Verify db.php inclusion
if (!file_exists('db.php') || !isset($pdo)) {
    die("Database configuration error. Check db.php file.");
}

// Generate CSRF token if not set
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Rate limiting
$ip = $_SERVER['REMOTE_ADDR'];
$submission_key = "submissions_$ip";
if (!isset($_SESSION[$submission_key])) {
    $_SESSION[$submission_key] = ['count' => 0, 'reset' => time() + 3600];
}
if ($_SESSION[$submission_key]['count'] >= 5 && time() < $_SESSION[$submission_key]['reset']) {
    die("Too many submissions. Please try again later.");
}

// Initialize variables
$success = '';
$errors = [];
$field_errors = [];
$slides = $whyUsItems = $testimonies = $settings = $services = $plans = $faqs = [];

// Fetch data function with caching
function fetchData($pdo, $query, $params = [], $cache_key = null) {
    if ($cache_key && isset($_SESSION[$cache_key])) {
        return $_SESSION[$cache_key];
    }
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($cache_key) {
            $_SESSION[$cache_key] = $result;
        }
        return $result;
    } catch (PDOException $e) {
        error_log("Database query error: " . $e->getMessage());
        return [];
    }
}

// Handle AJAX requests
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    try {
        // Determine what data to fetch based on request
        $requestedData = $_GET['data'] ?? '';
        $response = [];
        
        switch ($requestedData) {
            case 'testimonials':
                $response['testimonials'] = fetchData($pdo, 
                    "SELECT * FROM testimonials WHERE status = 'approved' ORDER BY created_at DESC");
                break;
                
            case 'plans':
                $response['plans'] = fetchData($pdo, 
                    "SELECT * FROM landing_membership_plans WHERE status = 'active' ORDER BY id ASC");
                break;
                
            case 'services':
                $response['services'] = fetchData($pdo, 
                    "SELECT * FROM service ORDER BY id ASC");
                break;
                
            case 'faqs':
                $response['faqs'] = fetchData($pdo, 
                    "SELECT * FROM faqs ORDER BY created_at DESC");
                break;
                
            default:
                $response['error'] = 'Invalid data request';
        }
        
        echo json_encode($response);
        exit;
        
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

// Fetch initial data
$slides = fetchData($pdo, "SELECT * FROM hero_carousel ORDER BY id ASC", [], 'cache_slides');
$whyUsItems = fetchData($pdo, "SELECT * FROM why_us ORDER BY id ASC", [], 'cache_why_us');
$testimonies = fetchData($pdo, "SELECT customer_name, message, rating, COALESCE(image, 'default-user.png') AS image FROM testimonies ORDER BY created_at DESC", [], 'cache_testimonies');
$settings = fetchData($pdo, "SELECT * FROM site_settings LIMIT 1", [], 'cache_settings')[0] ?? [];
$services = fetchData($pdo, "SELECT * FROM service ORDER BY id ASC", [], 'cache_services');
$plans = fetchData($pdo, "SELECT * FROM landing_membership_plans WHERE status = 'active' ORDER BY id ASC", [], 'cache_plans');
$faqs = fetchData($pdo, "SELECT * FROM faqs ORDER BY created_at DESC", [], 'cache_faqs');

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $form_data = $_POST;

    // CSRF check
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Security error: Invalid CSRF token.";
    } else {
        // Sanitize inputs
        $name = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING));
        $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
        $subject = trim(filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING));
        $message = trim(filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING));

        // Validation
        if (empty($name) || strlen($name) < 3 || strlen($name) > 100) {
            $field_errors['name'] = "Name must be between 3 and 100 characters.";
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@gmail\.com$/i', $email)) {
            $field_errors['email'] = "A valid Gmail address is required.";
        }
        if (empty($subject) || strlen($subject) > 255) {
            $field_errors['subject'] = "Subject is required and must not exceed 255 characters.";
        }
        if (empty($message) || strlen($message) < 10 || strlen($message) > 1000) {
            $field_errors['message'] = "Message must be between 10 and 1000 characters.";
        }

        if (empty($field_errors)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO contact_us (name, email, subject, message, created_at) 
                                     VALUES (:name, :email, :subject, :message, NOW())");
                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':subject' => $subject,
                    ':message' => $message
                ]);

                $_SESSION[$submission_key]['count']++;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['success'] = "Message sent successfully! We'll get back to you soon.";
                
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    echo json_encode(['success' => $_SESSION['success']]);
                    exit;
                } else {
                    header("Location: " . $_SERVER['PHP_SELF'] . "#contact");
                    exit;
                }
            } catch (PDOException $e) {
                $errors[] = "Failed to send message. Please try again later.";
                error_log("Contact form error: " . $e->getMessage() . " | Name: $name | Email: $email");
                
                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    echo json_encode(['errors' => $errors]);
                    exit;
                }
            }
        } elseif (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            echo json_encode(['field_errors' => $field_errors]);
            exit;
        }
    }

    if (!empty($errors) || !empty($field_errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['field_errors'] = $field_errors;
        $_SESSION['form_data'] = $form_data;
        
        if (!(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            header("Location: " . $_SERVER['PHP_SELF'] . "#contact");
            exit;
        }
    }
}

// Display feedback
$success = $_SESSION['success'] ?? '';
$errors = $_SESSION['errors'] ?? [];
$field_errors = $_SESSION['field_errors'] ?? [];
$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['success'], $_SESSION['errors'], $_SESSION['field_errors'], $_SESSION['form_data']);

// Fetch testimonials
$testimonials = fetchData($pdo, "SELECT * FROM testimonials WHERE status = 'approved' ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($settings['site_description'] ?? 'Gym Management System') ?>">
    <title><?= htmlspecialchars($settings['site_name'] ?? 'Gym Management System') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/img/favlogo.png">
    <link rel="stylesheet" href="assets/index_style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand" href="#heroCarousel">
                <img src="assets/img/Gymlogoin.png" alt="Logo" height="70" width="70">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="gallery.php">Gallery</a></li>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link btn btn-warning text-dark ms-2" href="register.php">Sign Up</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Carousel -->
    <section id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-inner">
            <?php foreach ($slides as $index => $slide): ?>
                <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                    <img src="<?= htmlspecialchars($slide['image']) ?>" class="d-block w-100" alt="<?= htmlspecialchars($slide['title']) ?>" loading="lazy">
                    <div class="carousel-overlay"></div>
                    <div class="carousel-caption">
                        <h1 class="display-4"><?= htmlspecialchars($slide['title']) ?></h1>
                        <p class="lead"><?= htmlspecialchars($slide['subtitle']) ?></p>
                        <?php if (!empty($slide['button_link']) && !empty($slide['button_text'])): ?>
                            <a href="<?= htmlspecialchars($slide['button_link']) ?>" class="btn btn-primary btn-lg"><?= htmlspecialchars($slide['button_text']) ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </section>

    <!-- About Section -->
    <section id="about" class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center mb-4">About Us</h2>
            <p class="lead text-center"><?= nl2br(htmlspecialchars($settings['about_us'] ?? 'Learn more about our mission and values.')) ?></p>
        </div>
    </section>

    <!-- Membership Plans Section -->
    <section id="plans" class="container py-5">
        <h2 class="section-title text-center mb-4">Membership Plans</h2>
        <div class="row justify-content-center" id="plans-container">
            <?php foreach ($plans as $plan): ?>
                <div class="col-md-4 mb-4">
                    <div class="card text-center border-primary h-100">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-0"><?= htmlspecialchars($plan['plan_name']) ?></h4>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h2 class="text-primary">Php <?= number_format($plan['price'], 2) ?></h2>
                            <ul class="list-unstyled text-start flex-grow-1">
                                <?php foreach (explode(',', $plan['description']) as $feature): ?>
                                    <li>✔ <?= htmlspecialchars(trim($feature)) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <a href="register.php?plan_id=<?= urlencode($plan['id']) ?>" class="btn btn-primary mt-auto">Choose Plan</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Why Us Section -->
    <section id="why-us" class="py-5">
        <div class="container">
            <h2 class="section-title text-center mb-4">Why Choose Us?</h2>
            <div class="row">
                <?php foreach ($whyUsItems as $item): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card p-4 shadow text-center h-100">
                            <i class="<?= htmlspecialchars($item['icon']) ?> fa-3x mb-3 text-primary"></i>
                            <h4 class="fw-bold"><?= htmlspecialchars($item['title']) ?></h4>
                            <p class="text-muted"><?= nl2br(htmlspecialchars($item['description'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials py-5" id="testimonials">
        <div class="container">
            <h2 class="text-center mb-4">What Our Members Say</h2>
            <div id="testimonialCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner" id="testimonials-container">
                    <?php foreach ($testimonials as $index => $testimonial): ?>
                        <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                            <div class="text-center p-4">
                                <div class="testimonial-content">
                                    <?php if ($testimonial['image']): ?>
                                        <img src="uploads/<?= htmlspecialchars($testimonial['image']) ?>" 
                                             class="rounded-circle mb-3" 
                                             width="100" 
                                             height="100" 
                                             alt="<?= htmlspecialchars("{$testimonial['firstname']} {$testimonial['lastname']}") ?>" 
                                             loading="lazy">
                                    <?php endif; ?>
                                    <h5 class="fw-bold"><?= htmlspecialchars("{$testimonial['firstname']} {$testimonial['lastname']} {$testimonial['generation_title']}") ?></h5>
                                    <p class="testimonial-text"><?= nl2br(htmlspecialchars($testimonial['text'])) ?></p>
                                    <div class="rating"><?= str_repeat('⭐', $testimonial['star']) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#testimonialCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#testimonialCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="py-5">
        <div class="container">
            <h2 class="section-title text-center mb-4">Our Services</h2>
            <div class="row" id="services-container">
                <?php foreach ($services as $service): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card shadow h-100">
                            <img src="uploads/<?= htmlspecialchars($service['ufile'] ?? 'default-service.jpg') ?>" 
                                 class="card-img-top" 
                                 alt="<?= htmlspecialchars($service['service_title'] ?? 'Service Image') ?>" 
                                 style="height: 400px; object-fit: cover;" 
                                 loading="lazy">
                            <div class="card-body">
                                <h4 class="card-title"><?= htmlspecialchars($service['service_title'] ?? 'Untitled Service') ?></h4>
                                <p class="card-text text-muted"><?= nl2br(htmlspecialchars($service['service_desc'] ?? 'No description available.')) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FAQs -->
    <section id="faqs" class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center mb-4">Frequently Asked Questions</h2>
            <div class="accordion" id="faqAccordion">
                <?php foreach ($faqs as $index => $faq): ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="heading<?= $index ?>">
                            <button class="accordion-button <?= $index === 0 ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $index ?>" aria-expanded="<?= $index === 0 ? 'true' : 'false' ?>" aria-controls="collapse<?= $index ?>">
                                <?= htmlspecialchars($faq['question']) ?>
                            </button>
                        </h2>
                        <div id="collapse<?= $index ?>" class="accordion-collapse collapse <?= $index === 0 ? 'show' : '' ?>" aria-labelledby="heading<?= $index ?>" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <?= nl2br(htmlspecialchars($faq['answer'])) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-5">
        <div class="container">
            <h2 class="section-title text-center mb-4">Contact Us</h2>
            <div class="row">
                <div class="col-md-6 mb-4">
                    <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>#contact" id="contactForm" class="p-4 bg-light rounded shadow-sm">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                        <div id="form-messages">
                            <?php if ($success): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <?= htmlspecialchars($success) ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <?php foreach ($errors as $err): ?>
                                        <p class="mb-0"><?= htmlspecialchars($err) ?></p>
                                    <?php endforeach; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" class="form-control <?= isset($field_errors['name']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($form_data['name'] ?? '') ?>" required>
                            <div class="invalid-feedback" id="name-error"><?= htmlspecialchars($field_errors['name'] ?? '') ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" class="form-control <?= isset($field_errors['email']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($form_data['email'] ?? '') ?>" required>
                            <div class="invalid-feedback" id="email-error"><?= htmlspecialchars($field_errors['email'] ?? '') ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                            <input type="text" id="subject" name="subject" class="form-control <?= isset($field_errors['subject']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($form_data['subject'] ?? '') ?>" required>
                            <div class="invalid-feedback" id="subject-error"><?= htmlspecialchars($field_errors['subject'] ?? '') ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                            <textarea id="message" name="message" class="form-control <?= isset($field_errors['message']) ? 'is-invalid' : '' ?>" rows="5" required><?= htmlspecialchars($form_data['message'] ?? '') ?></textarea>
                            <div class="invalid-feedback" id="message-error"><?= htmlspecialchars($field_errors['message'] ?? '') ?></div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Send Message</button>
                    </form>
                </div>
                <div class="col-md-6">
                    <h4 class="mb-3">Our Location</h4>
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3856.510619549803!2d120.24901307408541!3d14.85269917085692!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3396710061fd2733%3A0x328f880ec92e5c3e!2sNGL%20HUB%20%7C%20SRM%20FITNESS%20GYM!5e0!3m2!1sen!2sph!4v1741828233069!5m2!1sen!2sph"
                            width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    <div class="mt-3">
                        <p><strong>Address:</strong> <?= htmlspecialchars($settings['address'] ?? 'N/A') ?></p>
                        <p><strong>Phone:</strong> <?= htmlspecialchars($settings['contact_phone'] ?? 'N/A') ?></p>
                        <p><strong>Email:</strong> <a href="mailto:<?= htmlspecialchars($settings['contact_email'] ?? '') ?>" class="text-primary"><?= htmlspecialchars($settings['contact_email'] ?? 'N/A') ?></a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-4 bg-dark text-light">
        <div class="container text-center">
            <p>© <?= date("Y") ?> <?= htmlspecialchars($settings['site_name'] ?? 'Gym Management System') ?>. All Rights Reserved.</p>
            <p>
                <a href="mailto:<?= htmlspecialchars($settings['contact_email'] ?? '') ?>" class="text-light"><?= htmlspecialchars($settings['contact_email'] ?? 'N/A') ?></a>
                | <?= htmlspecialchars($settings['contact_phone'] ?? 'N/A') ?>
            </p>
            <div class="mt-2">
                <a href="<?= htmlspecialchars($settings['facebook'] ?? '#') ?>" class="text-light mx-2"><i class="fab fa-facebook"></i></a>
                <a href="<?= htmlspecialchars($settings['twitter'] ?? '#') ?>" class="text-light mx-2"><i class="fab fa-twitter"></i></a>
                <a href="<?= htmlspecialchars($settings['instagram'] ?? '#') ?>" class="text-light mx-2"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        // AJAX form submission
        $('#contactForm').on('submit', function(e) {
            e.preventDefault();
            
            // Clear previous errors
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            $('#form-messages').empty();
            
            // Validate form
            let isValid = true;
            const name = $('#name').val().trim();
            const email = $('#email').val().trim();
            const subject = $('#subject').val().trim();
            const message = $('#message').val().trim();
            
            if (name.length < 3 || name.length > 100) {
                $('#name').addClass('is-invalid');
                $('#name-error').text('Name must be between 3 and 100 characters.');
                isValid = false;
            }
            
            if (!email.match(/^[^\s@]+@gmail\.com$/i)) {
                $('#email').addClass('is-invalid');
                $('#email-error').text('A valid Gmail address is required.');
                isValid = false;
            }
            
            if (subject.length === 0 || subject.length > 255) {
                $('#subject').addClass('is-invalid');
                $('#subject-error').text('Subject is required and must not exceed 255 characters.');
                isValid = false;
            }
            
            if (message.length < 10 || message.length > 1000) {
                $('#message').addClass('is-invalid');
                $('#message-error').text('Message must be between 10 and 1000 characters.');
                isValid = false;
            }
            
            if (!isValid) return false;
            
            // Submit form via AJAX
            $.ajax({
                type: 'POST',
                url: $(this).attr('action'),
                data: $(this).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#form-messages').html(
                            '<div class="alert alert-success alert-dismissible fade show" role="alert">' +
                            response.success +
                            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>'
                        );
                        $('#contactForm')[0].reset();
                    } else if (response.errors) {
                        let errorHtml = '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
                        response.errors.forEach(error => {
                            errorHtml += '<p class="mb-0">' + error + '</p>';
                        });
                        errorHtml += '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
                        $('#form-messages').html(errorHtml);
                    } else if (response.field_errors) {
                        for (const field in response.field_errors) {
                            $('#' + field).addClass('is-invalid');
                            $('#' + field + '-error').text(response.field_errors[field]);
                        }
                    }
                },
                error: function(xhr, status, error) {
                    $('#form-messages').html(
                        '<div class="alert alert-danger alert-dismissible fade show" role="alert">' +
                        'An error occurred. Please try again.' +
                        '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>'
                    );
                }
            });
        });
        
        // Function to update content via AJAX
        function updateContent(dataType, containerId) {
            $.ajax({
                url: window.location.href,
                data: { data: dataType },
                dataType: 'json',
                success: function(response) {
                    if (response[dataType]) {
                        let html = '';
                        
                        if (dataType === 'testimonials') {
                            response.testimonials.forEach((testimonial, index) => {
                                html += `
                                    <div class="carousel-item ${index === 0 ? 'active' : ''}">
                                        <div class="text-center p-4">
                                            <div class="testimonial-content">
                                                ${testimonial.image ? `
                                                    <img src="uploads/${testimonial.image}" 
                                                         class="rounded-circle mb-3" 
                                                         width="100" 
                                                         height="100" 
                                                         alt="${testimonial.firstname} ${testimonial.lastname}" 
                                                         loading="lazy">
                                                ` : ''}
                                                <h5 class="fw-bold">${testimonial.firstname} ${testimonial.lastname} ${testimonial.generation_title || ''}</h5>
                                                <p class="testimonial-text">${testimonial.text.replace(/\n/g, '<br>')}</p>
                                                <div class="rating">${'⭐'.repeat(testimonial.star)}</div>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                            
                            $('#testimonials-container').html(html);
                            if (response.testimonials.length > 0) {
                                $('#testimonials-container .carousel-item:first').addClass('active');
                            }
                        }
                        else if (dataType === 'plans') {
                            response.plans.forEach(plan => {
                                const features = plan.description.split(',').map(f => f.trim());
                                html += `
                                    <div class="col-md-4 mb-4">
                                        <div class="card text-center border-primary h-100">
                                            <div class="card-header bg-primary text-white">
                                                <h4 class="mb-0">${plan.plan_name}</h4>
                                            </div>
                                            <div class="card-body d-flex flex-column">
                                                <h2 class="text-primary">Php ${parseFloat(plan.price).toFixed(2)}</h2>
                                                <ul class="list-unstyled text-start flex-grow-1">
                                                    ${features.map(feature => `<li>✔ ${feature}</li>`).join('')}
                                                </ul>
                                                <a href="register.php?plan_id=${plan.id}" class="btn btn-primary mt-auto">Choose Plan</a>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                            
                            $('#plans-container').html(html);
                        }
                        else if (dataType === 'services') {
                            response.services.forEach(service => {
                                html += `
                                    <div class="col-md-4 mb-4">
                                        <div class="card shadow h-100">
                                            <img src="uploads/${service.ufile || 'default-service.jpg'}" 
                                                 class="card-img-top" 
                                                 alt="${service.service_title || 'Service Image'}" 
                                                 style="height: 400px; object-fit: cover;" 
                                                 loading="lazy">
                                            <div class="card-body">
                                                <h4 class="card-title">${service.service_title || 'Untitled Service'}</h4>
                                                <p class="card-text text-muted">${(service.service_desc || 'No description available.').replace(/\n/g, '<br>')}</p>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                            
                            $('#services-container').html(html);
                        }
                        else if (dataType === 'faqs') {
                            response.faqs.forEach((faq, index) => {
                                html += `
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="heading${index}">
                                            <button class="accordion-button ${index === 0 ? '' : 'collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse${index}" aria-expanded="${index === 0 ? 'true' : 'false'}" aria-controls="collapse${index}">
                                                ${faq.question}
                                            </button>
                                        </h2>
                                        <div id="collapse${index}" class="accordion-collapse collapse ${index === 0 ? 'show' : ''}" aria-labelledby="heading${index}" data-bs-parent="#faqAccordion">
                                            <div class="accordion-body">
                                                ${faq.answer.replace(/\n/g, '<br>')}
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                            
                            $('#faqAccordion').html(html);
                        }
                    }
                },
                error: function(xhr, status, error) {
                    console.error(`Error fetching ${dataType}:`, error);
                }
            });
        }
        
        // Periodically update content (every 30 seconds)
        setInterval(function() {
            updateContent('testimonials', 'testimonials-container');
            updateContent('plans', 'plans-container');
            updateContent('services', 'services-container');
            updateContent('faqs', 'faqAccordion');
        }, 30000);
    });
    </script>
</body>
</html>