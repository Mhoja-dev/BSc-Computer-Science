<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../db_connect.php';
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$role = strtolower(trim($_SESSION['role'] ?? ''));
$userId = (int)$_SESSION['user_id'];
$canManageAppointments = in_array(
    $role,
    ['admin', 'receptionist'],
    true
);
if (!in_array($role, ['admin', 'receptionist', 'doctor'], true)) {
    http_response_code(403);
    exit('Access denied.');
}
// CSRF security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$message = '';
$error = '';
$doctorId = null;
// Identify logged-in doctor
if ($role === 'doctor') {
    $doctorStmt = $pdo->prepare("
        SELECT doctor_id
        FROM doctors
        WHERE user_id = ?
        LIMIT 1
    ");
    $doctorStmt->execute([$userId]);
    $doctorId = $doctorStmt->fetchColumn();
    if (!$doctorId) {
        http_response_code(403);
        exit('Your account is not linked to a doctor record. Please contact the administrator.');
    }
    $doctorId = (int)$doctorId;
}
// Register Appointment: Admin and Receptionist only
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageAppointments) {
        http_response_code(403);
        exit('You are not allowed to register appointments.');
    }
    $token = $_POST['csrf_token'] ?? '';
    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $error = "Invalid security request.";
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
        $appointment_date = $_POST['appointment_date'] ?? '';
        $appointment_time = $_POST['appointment_time'] ?? '';
        $notes = trim($_POST['notes'] ?? '');
        if (
            !$patient_id ||
            !$doctor_id ||
            $appointment_date === '' ||
            $appointment_time === ''
        ) {
            $error = "Please fill in all required fields.";
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO appointments
                    (
                        patient_id,
                        doctor_id,
                        appointment_date,
                        appointment_time,
                        notes
                    )
                    VALUES
                    (
                        :patient_id,
                        :doctor_id,
                        :appointment_date,
                        :appointment_time,
                        :notes
                    )
                ");
                $stmt->execute([
                    'patient_id' => $patient_id,
                    'doctor_id' => $doctor_id,
                    'appointment_date' => $appointment_date,
                    'appointment_time' => $appointment_time,
                    'notes' => $notes
                ]);
                header("Location: appointments.php?registered=1");
                exit();
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = "Appointment registration failed. Please check the selected records.";
            }
        }
    }
}
// Fetch Patients and Doctors for authorized registration users
$patients = [];
$doctors = [];
if ($canManageAppointments) {
    $patientStmt = $pdo->query("
        SELECT patient_id, full_name
        FROM patients
        ORDER BY full_name ASC
    ");
    $patients = $patientStmt->fetchAll(PDO::FETCH_ASSOC);
    $doctorStmt = $pdo->query("
        SELECT doctor_id, full_name, specialization
        FROM doctors
        ORDER BY full_name ASC
    ");
    $doctors = $doctorStmt->fetchAll(PDO::FETCH_ASSOC);
}
// Search Appointments
$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT
        a.appointment_id,
        p.full_name AS patient_name,
        d.full_name AS doctor_name,
        a.appointment_date,
        a.appointment_time,
        a.status,
        a.notes
    FROM appointments a
    INNER JOIN patients p
        ON a.patient_id = p.patient_id
    INNER JOIN doctors d
        ON a.doctor_id = d.doctor_id
";
$params = [];
$where = [];
// Doctor can only see their own appointments
if ($role === 'doctor') {
    $where[] = "a.doctor_id = :doctor_id";
    $params['doctor_id'] = $doctorId;
}
// Search conditions
if ($search !== '') {
    $where[] = "(
        p.full_name LIKE :patient_search
        OR d.full_name LIKE :doctor_search
        OR a.status LIKE :status_search
    )";
    $params['patient_search'] = '%' . $search . '%';
    $params['doctor_search'] = '%' . $search . '%';
    $params['status_search'] = '%' . $search . '%';
}
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$appointmentStmt = $pdo->prepare($sql);
$appointmentStmt->execute($params);
$appointments = $appointmentStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Appointment Management</title>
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
    max-width: 1100px;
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
    font-size: 27px;
}
.header p {
    margin-bottom: 0;
}
.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}
h2 {
    color: #673AB7;
    margin-top: 0;
}
label {
    display: block;
    margin-top: 15px;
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
/* Professional Search Design */
.search-form {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 15px 0 25px;
    padding: 12px;
    background: #f8f7fc;
    border: 1px solid #e5def2;
    border-radius: 10px;
}
.search-form input {
    flex: 1;
    min-width: 0;
    margin: 0;
    height: 46px;
    border: 1px solid #d6cce8;
    border-radius: 7px;
    padding: 12px;
    outline: none;
}
.search-form input:focus {
    border-color: #673AB7;
}
.search-form button {
    width: auto;
    min-width: 180px;
    height: 46px;
    margin: 0;
    padding: 0 20px;
    border-radius: 7px;
    white-space: nowrap;
}
@media(max-width: 600px) {
    .search-form {
        flex-direction: column;
        align-items: stretch;
    }
    .search-form button {
        width: 100%;
    }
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
    text-align: center;
}
.table-wrapper {
    overflow-x: auto;
}
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}
th {
    background: #673AB7;
    color: white;
    padding: 13px;
    text-align: left;
}
td {
    padding: 12px;
    border-bottom: 1px solid #eee;
}
tr:hover {
    background: #f9f7fc;
}
.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #673AB7;
    text-decoration: none;
    font-weight: bold;
}
@media(max-width: 600px) {
    body {
        padding: 12px;
    }
    .card {
        padding: 16px;
    }
    .header h1 {
        font-size: 22px;
    }
}
</style>
</head>
<body>
<div class="container">
    <?php
