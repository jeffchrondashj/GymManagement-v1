<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include 'db.php';
session_start();

if (!isset($_SESSION['staff_id'])) { 
    header("Location: ../index.php");
    exit;
}

try {
    // Fetch Key Metrics
    $queries = [
        "totalMembers" => "SELECT COUNT(id) FROM members WHERE status='Active'",
        "checkedInToday" => "SELECT COUNT(id) FROM attendance WHERE DATE(checkin_time) = CURDATE()",
        "expiringMemberships" => "SELECT COUNT(id) FROM members WHERE end_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY"
    ];

    $results = [];
    foreach ($queries as $key => $sql) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $results[$key] = $stmt->fetchColumn();
    }

    // Fetch Daily Check-ins
    $stmt = $pdo->prepare("SELECT DATE(checkin_time) AS day, COUNT(id) AS total FROM attendance 
                           WHERE checkin_time >= CURDATE() - INTERVAL 7 DAY 
                           GROUP BY DATE(checkin_time) ORDER BY day");
    $stmt->execute();
    $dailyCheckins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Gender Distribution
    $stmt = $pdo->prepare("SELECT sex, COUNT(id) AS count FROM members GROUP BY sex");
    $stmt->execute();
    $genderData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Pending Password Resets
    $stmt = $pdo->prepare("SELECT COUNT(id) FROM password_resets WHERE approved = 0");
    $stmt->execute();
    $pendingResets = $stmt->fetchColumn();

    // Fetch Staff Announcements
    $stmt = $pdo->prepare("SELECT title, message, date 
                          FROM announcements 
                          WHERE audience = 'staff' 
                          AND status = 'published' 
                          AND date <= CURDATE()
                          ORDER BY date DESC 
                          LIMIT 5");
    $stmt->execute();
    $staffAnnouncements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // NEW: Fetch Membership Growth (Last 30 Days)
    $stmt = $pdo->prepare("SELECT DATE(start_date) AS day, COUNT(id) AS total 
                           FROM members 
                           WHERE start_date >= CURDATE() - INTERVAL 30 DAY 
                           GROUP BY DATE(start_date) ORDER BY day");
    $stmt->execute();
    $membershipGrowth = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // NEW: Fetch Attendance by Hour (Today)
    $stmt = $pdo->prepare("SELECT HOUR(checkin_time) AS hour, COUNT(id) AS total 
                           FROM attendance 
                           WHERE DATE(checkin_time) = CURDATE() 
                           GROUP BY HOUR(checkin_time) ORDER BY hour");
    $stmt->execute();
    $attendanceByHour = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // NEW: Fetch Membership Type Distribution
    $stmt = $pdo->prepare("SELECT membership_type, COUNT(id) AS count 
                           FROM members 
                           WHERE status = 'Active' 
                           GROUP BY membership_type");
    $stmt->execute();
    $membershipTypeData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // JSON Data
    $checkinLabels = json_encode(array_column($dailyCheckins, 'day') ?: []);
    $checkinData = json_encode(array_column($dailyCheckins, 'total') ?: []);
    $genderLabels = json_encode(array_column($genderData, 'sex') ?: []);
    $genderCount = json_encode(array_column($genderData, 'count') ?: []);
    $growthLabels = json_encode(array_column($membershipGrowth, 'day') ?: []);
    $growthData = json_encode(array_column($membershipGrowth, 'total') ?: []);
    $hourLabels = json_encode(array_column($attendanceByHour, 'hour') ?: []);
    $hourData = json_encode(array_column($attendanceByHour, 'total') ?: []);
    $membershipTypeLabels = json_encode(array_column($membershipTypeData, 'membership_type') ?: []);
    $membershipTypeCount = json_encode(array_column($membershipTypeData, 'count') ?: []);
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
    exit;
}

include 'navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          integrity="sha384-rbsA4hKNJ+7eJ1ua5TfKEqzQlYq0+MSwOU0J1L1ymk6LBQZ7bA7iU3l+zuI5t9CX" crossorigin="anonymous"
          onerror="this.onerror=null;this.href='assets/css/bootstrap.min.css';">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-light">
    <div class="container mt-4">
        <h2 class="text-center text-uppercase mb-4">Staff Dashboard</h2>

        <?php if ($pendingResets > 0): ?>
            <div class="alert alert-danger text-center">
                <strong><?php echo $pendingResets; ?></strong> pending password reset requests!  
                <a href="password_resets.php" class="alert-link">Review Now</a>
            </div>
        <?php endif; ?>

        <div class="row">
            <?php
            $cards = [
                ["Total Active Members", $results["totalMembers"] ?? 0, "primary"],
                ["Checked In Today", $results["checkedInToday"] ?? 0, "success"],
                ["Expiring Memberships", $results["expiringMemberships"] ?? 0, "warning"]
            ];
            foreach ($cards as $card) {
                echo "<div class='col-md-4'>
                        <div class='card text-white bg-{$card[2]} mb-3'>
                            <div class='card-body text-center'>
                                <h5 class='card-title text-uppercase'>{$card[0]}</h5>
                                <h3>{$card[1]}</h3>
                            </div>
                        </div>
                      </div>";
            }
            ?>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Staff Announcements</h5>
                        <?php if (empty($staffAnnouncements)): ?>
                            <p class="text-center text-muted">No active announcements at this time.</p>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($staffAnnouncements as $announcement): ?>
                                    <div class="list-group-item">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                        <p class="mb-1"><?php echo htmlspecialchars($announcement['message']); ?></p>
                                        <small class="text-muted">Posted on: <?php echo $announcement['date']; ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Daily Check-ins (Last 7 Days)</h5>
                        <canvas id="dailyCheckinsChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Gender Distribution</h5>
                        <canvas id="genderChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- New Trends Section -->
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Membership Growth (Last 30 Days)</h5>
                        <canvas id="growthChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Attendance by Hour (Today)</h5>
                        <canvas id="hourChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title text-center">Membership Type Distribution</h5>
                        <canvas id="membershipTypeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Daily Check-ins Chart
        var ctx1 = document.getElementById('dailyCheckinsChart').getContext('2d');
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
            options: { responsive: true }
        });

        // Gender Distribution Chart
        var ctx2 = document.getElementById('genderChart').getContext('2d');
        new Chart(ctx2, {
            type: 'pie',
            data: {
                labels: <?php echo $genderLabels; ?>,
                datasets: [{
                    data: <?php echo $genderCount; ?>,
                    backgroundColor: ['#007bff', '#dc3545']
                }]
            },
            options: { responsive: true }
        });

        // Membership Growth Chart
        var ctx3 = document.getElementById('growthChart').getContext('2d');
        new Chart(ctx3, {
            type: 'line',
            data: {
                labels: <?php echo $growthLabels; ?>,
                datasets: [{
                    label: 'New Members',
                    data: <?php echo $growthData; ?>,
                    backgroundColor: 'rgba(40, 167, 69, 0.2)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 2,
                    fill: true
                }]
            },
            options: { responsive: true }
        });

        // Attendance by Hour Chart
        var ctx4 = document.getElementById('hourChart').getContext('2d');
        new Chart(ctx4, {
            type: 'bar',
            data: {
                labels: <?php echo $hourLabels; ?>,
                datasets: [{
                    label: 'Check-ins',
                    data: <?php echo $hourData; ?>,
                    backgroundColor: 'rgba(255, 193, 7, 0.5)',
                    borderColor: 'rgba(255, 193, 7, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: { title: { display: true, text: 'Hour of Day' } }
                }
            }
        });

        // Membership Type Distribution Chart
        var ctx5 = document.getElementById('membershipTypeChart').getContext('2d');
        new Chart(ctx5, {
            type: 'doughnut',
            data: {
                labels: <?php echo $membershipTypeLabels; ?>,
                datasets: [{
                    data: <?php echo $membershipTypeCount; ?>,
                    backgroundColor: ['#007bff', '#28a745', '#dc3545', '#ffc107']
                }]
            },
            options: { responsive: true }
        });
    </script>

    <!-- Bootstrap JS with Fallback -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-4oVY+vQGLgFO8zOizYlO4EwLSQwuc6ddlfpUta2lmDY56hOsIu4h+Ph3G7A4U3mS" 
            crossorigin="anonymous"
            onerror="this.onerror=null;this.src='assets/js/bootstrap.bundle.min.js';">
    </script>
</body>
</html>