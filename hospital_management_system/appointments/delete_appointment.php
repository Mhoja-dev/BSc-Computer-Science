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
// Validate Appointment ID
$id = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header("Location: appointments.php?error=invalid");
    exit();
}
try {
    // Check appointment exists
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
    // Delete appointment
    $delete = $pdo->prepare("
        DELETE FROM appointments
        WHERE appointment_id = :id
    ");
    $delete->execute(['id' => $id]);
    header("Location: appointments.php?deleted=1");
    exit();
} catch (PDOException $e) {
    error_log($e->getMessage());
    header("Location: appointments.php?error=delete");
    exit();
}