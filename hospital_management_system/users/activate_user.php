<?php
session_start();
require_once '../db_connect.php';
// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
// Administrator only
$currentRole = strtolower(trim($_SESSION['role'] ?? ''));
if ($currentRole !== 'admin') {
    die("Access denied. Administrator only.");
}
// POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: users.php");
    exit;
}
// Verify CSRF token
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die("Invalid request. Please return to User Management.");
}
// Validate user ID
$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
if (!$userId || $userId <= 0) {
    header("Location: users.php");
    exit;
}
try {
    // Check whether user exists
    $stmt = $pdo->prepare(
        "SELECT user_id FROM users WHERE user_id = ?"
    );
    $stmt->execute([$userId]);
    if (!$stmt->fetch()) {
        die("User not found.");
    }
    // Activate account
    $stmt = $pdo->prepare(
        "UPDATE users SET is_active = 1 WHERE user_id = ?"
    );
    $stmt->execute([$userId]);
    header("Location: users.php?message=activated");
    exit;
} catch (PDOException $e) {
    die("An error occurred while activating the user.");
}