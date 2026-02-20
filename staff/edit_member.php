<?php
session_start();
include 'db.php';

if (!isset($_SESSION['staff_id']) || !isset($_GET['id'])) {
    header("Location: members.php");
    exit;
}

$id = $_GET['id'];

// Fetch member details
$stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    header("Location: members.php");
    exit;
}

// Fetch all membership plans
$plans_stmt = $pdo->query("SELECT id, name FROM membership_plans ORDER BY name ASC");
$plans = $plans_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firstname = trim($_POST['firstname']);
    $middlename = trim($_POST['middlename']);
    $lastname = trim($_POST['lastname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $membership_type = $_POST['membership_type'];
    $sex = $_POST['sex'];
    $plan_id = $_POST['plan_id'];
    $status = $_POST['status'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $date_of_birth = $_POST['date_of_birth'];

    // Age Calculation
    $dob = new DateTime($date_of_birth);
    $today = new DateTime();
    $age = $dob->diff($today)->y;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "❌ Invalid email format!";
    } elseif (!preg_match('/^09\d{2}-\d{3}-\d{4}$/', $phone)) {
        $error = "❌ Invalid phone format! Use 0912-345-6789.";
    } elseif ($end_date < $start_date) {
        $error = "❌ End date cannot be before start date!";
    } else {
        $stmt = $pdo->prepare("
            UPDATE members 
            SET firstname=?, middlename=?, lastname=?, email=?, phone=?, membership_type=?, sex=?, plan_id=?, status=?, start_date=?, end_date=?, date_of_birth=?, age=? 
            WHERE id=?
        ");
        $stmt->execute([$firstname, $middlename, $lastname, $email, $phone, $membership_type, $sex, $plan_id, $status, $start_date, $end_date, $date_of_birth, $age, $id]);

        header("Location: members.php?success=updated");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Member</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script>
        function validatePhone(input) {
            const pattern = /^09\d{2}-\d{3}-\d{4}$/;
            if (!pattern.test(input.value)) {
                alert("❌ Invalid phone format! Use 0912-345-6789.");
                input.value = '';
            }
        }

        function validateDates() {
            let start = document.getElementById("start_date").value;
            let end = document.getElementById("end_date").value;
            if (start && end && end < start) {
                alert("❌ End date cannot be before start date!");
                document.getElementById("end_date").value = '';
            }
        }
    </script>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>✏️ Edit Member</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="row">
            <div class="col-md-4">
                <label>First Name:</label>
                <input type="text" name="firstname" value="<?= htmlspecialchars($member['firstname']) ?>" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label>Middle Name:</label>
                <input type="text" name="middlename" value="<?= htmlspecialchars($member['middlename']) ?>" class="form-control">
            </div>
            <div class="col-md-4">
                <label>Last Name:</label>
                <input type="text" name="lastname" value="<?= htmlspecialchars($member['lastname']) ?>" class="form-control" required>
            </div>
        </div>

        <div class="mb-3">
            <label>Email:</label>
            <input type="email" name="email" value="<?= htmlspecialchars($member['email']) ?>" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Phone:</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($member['phone']) ?>" class="form-control" required 
                   placeholder="0912-345-6789" onblur="validatePhone(this)">
        </div>

        <div class="mb-3">
            <label>Sex:</label>
            <select name="sex" class="form-control" required>
                <option value="Male" <?= ($member['sex'] == 'Male') ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= ($member['sex'] == 'Female') ? 'selected' : '' ?>>Female</option>
            </select>
        </div>

        <div class="mb-3">
            <label>Membership Type:</label>
            <select name="membership_type" class="form-control" required>
                <option value="Student" <?= ($member['membership_type'] == 'Student') ? 'selected' : '' ?>>Student</option>
                <option value="Regular" <?= ($member['membership_type'] == 'Regular') ? 'selected' : '' ?>>Regular</option>
            </select>
        </div>

        <div class="mb-3">
            <label>Membership Plan:</label>
            <select name="plan_id" class="form-control">
                <option value="">-- Select Plan --</option>
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= $plan['id'] ?>" <?= ($plan['id'] == $member['plan_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($plan['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Status:</label>
            <select name="status" class="form-control" required>
                <option value="Active" <?= ($member['status'] == 'Active') ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= ($member['status'] == 'Inactive') ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>

        <div class="mb-3">
            <label>Date of Birth:</label>
            <input type="date" name="date_of_birth" value="<?= htmlspecialchars($member['date_of_birth']) ?>" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Start Date:</label>
            <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($member['start_date']) ?>" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>End Date:</label>
            <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($member['end_date']) ?>" class="form-control" required onblur="validateDates()">
        </div>

        <button type="submit" class="btn btn-primary">💾 Update Member</button>
        <a href="members.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>
</body>
</html>
