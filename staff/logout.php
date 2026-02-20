<?php
// Start the PHP session to access the current session data
session_start();

// Destroy the current session, removing all session variables and ending the session
session_destroy();

// Redirect the user to the index.php page after session destruction
header("Location: ../index.php");

// Terminate script execution to ensure no further code is processed
exit;
?>