<?php
define('SESSION_TIMEOUT', 300);

// Function to check session timeout
function checkSessionTimeout() {
    if (isset($_SESSION['last_activity']) && 
        (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        // Session expired
        session_unset();
        session_destroy();
        header("Location: login.php?timeout=1");
        exit();
    }
    // Update last activity time
    $_SESSION['last_activity'] = time();
    return true;
}

// Check if member is logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}

require_once '../db.php'; // Database connection

// Fetch member details with error handling
$member_id = $_SESSION['member_id'];
try {
    $stmt = $pdo->prepare("SELECT firstname FROM members WHERE id = ?");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);
    $member_name = htmlspecialchars($member['firstname'] ?? 'Member');
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $member_name = 'Member'; // Fallback
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Member Portal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-person-arms-up"></i> Gym Member Portal
            </a>
            <button class="navbar-toggler" 
                    type="button" 
                    data-bs-toggle="collapse" 
                    data-bs-target="#navbarNav" 
                    aria-controls="navbarNav" 
                    aria-expanded="false" 
                    aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php
                    $nav_items = [
                        ['dashboard.php', 'bi-house-door', 'Dashboard'],
                        ['attendance.php', 'bi-list-check', 'Attendance'],
                        ['payments.php', 'bi-credit-card', 'Payments'],
                        ['my_progress.php', '', 'My Progress'],
                        ['my_workout.php', '', 'My Workout'],
                        ['member_testimonial.php', '', 'Member Testimonial']
                    ];

                    foreach ($nav_items as [$page, $icon, $label]) {
                        $active = basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
                        echo "<li class='nav-item'>
                                <a class='nav-link {$active}' href='{$page}'>
                                    " . ($icon ? "<i class='{$icon}'></i> " : '') . "{$label}
                                </a>
                              </li>";
                    }
                    ?>
                </ul>

                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" 
                           href="#" 
                           id="profileDropdown" 
                           role="button" 
                           data-bs-toggle="dropdown" 
                           aria-expanded="false">
                            <i class="bi bi-person"></i> <?= $member_name ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
                            <li><a class="dropdown-item" href="my_profile.php"><i class="bi bi-person-lines-fill"></i> My Profile</a></li>
                            <li><a class="dropdown-item" href="membership.php"><i class="bi bi-award"></i> My Membership</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>