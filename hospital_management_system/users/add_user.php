<?php
session_start();
require_once '../db_connect.php';
// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
// Administrator access only
$currentRole = strtolower(trim($_SESSION['role'] ?? ''));
if ($currentRole !== 'admin') {
    die("Access denied. Administrator only.");
}
// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$error = '';
$success = '';
$allowedRoles = [
    'admin',
    'receptionist',
    'doctor',
    'pharmacist',
    'cashier',
    'records_officer',
    'lab_technician',
];
// Load doctors who do not have an account linked
$doctorQuery = $pdo->query("
    SELECT doctor_id, full_name, specialization
    FROM doctors
    WHERE user_id IS NULL
    ORDER BY full_name ASC
");
$availableDoctors = $doctorQuery->fetchAll(PDO::FETCH_ASSOC);
// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $isActive = $_POST['is_active'] ?? '';
    $doctorId = (int)($_POST['doctor_id'] ?? 0);
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error = "Invalid request. Please refresh the page.";
    } elseif (
        $username === '' ||
        $email === '' ||
        $password === '' ||
        $role === '' ||
        $isActive === ''
    ) {
        $error = "Please fill in all required fields.";
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = "Username must contain 3 to 50 characters.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    } elseif (!in_array($role, $allowedRoles, true)) {
        $error = "Invalid user role.";
    } elseif (!in_array($isActive, ['0', '1'], true)) {
        $error = "Invalid account status.";
    } elseif ($role === 'doctor' && $doctorId <= 0) {
        $error = "Please select a doctor.";
    } else {
        try {
            // Check duplicate username or email
            $checkUser = $pdo->prepare("
                SELECT user_id
                FROM users
                WHERE username = :username
                   OR email = :email
                LIMIT 1
            ");
            $checkUser->execute([
                ':username' => $username,
                ':email' => $email
            ]);
            if ($checkUser->fetch()) {
                $error = "Username or email already exists.";
            } else {
                $pdo->beginTransaction();
                // Verify selected doctor is still available
                if ($role === 'doctor') {
                    $checkDoctor = $pdo->prepare("
                        SELECT doctor_id
                        FROM doctors
                        WHERE doctor_id = :doctor_id
                          AND user_id IS NULL
                        FOR UPDATE
                    ");
                    $checkDoctor->execute([
                        ':doctor_id' => $doctorId
                    ]);
                    if (!$checkDoctor->fetch()) {
                        throw new Exception(
                            "Selected doctor is unavailable or already linked to an account."
                        );
                    }
                }
                // Secure password
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );
                // Create user account
                $insertUser = $pdo->prepare("
                    INSERT INTO users
                    (username, email, password_hash, role, is_active)
                    VALUES
                    (:username, :email, :password_hash, :role, :is_active)
                ");
                $insertUser->execute([
                    ':username' => $username,
                    ':email' => $email,
                    ':password_hash' => $passwordHash,
                    ':role' => $role,
                    ':is_active' => (int)$isActive
                ]);
                $newUserId = (int)$pdo->lastInsertId();
                // Link doctor account to doctor record
                if ($role === 'doctor') {
                    $linkDoctor = $pdo->prepare("
                        UPDATE doctors
                        SET user_id = :user_id
                        WHERE doctor_id = :doctor_id
                          AND user_id IS NULL
                    ");
                    $linkDoctor->execute([
                        ':user_id' => $newUserId,
                        ':doctor_id' => $doctorId
                    ]);
                    if ($linkDoctor->rowCount() !== 1) {
                        throw new Exception(
                            "Doctor account linking failed."
                        );
                    }
                }
                $pdo->commit();
                $success = "New user has been added successfully!";
                // Clear form values after successful save
                $_POST = [];
                // Refresh available doctors
                $doctorQuery = $pdo->query("
                    SELECT doctor_id, full_name, specialization
                    FROM doctors
                    WHERE user_id IS NULL
                    ORDER BY full_name ASC
                ");
                $availableDoctors = $doctorQuery->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof PDOException &&
                $e->getCode() === '23000') {
                $error = "Username, email or doctor account is already registered.";
            } else {
                $error = $e->getMessage();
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
    <title>Add New User</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f4f5fb;
            color: #172554;
        }
        .container {
            max-width: 650px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }
        h2 {
            margin-top: 0;
            margin-bottom: 25px;
            color: #172554;
        }
        .form-group {
            margin-bottom: 18px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }
        .submit-btn {
            background: #172554;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }
        .submit-btn:hover {
            background: #5635a5;
        }
        .back-btn {
            display: inline-block;
            margin-left: 10px;
            padding: 12px 16px;
            background: #5635a5;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
        }
        .success {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
        }
        .help-text {
            color: #64748b;
            font-size: 13px;
            margin-top: 6px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Add New User</h2>
    <?php if ($error !== ''): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    <form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
        >
        <div class="form-group">
            <label>Username</label>
            <input
                type="text"
                name="username"
                maxlength="50"
                required
                value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
            >
        </div>
        <div class="form-group">
            <label>Email Address</label>
            <input
                type="email"
                name="email"
                maxlength="150"
                required
                placeholder="example@gmail.com"
                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
            >
        </div>
        <div class="form-group">
            <label>Password</label>
            <input
                type="password"
                name="password"
                minlength="8"
                required
            >
        </div>
        <div class="form-group">
            <label>User Role</label>
            <select name="role" id="role" required>
                <option value="">Select User Role</option>
                <option value="admin">Administrator</option>
                <option value="receptionist">Receptionist</option>
                <option value="doctor">Doctor</option>
                <option value="pharmacist">Pharmacist</option>
                <option value="cashier">Cashier</option>
                <option value="records_officer">Medical Records Officer</option>
                <option value="lab_technician">Laboratory Technician</option>
            </select>
        </div>
        <div class="form-group" id="doctorGroup" style="display:none;">
            <label>Select Doctor</label>
            <select name="doctor_id" id="doctor_id">
                <option value="">Select Doctor</option>
                <?php foreach ($availableDoctors as $doctor): ?>
                    <option value="<?php echo (int)$doctor['doctor_id']; ?>">
                        <?php
                        echo htmlspecialchars(
                            $doctor['full_name'] .
                            ' - ' .
                            $doctor['specialization']
                        );
                        ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="help-text">
                Select the doctor whose account you are creating.
            </p>
        </div>
        <div class="form-group">
            <label>Account Status</label>
            <select name="is_active" required>
                <option value="">Select Status</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
        </div>
        <button type="submit" class="submit-btn">
            Save User
        </button>
        <a href="users.php" class="back-btn">
            Back
        </a>
    </form>
</div>
<script>
    const roleSelect = document.getElementById('role');
    const doctorGroup = document.getElementById('doctorGroup');
    const doctorSelect = document.getElementById('doctor_id');
    function toggleDoctorField() {
        const isDoctor = roleSelect.value === 'doctor';
        doctorGroup.style.display = isDoctor ? 'block' : 'none';
        doctorSelect.required = isDoctor;
    }
    roleSelect.addEventListener('change', toggleDoctorField);
    toggleDoctorField();
</script>
</body>
</html>