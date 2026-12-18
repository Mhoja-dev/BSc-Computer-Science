<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../db_connect.php';
// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: appointments.php");
    exit();
}
// Verify CSRF token
$token = $_POST['csrf_token'] ?? '';
if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    header("Location: appointments.php?error=security");
    exit();
}
// Validate appointment ID
$id = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
// Allowed appointment statuses
$allowed_statuses = [
    'Pending',
    'Confirmed',
    'Completed',
    'Cancelled'
];
$status = trim($_POST['status'] ?? '');
if (!$id || $id < 1 || !in_array($status, $allowed_statuses, true)) {
    header("Location: appointments.php?error=status");
    exit();
}
try {
    // Check whether appointment exists
    $check = $pdo->prepare("
        SELECT appointment_id
        FROM appointments
        WHERE appointment_id = :id
    ");
    $check->execute(['id' => $id]);
    if (!$check->fetch(PDO::FETCH_ASSOC)) {
        header("Location: appointments.php?error=notfound");
        exit();
    }
    // Update appointment status
    $update = $pdo->prepare("
        UPDATE appointments
        SET status = :status
        WHERE appointment_id = :id
    ");
    $update->execute([
        'status' => $status,
        'id' => $id
    ]);
    header("Location: appointments.php?status_updated=1");
    exit();
} catch (PDOException $e) {
    error_log($e->getMessage());
    header("Location: appointments.php?error=status");
    exit();
}