if (isset($_GET['updated'])) {
?>
    <div style="
        display: block;
        background: #d4edda;
        color: #155724;
        padding: 16px;
        margin: 15px 0 25px;
        text-align: center;
        border-radius: 8px;
        font-size: 16px;
        font-weight: bold;
        border: 1px solid #c3e6cb;
    ">
        ✓ Appointment Updated Successfully!
    </div>
<?php
}
?>
<?php
if (isset($_GET['deleted']) && $_GET['deleted'] == '1') {
?>
    <div style="
        display: block;
        background: #d4edda;
        color: #155724;
        padding: 16px;
        margin: 15px 0 25px;
        text-align: center;
        border-radius: 8px;
        font-size: 16px;
        font-weight: bold;
        border: 1px solid #c3e6cb;
    ">
        ✓ Appointment Deleted Successfully!
    </div>
<?php
}
?>
<a href="../dashboard.php" class="back">
    ← Back to Dashboard
</a>
<div class="header">
    <h1>APPOINTMENT MANAGEMENT</h1>
    <p>Hospital Appointment Registration and Administration</p>
</div>
<?php if (isset($_GET['registered']) && $_GET['registered'] == '1'): ?>
    <div class="success">
        ✓ Appointment Registered Successfully!
    </div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="error">
        <?php echo clean($error); ?>
    </div>
