<?php
session_start();
require_once '../db_connect.php';
// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
// Allow administrators only
$currentRole = strtolower(trim($_SESSION['role'] ?? ''));
if ($currentRole !== 'admin') {
    die("Access denied. Administrator only.");
}
// Accept POST requests only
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
$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$currentUserId = (int) $_SESSION['user_id'];
if (!$userId || $userId <= 0) {
    header("Location: users.php");
    exit;
}
// Prevent deactivating your own account
if ($userId === $currentUserId) {
    die("You cannot deactivate your own account.");
}
try {
    // Get target user
    $stmt = $pdo->prepare(
        "SELECT user_id, role, is_active FROM users WHERE user_id = ?"
    );
    $stmt->execute([$userId]);
    $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$targetUser) {
        die("User not found.");
    }
    if ((int)$targetUser['is_active'] === 0) {
        header("Location: users.php");
        exit;
    }
    // Protect the last active administrator
    if (strtolower($targetUser['role']) === 'admin') {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM users
             WHERE role = 'admin' AND is_active = 1"
        );
        $stmt->execute();
        $activeAdmins = (int)$stmt->fetchColumn();
        if ($activeAdmins <= 1) {
            die("The last active administrator cannot be deactivated.");
        }
    }
    // Deactivate account
    $stmt = $pdo->prepare(
        "UPDATE users SET is_active = 0 WHERE user_id = ?"
    );
    $stmt->execute([$userId]);
    header("Location: users.php?message=deactivated");
    exit;
} catch (PDOException $e) {
    die("An error occurred while deactivating the user.");
}