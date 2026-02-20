<?php
require 'db.php'; // Include database connection file (assumes PDO is configured)
session_start(); // Start session to manage user authentication

header('Content-Type: application/json'); // Set response header to return JSON data

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Check if the request is a POST method
    if (!isset($_SESSION['admin_id'])) { // Verify if admin is logged in
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']); // Return error if not authenticated
        exit; // Stop execution after response
    }

    // Sanitize and validate input
    $question = isset($_POST['question']) ? trim(filter_input(INPUT_POST, 'question', FILTER_SANITIZE_STRING)) : ''; // Sanitize and trim question
    $answer = isset($_POST['answer']) ? trim(filter_input(INPUT_POST, 'answer', FILTER_SANITIZE_STRING)) : ''; // Sanitize and trim answer

    // Server-side validation
    if (empty($question) || empty($answer)) { // Check if required fields are empty
        echo json_encode(['success' => false, 'message' => 'Question and Answer are required']);
        exit;
    }
    if (strlen($question) > 255) { // Limit question length (adjust based on DB schema)
        echo json_encode(['success' => false, 'message' => 'Question must be less than 255 characters']);
        exit;
    }
    if (strlen($answer) > 1000) { // Limit answer length (adjust as needed)
        echo json_encode(['success' => false, 'message' => 'Answer must be less than 1000 characters']);
        exit;
    }

    try {
        // Prepare and execute SQL query to insert FAQ into database
        $stmt = $pdo->prepare("INSERT INTO faqs (question, answer, created_at) VALUES (:question, :answer, NOW())");
        $stmt->execute([
            ':question' => $question, // Bind sanitized question
            ':answer' => $answer // Bind sanitized answer
        ]);

        if ($stmt->rowCount() > 0) { // Check if insertion was successful
            echo json_encode(['success' => true, 'message' => 'FAQ added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add FAQ']);
        }
    } catch (Exception $e) { // Catch any database or other errors
        echo json_encode(['success' => false, 'message' => 'Error adding FAQ: ' . $e->getMessage()]);
    }
} else { // Handle non-POST requests
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add FAQ</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <h2>Add FAQ</h2>
        <form id="faqForm" novalidate>
            <div class="mb-3">
                <label class="form-label">Question:</label>
                <input type="text" name="question" class="form-control" required maxlength="255">
                <div class="invalid-feedback">Question is required and must be less than 255 characters.</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Answer:</label>
                <textarea name="answer" class="form-control" required maxlength="1000"></textarea>
                <div class="invalid-feedback">Answer is required and must be less than 1000 characters.</div>
            </div>
            <button type="submit" class="btn btn-success">Add FAQ</button>
            <div id="response" class="mt-3"></div>
        </form>
    </div>

    <script>
    (() => {
        'use strict'; // Use strict mode for better JS error handling
        const form = document.getElementById('faqForm'); // Get the form element
        const responseDiv = document.getElementById('response'); // Get response display div

        form.addEventListener('submit', (event) => { // Add submit event listener
            event.preventDefault(); // Prevent default form submission

            if (!form.checkValidity()) { // Check HTML5 validation
                event.stopPropagation(); // Stop event bubbling
                form.classList.add('was-validated'); // Apply Bootstrap validation styling
                return;
            }

            const question = form.querySelector('[name="question"]').value.trim(); // Get trimmed question
            const answer = form.querySelector('[name="answer"]').value.trim(); // Get trimmed answer

            // Custom client-side validation
            if (question.length > 255) {
                form.querySelector('[name="question"]').classList.add('is-invalid');
                return;
            }
            if (answer.length > 1000) {
                form.querySelector('[name="answer"]').classList.add('is-invalid');
                return;
            }

            // AJAX request to submit form
            fetch('add_faq.php', { // Assuming this is the PHP file name
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ question, answer })
            })
            .then(response => response.json())
            .then(data => {
                responseDiv.innerHTML = `<div class="alert ${data.success ? 'alert-success' : 'alert-danger'}">${data.message}</div>`;
                if (data.success) form.reset(); // Reset form on success
            })
            .catch(error => {
                responseDiv.innerHTML = `<div class="alert alert-danger">Error: ${error.message}</div>`;
            });

            form.classList.add('was-validated'); // Apply validation styling
        }, false);
    })();
    </script>
</body>
</html>