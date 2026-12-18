<?php
require_once '../auth.php';
requireRole([
    'admin',
    'records_officer'
]);
require_once __DIR__ . '/../db_connect.php';
// Deletion must use POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: patients.php");
    exit();
}
// Validate Patient ID
$id = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    header("Location: patients.php?delete_error=invalid");
    exit();
}
// Verify security token
$token = $_POST['csrf_token'] ?? '';
if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    header("Location: patients.php?delete_error=security");
    exit();
}
try {
    $stmt = $pdo->prepare(
        "DELETE FROM patients WHERE patient_id = :id"
    );
    $stmt->execute(['id' => $id]);
    if ($stmt->rowCount() > 0) {
        header("Location: patients.php?deleted=1");
        exit();
    }
    header("Location: patients.php?delete_error=notfound");
    exit();
} catch (PDOException $e) {
    // A related database record may prevent deletion
    header("Location: patients.php?delete_error=related");
    exit();
}