<?php
// Include the database connection
include('db.php');

// Fetch the data from the `section_title` table
$query = "SELECT * FROM section_title LIMIT 1";  // Assuming there's only one row of data
$stmt = $pdo->prepare($query);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homepage</title>
    <!-- Link to Bootstrap CSS for styling -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Optional: Link to your custom stylesheet -->
    <link rel="stylesheet" href="styles.css">
</head>

<body>

    <!-- Header Section -->
    <header class="bg-primary text-white py-4">
        <div class="container">
            <h1 class="text-center">Welcome to Our Website</h1>
        </div>
    </header>



    <!-- Why Us Section -->
    <section id="why" class="bg-light py-5">
        <div class="container">
            <h2 class="display-4"><?php echo htmlspecialchars($row['why_title']); ?></h2>
            <p><?php echo nl2br(htmlspecialchars($row['why_text'])); ?></p>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="py-5">
        <div class="container">
            <h2 class="display-4"><?php echo htmlspecialchars($row['service_title']); ?></h2>
            <p><?php echo nl2br(htmlspecialchars($row['service_text'])); ?></p>
        </div>
    </section>

    <!-- Portfolio Section -->
    <section id="portfolio" class="bg-light py-5">
        <div class="container">
            <h2 class="display-4"><?php echo htmlspecialchars($row['port_title']); ?></h2>
            <p><?php echo nl2br(htmlspecialchars($row['port_text'])); ?></p>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section id="testimonials" class="py-5">
        <div class="container">
            <h2 class="display-4"><?php echo htmlspecialchars($row['test_title']); ?></h2>
            <p><?php echo nl2br(htmlspecialchars($row['test_text'])); ?></p>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="bg-light py-5">
        <div class="container">
            <h2 class="display-4"><?php echo htmlspecialchars($row['contact_title']); ?></h2>
            <p><?php echo nl2br(htmlspecialchars($row['contact_text'])); ?></p>
        </div>
    </section>

    <!-- Enquiry Section -->
    <section id="enquiry" class="py-5">
        <div class="container">
            <h2 class="display-4"><?php echo htmlspecialchars($row['enquiry_title']); ?></h2>
            <p><?php echo nl2br(htmlspecialchars($row['enquiry_text'])); ?></p>
        </div>
    </section>

    <!-- Link to Bootstrap JS (optional for interactivity) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