<?php endif; ?>
<?php if ($canManageAppointments): ?>
<div class="card">
    <h2>Register New Appointment</h2>
    <?php if (count($patients) === 0 || count($doctors) === 0): ?>
        <div class="error">
            Please register at least one patient and one doctor before creating an appointment.
        </div>
    <?php endif; ?>
    <form method="POST" action="">
        <input type="hidden"
               name="csrf_token"
               value="<?php echo clean($_SESSION['csrf_token']); ?>">
        <label>Select Patient</label>
        <select name="patient_id" required>
            <option value="">-- Select Patient --</option>
            <?php foreach ($patients as $patient): ?>
                <option value="<?php echo (int)$patient['patient_id']; ?>">
                    <?php echo clean($patient['full_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Select Doctor</label>
        <select name="doctor_id" required>
            <option value="">-- Select Doctor --</option>
            <?php foreach ($doctors as $doctor): ?>
                <option value="<?php echo (int)$doctor['doctor_id']; ?>">
                    <?php
                    echo clean($doctor['full_name'])
                        . ' - '
                        . clean($doctor['specialization']);
                    ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Appointment Date</label>
        <input type="date"
               name="appointment_date"
               required>
        <label>Appointment Time</label>
        <input type="time"
               name="appointment_time"
               required>
        <label>Additional Notes</label>
        <textarea name="notes"
                  rows="4"
                  placeholder="Enter appointment details (optional)"></textarea>
        <button type="submit">
            Register Appointment
        </button>
    </form>
</div>
<?php endif; ?>
<div class="card">
    <h2>View Appointments</h2>
    <form method="GET" action="" class="search-form">
    <input
        type="text"
        name="search"
        placeholder="Search by patient name, doctor name or status..."
        value="<?php echo clean($search); ?>"
    >
    <button type="submit">
        <span>🔍</span> Search Appointment
    </button>
</form>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Appointment ID</th>
                    <th>Patient Name</th>
                    <th>Doctor Name</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <?php if ($canManageAppointments): ?>
    <th>Action</th>
<?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if (count($appointments) > 0): ?>
                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td>
                            <?php echo (int)$appointment['appointment_id']; ?>
                        </td>
                        <td>
                            <?php echo clean($appointment['patient_name']); ?>
                        </td>
                        <td>
                            <?php echo clean($appointment['doctor_name']); ?>
                        </td>
                        <td>
                            <?php echo clean($appointment['appointment_date']); ?>
                        </td>
                        <td>
                            <?php echo clean($appointment['appointment_time']); ?>
                </td>
                <td>
    <?php
    $status = $appointment['status'];
    $statusStyles = [
        'Pending'   => 'background:#fff3cd; color:#856404;',
        'Confirmed' => 'background:#cce5ff; color:#004085;',
        'Completed' => 'background:#d4edda; color:#155724;',
        'Cancelled' => 'background:#f8d7da; color:#721c24;'
    ];
    $style = $statusStyles[$status] ?? 'background:#eeeeee; color:#333333;';
    ?>
    <span style="
        <?php echo $style; ?>
        padding:7px 13px;
        border-radius:20px;
        font-weight:bold;
        font-size:12px;
        display:inline-block;
    ">
        <?php echo htmlspecialchars($status); ?>
    </span>
</td>
<?php if ($canManageAppointments); ?>
<td style="white-space:nowrap;">
    <!-- EDIT APPOINTMENT -->
    <a href="edit_appointment.php?id=<?php echo (int)$appointment['appointment_id']; ?>"
       style="color:#2196F3; font-weight:bold; text-decoration:none;">
        Edit
    </a>
    <!-- UPDATE STATUS -->
    <form action="update_appointment_status.php"
          method="POST"
          style="display:inline-block; margin-left:8px;">
        <input type="hidden" name="appointment_id"
               value="<?php echo (int)$appointment['appointment_id']; ?>">
        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <select name="status"
                style="width:auto; padding:6px; border-radius:5px;">
            <?php
            $statuses = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
            foreach ($statuses as $status):
            ?>
                <option value="<?php echo $status; ?>"
                    <?php echo ($appointment['status'] === $status) ? 'selected' : ''; ?>>
                    <?php echo $status; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit"
                style="width:auto; margin:0; padding:6px 9px;
                       background:#6f42c1; color:white; border:none;
                       border-radius:5px; cursor:pointer;">
            Update
        </button>
    </form>
    <!-- DELETE APPOINTMENT -->
    <form action="delete_appointment.php"
          method="POST"
          onsubmit="return confirm('Are you sure you want to delete this appointment?');"
          style="display:inline-block; margin-left:5px;">
        <input type="hidden" name="appointment_id"
               value="<?php echo (int)$appointment['appointment_id']; ?>">
        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit"
                style="width:auto; margin:0; padding:6px 9px;
                       background:#dc3545; color:white; border:none;
                       border-radius:5px; cursor:pointer;">
            Delete
        </button>
    </form>
</td>
                        </td>
                        <?php
if (isset($_GET['status_updated']) && $_GET['status_updated'] == '1') {
?>
    <div style="
        display: block;
        background: #d4edda;
        color: #155724;
        padding: 16px;
        margin: 15px 0 25px;
        text-align: center;
        border-radius: 8px;
        font-size: 16px;
        font-weight: bold;
        border: 1px solid #c3e6cb;
    ">
        ✓ Appointment Status Updated Successfully!
    </div>
<?php
}
?>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align:center;">
                        No Appointments Found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
</body>
</html>