<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: appointments.php?
    updated=1");
    exit();
}
require_once __DIR__ . '/../db_connect.php';
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
// Validate Appointment ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    die("Invalid Appointment ID");
}
// Generate CSRF token if necessary
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Fetch appointment
$stmt = $pdo->prepare("
    SELECT *
    FROM appointments
    WHERE appointment_id = :id
");
$stmt->execute(['id' => $id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$appointment) {
    die("Appointment Not Found");
}
// Fetch patients
$patientStmt = $pdo->query("
    SELECT patient_id, full_name
    FROM patients
    ORDER BY full_name ASC
");
$patients = $patientStmt->fetchAll(PDO::FETCH_ASSOC);
// Fetch doctors
$doctorStmt = $pdo->query("
    SELECT doctor_id, full_name, specialization
    FROM doctors
    ORDER BY full_name ASC
");
$doctors = $doctorStmt->fetchAll(PDO::FETCH_ASSOC);
$message = '';
// Update appointment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $message = "Invalid security request.";
    } else {
        $patient_id = filter_input(
            INPUT_POST,
            'patient_id',
            FILTER_VALIDATE_INT
        );
        $doctor_id = filter_input(
            INPUT_POST,
            'doctor_id',
            FILTER_VALIDATE_INT
        );
        $appointment_date = trim($_POST['appointment_date'] ?? '');
        $appointment_time = trim($_POST['appointment_time'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        if (
            !$patient_id ||
            !$doctor_id ||
            $appointment_date === '' ||
            $appointment_time === ''
        ) {
            $message = "Please fill in all required fields.";
        } else {
            try {
                $update = $pdo->prepare("
                    UPDATE appointments
                    SET
                        patient_id = :patient_id,
                        doctor_id = :doctor_id,
                        appointment_date = :appointment_date,
                        appointment_time = :appointment_time,
                        notes = :notes
                    WHERE appointment_id = :id
                ");
                $update->execute([
                    'patient_id' => $patient_id,
                    'doctor_id' => $doctor_id,
                    'appointment_date' => $appointment_date,
                    'appointment_time' => $appointment_time,
                    'notes' => $notes,
                    'id' => $id
                ]);
                header("Location: appointments.php?updated=1");
                exit();
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $message = "Appointment update failed. Please check your information.";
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
<title>Edit Appointment</title>
<style>
* {
    box-sizing: border-box;
}
body {
    font-family: Arial, sans-serif;
    background: #f4f1fa;
    margin: 0;
    padding: 25px;
}
.container {
    max-width: 650px;
    margin: 35px auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}
h2 {
    text-align: center;
    color: #673AB7;
    margin-bottom: 25px;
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
    margin-top: 25px;
    background: #673AB7;
    color: white;
    border: none;
    border-radius: 7px;
    font-weight: bold;
    font-size: 15px;
    cursor: pointer;
}
button:hover {
    background: #512DA8;
}
.message {
    background: #f8d7da;
    color: #721c24;
    padding: 12px;
    border-radius: 6px;
    text-align: center;
}
.back {
    display: block;
    margin-top: 20px;
    text-align: center;
    color: #673AB7;
    text-decoration: none;
    font-weight: bold;
}
</style>
</head>
<body>
    <?php if (isset($_GET['updated']) && $_GET['updated'] == '1'): ?>
    <div style="
        background-color: #d4edda;
        color: #155724;
        padding: 15px;
        margin: 15px auto;
        max-width: 900px;
        text-align: center;
        border-radius: 8px;
        font-weight: bold;
        border: 1px solid #c3e6cb;
    ">
        ✓ Appointment Updated Successfully!
    </div>
<?php endif; ?>
<div class="container">
    <h2>Edit Appointment Information</h2>
    <?php if ($message !== ''): ?>
        <div class="message">
            <?php echo clean($message); ?>
        </div>
    <?php endif; ?>
    <form method="POST" action="">
        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo clean($_SESSION['csrf_token']); ?>"
        >
        <label>Select Patient</label>
        <select name="patient_id" required>
            <?php foreach ($patients as $patient): ?>
                <option
                    value="<?php echo (int)$patient['patient_id']; ?>"
                    <?php echo ((int)$appointment['patient_id'] === (int)$patient['patient_id']) ? 'selected' : ''; ?>
                >
                    <?php echo clean($patient['full_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Select Doctor</label>
        <select name="doctor_id" required>
            <?php foreach ($doctors as $doctor): ?>
                <option
                    value="<?php echo (int)$doctor['doctor_id']; ?>"
                    <?php echo ((int)$appointment['doctor_id'] === (int)$doctor['doctor_id']) ? 'selected' : ''; ?>
                >
                    <?php
                    echo clean($doctor['full_name'])
                        . ' - '
                        . clean($doctor['specialization']);
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Appointment Date</label>
        <input
            type="date"
            name="appointment_date"
            value="<?php echo clean($appointment['appointment_date']); ?>"
            required
        >
        <label>Appointment Time</label>
        <input
            type="time"
            name="appointment_time"
            value="<?php echo clean(substr($appointment['appointment_time'], 0, 5)); ?>"
            required
        >
        <label>Additional Notes</label>
        <textarea
            name="notes"
            rows="4"
            placeholder="Enter appointment details..."
        ><?php echo clean($appointment['notes'] ?? ''); ?></textarea>
        <button type="submit">
            Update Appointment
        </button>
    </form>
    <a href="appointments.php" class="back">
        ← Back to Appointments
    </a>
</div>
</body>
</html>