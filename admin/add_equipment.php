<?php
session_start(); // Start the session to manage user authentication
include 'db.php'; // Include database connection file (assumes PDO setup)

if (!isset($_SESSION['admin_id'])) { // Check if admin is logged in
    header("Location: ../index.php"); // Redirect to login page if not authenticated (fixed typo in original)
    exit; // Stop script execution after redirect
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') { // Handle form submission
    // Sanitize and validate inputs
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING); // Sanitize equipment name
    $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING); // Sanitize category
    $available = isset($_POST['available']) ? 1 : 0; // Convert checkbox to binary (1 = checked, 0 = unchecked)
    $last_maintenance = !empty($_POST['last_maintenance']) ? $_POST['last_maintenance'] : null; // Handle empty date

    // Server-side validation
    if (empty($name) || strlen($name) > 100) { // Ensure name is provided and not too long
        die("Equipment name is required and must be less than 100 characters.");
    }
    if (empty($category) || strlen($category) > 50) { // Ensure category is valid
        die("Category is required and must be less than 50 characters.");
    }
    if (empty($last_maintenance) || !DateTime::createFromFormat('Y-m-d', $last_maintenance)) { // Validate date
        die("Last maintenance date is required and must be a valid date.");
    }

    // Prepare and execute SQL query to insert equipment into the database
    $stmt = $pdo->prepare("INSERT INTO equipment (name, category, available, last_maintenance) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $category, $available, $last_maintenance]); // Execute with sanitized data

    header("Location: equipment.php"); // Redirect to equipment list page on success
    exit; // Stop script execution after redirect
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"> <!-- Set character encoding to UTF-8 -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Ensure responsive design -->
    <title>Add Equipment</title> <!-- Page title -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- Bootstrap CSS -->
</head>
<body>
<?php include 'navbar.php'; ?> <!-- Include navigation bar -->

<div class="container mt-4"> <!-- Main content container with top margin -->
    <h2>Add Equipment</h2> <!-- Section heading -->
    <form method="POST" id="equipmentForm" novalidate> <!-- Form with POST method, no default HTML validation -->
        <div class="mb-3"> <!-- Margin-bottom div for spacing -->
            <label class="form-label">Equipment Name:</label> <!-- Label for name input -->
            <input type="text" name="name" class="form-control" required maxlength="100"> <!-- Name input -->
            <div class="invalid-feedback">Equipment name is required and must be less than 100 characters.</div> <!-- Validation feedback -->
        </div>
        <div class="mb-3">
            <label class="form-label">Category:</label>
            <input type="text" name="category" class="form-control" required maxlength="50"> <!-- Category input -->
            <div class="invalid-feedback">Category is required and must be less than 50 characters.</div>
        </div>
        <div class="mb-3">
            <label class="form-label">Last Maintenance Date:</label>
            <input type="date" name="last_maintenance" class="form-control" required> <!-- Date input -->
            <div class="invalid-feedback">Last maintenance date is required and must be valid.</div>
        </div>
        <div class="mb-3 form-check"> <!-- Checkbox styling with Bootstrap -->
            <input type="checkbox" name="available" class="form-check-input" checked> <!-- Availability checkbox -->
            <label class="form-check-label">Available</label> <!-- Checkbox label -->
        </div>
        <button type="submit" class="btn btn-success">✅ Add Equipment</button> <!-- Submit button -->
    </form>
</div>

<script>
(() => {
    'use strict'; // Enable strict mode for better JS error handling
    const form = document.getElementById('equipmentForm'); // Get the form element
    form.addEventListener('submit', (event) => { // Add submit event listener
        if (!form.checkValidity()) { // Check HTML5 validation
            event.preventDefault(); // Prevent submission if invalid
            event.stopPropagation(); // Stop event bubbling
        }

        const name = form.querySelector('[name="name"]').value; // Get name value
        const category = form.querySelector('[name="category"]').value; // Get category value
        const lastMaintenance = form.querySelector('[name="last_maintenance"]').value; // Get date value

        // Custom client-side validation
        if (name.length > 100) {
            event.preventDefault();
            form.querySelector('[name="name"]').classList.add('is-invalid');
        }
        if (category.length > 50) {
            event.preventDefault();
            form.querySelector('[name="category"]').classList.add('is-invalid');
        }
        if (!lastMaintenance || !/^\d{4}-\d{2}-\d{2}$/.test(lastMaintenance)) { // Basic date format check
            event.preventDefault();
            form.querySelector('[name="last_maintenance"]').classList.add('is-invalid');
        }

        form.classList.add('was-validated'); // Apply Bootstrap validation styling
    }, false);
})();
</script>
</body>
</html>