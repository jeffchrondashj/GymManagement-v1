<?php
define('SMTP_USER', 'superredmetallic3@gmail.com');
define('SMTP_PASS', 'uwmf oyto ausd nlcf');
define('SMTP_HOST', 'smtp.gmail.com'); // Your SMTP server
//define('SMTP_USER', 'your-email@example.com'); // SMTP username
//define('SMTP_PASS', 'your-email-password'); // SMTP password
define('SMTP_SECURE', 'tls'); // tls or ssl
define('SMTP_PORT', 587); // 587 for TLS, 465 for SSL
define('SMTP_FROM', 'superredmetallic3@gmail.com'); // Sender email
define('SMTP_FROM_NAME', 'Super Red Metallic Fitness Gym'); // Sender name

define('SMTP_DEBUG', 0);
return [
    'smtp_host' => 'smtp.gmail.com',  // Change this if using a different SMTP provider
    'smtp_user' => 'superredmetallic3@gmail.com', // Your SMTP email address
    'smtp_pass' => 'uwmf oyto ausd nlcf', // Your app-specific password (not your Gmail password)
    'smtp_secure' => PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS, // Use TLS encryption
    'smtp_port' => 587 // SMTP port for TLS (use 465 for SSL)
];


?>
