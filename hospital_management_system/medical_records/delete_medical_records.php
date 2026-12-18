<?php
require_once '../auth.php';
requireRole([
    'admin',
    'doctor',
    'records_officer'
]);
require_once __DIR__ . '/../db_connect.php';
// Allow deletion only through POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: medical_records.php");
    exit();
}
// Verify CSRF token
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die("Invalid request. Please return to Medical Records and try again.");
}
// Validate record ID
if (!isset($_POST['record_id']) || !ctype_digit($_POST['record_id'])) {
    die("Invalid Medical Record ID.");
}
$record_id = (int) $_POST['record_id'];
try {
    $stmt = $pdo->prepare("
        DELETE FROM medical_records
        WHERE record_id = ?
    ");
    $stmt->execute([$record_id]);
    if ($stmt->rowCount() > 0) {
        header("Location: medical_records.php?deleted=1");
        exit();
    } else {
        header("Location: medical_records.php?deleted=0");
        exit();
    }
} catch (PDOException $e) {
    die("Unable to delete this medical record. Please check database constraints.");
}