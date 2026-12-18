<?php
session_start();
// Check user login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
// Database connection
require_once __DIR__ . '/../db_connect.php';
// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: doctors.php");
    exit();
}
// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';
if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    header("Location: doctors.php?error=security");
    exit();
}
// Validate Doctor ID
$id = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header("Location: doctors.php?error=invalid");
    exit();
}
try {
    // Check whether doctor exists
    $check = $pdo->prepare(
        "SELECT doctor_id FROM doctors WHERE doctor_id = :id"
    );
    $check->execute(['id' => $id]);
    if (!$check->fetch(PDO::FETCH_ASSOC)) {
        header("Location: doctors.php?error=notfound");
        exit();
    }
    // Delete doctor
    $delete = $pdo->prepare(
        "DELETE FROM doctors WHERE doctor_id = :id"
    );
    $delete->execute(['id' => $id]);
    header("Location: doctors.php?deleted=1");
    exit();
} catch (PDOException $e) {
    // Keep database error details private
    error_log($e->getMessage());
    header("Location: doctors.php?error=delete");
    exit();
}