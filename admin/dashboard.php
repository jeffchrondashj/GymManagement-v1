<?php
include 'db.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

// Fetch Key Metrics (Removed "damagedEquipment")
$queries = [
    "totalMembers" => "SELECT COUNT(id) FROM members WHERE status='Active'",
    "totalStaff" => "SELECT COUNT(id) FROM admin",
    "activeMemberships" => "SELECT COUNT(id) FROM members WHERE end_date >= CURDATE()",
    "monthlyRevenue" => "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE())",
    "checkedInToday" => "SELECT COUNT(id) FROM attendance WHERE DATE(checkin_time) = CURDATE()",
    "pendingPayments" => "SELECT COUNT(id) FROM payments WHERE status='Pending'",
    "expiringMemberships" => "SELECT COUNT(id) FROM members WHERE end_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY"
];

$results = [];
foreach ($queries as $key => $sql) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $results[$key] = $stmt->fetchColumn();
}

// Fetch Chart Data
$dailyCheckins = $pdo->prepare("SELECT DATE(checkin_time) AS day, COUNT(id) AS total FROM attendance 
                               WHERE checkin_time >= CURDATE() - INTERVAL 7 DAY 
                               GROUP BY DATE(checkin_time) ORDER BY day");
$dailyCheckins->execute();
$dailyCheckinsData = $dailyCheckins->fetchAll(PDO::FETCH_ASSOC);

$monthlyRevenue = $pdo->prepare("SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month, COALESCE(SUM(amount), 0) AS total 
                                FROM payments WHERE payment_date >= CURDATE() - INTERVAL 6 MONTH 
                                GROUP BY month ORDER BY month");
$monthlyRevenue->execute();
$monthlyRevenueData = $monthlyRevenue->fetchAll(PDO::FETCH_ASSOC);

$sexDistribution = $pdo->prepare("SELECT sex, COUNT(id) AS count FROM members GROUP BY sex");
$sexDistribution->execute();
$sexData = $sexDistribution->fetchAll(PDO::FETCH_ASSOC);

$membershipGrowth = $pdo->prepare("SELECT DATE_FORMAT(start_date, '%Y-%m') AS month, COUNT(id) AS total 
                                   FROM members WHERE start_date >= CURDATE() - INTERVAL 6 MONTH 
                                   GROUP BY month ORDER BY month");
$membershipGrowth->execute();
$membershipGrowthData = $membershipGrowth->fetchAll(PDO::FETCH_ASSOC);

$peakHours = $pdo->prepare("SELECT HOUR(checkin_time) AS hour, COUNT(id) AS total 
                            FROM attendance WHERE DATE(checkin_time) = CURDATE() 
                            GROUP BY HOUR(checkin_time) ORDER BY hour");
$peakHours->execute();
$peakHoursData = $peakHours->fetchAll(PDO::FETCH_ASSOC);

// JSON Data for Charts
$checkinLabels = json_encode(array_column($dailyCheckinsData, 'day'));
$checkinData = json_encode(array_column($dailyCheckinsData, 'total'));
$revenueLabels = json_encode(array_column($monthlyRevenueData, 'month'));
$revenueData = json_encode(array_column($monthlyRevenueData, 'total'));
$sexLabels = json_encode(array_column($sexData, 'sex'));
$sexCount = json_encode(array_column($sexData, 'count'));
$growthLabels = json_encode(array_column($membershipGrowthData, 'month'));
$growthData = json_encode(array_column($membershipGrowthData, 'total'));
$peakLabels = json_encode(array_map(fn($h) => sprintf("%02d:00", $h['hour']), $peakHoursData));
$peakData = json_encode(array_column($peakHoursData, 'total'));

include 'navbar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            max-width: 1400px;
            padding: 20px;
        }
        h2 {
            color: #2D2D2D;
            font-weight: 700;
            letter-spacing: 2px;
            border-bottom: 3px solid #FFBD59;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(45, 45, 45, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            background-color: #FFFFFF;
            animation: fadeInUp 0.5s ease-out forwards;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(45, 45, 45, 0.15);
        }
        .card-body {
            padding: 20px;
        }
        .card-title {
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: 1px;
            margin-bottom: 15px;
        }
        .card h3 {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
        }
        .bg-primary { background-color: #FFBD59 !important; color: #2D2D2D !important; }
        .bg-success { background-color: #2D2D2D !important; color: #FFFFFF !important; }
        .bg-info { background-color: #FFFFFF !important; color: #2D2D2D !important; border: 1px solid #FFBD59; }
        .bg-warning { background-color: #FFBD59 !important; color: #2D2D2D !important; }
        .bg-secondary { background-color: #2D2D2D !important; color: #FFFFFF !important; }
        .bg-danger { background-color: #FFFFFF !important; color: #2D2D2D !important; border: 1px solid #FFBD59; }
        .bg-dark { background-color: #2D2D2D !important; color: #FFFFFF !important; }
        .chart-card {
            background-color: #FFFFFF;
            padding: 20px;
        }
        canvas {
            max-height: 300px;
        }
        @media (max-width: 768px) {
            .card { margin-bottom: 15px; }
            .card-title { font-size: 0.8rem; }
            .card h3 { font-size: 1.5rem; }
            .col-md-3 { flex: 0 0 50%; max-width: 50%; }
        }
        @media (max-width: 576px) {
            .col-md-3 { flex: 0 0 100%; max-width: 100%; }
            h2 { font-size: 1.5rem; }
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <h2 class="text-center text-uppercase">Admin Dashboard</h2>
        </div>

        <!-- Metrics Cards -->
        <div class="row">
            <?php
            $cards = [
                ["Total Members", $results["totalMembers"], "primary"],
                ["Total Staff", $results["totalStaff"], "success"],
                ["Active Memberships", $results["activeMemberships"], "info"],
                ["Revenue This Month", "₱" . number_format($results["monthlyRevenue"], 2), "warning"],
                ["Checked In Today", $results["checkedInToday"], "secondary"],
                ["Pending Payments", $results["pendingPayments"], "danger"],
                ["Expiring Memberships", $results["expiringMemberships"], "dark"]
            ];

            foreach ($cards as $index => $card) {
                echo "
                <div class='col-md-3 mb-4'>
                    <div class='card text-white bg-{$card[2]}' style='animation-delay: " . ($index * 0.1) . "s'>
                        <div class='card-body text-center'>
                            <h5 class='card-title text-uppercase'>{$card[0]}</h5>
                            <h3>{$card[1]}</h3>
                        </div>
                    </div>
                </div>";
            }
            ?>
        </div>

        <!-- Charts Section -->
        <div class="row mt-4">
            <div class="col-md-6 mb-4">
                <div class="card chart-card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Daily Check-ins (Last 7 Days)</h5>
                        <canvas id="dailyCheckinsChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="card chart-card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Monthly Revenue (Last 6 Months)</h5>
                        <canvas id="monthlyRevenueChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-4">
                <div class="card chart-card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Gender Distribution</h5>
                        <canvas id="sexChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-4">
                <div class="card chart-card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Membership Growth (Last 6 Months)</h5>
                        <canvas id="membershipGrowthChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-4">
                <div class="card chart-card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Peak Hours Today</h5>
                        <canvas id="peakHoursChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Daily Check-ins Chart
        const ctx1 = document.getElementById('dailyCheckinsChart').getContext('2d');
        new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: <?php echo $checkinLabels; ?>,
                datasets: [{
                    label: 'Check-ins',
                    data: <?php echo $checkinData; ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } }
            }
        });

        // Monthly Revenue Chart
        const ctx2 = document.getElementById('monthlyRevenueChart').getContext('2d');
        new Chart(ctx2, {
            type: 'line',
            data: {
                labels: <?php echo $revenueLabels; ?>,
                datasets: [{
                    label: 'Revenue (₱)',
                    data: <?php echo $revenueData; ?>,
                    backgroundColor: 'rgba(255, 206, 86, 0.5)',
                    borderColor: 'rgba(255, 206, 86, 1)',
                    borderWidth: 2,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } }
            }
        });

        // Gender Distribution Chart
        const ctx3 = document.getElementById('sexChart').getContext('2d');
        new Chart(ctx3, {
            type: 'pie',
            data: {
                labels: <?php echo $sexLabels; ?>,
                datasets: [{
                    data: <?php echo $sexCount; ?>,
                    backgroundColor: ['#ffbd59', '#dc3545', '#6c757d']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Membership Growth Chart
        const ctx4 = document.getElementById('membershipGrowthChart').getContext('2d');
        new Chart(ctx4, {
            type: 'line',
            data: {
                labels: <?php echo $growthLabels; ?>,
                datasets: [{
                    label: 'New Members',
                    data: <?php echo $growthData; ?>,
                    backgroundColor: 'rgba(40, 167, 69, 0.5)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 2,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } }
            }
        });

        // Peak Hours Chart
        const ctx5 = document.getElementById('peakHoursChart').getContext('2d');
        new Chart(ctx5, {
            type: 'bar',
            data: {
                labels: <?php echo $peakLabels; ?>,
                datasets: [{
                    label: 'Check-ins',
                    data: <?php echo $peakData; ?>,
                    backgroundColor: 'rgba(75, 192, 192, 0.5)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true },
                    x: { title: { display: true, text: 'Hour of Day' } }
                }
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-4oVY+vQGLgFO8zOizYlO4EwLSQwuc6ddlfpUta2lmDY56hOsIu4h+Ph3G7A4U3mS" 
            crossorigin="anonymous"
            onerror="this.onerror=null;this.src='assets/js/bootstrap.bundle.min.js';">
    </script>
</body>
</html>