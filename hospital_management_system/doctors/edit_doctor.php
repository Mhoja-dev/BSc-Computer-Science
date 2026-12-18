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
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    die("Invalid Doctor ID");
}
$stmt = $pdo->prepare(
    "SELECT * FROM doctors WHERE doctor_id = :id"
);
$stmt->execute(['id' => $id]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$doctor) {
    die("Doctor Not Found");
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if (
        $full_name === '' ||
        $specialization === '' ||
        $phone === ''
    ) {
        $message = "Please fill in all fields.";
    } else {
        $update = $pdo->prepare("
            UPDATE doctors
            SET full_name = :name,
                specialization = :specialization,
                phone = :phone
            WHERE doctor_id = :id
        ");
        $update->execute([
            'name' => $full_name,
            'specialization' => $specialization,
            'phone' => $phone,
            'id' => $id
        ]);
        header("Location: doctors.php?updated=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Doctor</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f1fa;
    margin: 0;
    padding: 30px;
}
.container {
    max-width: 550px;
    margin: 30px auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}
h2 {
    text-align: center;
    color: #673AB7;
}
label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
}
input {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    border: 1px solid #ccc;
    border-radius: 6px;
    box-sizing: border-box;
}
button {
    width: 100%;
    padding: 13px;
    margin-top: 22px;
    background: #673AB7;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
}
button:hover {
    background: #512DA8;
}
.message {
    color: #c62828;
    text-align: center;
}
.back {
    display: block;
    margin-top: 18px;
    text-align: center;
    color: #673AB7;
    text-decoration: none;
}
</style>
</head>
<body>
<div class="container">
    <h2>Edit Doctor Information</h2>
    <?php if ($message !== ''): ?>
        <p class="message"><?= clean($message) ?></p>
    <?php endif; ?>
    <form method="POST">
        <label>Doctor Full Name</label>
        <input
            type="text"
            name="full_name"
            value="<?= clean($doctor['full_name']) ?>"
            required
        >
        <label>Specialization</label>
        <input
            type="text"
            name="specialization"
            value="<?= clean($doctor['specialization']) ?>"
            required
        >
        <label>Phone Number</label>
        <input
            type="text"
            name="phone"
            value="<?= clean($doctor['phone']) ?>"
            required
        >
        <button type="submit">
            Update Doctor
        </button>
    </form>
    <a class="back" href="doctors.php">
        Back to Doctor Management
    </a>
</div>
</body>
</html>