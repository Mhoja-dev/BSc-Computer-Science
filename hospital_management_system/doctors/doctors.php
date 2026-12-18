<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../db_connect.php';
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$message = '';
if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $message = "Doctor Registered Successfully!";
} elseif (isset($_GET['updated']) && $_GET['updated'] == '1') {
    $message = "Doctor Updated Successfully!";
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if ($full_name === '' || $specialization === '' || $phone === '') {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO doctors
            (full_name, specialization, phone)
            VALUES
            (:name, :specialization, :phone)
        ");
        $stmt->execute([
            'name' => $full_name,
            'specialization' => $specialization,
            'phone' => $phone
        ]);
        header("Location: doctors.php?registered=1");
        exit();
    }
}
// Search doctors
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT * FROM doctors
        WHERE full_name LIKE :search
        OR specialization LIKE :search
        OR phone LIKE :search
        ORDER BY doctor_id DESC
    ");
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt = $pdo->query("
        SELECT * FROM doctors
        ORDER BY doctor_id DESC
    ");
}
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Total doctors
$totalDoctors = $pdo->query(
    "SELECT COUNT(*) FROM doctors"
)->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Doctor Management</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f1fa;
    margin: 0;
    padding: 25px;
}
.container {
    max-width: 1100px;
    margin: auto;
}
h1 {
    color: #673AB7;
    text-align: center;
}
.card {
    background: white;
    padding: 25px;
    margin-bottom: 25px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
}
h2 {
    color: #673AB7;
}
input {
    width: 100%;
    padding: 12px;
    margin: 8px 0 15px;
    border: 1px solid #ccc;
    border-radius: 6px;
    box-sizing: border-box;
}
button {
    background: #673AB7;
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}
button:hover {
    background: #512DA8;
}
table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}
th, td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}
th {
    background: #673AB7;
    color: white;
}
.success {
    background: #d4edda;
    color: #155724;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 15px;
}
.error {
    background: #f8d7da;
    color: #721c24;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 15px;
}
.search-form {
    display: flex;
    gap: 10px;
}
.search-form input {
    flex: 1;
}
.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #673AB7;
    text-decoration: none;
    font-weight: bold;
}
</style>
</head>
<body>
    <?php if (isset($_GET['deleted']) && $_GET['deleted'] == '1'): ?>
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
        ✓ Doctor Deleted Successfully!
    </div>
<?php endif; ?>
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
        ✓ Doctor Updated Successfully!
    </div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div style="
        background:#f8d7da;
        color:#721c24;
        padding:15px;
        margin:15px auto;
        max-width:900px;
        text-align:center;
        border-radius:8px;
    ">
        Doctor could not be deleted. Please check the record and try again.
    </div>
<?php endif; ?>
<div class="container">
<a class="back" href="../dashboard.php">
    ← Back to Dashboard
</a>
<h1>DOCTOR MANAGEMENT</h1>
<?php if ($message !== ''): ?>
    <div class="success-message">
        <?php echo clean($message); ?>
    </div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="error">
        <?= clean($error) ?>
    </div>
<?php endif; ?>
<div class="card">
    <h2>Register New Doctor</h2>
    <form method="POST">
        <label>Doctor Full Name</label>
        <input
            type="text"
            name="full_name"
            placeholder="Enter doctor's full name"
            required
        >
        <label>Specialization</label>
        <input
            type="text"
            name="specialization"
            placeholder="Example: Cardiologist"
            required
        >
        <label>Phone Number</label>
        <input
            type="text"
            name="phone"
            placeholder="Enter phone number"
            required
        >
        <button type="submit">
            Register Doctor
        </button>
    </form>
</div>
<div class="card">
    <h2>View Doctors</h2>
    <p>
        Total Registered Doctors:
        <strong><?= (int)$totalDoctors ?></strong>
    </p>
    <form method="GET" class="search-form">
        <input
            type="text"
            name="search"
            placeholder="Search by name, specialization or phone"
            value="<?= clean($search) ?>"
        >
        <button type="submit">Search</button>
    </form>
    <br>
    <table>
        <thead>
            <tr>
                <th>Doctor ID</th>
                <th>Full Name</th>
                <th>Specialization</th>
                <th>Phone</th>
                <th>Registration Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (count($doctors) > 0): ?>
            <?php foreach ($doctors as $doctor): ?>
                <tr>
                    <td><?= (int)$doctor['doctor_id'] ?></td>
                    <td><?= clean($doctor['full_name']) ?></td>
                    <td><?= clean($doctor['specialization']) ?></td>
                    <td><?= clean($doctor['phone']) ?></td>
                    <td><?= clean($doctor['created_at']) ?></td>
                    <td>
    <a href="edit_doctor.php?id=<?php echo (int)$doctor['doctor_id']; ?>"
       style="color:#2196F3; font-weight:bold; text-decoration:none;">
        Edit Doctor
    </a>
    <form action="delete_doctor.php" method="POST"
          onsubmit="return confirm('Are you sure you want to delete this doctor?');"
          style="display:inline-block; margin-left:10px;">
        <input type="hidden" name="doctor_id"
               value="<?php echo (int)$doctor['doctor_id']; ?>">
        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit"
                style="background:#dc3545; color:white; border:none;
                       padding:7px 12px; border-radius:5px;
                       cursor:pointer;">
            Delete Doctor
        </button>
    </form>
</td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" style="text-align:center;">
                    No doctors found.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</div>
</body>
</html>