<?php
session_start();
include 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: staff.php");
    exit;
}

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
$stmt->execute([$id]);
$staff = $stmt->fetch();

if (!$staff) {
    header("Location: staff.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firstname = $_POST['firstname'];
    $middlename = $_POST['middlename'];
    $lastname = $_POST['lastname'];
    $generation_title = $_POST['generation_title'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];
    $hire_date = $_POST['hire_date'];
    $salary = $_POST['salary'];

    $stmt = $pdo->prepare("UPDATE staff SET firstname=?, middlename=?, lastname=?, generation_title=?, email=?, phone=?, role=?, hire_date=?, salary=? WHERE id=?");
    $stmt->execute([$firstname, $middlename, $lastname, $generation_title, $email, $phone, $role, $hire_date, $salary, $id]);

    header("Location: staff.php?success=updated");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Staff</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>Edit Staff</h2>
    <form method="POST">
        <div class="mb-3">
            <label>First Name:</label>
            <input type="text" name="firstname" class="form-control" value="<?= $staff['firstname'] ?>" required>
        </div>
        <div class="mb-3">
            <label>Middle Name:</label>
            <input type="text" name="middlename" class="form-control" value="<?= $staff['middlename'] ?>">
        </div>
        <div class="mb-3">
            <label>Last Name:</label>
            <input type="text" name="lastname" class="form-control" value="<?= $staff['lastname'] ?>" required>
        </div>
        <div class="mb-3">
            <label>Generation Title (e.g., Jr., Sr., III):</label>
            <input type="text" name="generation_title" class="form-control" value="<?= $staff['generation_title'] ?>">
        </div>
        <div class="mb-3">
            <label>Email:</label>
            <input type="email" name="email" class="form-control" value="<?= $staff['email'] ?>" required>
        </div>
        <div class="mb-3">
            <label>Phone:</label>
            <input type="text" name="phone" class="form-control" value="<?= $staff['phone'] ?>" required>
        </div>
        <div class="mb-3">
            <label>Role:</label>
            <select name="role" class="form-control">
                <option value="Trainer" <?= $staff['role'] == 'Trainer' ? 'selected' : '' ?>>Trainer</option>
                <option value="Receptionist" <?= $staff['role'] == 'Receptionist' ? 'selected' : '' ?>>Receptionist</option>
                <option value="Manager" <?= $staff['role'] == 'Manager' ? 'selected' : '' ?>>Manager</option>
                <option value="Cleaner" <?= $staff['role'] == 'Cleaner' ? 'selected' : '' ?>>Cleaner</option>
            </select>
        </div>
        <div class="mb-3">
            <label>Hire Date:</label>
            <input type="date" name="hire_date" class="form-control" value="<?= $staff['hire_date'] ?>" required>
        </div>
        <div class="mb-3">
            <label>Salary:</label>
            <input type="number" name="salary" class="form-control" value="<?= $staff['salary'] ?>" required>
        </div>
        <button type="submit" class="btn btn-success">✅ Update</button>
        <a href="staff.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>
</body>
</html>
