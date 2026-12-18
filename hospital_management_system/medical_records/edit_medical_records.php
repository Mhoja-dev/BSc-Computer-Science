<?php
require_once '../auth.php';
requireRole([
    'admin',
    'doctor',
    'records_officer'
]);
require_once "../db_connect.php";
// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Get record ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid Medical Record ID");
}
$record_id = (int) $_GET['id'];
// Fetch medical record
 $stmt = $pdo->prepare("
    SELECT *
    FROM medical_records
    WHERE record_id = :record_id
    LIMIT 1
");
$stmt->execute([
    ':record_id' => $record_id
]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$record) {
    die("Medical Record Not Found. ID: " . $record_id);
}
// Fetch patients
$patients = $pdo->query("
    SELECT patient_id, full_name FROM patients
    ORDER BY full_name ASC
")->fetchAll(PDO::FETCH_ASSOC);
// Fetch doctors
$doctors = $pdo->query("
    SELECT doctor_id, full_name FROM doctors
    ORDER BY full_name ASC
")->fetchAll(PDO::FETCH_ASSOC);
$message = "";
// Update record
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please refresh the page.");
    }
    $patient_id = (int) $_POST['patient_id'];
    $doctor_id = (int) $_POST['doctor_id'];
    $diagnosis = trim($_POST['diagnosis']);
    $treatment = trim($_POST['treatment']);
    $record_date = $_POST['record_date'];
    // Verify selected patient and doctor
    $check = $pdo->prepare("
        SELECT
            (SELECT COUNT(*) FROM patients WHERE patient_id = ?) AS patient_exists,
            (SELECT COUNT(*) FROM doctors WHERE doctor_id = ?) AS doctor_exists
    ");
    $check->execute([$patient_id, $doctor_id]);
    $valid = $check->fetch(PDO::FETCH_ASSOC);
    if (
        !$valid['patient_exists'] ||
        !$valid['doctor_exists'] ||
        $diagnosis === '' ||
        $treatment === '' ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $record_date)
    ) {
        $message = "Please enter valid information in all fields.";
    } else {
        $update = $pdo->prepare("
            UPDATE medical_records
            SET patient_id = ?,
                doctor_id = ?,
                diagnosis = ?,
                treatment = ?,
                record_date = ?
            WHERE record_id = ?
        ");
        $update->execute([
            $patient_id,
            $doctor_id,
            $diagnosis,
            $treatment,
            $record_date,
            $record_id
        ]);
        header("Location: medical_records.php?updated=1");
        exit();
    }
}
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Medical Record</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f8;
            margin: 0;
            padding: 25px;
        }
        .container {
            max-width: 650px;
            margin: 20px auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }
        h2 {
            color: #6c3483;
            text-align: center;
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }
        input, select, textarea {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }
        textarea {
            min-height: 90px;
            resize: vertical;
        }
        button {
            width: 100%;
            margin-top: 22px;
            padding: 12px;
            background: #6c3483;
            color: white;
            border: none;
            border-radius: 5px;
            font-weight: bold;
            cursor: pointer;
        }
        button:hover {
            background: #512e5f;
        }
        .back {
            display: inline-block;
            margin-bottom: 15px;
            color: #6c3483;
            text-decoration: none;
            font-weight: bold;
        }
        .error {
            background: #fce4e4;
            color: #a00000;
            padding: 10px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
<div class="container">
    <a href="medical_records.php" class="back">
        ← Back to Medical Records
    </a>
    <h2>Edit Medical Record</h2>
    <?php if ($message): ?>
        <p class="error"><?= e($message) ?></p>
    <?php endif; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION['csrf_token']) ?>">
        <label>Patient Name</label>
        <select name="patient_id" required>
            <?php foreach ($patients as $patient): ?>
                <option value="<?= e($patient['patient_id']) ?>"
                    <?= $record['patient_id'] == $patient['patient_id'] ? 'selected' : '' ?>>
                    <?= e($patient['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Doctor Name</label>
        <select name="doctor_id" required>
            <?php foreach ($doctors as $doctor): ?>
                <option value="<?= e($doctor['doctor_id']) ?>"
                    <?= $record['doctor_id'] == $doctor['doctor_id'] ? 'selected' : '' ?>>
                    <?= e($doctor['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Diagnosis</label>
        <textarea name="diagnosis" required><?= e($record['diagnosis']) ?></textarea>
        <label>Treatment</label>
        <textarea name="treatment" required><?= e($record['treatment']) ?></textarea>
        <label>Record Date</label>
        <input type="date" name="record_date"
               value="<?= e($record['record_date']) ?>" required>
        <button type="submit">Update Medical Record</button>
    </form>
</div>
</body>
</html>