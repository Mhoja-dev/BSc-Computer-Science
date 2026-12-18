<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Check whether user is logged in
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location:/hospital_management_system/login.php");
        exit;
    }
}
// Check whether user has permission
function requireRole(array $allowedRoles) {
    requireLogin();
    $currentRole = strtolower(
        trim($_SESSION['role'] ?? '')
    );
    if (!in_array($currentRole, $allowedRoles, true)) {
        http_response_code(403);
        die("
            <h2>Access Denied</h2>
            <p>You do not have permission to access this page.</p>
            <a href='/hospital_management_system/dashboard.php'>Back to Dashboard</a>
        ");
    }
}