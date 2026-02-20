<?php
session_start();
include '../db.php';

if (!isset($_SESSION['staff_id'])) {
    header("Location: ../login.php");
    exit;
}

$staff_id = $_SESSION['staff_id']; // Get the staff ID from the session

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle check-in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkin'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Invalid CSRF token");
    }
    
    $staff_id = $_POST['staff_id'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO staff_attendance (staff_id, check_in_time) VALUES (?, NOW())");
        $stmt->execute([$staff_id]);

        $action = "Staff Check-in";
        $details = "Staff ID $staff_id checked in.";
        $log_stmt = $pdo->prepare("INSERT INTO activity_logs (staff_id, member_id, action, details, timestamp) VALUES (?, NULL, ?, ?, NOW())");
        $log_stmt->execute([$staff_id, $action, $details]);

        $_SESSION['success'] = "✅ Staff checked in successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "❌ Error checking in: " . $e->getMessage();
    }
    header("Location: staff_attendance.php");
    exit;
}

// Handle check-out
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Invalid CSRF token");
    }
    
    $attendance_id = $_POST['attendance_id'];
    
    try {
        $stmt = $pdo->prepare("UPDATE staff_attendance SET check_out_time = NOW() WHERE id = ?");
        $stmt->execute([$attendance_id]);

        $staff_stmt = $pdo->prepare("SELECT staff_id FROM staff_attendance WHERE id = ?");
        $staff_stmt->execute([$attendance_id]);
        $staff = $staff_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($staff) {
            $staff_id = $staff['staff_id'];
            $action = "Staff Check-out";
            $details = "Staff ID $staff_id checked out.";
            $log_stmt = $pdo->prepare("INSERT INTO activity_logs (staff_id, member_id, action, details, timestamp) VALUES (?, NULL, ?, ?, NOW())");
            $log_stmt->execute([$staff_id, $action, $details]);
        }
        
        $_SESSION['success'] = "✅ Staff checked out successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "❌ Error checking out: " . $e->getMessage();
    }
    header("Location: staff_attendance.php");
    exit;
}

// Fetch staff members
$staff_list = $pdo->query("SELECT id, name FROM staff ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch attendance records
$attendance = $pdo->query("SELECT sa.id, s.name, sa.check_in_time, sa.check_out_time FROM staff_attendance sa JOIN staff s ON sa.staff_id = s.id ORDER BY sa.check_in_time DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Attendance</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>📅 Staff Attendance</h2>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php elseif (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="staff_attendance.php">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
        <div class="row mb-3">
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

    <table class="table table-bordered table-striped">
        <thead>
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
                    <td><?= htmlspecialchars($a['id']) ?></td>
                    <td><?= htmlspecialchars($a['name']) ?></td>
                    <td><?= htmlspecialchars($a['check_in_time']) ?></td>
                    <td><?= $a['check_out_time'] ?: '<span class="badge bg-warning">Not Checked Out</span>' ?></td>
                    <td>
                        <?php if (!$a['check_out_time']): ?>
                            <form method="POST" action="staff_attendance.php" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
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

<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('.select2').select2({
            placeholder: "🔍 Search staff...",
            allowClear: true
        });
    });
</script>
</body>
</html>
