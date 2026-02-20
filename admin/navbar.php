<?php
// Session timeout in seconds (5 minutes)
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

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}
$admin_id = $_SESSION['admin_id'];
try {
    $stmt = $pdo->prepare("SELECT firstname FROM admin WHERE id = ?");
    $stmt->execute([$admin_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);
    $admin_name = htmlspecialchars($member['firstname'] ?? 'admin');
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $admin_name = 'Admin'; // Fallback
}
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SRMGYM Management System</title>
    <!-- Updated to Bootstrap 5.3.2 with integrity check -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" 
          integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" 
          crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <style>
        /* Navbar Styling */
        .navbar {
            background-color: #FFBD59 !important;
            padding: 15px 20px;
            box-shadow: 0 2px 10px rgba(45, 45, 45, 0.2);
            position: sticky;
            top: 0;
            z-index: 1030;
            border-bottom: 2px solid rgba(45, 45, 45, 0.1);
        }

        /* Navbar Brand */
        .navbar-brand {
            color: #2D2D2D !important;
            font-weight: 700;
            font-size: 1.5rem;
            letter-spacing: 1px;
            transition: color 0.3s ease, transform 0.2s ease;
            text-transform: uppercase;
        }

        .navbar-brand:hover {
            color: #FFFFFF !important;
            transform: scale(1.05);
        }

        .navbar-brand i {
            margin-right: 8px;
            transition: transform 0.3s ease;
        }

        .navbar-brand:hover i {
            transform: rotate(20deg);
        }

        /* Navbar Toggler */
        .navbar-toggler {
            border-color: #2D2D2D;
            transition: border-color 0.3s ease;
        }

        .navbar-toggler:hover {
            border-color: #FFFFFF;
        }

        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='%232D2D2D' stroke-width='2' stroke-linecap='round' stroke-miterlimit='10' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
            transition: transform 0.3s ease;
        }

        .navbar-toggler:hover .navbar-toggler-icon {
            transform: scale(1.1);
        }

        /* Nav Links */
        .nav-link {
            color: #2D2D2D !important;
            font-weight: 500;
            padding: 10px 15px !important;
            transition: all 0.3s ease;
            position: relative;
            border-radius: 4px;
        }

        .nav-link:hover {
            color: #FFFFFF !important;
            background-color: rgba(45, 45, 45, 0.1);
        }

        .nav-link.active {
            color: #FFFFFF !important;
            border-bottom: 2px solid #2D2D2D;
            background-color: rgba(45, 45, 45, 0.15);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 50%;
            background-color: #FFFFFF;
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .nav-link:hover::after {
            width: 50%;
        }

        /* Dropdown Menu */
        .dropdown-menu {
            background-color: #FFBD59;
            border: 1px solid #2D2D2D;
            border-radius: 5px;
            margin-top: 5px;
            box-shadow: 0 4px 15px rgba(45, 45, 45, 0.2);
            padding: 0;
        }

        .dropdown-item {
            color: #2D2D2D;
            padding: 8px 20px;
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(45, 45, 45, 0.1);
        }

        .dropdown-item:hover {
            background-color: #2D2D2D;
            color: #FFFFFF;
            padding-left: 25px;
        }

        .dropdown-item.active {
            background-color: #2D2D2D;
            color: #FFFFFF;
            font-weight: 600;
        }

        .dropdown-item:last-child {
            border-bottom: none;
        }

        /* Icons in Nav */
        .nav-link i,
        .dropdown-item i {
            margin-right: 8px;
            transition: transform 0.3s ease;
        }

        .nav-link:hover i,
        .dropdown-item:hover i {
            transform: translateX(3px);
        }

        /* Admin Dropdown */
        .navbar-nav .dropdown-menu-end {
            right: 0;
            left: auto;
            min-width: 180px;
        }

        /* Logout specific styling */
        .dropdown-item.text-danger {
            color: #FF6B6B !important;
            font-weight: 600;
        }

        .dropdown-item.text-danger:hover {
            background-color: #FF6B6B;
            color: #FFFFFF !important;
            padding-left: 25px;
        }

        /* Responsive Adjustments */
        @media (max-width: 991px) {
            .navbar-collapse {
                background-color: #FFBD59;
                padding: 15px;
                margin-top: 10px;
                border-radius: 5px;
                box-shadow: 0 4px 15px rgba(45, 45, 45, 0.2);
            }
            
            .nav-link {
                padding: 10px 20px !important;
                margin: 2px 0;
            }
            
            .dropdown-menu {
                background-color: #FFBD59;
                border: none;
                width: 100%;
            }
        }

        @media (max-width: 576px) {
            .navbar-brand {
                font-size: 1.2rem;
            }
            
            .nav-link {
                font-size: 0.9rem;
            }
            
            .navbar {
                padding: 10px 15px;
            }
        }

        /* Animation for Dropdown */
        .dropdown-menu {
            animation: fadeIn 0.3s ease-out;
            transform-origin: top center;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php"><i class="fas fa-dumbbell"></i> SRMGYM</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>" href="dashboard.php">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                </li>

                <!-- Membership Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="membershipDropdown" role="button" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-users"></i> Membership
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item <?= ($current_page == 'members.php') ? 'active' : '' ?>" href="members.php"><i class="fas fa-user-friends"></i> Members</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'membership_request.php') ? 'active' : '' ?>" href="membership_request.php"><i class="fas fa-sync-alt"></i> Requests</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'plans.php') ? 'active' : '' ?>" href="plans.php"><i class="fas fa-list"></i> Plans</a></li>
                    </ul>
                </li>

                <!-- Management Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="managementDropdown" role="button" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-cogs"></i> Management
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item <?= ($current_page == 'staff.php') ? 'active' : '' ?>" href="staff.php"><i class="fas fa-user-tie"></i> Staff</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'equipment.php') ? 'active' : '' ?>" href="equipment.php"><i class="fas fa-tools"></i> Equipment</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'attendance.php') ? 'active' : '' ?>" href="attendance.php"><i class="fas fa-user-check"></i> Attendance</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'progress.php') ? 'active' : '' ?>" href="progress.php"><i class="fas fa-chart-line"></i> Progress</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'announcements.php') ? 'active' : '' ?>" href="announcements.php"><i class="fas fa-bullhorn"></i> Announcement</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'backup.php') ? 'active' : '' ?>" href="backup.php"><i class="fas fa-hdd"></i>Backup</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'activity_logs.php') ? 'active' : '' ?>" href="activity_logs.php"><i class="fas fa-shield-alt"></i>Activity Logs</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'manage_user.php') ? 'active' : '' ?>" href="manage_user.php"><i class="fa-solid fa-users"></i>Manage Users</a></li>                  
                    </ul>
                </li>

                <!-- Reports Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="reportsDropdown" role="button" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-file-alt"></i> Reports
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item <?= ($current_page == 'reports.php') ? 'active' : '' ?>" href="reports.php"><i class="fas fa-file"></i> General Reports</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'payments.php') ? 'active' : '' ?>" href="payments.php"><i class="fas fa-credit-card"></i> Payments</a></li>
                        
                    </ul>
                </li>

                <!-- Content Management Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="contentManageDropdown" role="button" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-edit"></i> Content Management
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item <?= ($current_page == 'hero_manage.php') ? 'active' : '' ?>" href="hero_manage.php"><i class="fas fa-image"></i> Hero Section</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'why_us.php') ? 'active' : '' ?>" href="why_us.php"><i class="fas fa-info-circle"></i> Why Us</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'site_settings.php') ? 'active' : '' ?>" href="site_settings.php"><i class="fas fa-cogs"></i> Site Settings</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'contact_messages.php') ? 'active' : '' ?>" href="contact_messages.php"><i class="fas fa-envelope"></i> Contact Messages</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'admin_testimonies.php') ? 'active' : '' ?>" href="admin_testimonies.php"><i class="fas fa-comment-dots"></i> Manage Testimonials</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'admin_faqs.php') ? 'active' : '' ?>" href="admin_faqs.php"><i class="fas fa-question-circle"></i> Manage FAQs</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'landing_page_plans.php') ? 'active' : '' ?>" href="landing_page_plans.php"><i class="fas fa-list-alt"></i> Manage Plans</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'manage_service.php') ? 'active' : '' ?>" href="manage_service.php"><i class="fas fa-concierge-bell"></i> Manage Services</a></li>
                        <li><a class="dropdown-item <?= ($current_page == 'admin_gallery.php') ? 'active' : '' ?>" href="admin_gallery.php"><i class="fas fa-images"></i> Manage Gallery</a></li>
                    </ul>
                </li>
            </ul>

            <!-- Admin Dropdown -->
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle"></i> Admin <?= $admin_name ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Updated to Bootstrap 5.3.2 with integrity check -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" 
        integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" 
        crossorigin="anonymous"></script>
</body>
</html>