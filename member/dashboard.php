<?php
include 'db.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}

$member_id = $_SESSION['member_id'];
session_regenerate_id(true); // Prevent session fixation

try {
    // Fetch member details
    $stmt = $pdo->prepare("
        SELECT 
            firstname, lastname, email, phone, address, date_of_birth, password,
            COALESCE(status, 'N/A') AS membershipStatus, 
            COALESCE(end_date, NULL) AS membershipEndDate,
            (SELECT COUNT(*) FROM attendance WHERE member_id = m.id AND DATE(checkin_time) = CURDATE()) AS checkedInToday,
            (SELECT COUNT(*) FROM attendance WHERE member_id = m.id) AS totalCheckins,
            (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE member_id = m.id AND status = 'Pending') AS pendingPayments
        FROM members m 
        WHERE id = ?
    ");
    $stmt->execute([$member_id]);
    $memberData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$memberData) {
        die("Member not found.");
    }

    // Membership expiry
    $membershipExpiry = $memberData['membershipEndDate'] ? date("F j, Y", strtotime($memberData['membershipEndDate'])) : "N/A";
    $daysLeft = $memberData['membershipEndDate'] ? floor((strtotime($memberData['membershipEndDate']) - strtotime(date("Y-m-d"))) / (60 * 60 * 24)) : null;

    // Profile completeness check
    $incompleteProfile = empty($memberData['email']) || empty($memberData['phone']) || empty($memberData['address']) || empty($memberData['date_of_birth']);

    // Temporary password check
    $stmt = $pdo->prepare("SELECT temp_password FROM password_resets WHERE email = ? ORDER BY requested_at DESC LIMIT 1");
    $stmt->execute([$memberData['email']]);
    $resetPasswordData = $stmt->fetch(PDO::FETCH_ASSOC);
    $needsPasswordChange = $resetPasswordData && password_verify($resetPasswordData['temp_password'], $memberData['password']);

    // Daily check-ins (last 7 days)
    $stmt = $pdo->prepare("
        SELECT DATE(checkin_time) AS day, COUNT(*) AS total 
        FROM attendance 
        WHERE member_id = ? AND checkin_time >= CURDATE() - INTERVAL 7 DAY 
        GROUP BY day 
        ORDER BY day
    ");
    $stmt->execute([$member_id]);
    $dailyCheckins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Announcements
    $stmt = $pdo->prepare("
        SELECT title, message, date 
        FROM announcements 
        WHERE audience = 'members' AND status = 'published' 
        AND date <= CURDATE()
        ORDER BY date DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $memberAnnouncements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Payment history (last 6 months)
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month, COALESCE(SUM(amount), 0) AS total_amount
        FROM payments 
        WHERE member_id = ? AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY month
        ORDER BY month
    ");
    $stmt->execute([$member_id]);
    $paymentHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Monthly check-ins (current vs previous month)
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(checkin_time, '%Y-%m') AS month, COUNT(*) AS total_checkins
        FROM attendance 
        WHERE member_id = ? AND checkin_time >= DATE_SUB(CURDATE(), INTERVAL 2 MONTH)
        GROUP BY month
        ORDER BY month DESC
        LIMIT 2
    ");
    $stmt->execute([$member_id]);
    $monthlyCheckins = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    die("Something went wrong. Please try again later.");
}

// Prepare JSON data for charts
$checkinLabels = json_encode(array_column($dailyCheckins, 'day'));
$checkinData = json_encode(array_column($dailyCheckins, 'total'));
$paymentLabels = json_encode(array_column($paymentHistory, 'month'));
$paymentData = json_encode(array_column($paymentHistory, 'total_amount'));
$monthlyLabels = json_encode(array_column($monthlyCheckins, 'month'));
$monthlyData = json_encode(array_column($monthlyCheckins, 'total_checkins'));

include 'navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
       :root {
    --primary-color: #ffbd59;    /* Warm yellow-orange for headers and accents */
    --secondary-color: #1a1a1a;  /* Matte black for contrast and backgrounds */
    --success-color: #27ae60;    /* Green retained for positive states */
    --warning-color: #e67e22;    /* Orange retained for cautions */
    --danger-color: #c0392b;     /* Red retained for alerts */
    --light-bg: #f5f5f5;         /* Matte white for background */
    --card-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    --border-radius: 12px;
    --transition: all 0.2s ease;
}

body {
    background: var(--light-bg);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    color: var(--secondary-color); /* Matte black text */
    line-height: 1.5;
    margin: 0;
    padding: 0;
}

.dashboard-container {
    max-width: 1400px;
    margin: 2rem auto;
    padding: 0 1rem;
}

/* Header */
.dashboard-header {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: var(--light-bg); /* Matte white text */
    padding: 2rem;
    border-radius: var(--border-radius);
    text-align: center;
    margin-bottom: 2rem;
    box-shadow: var(--card-shadow);
}

.dashboard-header h1 {
    margin: 0;
    font-size: 1.75rem;
    font-weight: 600;
}

/* Alerts */
.alert {
    border-radius: var(--border-radius);
    padding: 1rem 1.5rem;
    margin-bottom: 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: var(--card-shadow);
    background: var(--light-bg); /* Matte white background */
    animation: slideIn 0.5s ease;
}

.alert strong {
    font-weight: 600;
    color: var(--secondary-color); /* Matte black for emphasis */
}

.alert .btn {
    margin-left: 1rem;
    font-size: 0.9rem;
    padding: 0.4rem 1rem;
    background-color: var(--primary-color); /* Yellow-orange buttons */
    border-color: var(--primary-color);
    color: var(--secondary-color); /* Matte black text */
}

.alert .btn:hover {
    background-color: #e6a94f; /* Slightly darker yellow-orange */
    border-color: #e6a94f;
}

@keyframes slideIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Stat Cards */
.stat-card {
    background: var(--light-bg); /* Matte white */
    border-radius: var(--border-radius);
    padding: 1.5rem;
    text-align: center;
    box-shadow: var(--card-shadow);
    transition: var(--transition);
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
}

.stat-card h5 {
    font-size: 0.9rem;
    color: #666; /* Subtle gray for labels */
    text-transform: uppercase;
    margin-bottom: 0.75rem;
    letter-spacing: 0.5px;
}

.stat-card h3 {
    font-size: 1.5rem;
    font-weight: 600;
    margin: 0;
    color: var(--primary-color); /* Yellow-orange for values */
}

/* General Cards */
.card {
    background: var(--light-bg); /* Matte white */
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    padding: 1.5rem;
    margin-bottom: 2rem;
}

.card h5 {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--secondary-color); /* Matte black */
    margin-bottom: 1rem;
    text-align: center;
}

/* Chart Containers */
.chart-container {
    position: relative;
    height: 300px;
    margin: 1rem 0;
}

/* List Group (Announcements) */
.list-group-item {
    border: none;
    padding: 1rem 0;
    background: var(--light-bg); /* Matte white */
}

.list-group-item h6 {
    font-size: 1.1rem;
    color: var(--primary-color); /* Yellow-orange */
    margin-bottom: 0.5rem;
}

.list-group-item p {
    margin: 0;
    font-size: 0.95rem;
    color: var(--secondary-color); /* Matte black */
}

.list-group-item small {
    display: block;
    margin-top: 0.5rem;
    font-size: 0.85rem;
    color: #888; /* Subtle gray */
}

/* Responsive Design */
@media (max-width: 768px) {
    .dashboard-header {
        padding: 1.5rem;
    }

    .dashboard-header h1 {
        font-size: 1.5rem;
    }

    .alert {
        flex-direction: column;
        text-align: center;
        padding: 1rem;
    }

    .alert .btn {
        margin-left: 0;
        margin-top: 1rem;
    }

    .stat-card {
        padding: 1rem;
    }

    .stat-card h3 {
        font-size: 1.25rem;
    }

    .card {
        padding: 1rem;
    }

    .chart-container {
        height: 250px;
    }
}

@media (max-width: 576px) {
    .dashboard-container {
        padding: 0 0.5rem;
    }

    .dashboard-header {
        padding: 1rem;
    }

    .stat-card h5 {
        font-size: 0.85rem;
    }

    .stat-card h3 {
        font-size: 1.1rem;
    }
}
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <header class="dashboard-header">
            <h1>Member Dashboard</h1>
        </header>

        <!-- Alerts -->
        <?php if ($needsPasswordChange): ?>
            <div class="alert alert-danger">
                <span><strong>Security Alert:</strong> Ensure your account's safety by promptly updating your temporary password.</span>
                <a href="change_password.php" class="btn btn-warning btn-sm">Change Now</a>
            </div>
        <?php endif; ?>

        <?php if ($memberData['checkedInToday'] == 0): ?>
            <div class="alert alert-warning">
                <div>
                    <strong>Reminder:</strong> You haven’t checked in today!<br>
                    <span id="checkinCountdown"></span>
                </div>
                
            </div>
        <?php endif; ?>

        <?php if ($memberData['membershipStatus'] === 'Active' && $daysLeft > 0 && $daysLeft <= 7): ?>
            <div class="alert alert-<?= $daysLeft <= 3 ? 'danger' : 'warning' ?>">
                <div>
                    <strong>Heads Up, <?= htmlspecialchars($memberData['firstname']) ?>!</strong>
                    Membership expires in <strong><?= $daysLeft ?> days</strong> on <?= date("F j, Y", strtotime($memberData['membershipEndDate'])) ?>.<br>
                    <span id="countdown"></span>
                </div>
                <a href="renew_membership.php" class="btn btn-outline-<?= $daysLeft <= 3 ? 'danger' : 'warning' ?> btn-sm">Renew Now</a>
            </div>
        <?php endif; ?>

        <?php if ($incompleteProfile): ?>
            <div class="alert alert-danger">
                <span><strong>Profile Incomplete!</strong> Update your profile to unlock all features.</span>
                <a href="my_profile.php" class="btn btn-warning btn-sm">Update Profile</a>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <section class="row">
            <?php
            $cards = [
                ["Membership Status", htmlspecialchars($memberData["membershipStatus"]), "primary"],
                ["Membership Expiry", $membershipExpiry, "warning"],
                ["Checked In Today", $memberData["checkedInToday"] ? "Yes" : "No", "success"],
                ["Total Check-ins", $memberData["totalCheckins"], "info"],
                ["Pending Payments", "₱" . number_format($memberData["pendingPayments"], 2), "danger"]
            ];
            foreach ($cards as $card): ?>
                <div class="col-md-4 col-sm-6 mb-3">
                    <div class="stat-card bg-<?= $card[2] ?>-subtle">
                        <h5><?= $card[0] ?></h5>
                        <h3><?= $card[1] ?></h3>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <!-- Charts -->
        <section class="row">
            <div class="col-md-6 mb-3">
                <div class="card">
                    <h5>Daily Check-ins (Last 7 Days)</h5>
                    <div class="chart-container">
                        <canvas id="dailyCheckinsChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card">
                    <h5>Payment History (Last 6 Months)</h5>
                    <div class="chart-container">
                        <canvas id="paymentHistoryChart"></canvas>
                    </div>
                    <?php if (empty($paymentHistory)): ?>
                        <p class="text-center text-muted">No payment history available</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-12">
                <div class="card">
                    <h5>Monthly Check-ins Comparison</h5>
                    <div class="chart-container">
                        <canvas id="monthlyCheckinsChart"></canvas>
                    </div>
                    <?php if (count($monthlyCheckins) < 2): ?>
                        <p class="text-center text-muted">Insufficient data for comparison</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Announcements -->
        <section class="card">
            <h5>Announcements</h5>
            <?php if (empty($memberAnnouncements)): ?>
                <p class="text-center text-muted">No active announcements.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($memberAnnouncements as $announcement): ?>
                        <li class="list-group-item">
                            <h6><?= htmlspecialchars($announcement['title']) ?></h6>
                            <p><?= htmlspecialchars($announcement['message']) ?></p>
                            <small>Posted on: <?= htmlspecialchars($announcement['date']) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <!-- Scripts -->
    <script>
        // Check-in Countdown
        <?php if ($memberData['checkedInToday'] == 0): ?>
            function startCheckinCountdown() {
                const updateCountdown = () => {
                    const now = new Date();
                    const midnight = new Date().setHours(23, 59, 59, 999);
                    const distance = midnight - now;
                    if (distance < 0) {
                        document.getElementById("checkinCountdown").innerHTML = "Day ended!";
                        return;
                    }
                    const hours = Math.floor(distance / (1000 * 60 * 60));
                    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    document.getElementById("checkinCountdown").innerHTML = `Time left: ${hours}h ${minutes}m ${seconds}s`;
                };
                updateCountdown();
                setInterval(updateCountdown, 1000);
            }
            startCheckinCountdown();
        <?php endif; ?>

        // Membership Countdown
        <?php if ($memberData['membershipStatus'] === 'Active' && $daysLeft > 0 && $daysLeft <= 7): ?>
            function startCountdown(targetDate) {
                const updateCountdown = () => {
                    const now = new Date().getTime();
                    const distance = targetDate - now;
                    if (distance < 0) {
                        document.getElementById("countdown").innerHTML = "Expired!";
                        return;
                    }
                    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    document.getElementById("countdown").innerHTML = `Time left: ${days}d ${hours}h ${minutes}m ${seconds}s`;
                };
                updateCountdown();
                setInterval(updateCountdown, 1000);
            }
            startCountdown(new Date("<?= date("Y-m-d", strtotime($memberData['membershipEndDate'])) ?> 23:59:59").getTime());
        <?php endif; ?>

        // Charts
        new Chart(document.getElementById('dailyCheckinsChart'), {
            type: 'bar',
            data: { labels: <?= $checkinLabels ?>, datasets: [{ label: 'Check-ins', data: <?= $checkinData ?>, backgroundColor: 'rgba(54, 162, 235, 0.5)', borderColor: 'rgba(54, 162, 235, 1)', borderWidth: 1 }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
        });

        new Chart(document.getElementById('paymentHistoryChart'), {
            type: 'line',
            data: { labels: <?= $paymentLabels ?>, datasets: [{ label: 'Payment (₱)', data: <?= $paymentData ?>, fill: true, backgroundColor: 'rgba(75, 192, 192, 0.2)', borderColor: 'rgba(75, 192, 192, 1)', tension: 0.1 }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, title: { display: true, text: 'Amount (₱)' } }, x: { title: { display: true, text: 'Month' } } } }
        });

        new Chart(document.getElementById('monthlyCheckinsChart'), {
            type: 'bar',
            data: { labels: <?= $monthlyLabels ?>, datasets: [{ label: 'Check-ins', data: <?= $monthlyData ?>, backgroundColor: ['rgba(255, 99, 132, 0.5)', 'rgba(54, 162, 235, 0.5)'], borderColor: ['rgba(255, 99, 132, 1)', 'rgba(54, 162, 235, 1)'], borderWidth: 1 }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, title: { display: true, text: 'Check-ins' } }, x: { title: { display: true, text: 'Month' } } }, plugins: { legend: { display: false } } }
        });

        // Navbar overlay for excessive alerts
        document.addEventListener("DOMContentLoaded", () => {
            const alerts = document.querySelectorAll(".alert");
            if (alerts.length >= 6) {
                const navbar = document.querySelector(".navbar");
                if (navbar) {
                    const overlay = document.createElement("div");
                    overlay.style.cssText = "position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.3);z-index:1000;pointer-events:auto;";
                    navbar.style.position = "relative";
                    navbar.appendChild(overlay);
                }
            }
        });
    </script>
</body>
</html>