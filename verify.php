<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Define character encoding for the document -->
    <meta charset="UTF-8">
    <!-- Ensure proper responsive behavior on different devices -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Set the page title -->
    <title>Verify Email</title>
    <!-- Include Bootstrap CSS for styling -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Include jQuery for AJAX and DOM manipulation -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="d-flex justify-content-center align-items-center vh-100">
    <!-- Center the content vertically and horizontally with full viewport height -->
    
    <!-- Card container for the verification form -->
    <div class="card p-4 shadow" style="width: 350px;">
        <!-- Card title centered at the top -->
        <h3 class="text-center">Verify Email</h3>
        
        <!-- Form for email verification -->
        <form id="verifyForm">
            <?php
            // PHP block to handle email parameter from URL
            // Check if 'email' exists in GET parameters and sanitize it
            $email = isset($_GET['email']) ? htmlspecialchars($_GET['email']) : '';
            // Display error if email is missing
            if (empty($email)) {
                echo '<div class="alert alert-danger mb-3">Error: Email parameter is missing from URL</div>';
            }
            ?>
            <!-- Hidden input to store email value from PHP -->
            <input type="hidden" name="email" id="email" value="<?php echo $email; ?>">
            
            <!-- Verification code input field -->
            <div class="mb-3">
                <label class="form-label">Verification Code</label>
                <input type="text" name="verification_code" id="verification_code" class="form-control" 
                       placeholder="Enter Code" required>
                <!-- 'required' attribute ensures the field isn't empty -->
            </div>
            
            <!-- Submit button for the form -->
            <button type="submit" class="btn btn-primary w-100" id="submitBtn">Verify</button>
        </form>
        
        <!-- Div to display response messages from AJAX -->
        <div id="responseMessage" class="mt-3 text-center"></div>
    </div>

    <script>
        // Execute code when the DOM is fully loaded
        $(document).ready(function() {
            // Cache jQuery selectors for better performance
            const $form = $("#verifyForm");              // Form element
            const $submitBtn = $("#submitBtn");          // Submit button
            const $responseMessage = $("#responseMessage"); // Response message container

            // Handle form submission
            $form.on("submit", function(event) {
                event.preventDefault(); // Prevent default form submission

                // Get form values and trim whitespace
                const email = $("#email").val().trim();
                const verificationCode = $("#verification_code").val().trim();

                // Client-side validation
                if (!email) {
                    // Show error if email is missing
                    $responseMessage.html('<div class="alert alert-danger">Email address is missing!</div>');
                    return;
                }
                if (!verificationCode) {
                    // Show error if verification code is empty
                    $responseMessage.html('<div class="alert alert-danger">Please enter a verification code!</div>');
                    return;
                }

                // Disable submit button to prevent multiple submissions
                $submitBtn.prop("disabled", true).text("Verifying...");

                // Prepare data object for AJAX request
                const formData = {
                    email: email,
                    verification_code: verificationCode
                };

                // Log form data for debugging purposes
                console.log("Form Data:", formData);

                // Send AJAX request to server
                $.ajax({
                    type: "POST",                    // HTTP method
                    url: "verify_process.php",       // Server-side script to process verification
                    data: formData,                  // Data to send
                    dataType: "json",                // Expected response type
                    success: function(response) {
                        // Log server response for debugging
                        console.log("Server Response:", response);

                        if (response.success) {
                            // Display success message
                            $responseMessage.html(`<div class="alert alert-success">${response.message}</div>`);
                            // Redirect to login page after 2 seconds
                            setTimeout(() => {
                                window.location.href = "login.php";
                            }, 2000);
                        } else {
                            // Display error message from server
                            $responseMessage.html(`<div class="alert alert-danger">${response.message}</div>`);
                        }
                    },
                    error: function(xhr, status, error) {
                        // Handle AJAX errors (e.g., network issues)
                        console.error("AJAX Error:", { status, error, xhr });
                        $responseMessage.html('<div class="alert alert-danger">An error occurred. Please try again later.</div>');
                    },
                    complete: function() {
                        // Re-enable submit button after request completes (success or error)
                        $submitBtn.prop("disabled", false).text("Verify");
                    }
                });
            });
        });
    </script>
</body>
</html>