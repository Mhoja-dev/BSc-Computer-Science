<?php
require_once '../auth.php';
requireRole([
    'admin',
    'receptionist',
    'records_officer'
]);
require_once __DIR__ . '/../db_connect.php';
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    die("Invalid Patient ID");
}
$stmt = $pdo->prepare("SELECT * FROM patients WHERE patient_id = :id");
$stmt->execute(['id' => $id]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$patient) {
    die("Patient Not Found");
}
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $age = filter_var($_POST['age'] ?? '', FILTER_VALIDATE_INT);
    $phone = trim($_POST['phone'] ?? '');
    if (
        $full_name === '' ||
        !in_array($gender, ['Male', 'Female'], true) ||
        $age === false || $age < 0 || $age > 120 ||
        $phone === ''
    ) {
        $message = "Please enter valid patient information.";
    } else {
        $update = $pdo->prepare("
            UPDATE patients
            SET full_name = :name,
                gender = :gender,
                age = :age,
                phone = :phone
            WHERE patient_id = :id
        ");
        $update->execute([
            'name' => $full_name,
            'gender' => $gender,
            'age' => $age,
            'phone' => $phone,
            'id' => $id
        ]);
        header("Location: view_patient.php?id=" . $id . "&updated=1");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Patient</title>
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
        input, select {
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
            margin-top: 12px;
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
    <h2>Edit Patient Information</h2>
    <?php if ($message !== ''): ?>
        <p class="message"><?= clean($message) ?></p>
    <?php endif; ?>
    <form method="POST">
        <label>Full Name</label>
        <input type="text" name="full_name"
               value="<?= clean($patient['full_name']) ?>" required>
        <label>Gender</label>
        <select name="gender" required>
            <option value="Male"
                <?= $patient['gender'] === 'Male' ? 'selected' : '' ?>>
                Male
            </option>
            <option value="Female"
                <?= $patient['gender'] === 'Female' ? 'selected' : '' ?>>
                Female
            </option>
        </select>
        <label>Age</label>
        <input type="number" name="age" min="0" max="120"
               value="<?= clean($patient['age']) ?>" required>
        <label>Phone Number</label>
        <input type="text" name="phone"
               value="<?= clean($patient['phone']) ?>" required>
        <button type="submit">Update Patient</button>
    </form>
    <a class="back" href="<?php echo 'view_patient.php?id=' . (int)$id; ?>">
    Back to Patient Details
</a>
</div>
</body>
</html>