<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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
// Secure session check
if (!isset($_SESSION['staff_id']) || !is_numeric($_SESSION['staff_id'])) {
    header("Location: ../index.php");
    exit;
}

// Sanitize session variables
$staff_username = htmlspecialchars(strip_tags($_SESSION['lastname'] ?? 'Staff'));
$staff_role = htmlspecialchars(strip_tags($_SESSION['role'] ?? 'staff'));
$current_page = basename($_SERVER['PHP_SELF']);

// Match database enum
$valid_roles = ['trainer', 'manager'];
$staff_role = in_array(strtolower($staff_role), $valid_roles) ? strtolower($staff_role) : 'staff';

// Menu configuration
$menu_items = [
    'all' => [
        0 => ['name' => 'Dashboard', 'file' => 'dashboard.php', 'icon' => 'bi-house'],
        1 => ['name' => 'Members', 'file' => 'members.php', 'icon' => 'bi-people']
    ],
    'manager' => [
        0 => ['name' => 'Staff Man.', 'file' => 'staff.php', 'icon' => 'bi-person-gear'],
        1 => ['name' => 'Renewal', 'file' => 'membership_request.php', 'icon' => 'bi-arrow-repeat'],
        2 => ['name' => 'Equipment', 'file' => 'equipment.php', 'icon' => 'bi-tools'],
        3 => ['name' => 'Payments', 'file' => 'payments.php', 'icon' => 'bi-cash'],
        4 => ['name' => 'Attendance', 'file' => 'attendance.php', 'icon' => 'bi-person-check'],
        5 => ['name' => 'Announcement', 'file' => 'announcements.php', 'icon' => 'bi-megaphone']
    ],
    'trainer' => [
        0 => ['name' => 'Progress', 'file' => 'progress.php', 'icon' => 'bi-graph-up'],
    ]
];

function generateNavLinks(string $role, array $menu_items, string $current_page): void {
    $links = $menu_items['all'] ?? [];
    if (isset($menu_items[$role])) {
        $links = array_merge($links, $menu_items[$role]);
    }
    
    foreach ($links as $item) {
        $active = ($current_page === $item['file']) ? 'active' : '';
        $safe_file = htmlspecialchars($item['file']);
        $safe_name = htmlspecialchars($item['name']);
        $safe_icon = htmlspecialchars($item['icon']);
        
        echo "<li class='nav-item'>";
        echo "<a class='nav-link $active role-$role' href='$safe_file'>";
        echo "<i class='$safe_icon me-2'></i>$safe_name";
        echo "</a>";
        echo "</li>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Gym Management System</title>
    <!-- Updated to Bootstrap 5.3.2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
          integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN"
          crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          integrity="sha384-tViUnnbYAV00FLIhhi3v/dWt3JxwJsTWB5QFE/o1MBeTfMzURQrgabCa1D84nTs"
          crossorigin="anonymous">
          <style>
    :root {
        --primary-accent: #FFBD59;    /* Main accent color */
        --matte-black: #121212;       /* Dark background elements */
        --matte-white: #F8F8F8;       /* Light background elements */
        --text-primary: #121212;      /* Primary text color */
        --text-secondary: #4A4A4A;    /* Secondary text color */
        --manager-color: #007bff;     /* Manager role color */
        --trainer-color: #28a745;     /* Trainer role color */
        --staff-color: #6c757d;       /* Default staff color */
        --shadow-color: rgba(18, 18, 18, 0.15); /* Subtle shadow */
    }

    /* Base body styling */
    body {
        background-color: var(--matte-white);
        color: var(--text-primary);
        font-family: 'Arial', sans-serif;
    }

    /* Navbar styling */
    .navbar {
        background-color: var(--matte-black);
        box-shadow: 0 4px 6px var(--shadow-color);
        padding: 0.75rem 1rem;
    }

    .navbar-brand {
        color: var(--primary-accent) !important;
        font-weight: 700;
        font-size: 1.5rem;
        transition: color 0.3s ease;
    }

    .navbar-brand:hover {
        color: #fff !important;
    }

    /* Navigation links */
    .nav-link {
        color: var(--matte-white);
        padding: 0.75rem 1.25rem;
        margin: 0 0.25rem;
        border-radius: 6px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .nav-link:hover {
        background-color: rgba(255, 189, 89, 0.2); /* Subtle accent hover */
        color: #fff;
    }

    .nav-link.active {
        background-color: var(--primary-accent);
        color: var(--matte-black);
        font-weight: 600;
    }

    /* Role-specific styling */
    .role-badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
        border-radius: 12px;
        color: #fff;
    }

    .bg-role-manager { 
        background-color: var(--manager-color); 
    }
    .bg-role-trainer { 
        background-color: var(--trainer-color); 
    }
    .bg-role-staff { 
        background-color: var(--staff-color); 
    }

    /* Dropdown menu */
    .dropdown-menu {
        background-color: var(--matte-white);
        border: none;
        box-shadow: 0 6px 12px var(--shadow-color);
        border-radius: 6px;
        margin-top: 0.5rem;
    }

    .dropdown-item {
        color: var(--text-primary);
        padding: 0.5rem 1.25rem;
        transition: all 0.3s ease;
    }

    .dropdown-item:hover {
        background-color: var(--primary-accent);
        color: var(--matte-black);
    }

    .dropdown-divider {
        border-color: rgba(18, 18, 18, 0.1);
    }

    /* Toggler icon for mobile */
    .navbar-toggler-icon {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='%23FFBD59' stroke-width='2' stroke-linecap='round' stroke-miterlimit='10' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
    }

    .navbar-toggler {
        border: 1px solid var(--primary-accent);
    }

    /* Responsive adjustments */
    @media (max-width: 991.98px) {
        .navbar-nav {
            padding: 1rem;
            background-color: var(--matte-black);
        }
        
        .nav-link {
            padding: 0.75rem 1rem;
            margin: 0.25rem 0;
        }
        
        .dropdown-menu {
            background-color: rgba(255, 255, 255, 0.95);
            width: 100%;
        }
    }

    /* Additional utility classes */
    .text-danger {
        color: #dc3545 !important;
    }

    .me-2 {
        margin-right: 0.5rem !important;
    }
</style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="fas fa-dumbbell"></i> SRMGYM
            </a>
            <button class="navbar-toggler" type="button" 
                    data-bs-toggle="collapse" 
                    data-bs-target="#navbarNav"
                    aria-controls="navbarNav" 
                    aria-expanded="false" 
                    aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <?php generateNavLinks($staff_role, $menu_items, $current_page); ?>
                </ul>

                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" 
                           id="staffDropdown" 
                           role="button" 
                           data-bs-toggle="dropdown" 
                           aria-expanded="false">
                            <i class="bi bi-person-circle me-2"></i>
                            <?= htmlspecialchars($staff_username) ?>
                            <span class="role-badge badge bg-role-<?= $staff_role ?>">
                                <?= ucfirst($staff_role) ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="staffDropdown">
                            <li>
                                <a class="dropdown-item" href="profile.php">
                                    <i class="bi bi-person me-2"></i>Profile
                                </a>
                            </li>
                            <?php if ($staff_role === 'manager'): ?>
                                <li>
                                    <a class="dropdown-item" href="settings.php">
                                        <i class="bi bi-gear me-2"></i>Settings
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="attendance_history.php">
                                    <i class="bi bi-clock-history me-2"></i>Attendance History
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item text-danger" href="logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Updated to Bootstrap 5.3.2 -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL"
            crossorigin="anonymous"></script>
</body>
</html>