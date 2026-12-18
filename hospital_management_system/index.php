<?php
// Start the session if it is not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Redirect users who are not logged in to the login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
// Redirect logged-in users to the dashboard
header("Location: dashboard.php");
exit();
?>