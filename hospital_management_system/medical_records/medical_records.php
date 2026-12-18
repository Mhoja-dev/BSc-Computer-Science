<?php
require_once '../auth.php';
requireRole([
    'admin',
    'doctor',
    'records_officer'
]);
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../db_connect.php';
// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Clean input
function clean($data) {
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}
$success = '';
$error = '';
// Register Medical Record
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $error = "Security verification failed.";
    } else {
        $patient_id = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);
        $doctor_id = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT);
        $diagnosis = trim($_POST['diagnosis'] ?? '');
        $treatment = trim($_POST['treatment'] ?? '');
        $record_date = $_POST['record_date'] ?? '';
        if (
            !$patient_id || !$doctor_id ||
            $diagnosis === '' || $treatment === '' ||
            $record_date === ''
        ) {
            $error = "Please fill in all required fields.";
        } else {
            try {
                // Verify patient and doctor exist
                $verify = $pdo->prepare("
                    SELECT
                        (SELECT COUNT(*) FROM patients WHERE patient_id = :patient_id) AS patient_exists,
                        (SELECT COUNT(*) FROM doctors WHERE doctor_id = :doctor_id) AS doctor_exists
                ");
                $verify->execute([
                    'patient_id' => $patient_id,
                    'doctor_id' => $doctor_id
                ]);
                $check = $verify->fetch(PDO::FETCH_ASSOC);
                if (!$check['patient_exists'] || !$check['doctor_exists']) {
                    $error = "Selected patient or doctor does not exist.";
                } else {
                    $insert = $pdo->prepare("
                        INSERT INTO medical_records
                        (patient_id, doctor_id, diagnosis, treatment, record_date)
                        VALUES
                        (:patient_id, :doctor_id, :diagnosis, :treatment, :record_date)
                    ");
                    $insert->execute([
                        'patient_id' => $patient_id,
                        'doctor_id' => $doctor_id,
                        'diagnosis' => $diagnosis,
                        'treatment' => $treatment,
                        'record_date' => $record_date
                    ]);
                    header("Location: medical_records.php?registered=1");
                    exit();
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = "Medical record could not be saved. Please try again.";
            }
        }
    }
}
// Fetch patients
$patientsQuery = $pdo->query("
    SELECT patient_id, full_name
    FROM patients
    ORDER BY full_name ASC
");
$patients = $patientsQuery->fetchAll(PDO::FETCH_ASSOC);
// Fetch doctors
$doctorsQuery = $pdo->query("
    SELECT doctor_id, full_name, specialization
    FROM doctors
    ORDER BY full_name ASC
");
$doctors = $doctorsQuery->fetchAll(PDO::FETCH_ASSOC);
// Fetch medical records
$recordsQuery = $pdo->query("
    SELECT
        mr.record_id,
        mr.patient_id,
        mr.doctor_id,
        mr.diagnosis,
        mr.treatment,
        mr.record_date,
        mr.created_at,
        p.full_name AS patient_name,
        d.full_name AS doctor_name
    FROM medical_records mr
    INNER JOIN patients p ON mr.patient_id = p.patient_id
    INNER JOIN doctors d ON mr.doctor_id = d.doctor_id
    ORDER BY mr.record_id DESC
");
// Search Medical Records
$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT
        mr.*,
        p.full_name AS patient_name,
        d.full_name AS doctor_name
    FROM medical_records mr
    INNER JOIN patients p
        ON mr.patient_id = p.patient_id
    INNER JOIN doctors d
        ON mr.doctor_id = d.doctor_id
";
if ($search !== '') {
    $sql .= "
        WHERE
            CAST(mr.record_id AS CHAR) LIKE :record_id
            OR p.full_name LIKE :patient_name
            OR d.full_name LIKE :doctor_name
            OR mr.diagnosis LIKE :diagnosis
            OR mr.treatment LIKE :treatment
    ";
}
$sql .= " ORDER BY mr.record_id DESC";
$stmt = $pdo->prepare($sql);
if ($search !== '') {
    $keyword = "%{$search}%";
    $stmt->execute([
        ':record_id' => $keyword,
        ':patient_name' => $keyword,
        ':doctor_name' => $keyword,
        ':diagnosis' => $keyword,
        ':treatment' => $keyword
    ]);
} else {
    $stmt->execute();
}
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Medical Records Management</title>
<style>
* {
    box-sizing: border-box;
}
body {
    margin: 0;
    padding: 20px;
    font-family: Arial, sans-serif;
    background: #f4f5fa;
    color: #333;
}
.container {
    max-width: 1200px;
    margin: auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
}
h2 {
    color: #6f42c1;
    text-align: center;
    margin-bottom: 25px;
}
h3 {
    color: #6f42c1;
    margin-top: 30px;
}
.form-group {
    margin-bottom: 17px;
}
label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}
input, select, textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
}
textarea {
    min-height: 90px;
    resize: vertical;
}
button {
    background: #6f42c1;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
}
button:hover {
    background: #59339d;
}
.message {
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 6px;
    text-align: center;
    font-weight: bold;
}
.success {
    background: #d4edda;
    color: #155724;
}
.error {
    background: #f8d7da;
    color: #721c24;
}
.table-wrapper {
    overflow-x: auto;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}
th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}
th {
    background: #6f42c1;
    color: white;
}
tr:hover {
    background: #f8f5ff;
}
@media (max-width: 600px) {
    body {
        padding: 8px;
    }
    .container {
        padding: 14px;
    }
}
</style>
</head>
<body>
    <div style="margin: 20px; text-align: left;">
    <a href="../dashboard.php"
       style="display: inline-block;
              background-color: #6c3483;
              color: white;
              padding: 12px 20px;
              text-decoration: none;
              border-radius: 6px;
              font-weight: bold;">
        ← Back to Dashboard
    </a>
</div>
<div class="container">
<h2>MEDICAL RECORDS MANAGEMENT</h2>
<?php if (isset($_GET['registered']) && $_GET['registered'] == '1'): ?>
    <div class="message success">
        ✓ Medical Record Registered Successfully!
    </div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="message error">
        <?php echo clean($error); ?>
    </div>
<?php endif; ?>
<h3>Register Medical Record</h3>
<form method="POST" action="medical_records.php">
    <input type="hidden" name="csrf_token"
           value="<?php echo clean($_SESSION['csrf_token']); ?>">
    <div class="form-group">
        <label>Select Patient</label>
        <select name="patient_id" required>
            <option value="">-- Select Patient --</option>
            <?php foreach ($patients as $patient): ?>
                <option value="<?php echo (int)$patient['patient_id']; ?>">
                    <?php echo clean($patient['full_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Select Doctor</label>
        <select name="doctor_id" required>
            <option value="">-- Select Doctor --</option>
            <?php foreach ($doctors as $doctor): ?>
                <option value="<?php echo (int)$doctor['doctor_id']; ?>">
                    <?php
                    echo clean($doctor['full_name']) .
                         ' - ' . clean($doctor['specialization']);
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Diagnosis</label>
        <textarea name="diagnosis" required></textarea>
    </div>
    <div class="form-group">
        <label>Treatment</label>
        <textarea name="treatment" required></textarea>
    </div>
    <div class="form-group">
        <label>Record Date</label>
        <input type="date" name="record_date" required>
    </div>
    <button type="submit">Save Medical Record</button>
</form>
<h3>View Medical Records</h3>
<form method="GET" action="medical_records.php"
      style="margin:15px 0; display:flex; gap:10px;">
    <input
        type="text"
        name="search"
        placeholder="Search by patient, doctor, diagnosis..."
        value="<?= htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        style="padding:11px; width:320px; border:1px solid #ccc; border-radius:5px;"
    >
    <button type="submit"
            style="background:#6c3483; color:white;
                   padding:10px 20px; border:none;
                   border-radius:5px; cursor:pointer;">
        Search
    </button>
    <a href="medical_records.php"
       style="background:#777; color:white;
              padding:10px 18px; text-decoration:none;
              border-radius:5px;">
        Reset
    </a>
</form>
<?php if (isset($_GET['deleted']) && $_GET['deleted'] == '1'): ?>
    <div style="background:#d4edda;
                color:#155724;
                padding:12px;
                margin:15px 0;
                border-radius:6px;
                text-align:center;">
        Medical Record Deleted Successfully!
    </div>
<?php elseif (isset($_GET['deleted']) && $_GET['deleted'] == '0'): ?>
    <div style="background:#f8d7da;
                color:#721c24;
                padding:12px;
                margin:15px 0;
                border-radius:6px;">
        Medical Record was not found or has already been deleted.
    </div>
<?php endif; ?>
<div class="table-wrapper">
<table>
<thead>
<tr>
    <th>Record ID</th>
    <th>Patient Name</th>
    <th>Doctor Name</th>
    <th>Diagnosis</th>
    <th>Treatment</th>
    <th>Record Date</th>
    <th>Action</th>
</tr>
</thead>
<tbody>
<?php if (count($records) > 0): ?>
    <?php foreach ($records as $record): ?>
        <tr>
            <td><?php echo (int)$record['record_id']; ?> </td>
            <td><?php echo clean($record['patient_name']); ?></td>
            <td><?php echo clean($record['doctor_name']); ?></td>
            <td><?php echo clean($record['diagnosis']); ?></td>
            <td><?php echo clean($record['treatment']); ?></td>
            <td><?php echo clean($record['record_date']); ?></td>
            <td style="text-align:center;">
    <a href="edit_medical_records.php?id=<?php echo (int)$record['record_id']; ?>"
       style="background:#6c3483;
              color:white;
              padding:8px 16px;
              text-decoration:none;
              border-radius:5px;">
        Edit
    </a>
      <!-- Delete Button -->
    <form method="POST"
          action="delete_medical_records.php"
          style="display:inline-block; margin-left:5px;"
          onsubmit="return confirm('Are you sure you want to delete this medical record? This action cannot be undone.');">
        <input type="hidden" name="record_id"
               value="<?php echo (int)$record['record_id']; ?>">
        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit"
                style="background:#dc3545;
                       color:white;
                       padding:8px 14px;
                       border:none;
                       border-radius:5px;
                       cursor:pointer;">
            Delete
        </button>
    </form>
</td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr>
        <td colspan="6" style="text-align:center;">
            No Medical Records Found.
        </td>
    </tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</body>
</html>