<?php
require_once '../auth.php';
requireRole([
    'admin',
    'receptionist',
    'doctor',
    'records_officer'
]);
// Generate CSRF security token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$deleteMessage = '';
if (isset($_GET['deleted']) && $_GET['deleted'] == '1') {
    $deleteMessage = 'Patient Deleted Successfully!';
}
$deleteError = '';
if (isset($_GET['delete_error'])) {
    $deleteError = 'Unable to delete patient. Please check and try again.';
}
// Protect page: Require successful login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../db_connect.php';
// Database connection
require_once __DIR__ . '/../db_connect.php';
$message = "";
$messageType = "";
// Register new patient
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_patient'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $age = filter_var($_POST['age'] ?? '', FILTER_VALIDATE_INT);
    $phone = trim($_POST['phone'] ?? '');
    if ($full_name === '' || !in_array($gender, ['Male', 'Female'], true)
        || $age === false || $age < 0 || $age > 120 || $phone === '') {
        $message = "Please enter valid patient information.";
        $messageType = "error";
    } else {
        try {
            $sql = "INSERT INTO patients
                    (full_name, gender, age, phone)
                    VALUES (:full_name, :gender, :age, :phone)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':full_name' => $full_name,
                ':gender' => $gender,
                ':age' => $age,
                ':phone' => $phone
            ]);
            $message = "Patient registered successfully!";
            $messageType = "success";
        } catch (PDOException $e) {
            $message = "Unable to register patient. Please try again.";
            $messageType = "error";
        }
    }
}
// Search patients
$search = trim($_GET['search'] ?? '');
try {
    if ($search !== '') {
        $sql = "SELECT * FROM patients
                WHERE full_name LIKE :search
                OR phone LIKE :search
                ORDER BY patient_id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':search' => "%$search%"]);
    } else {
        $stmt = $pdo->query(
            "SELECT * FROM patients ORDER BY patient_id DESC"
        );
    }
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Statistics
    $totalPatients = (int) $pdo->query(
        "SELECT COUNT(*) FROM patients"
    )->fetchColumn();
    $malePatients = (int) $pdo->query(
        "SELECT COUNT(*) FROM patients WHERE gender = 'Male'"
    )->fetchColumn();
    $femalePatients = (int) $pdo->query(
        "SELECT COUNT(*) FROM patients WHERE gender = 'Female'"
    )->fetchColumn();
} catch (PDOException $e) {
    $patients = [];
    $totalPatients = 0;
    $malePatients = 0;
    $femalePatients = 0;
    $message = "Database error. Please check your database connection.";
    $messageType = "error";
}
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management | Hospital Management System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }
        body {
            background: #f4f5fb;
            color: #25243a;
        }
        .header {
            background: #ffffff;
            padding: 22px 35px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e8e6f0;
        }
        .header h2 {
            color: #6541a5;
            font-size: 23px;
        }
        .header a {
            text-decoration: none;
            color: white;
            background: #6541a5;
            padding: 11px 18px;
            border-radius: 7px;
        }
        .container {
            padding: 30px;
            max-width: 1400px;
            margin: auto;
        }
        .page-title {
            margin-bottom: 25px;
        }
        .page-title h1 {
            font-size: 27px;
            margin-bottom: 8px;
        }
        .page-title p {
            color: #77758a;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #202044;
            padding: 25px;
            border-radius: 12px;
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .stat-card p {
            color: #d0cde5;
            margin-bottom: 12px;
        }
        .stat-card h2 {
            font-size: 30px;
        }
        .content-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }
        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .section-heading h2 {
            font-size: 20px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 14px;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd9e8;
            border-radius: 7px;
            outline: none;
            background: #fff;
        }
        .form-group input:focus,
        .form-group select:focus {
            border-color: #6541a5;
        }
        .submit-btn {
            margin-top: 20px;
            padding: 13px 22px;
            border: none;
            background: #6541a5;
            color: white;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }
        .submit-btn:hover {
            background: #503187;
        }
        .message {
            padding: 13px;
            margin-bottom: 20px;
            border-radius: 7px;
        }
        .success {
            background: #e1f7e9;
            color: #18733a;
        }
        .error {
            background: #fde7e7;
            color: #b42318;
        }
        .search-form {
            display: flex;
            gap: 10px;
        }
        .search-form input {
            flex: 1;
            padding: 12px;
            border: 1px solid #ddd9e8;
            border-radius: 7px;
        }
        .search-form button {
            background: #6541a5;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 7px;
            cursor: pointer;
        }
        .table-wrapper {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f5f2fa;
            color: #59418b;
            font-size: 13px;
        }
        td {
            font-size: 14px;
        }
        .patient-id {
            color: #6541a5;
            font-weight: bold;
        }
        .empty {
            text-align: center;
            padding: 30px;
            color: #888;
        }
        @media(max-width: 700px) {
            .stats {
                grid-template-columns: 1fr;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .container {
                padding: 15px;
            }
            .header {
                padding: 18px;
            }
            .section-heading {
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <?php if ($deleteMessage !== ''): ?>
    <div style="background:#d4edda; color:#155724;
                padding:14px; margin:15px;
                border-radius:6px; text-align:center;">
        <?php echo htmlspecialchars($deleteMessage); ?>
    </div>
<?php endif; ?>
<?php if ($deleteError !== ''): ?>
    <div style="background:#f8d7da; color:#721c24;
                padding:14px; margin:15px;
                border-radius:6px; text-align:center;">
        <?php echo htmlspecialchars($deleteError); ?>
    </div>
<?php endif; ?>
<header class="header">
    <h2>Hospital Management System</h2>
    <a href="../dashboard.php">← Dashboard</a>
</header>
<div class="container">
    <div class="page-title">
        <h1>Patient Management</h1>
        <p>Register, manage and view hospital patient records.</p>
    </div>
    <?php if ($message !== ''): ?>
        <div class="message <?= clean($messageType) ?>">
            <?= clean($message) ?>
        </div>
    <?php endif; ?>
    <!-- STATISTICS -->
    <div class="stats">
        <div class="stat-card">
            <p>Total Patients</p>
            <h2><?= $totalPatients ?></h2>
        </div>
        <div class="stat-card">
            <p>Male Patients</p>
            <h2><?= $malePatients ?></h2>
        </div>
        <div class="stat-card">
            <p>Female Patients</p>
            <h2><?= $femalePatients ?></h2>
        </div>
    </div>
    <!-- REGISTRATION FORM -->
    <div class="content-card">
        <div class="section-heading">
            <h2>Register New Patient</h2>
        </div>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label>Patient Full Name</label>
                    <input
                        type="text"
                        name="full_name"
                        placeholder="Enter full name"
                        maxlength="150"
                        required
                    >
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Age</label>
                    <input
                        type="number"
                        name="age"
                        min="0"
                        max="120"
                        placeholder="Enter age"
                        required
                    >
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input
                        type="tel"
                        name="phone"
                        maxlength="30"
                        placeholder="Enter phone number"
                        required
                    >
                </div>
            </div>
            <button
                type="submit"
                name="add_patient"
                class="submit-btn"
            >
                + Register Patient
            </button>
        </form>
    </div>
    <!-- PATIENT RECORDS -->
    <div class="content-card">
        <div class="section-heading">
            <h2>Registered Patients</h2>
        </div>
        <form method="GET" class="search-form">
            <input
                type="search"
                name="search"
                placeholder="Search by patient name or phone..."
                value="<?= clean($search) ?>"
            >
            <button type="submit">Search</button>
        </form>
        <br>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Patient ID</th>
                        <th>Full Name</th>
                        <th>Gender</th>
                        <th>Age</th>
                        <th>Phone</th>
                        <th>Registration Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($patients) > 0): ?>
                    <?php foreach ($patients as $patient): ?>
                        <tr>
                            <td class="patient-id">
                                <?= clean($patient['patient_id']) ?>
                            </td>
                            <td>
                                <?= clean($patient['full_name']) ?>
                            </td>
                            <td>
                                <?= clean($patient['gender']) ?>
                            </td>
                            <td>
                                <?= clean($patient['age']) ?>
                            </td>
                            <td>
                                <?= clean($patient['phone']) ?>
                            </td>
                            <td>
                                <?= clean($patient['created_at']) ?>
                            </td>
                        <td>
    <a href="view_patient.php?id=<?php echo (int)$patient['patient_id']; ?>"
       style="color:#673AB7; font-weight:bold; text-decoration:none;">
        View Details
    </a>
    <br><br>
    <a href="edit_patient.php?id=<?php echo (int)$patient['patient_id']; ?>"
       style="color:#2196F3; font-weight:bold; text-decoration:none;">
        Edit Patient
    </a>
    <br><br>
    <form action="delete_patient.php" method="POST"
      onsubmit="return confirm('Are you sure you want to delete this patient?');"
      style="display:inline;">
    <input type="hidden" name="patient_id"
           value="<?php echo (int)$patient['patient_id']; ?>">
    <input type="hidden" name="csrf_token"
           value="<?php echo clean($_SESSION['csrf_token']); ?>">
    <button type="submit"
            style="background:#e53935; color:white; border:none;
            padding:8px 12px; border-radius:5px; cursor:pointer;">
        Delete Patient
    </button>
</form>
</td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty">
                            No patient records found.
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