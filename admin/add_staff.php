<?php
session_start();
include 'db.php';

// Check admin authentication (assuming Manager role has admin privileges)
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $firstname = filter_input(INPUT_POST, 'firstname', FILTER_SANITIZE_STRING) ?? '';
    $middlename = filter_input(INPUT_POST, 'middlename', FILTER_SANITIZE_STRING) ?? '';
    $lastname = filter_input(INPUT_POST, 'lastname', FILTER_SANITIZE_STRING) ?? '';
    $generation_title = filter_input(INPUT_POST, 'generation_title', FILTER_SANITIZE_STRING) ?? '';
    $sex = filter_input(INPUT_POST, 'sex', FILTER_SANITIZE_STRING) ?? '';
    $birthday = filter_input(INPUT_POST, 'birthday', FILTER_SANITIZE_STRING) ?? '';
    $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_STRING) ?? '';
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING) ?? '';
    $role = filter_input(INPUT_POST, 'role', FILTER_SANITIZE_STRING) ?? '';
    $salary = filter_input(INPUT_POST, 'salary', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION) ?? '';
    $hire_date = filter_input(INPUT_POST, 'hire_date', FILTER_SANITIZE_STRING) ?? '';
    $password = $_POST['password'] ?? '';

    // Calculate age from birthday
    $age = $birthday ? (new DateTime())->diff(new DateTime($birthday))->y : null;

    // Validation rules
    if (empty($firstname) || !preg_match("/^[a-zA-Z ]+$/", $firstname)) {
        $errors['firstname'] = "Valid first name is required (letters and spaces only)";
    }
    if (!empty($middlename) && !preg_match("/^[a-zA-Z ]+$/", $middlename)) {
        $errors['middlename'] = "Middle name must contain letters and spaces only";
    }
    if (empty($lastname) || !preg_match("/^[a-zA-Z ]+$/", $lastname)) {
        $errors['lastname'] = "Valid last name is required (letters and spaces only)";
    }
    if (empty($sex) || !in_array($sex, ['M', 'F', 'O'])) {
        $errors['sex'] = "Valid sex selection is required";
    }
    if (empty($birthday) || !DateTime::createFromFormat('Y-m-d', $birthday)) {
        $errors['birthday'] = "Valid birthday (YYYY-MM-DD) is required";
    } elseif ($age < 18) {
        $errors['birthday'] = "Staff must be at least 18 years old";
    }
    if (empty($address)) {
        $errors['address'] = "Address is required";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Valid email is required";
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM staff WHERE email = :email");
        $stmt->execute([':email' => $email]);
        if ($stmt->fetchColumn() > 0) {
            $errors['email'] = "Email is already in use";
        }
    }
    if (!preg_match("/^[0-9]{10,15}$/", $phone)) {
        $errors['phone'] = "Valid 10-15 digit phone number is required";
    }
    $valid_roles = ['Trainer', 'Receptionist', 'Manager', 'Cleaner'];
    if (!in_array($role, $valid_roles)) {
        $errors['role'] = "Valid role is required";
    }
    if (!is_numeric($salary) || $salary <= 0) {
        $errors['salary'] = "Valid positive salary amount is required";
    }
    if (empty($hire_date) || !DateTime::createFromFormat('Y-m-d', $hire_date)) {
        $errors['hire_date'] = "Valid hire date (YYYY-MM-DD) is required";
    }
    if (strlen($password) < 8 || !preg_match("/[A-Za-z0-9]+/", $password)) {
        $errors['password'] = "Password must be at least 8 characters with letters and numbers";
    }

    if (empty($errors)) {
        try {
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $name = trim("$firstname $middlename $lastname $generation_title");
            $stmt = $pdo->prepare("INSERT INTO staff (firstname, middlename, lastname, generation_title, sex, birthday, age, address, name, email, phone, role, salary, hire_date, password) 
                VALUES (:firstname, :middlename, :lastname, :generation_title, :sex, :birthday, :age, :address, :name, :email, :phone, :role, :salary, :hire_date, :password)");
            $stmt->execute([
                ':firstname' => $firstname,
                ':middlename' => $middlename ?: null, // Convert empty string to NULL
                ':lastname' => $lastname,
                ':generation_title' => $generation_title ?: null,
                ':sex' => $sex,
                ':birthday' => $birthday,
                ':age' => $age,
                ':address' => $address,
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone,
                ':role' => $role,
                ':salary' => $salary,
                ':hire_date' => $hire_date,
                ':password' => $password_hash
            ]);
            
            header("Location: staff.php?success=added");
            exit;
        } catch (PDOException $e) {
            $errors['database'] = "Error adding staff member: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Staff</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        .error { color: red; font-size: 0.9em; }
        .form-control.is-invalid, .form-select.is-invalid { border-color: #dc3545; }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h2>Add New Staff</h2>
    <?php if (!empty($errors['database'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errors['database']) ?></div>
    <?php endif; ?>
    
    <form method="POST" novalidate>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">First Name:</label>
                <input type="text" name="firstname" class="form-control <?= isset($errors['firstname']) ? 'is-invalid' : '' ?>" 
                       value="<?= htmlspecialchars($firstname ?? '') ?>" required>
                <div class="invalid-feedback"><?= $errors['firstname'] ?? '' ?></div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Middle Name:</label>
                <input type="text" name="middlename" class="form-control <?= isset($errors['middlename']) ? 'is-invalid' : '' ?>" 
                       value="<?= htmlspecialchars($middlename ?? '') ?>">
                <div class="invalid-feedback"><?= $errors['middlename'] ?? '' ?></div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Last Name:</label>
                <input type="text" name="lastname" class="form-control <?= isset($errors['lastname']) ? 'is-invalid' : '' ?>" 
                       value="<?= htmlspecialchars($lastname ?? '') ?>" required>
                <div class="invalid-feedback"><?= $errors['lastname'] ?? '' ?></div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Generation Title:</label>
                <select name="generation_title" class="form-select">
                    <option value="">None</option>
                    <?php foreach (['Jr', 'Sr', 'II', 'III'] as $title): ?>
                        <option value="<?= $title ?>" <?= ($generation_title ?? '') === $title ? 'selected' : '' ?>><?= $title ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Sex:</label>
                <select name="sex" class="form-select <?= isset($errors['sex']) ? 'is-invalid' : '' ?>" required>
                    <option value="">Select Sex</option>
                    <?php foreach (['M' => 'Male', 'F' => 'Female', 'O' => 'Other'] as $value => $label): ?>
                        <option value="<?= $value ?>" <?= ($sex ?? '') === $value ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback"><?= $errors['sex'] ?? '' ?></div>
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label">Birthday:</label>
                <input type="date" name="birthday" class="form-control <?= isset($errors['birthday']) ? 'is-invalid' : '' ?>" 
                       value="<?= htmlspecialchars($birthday ?? '') ?>" required>
                <div class="invalid-feedback"><?= $errors['birthday'] ?? '' ?></div>
            </div>

            <div class="col-md-4 mb-3">
                <label class="form-label">Hire Date:</label>
                <input type="date" name="hire_date" class="form-control <?= isset($errors['hire_date']) ? 'is-invalid' : '' ?>" 
                       value="<?= htmlspecialchars($hire_date ?? '') ?>" required>
                <div class="invalid-feedback"><?= $errors['hire_date'] ?? '' ?></div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Address:</label>
            <textarea name="address" class="form-control <?= isset($errors['address']) ? 'is-invalid' : '' ?>" 
                      required><?= htmlspecialchars($address ?? '') ?></textarea>
            <div class="invalid-feedback"><?= $errors['address'] ?? '' ?></div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Email:</label>
                <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                       value="<?= htmlspecialchars($email ?? '') ?>" required>
                <div class="invalid-feedback"><?= $errors['email'] ?? '' ?></div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Phone:</label>
                <input type="tel" name="phone" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" 
                       value="<?= htmlspecialchars($phone ?? '') ?>" required>
                <div class="invalid-feedback"><?= $errors['phone'] ?? '' ?></div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Role:</label>
                <select name="role" class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>" required>
                    <option value="">Select Role</option>
                    <?php foreach (['Trainer', 'Receptionist', 'Manager', 'Cleaner'] as $r): ?>
                        <option value="<?= $r ?>" <?= ($role ?? '') === $r ? 'selected' : '' ?>><?= $r ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback"><?= $errors['role'] ?? '' ?></div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Salary ($):</label>
                <input type="number" step="0.01" name="salary" class="form-control <?= isset($errors['salary']) ? 'is-invalid' : '' ?>" 
                       value="<?= htmlspecialchars($salary ?? '') ?>" required min="0.01">
                <div class="invalid-feedback"><?= $errors['salary'] ?? '' ?></div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Password:</label>
            <input type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" 
                   required>
            <div class="invalid-feedback"><?= $errors['password'] ?? '' ?></div>
        </div>

        <button type="submit" class="btn btn-success">✅ Add Staff</button>
        <a href="staff.php" class="btn btn-secondary">🔙 Back</a>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelector('form').addEventListener('submit', function(e) {
    let isValid = true;
    const phone = this.querySelector('[name="phone"]').value;
    const salary = this.querySelector('[name="salary"]').value;
    const password = this.querySelector('[name="password"]').value;
    const birthday = this.querySelector('[name="birthday"]').value;

    if (!/^\d{10,15}$/.test(phone)) {
        isValid = false;
        this.querySelector('[name="phone"]').classList.add('is-invalid');
    }
    if (salary <= 0) {
        isValid = false;
        this.querySelector('[name="salary"]').classList.add('is-invalid');
    }
    if (password.length < 8 || !/[A-Za-z0-9]/.test(password)) {
        isValid = false;
        this.querySelector('[name="password"]').classList.add('is-invalid');
    }
    if (birthday) {
        const age = Math.floor((new Date() - new Date(birthday)) / (365.25 * 24 * 60 * 60 * 1000));
        if (age < 18) {
            isValid = false;
            this.querySelector('[name="birthday"]').classList.add('is-invalid');
        }
    }

    if (!isValid) {
        e.preventDefault();
    }
});
</script>
</body>
</html>