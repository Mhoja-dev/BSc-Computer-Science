<?php
require_once '../auth.php';
requireRole([
    'admin',
    'receptionist',
    'doctor',
    'records_officer'
]);
// Database connection
require_once __DIR__ . '/../db_connect.php';
// Get patient ID
$patient_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$patient_id || $patient_id < 1) {
    die("Invalid Patient ID.");
}
// Fetch patient details
$sql = "SELECT * FROM patients WHERE patient_id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $patient_id]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$patient) {
    die("Patient record not found.");
}
// Secure output
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Patient | Hospital Management System</title>
<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}
body {
    background: #f4f5fb;
    color: #29283b;
}
.header {
    background: white;
    padding: 22px 35px;
    border-bottom: 1px solid #e8e6f0;
}
.header h2 {
    color: #673AB7;
}
.container {
    max-width: 950px;
    margin: 35px auto;
    padding: 20px;
}
.page-title {
    margin-bottom: 25px;
}
.page-title h1 {
    color: #673AB7;
    margin-bottom: 8px;
}
.page-title p {
    color: #777;
}
.patient-card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.05);
}
.patient-heading {
    border-bottom: 1px solid #eee;
    padding-bottom: 20px;
    margin-bottom: 25px;
}
.patient-heading h2 {
    color: #673AB7;
    margin-bottom: 8px;
}
.patient-heading p {
    color: #777;
}
.details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 22px;
}
.detail {
    background: #f8f6fc;
    padding: 18px;
    border-radius: 8px;
}
.detail label {
    display: block;
    color: #777;
    font-size: 13px;
    margin-bottom: 9px;
}
.detail strong {
    font-size: 16px;
    color: #29283b;
    overflow-wrap: anywhere;
}
.buttons {
    margin-top: 30px;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}
.btn {
    padding: 12px 20px;
    border-radius: 7px;
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
}
.back-btn {
    background: #673AB7;
    color: white;
}
.edit-btn {
    background: #e9e2f5;
    color: #673AB7;
}
@media(max-width: 600px) {
    .details-grid {
        grid-template-columns: 1fr;
    }
    .container {
        padding: 12px;
    }
    .patient-card {
        padding: 20px;
    }
}
</style>
</head>
<body>
<header class="header">
    <h2>Hospital Management System</h2>
</header>
<div class="container">
    <div class="page-title">
        <h1>Patient Details</h1>
        <p>Complete information about the selected patient.</p>
    </div>
    <div class="patient-card">
        <div class="patient-heading">
            <h2><?= clean($patient['full_name']) ?></h2>
            <p>Patient ID: #<?= clean($patient['patient_id']) ?></p>
        </div>
        <div class="details-grid">
            <div class="detail">
                <label>Patient ID</label>
                <strong>#<?= clean($patient['patient_id']) ?></strong>
            </div>
            <div class="detail">
                <label>Full Name</label>
                <strong><?= clean($patient['full_name']) ?></strong>
            </div>
            <div class="detail">
                <label>Gender</label>
                <strong><?= clean($patient['gender']) ?></strong>
            </div>
            <div class="detail">
                <label>Age</label>
                <strong><?= clean($patient['age']) ?> Years</strong>
            </div>
            <div class="detail">
                <label>Phone Number</label>
                <strong><?= clean($patient['phone']) ?></strong>
            </div>
            <div class="detail">
                <label>Registration Date</label>
                <strong><?= clean($patient['created_at']) ?></strong>
            </div>
        </div>
        <div class="buttons">
            <a href="patients.php" class="btn back-btn">
                ← Back to Patients
            </a>
            <a href="edit_patient.php?id=<?php echo (int)$patient['patient_id']; ?>"
   style="background:#673AB7; color:white; padding:10px 18px;
   text-decoration:none; border-radius:6px;">
    Edit Patient
</a>
        </div>
    </div>
</div>
</body>
</html>