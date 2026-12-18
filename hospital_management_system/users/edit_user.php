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
// Get User ID
$userId = (int)($_GET['user_id'] ?? $_POST['user_id'] ?? 0);
if ($userId <= 0) {
    die("Invalid User ID.");
}
// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$error = '';
// Allowed roles
$allowedRoles = [
    'admin',
    'receptionist',
    'doctor',
    'cashier',
    'records_officer'
];
// Get existing user
$userQuery = $pdo->prepare("
    SELECT user_id, username, email, role, is_active
    FROM users
    WHERE user_id = :user_id
");
$userQuery->execute([
    ':user_id' => $userId
]);
$user = $userQuery->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    die("User not found.");
}
// Process update
if ($_SERVER['REQUEST_METHOD'] === 'POST') 
    if (
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token'] ?? ''
        )
    ) {
        die("Invalid request. Please refresh the page.");
    }
    $username = trim($_POST['username'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$role = $_POST['role'] ?? '';
$isActive = $_POST['is_active'] ?? '';
$newPassword = $_POST['new_password'] ?? '';
    if ($username === '' || $email === '' || $role === '' || $isActive === '') {
    $error = "Please fill in all required fields.";
} elseif (strlen($username) < 3 || strlen($username) > 50) {
    $error = "Username must contain 3 to 50 characters.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Please enter a valid email address.";
} elseif (strlen($email) > 150) {
    $error = "Email address is too long.";
} elseif (!in_array($role, $allowedRoles, true)) {
    $error = "Invalid user role.";
} elseif (!in_array($isActive, ['0', '1'], true)) {
    $error = "Invalid account status.";
} elseif ($newPassword !== '' && strlen($newPassword) < 8) {
    $error = "New password must contain at least 8 characters.";
} elseif (
    (int)$userId === (int)$_SESSION['user_id'] &&
    ($role !== 'admin' || $isActive !== '1')
) {
    $error = "You cannot remove or deactivate your own administrator account.";
} else {
        // Check duplicate username
        $checkQuery = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE username = :username
            AND user_id != :user_id
        ");
        $checkQuery->execute([
            ':username' => $username,
            ':user_id' => $userId
        ]);
        if ($checkQuery->fetch()) {
    $error = "This username already exists.";
} else {
    // Check duplicate email
    $emailQuery = $pdo->prepare("
        SELECT user_id
        FROM users
        WHERE email = :email
        AND user_id != :user_id
        LIMIT 1
    ");
    $emailQuery->execute([
        ':email' => $email,
        ':user_id' => $userId
    ]);
    if ($emailQuery->fetch()) {
        $error = "This email address is already registered.";
    } else {
            // Update with optional password change
            if ($newPassword !== '') {
                $passwordHash = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );
                $updateQuery = $pdo->prepare("
                    UPDATE users
                    SET username = :username,
                        email = :email,
                        password_hash = :password_hash,
                        role = :role,
                        is_active = :is_active
                    WHERE user_id = :user_id
                ");
                $updateQuery->execute([
                    ':username' => $username,
                    ':email' => $email,
                    ':password_hash' => $passwordHash,
                    ':role' => $role,
                    ':is_active' => (int)$isActive,
                    ':user_id' => $userId
                ]);
            } else {
                $updateQuery = $pdo->prepare("
                    UPDATE users
                    SET username = :username,
                        email = :email,
                        role = :role,
                        is_active = :is_active
                    WHERE user_id = :user_id
                ");
                $updateQuery->execute([
                    ':username' => $username,
                    ':email' => $email,
                    ':role' => $role,
                    ':is_active' => (int)$isActive,
                    ':user_id' => $userId
                ]);
            }
            header("Location: edit_user.php?user_id=" . $userId . "&updated=1");
            exit;
        }
    }
}
// Reload user details
$userQuery->execute([
    ':user_id' => $userId
]);
$user = $userQuery->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User</title>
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
    </style>
</head>
<body>
<div class="container">
    <h2>Edit User</h2>
    <?php if ($error !== ''): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['updated'])): ?>
        <div class="success">
            User information updated successfully!
        </div>
    <?php endif; ?>
    <form method="POST">
        <input type="hidden" name="user_id"
               value="<?php echo (int)$user['user_id']; ?>">
        <input type="hidden" name="csrf_token"
               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group">
            <label>Username</label>
            <input
                type="text"
                name="username"
                maxlength="50"
                required
                value="<?php echo htmlspecialchars($user['username']); ?>"
            >
        </div>
        <div class="form-group">
    <label>Email Address</label>
    <input
        type="email"
        name="email"
        maxlength="150"
        required
        value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
    >
</div>
        <div class="form-group">
            <label>User Role</label>
            <select name="role" required>
                <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                <option value="receptionist" <?php echo $user['role'] === 'receptionist' ? 'selected' : ''; ?>>Receptionist</option>
                <option value="doctor" <?php echo $user['role'] === 'doctor' ? 'selected' : ''; ?>>Doctor</option>
                <option value="cashier" <?php echo $user['role'] === 'cashier' ? 'selected' : ''; ?>>Cashier</option>
                <option value="records_officer" <?php echo $user['role'] === 'records_officer' ? 'selected' : ''; ?>>Medical Records Officer</option>
            </select>
        </div>
        <div class="form-group">
            <label>Account Status</label>
            <select name="is_active" required>
                <option value="1" <?php echo $user['is_active'] == 1 ? 'selected' : ''; ?>>Active</option>
                <option value="0" <?php echo $user['is_active'] == 0 ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
        <div class="form-group">
            <label>New Password (Optional)</label>
            <input
                type="password"
                name="new_password"
                minlength="8"
                placeholder="Leave blank to keep current password"
            >
        </div>
        <button type="submit" class="submit-btn">
            Update User
        </button>
        <a href="users.php" class="back-btn">
            Back
        </a>
    </form>
</div>
</body>
</html>