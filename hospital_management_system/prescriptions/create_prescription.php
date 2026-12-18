<?php
session_start();
require_once __DIR__ . '/../db_connect.php';
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
// Login verification
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
$userId = (int)$_SESSION['user_id'];
$role = strtolower(trim($_SESSION['role'] ?? ''));
// Doctors only
if ($role !== 'doctor') {
    http_response_code(403);
    exit("Access denied. Doctors only.");
}
// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$error = '';
// Identify logged-in doctor
$doctorStmt = $pdo->prepare("
    SELECT doctor_id, full_name
    FROM doctors
    WHERE user_id = ?
    LIMIT 1
");
$doctorStmt->execute([$userId]);
$doctor = $doctorStmt->fetch(PDO::FETCH_ASSOC);
if (!$doctor) {
    http_response_code(403);
    exit("Your account is not linked to a doctor record.");
}
$doctorId = (int)$doctor['doctor_id'];
// Fetch patients
$patientStmt = $pdo->query("
    SELECT patient_id, full_name
    FROM patients
    ORDER BY full_name ASC
");
$patients = $patientStmt->fetchAll(PDO::FETCH_ASSOC);
// Fetch active medicines
$medicineStmt = $pdo->query("
    SELECT medicine_id, medicine_name, strength, dosage_form
    FROM medicines
    WHERE is_active = 1
    ORDER BY medicine_name ASC
");
$medicines = $medicineStmt->fetchAll(PDO::FETCH_ASSOC);
// Save prescription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $error = "Invalid security request.";
    } else {
        $patientId = filter_input(
            INPUT_POST,
            'patient_id',
            FILTER_VALIDATE_INT
        );
        $medicineId = filter_input(
            INPUT_POST,
            'medicine_id',
            FILTER_VALIDATE_INT
        );
        $dosage = trim($_POST['dosage'] ?? '');
        $frequency = trim($_POST['frequency'] ?? '');
        $duration = trim($_POST['duration'] ?? '');
        $quantity = filter_input(
            INPUT_POST,
            'quantity_prescribed',
            FILTER_VALIDATE_INT
        );
        $instructions = trim($_POST['instructions'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        if (
            !$patientId ||
            !$medicineId ||
            $dosage === '' ||
            $frequency === '' ||
            $duration === '' ||
            !$quantity ||
            $quantity < 1
        ) {
            $error = "Please fill in all required fields correctly.";
        } else {
            try {
                // Verify patient exists
                $checkPatient = $pdo->prepare("
                    SELECT patient_id
                    FROM patients
                    WHERE patient_id = ?
                ");
                $checkPatient->execute([$patientId]);
                if (!$checkPatient->fetchColumn()) {
                    throw new Exception("Selected patient was not found.");
                }
                // Verify medicine is active
                $checkMedicine = $pdo->prepare("
                    SELECT medicine_id
                    FROM medicines
                    WHERE medicine_id = ?
                    AND is_active = 1
                ");
                $checkMedicine->execute([$medicineId]);
                if (!$checkMedicine->fetchColumn()) {
                    throw new Exception("Selected medicine is unavailable.");
                }
                $pdo->beginTransaction();
                // Create prescription
                $prescriptionStmt = $pdo->prepare("
                    INSERT INTO prescriptions
                    (
                        patient_id,
                        doctor_id,
                        prescribed_by,
                        prescription_date,
                        notes,
                        status
                    )
                    VALUES (?, ?, ?, NOW(), ?, 'pending')
                ");
                $prescriptionStmt->execute([
                    $patientId,
                    $doctorId,
                    $userId,
                    $notes
                ]);
                $prescriptionId = (int)$pdo->lastInsertId();
                // Add prescription item
                $itemStmt = $pdo->prepare("
                    INSERT INTO prescription_items
                    (
                        prescription_id,
                        medicine_id,
                        dosage,
                        frequency,
                        duration,
                        quantity_prescribed,
                        quantity_dispensed,
                        instructions,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?, 0, ?, 'pending')
                ");
                $itemStmt->execute([
                    $prescriptionId,
                    $medicineId,
                    $dosage,
                    $frequency,
                    $duration,
                    $quantity,
                    $instructions
                ]);
                $pdo->commit();
                header("Location: create_prescription.php?success=1");
                exit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($e->getMessage());
                $error = "Prescription could not be saved. Please check the information and try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Prescription | HMS</title>
<style>
* {
    box-sizing: border-box;
}
body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f4f1fa;
    color: #333;
}
.container {
    max-width: 850px;
    margin: auto;
}
.header {
    background: #673AB7;
    color: white;
    padding: 25px;
    border-radius: 12px;
    text-align: center;
    margin-bottom: 25px;
}
.header h1 {
    margin: 0;
}
.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}
h2 {
    color: #673AB7;
}
label {
    display: block;
    margin-top: 17px;
    font-weight: bold;
}
input, select, textarea {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}
textarea {
    resize: vertical;
}
button {
    width: 100%;
    padding: 13px;
    margin-top: 22px;
    background: #673AB7;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}
button:hover {
    background: #512DA8;
}
.success {
    background: #d4edda;
    color: #155724;
    padding: 15px;
    border-radius: 7px;
    margin-bottom: 20px;
    text-align: center;
    font-weight: bold;
}
.error {
    background: #f8d7da;
    color: #721c24;
    padding: 15px;
    border-radius: 7px;
    margin-bottom: 20px;
}
.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #673AB7;
    text-decoration: none;
    font-weight: bold;
}
.doctor-info {
    background: #f4f1fa;
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 20px;
}
@media(max-width: 600px) {
    body {
        padding: 12px;
    }
    .card {
        padding: 16px;
    }
}
</style>
</head>
<body>
<div class="container">
<a href="../dashboard.php" class="back">
    ← Back to Dashboard
</a>
<div class="header">
    <h1>CREATE PRESCRIPTION</h1>
    <p>Hospital Management System</p>
</div>
<?php if (isset($_GET['success'])): ?>
    <div class="success">
        Prescription saved successfully!
    </div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="error">
        <?= clean($error) ?>
    </div>
<?php endif; ?>
<div class="card">
    <h2>Prescription Information</h2>
    <div class="doctor-info">
        <strong>Doctor:</strong>
        <?= clean($doctor['full_name']) ?>
    </div>
    <?php if (count($patients) === 0): ?>
        <div class="error">
            No registered patients found.
        </div>
    <?php elseif (count($medicines) === 0): ?>
        <div class="error">
            No active medicines found in the system.
        </div>
    <?php else: ?>
    <form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= clean($_SESSION['csrf_token']) ?>"
        >
        <label>Select Patient</label>
        <select name="patient_id" required>
            <option value="">-- Select Patient --</option>
            <?php foreach ($patients as $patient): ?>
                <option value="<?= (int)$patient['patient_id'] ?>">
                    <?= clean($patient['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Select Medicine</label>
        <select name="medicine_id" required>
            <option value="">-- Select Medicine --</option>
            <?php foreach ($medicines as $medicine): ?>
                <option value="<?= (int)$medicine['medicine_id'] ?>">
                    <?= clean($medicine['medicine_name']) ?>
                    <?= $medicine['strength'] ? ' - ' . clean($medicine['strength']) : '' ?>
                    <?= $medicine['dosage_form'] ? ' - ' . clean($medicine['dosage_form']) : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Dosage</label>
        <input
            type="text"
            name="dosage"
            maxlength="100"
            placeholder="Enter clinician-approved dosage"
            required
        >
        <label>Frequency</label>
        <input
            type="text"
            name="frequency"
            maxlength="100"
            placeholder="Enter clinician-approved frequency"
            required
        >
        <label>Duration</label>
        <input
            type="text"
            name="duration"
            maxlength="100"
            placeholder="Enter clinician-approved duration"
            required
        >
        <label>Quantity Prescribed</label>
        <input
            type="number"
            name="quantity_prescribed"
            min="1"
            required
        >
        <label>Instructions</label>
        <textarea
            name="instructions"
            rows="3"
            placeholder="Enter approved instructions"
        ></textarea>
        <label>Prescription Notes</label>
        <textarea
            name="notes"
            rows="3"
            placeholder="Additional prescription notes"
        ></textarea>
        <button type="submit">
            Save Prescription
        </button>
    </form>
    <?php endif; ?>
</div>
</div>
</body>
</html>