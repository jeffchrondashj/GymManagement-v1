<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}

$admin_id = $_SESSION['admin_id']; // Get the admin ID from the session

// Handle check-in
if (isset($_POST['checkin'])) {
    $staff_id = $_POST['staff_id'];

    // Prevent duplicate check-ins without check-out
    $check_stmt = $pdo->prepare("SELECT id FROM staff_attendance WHERE staff_id = ? AND check_out_time IS NULL");
    $check_stmt->execute([$staff_id]);

    if ($check_stmt->rowCount() > 0) {
        $_SESSION['error'] = "Staff is already checked in and has not checked out yet.";
    } else {
        // Insert check-in record
        $stmt = $pdo->prepare("INSERT INTO staff_attendance (staff_id, check_in_time) VALUES (?, NOW())");
        $stmt->execute([$staff_id]);

        // Log the activity
        $action = "Staff Check-in";
        $details = "Staff ID $staff_id checked in.";
        $log_stmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, staff_id, action, details, timestamp) VALUES (?, ?, ?, ?, NOW())");
        $log_stmt->execute([$admin_id, $staff_id, $action, $details]);

        $_SESSION['success'] = "Staff checked in successfully.";
    }
    header("Location: staff_attendance.php");
    exit;
}

// Handle check-out
if (isset($_POST['checkout'])) {
    $attendance_id = $_POST['attendance_id'];

    // Get staff ID for logging
    $stmt = $pdo->prepare("SELECT staff_id FROM staff_attendance WHERE id = ?");
    $stmt->execute([$attendance_id]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);
    $staff_id = $staff['staff_id'] ?? null;

    // Update checkout time
    $stmt = $pdo->prepare("UPDATE staff_attendance SET check_out_time = NOW() WHERE id = ?");
    $stmt->execute([$attendance_id]);

    // Log the activity
    $action = "Staff Check-out";
    $details = "Staff ID $staff_id checked out.";
    $log_stmt = $pdo->prepare("INSERT INTO activity_logs (admin_id, staff_id, action, details, timestamp) VALUES (?, ?, ?, ?, NOW())");
    $log_stmt->execute([$admin_id, $staff_id, $action, $details]);

    $_SESSION['success'] = "Staff checked out successfully.";
    header("Location: staff_attendance.php");
    exit;
}

// Fetch staff members with formatted names
$staff_stmt = $pdo->query("
    SELECT id, 
        CONCAT(firstname, 
            IF(middlename IS NOT NULL AND middlename != '', CONCAT(' ', middlename), ''), 
            ' ', lastname, 
            IF(generation_title IS NOT NULL AND generation_title != '', CONCAT(' ', generation_title), '')
        ) AS name 
    FROM staff 
    ORDER BY lastname ASC
");
$staff_list = $staff_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch staff attendance records
$query = "SELECT sa.id, 
                 CONCAT(s.firstname, 
                    IF(s.middlename IS NOT NULL AND s.middlename != '', CONCAT(' ', s.middlename), ''), 
                    ' ', s.lastname, 
                    IF(s.generation_title IS NOT NULL AND s.generation_title != '', CONCAT(' ', s.generation_title), '')
                ) AS name, 
                 sa.check_in_time, sa.check_out_time 
          FROM staff_attendance sa 
          JOIN staff s ON sa.staff_id = s.id 
          ORDER BY sa.check_in_time DESC";
$stmt = $pdo->query($query);
$attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Attendance</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        :root {
            --primary-color: #FFBD59;
            --matte-white: #F5F5F5;
            --matte-black: #2D2D2D;
        }
        body {
            background-color: var(--matte-white);
            color: var(--matte-black);
        }
        .container { max-width: 1200px; margin-top: 30px; }
        h2 { border-bottom: 3px solid var(--primary-color); padding-bottom: 10px; }
        .alert { background-color: rgba(255, 189, 89, 0.1); border-color: var(--primary-color); }
        .table { background-color: #FFF; border-radius: 10px; box-shadow: 0 4px 6px rgba(45, 45, 45, 0.1); }
        .table th { background-color: var(--matte-black); color: var(--matte-white); }
        .table-striped tbody tr:nth-of-type(odd) { background-color: rgba(255, 189, 89, 0.05); }
        .btn-success { background-color: var(--primary-color); border-color: var(--primary-color); }
        .btn-warning { background-color: #e6a94e; border-color: #e6a94e; }
        .badge.bg-warning { background-color: #e6a94e !important; }
        .badge.bg-success { background-color: var(--primary-color) !important; }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container">
    <h2>📅 Staff Attendance</h2>

    <!-- Alerts -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php elseif (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <!-- Staff Check-in Form -->
    <form method="POST" action="staff_attendance.php" class="mb-4">
        <div class="row">
            <div class="col-md-6">
                <select name="staff_id" class="form-control select2" required>
                    <option value="">🔍 Select Staff</option>
                    <?php foreach ($staff_list as $staff): ?>
                        <option value="<?= $staff['id'] ?>"><?= htmlspecialchars($staff['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" name="checkin" class="btn btn-success">✔ Check-in</button>
            </div>
        </div>
    </form>

    <!-- Staff Attendance Table -->
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Staff Name</th>
                <th>Check-in Time</th>
                <th>Check-out Time</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($attendance as $a): ?>
                <tr>
                    <td><?= $a['id'] ?></td>
                    <td><?= htmlspecialchars($a['name']) ?></td>
                    <td><?= $a['check_in_time'] ?></td>
                    <td><?= $a['check_out_time'] ?: '<span class="badge bg-warning">Not Checked Out</span>' ?></td>
                    <td>
                        <?php if (!$a['check_out_time']): ?>
                            <form method="POST" action="staff_attendance.php">
                                <input type="hidden" name="attendance_id" value="<?= $a['id'] ?>">
                                <button type="submit" name="checkout" class="btn btn-warning btn-sm">🚪 Check-out</button>
                            </form>
                        <?php else: ?>
                            <span class="badge bg-success">✅ Checked Out</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
