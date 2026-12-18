<?php
session_start();
require_once __DIR__ . '/db_connect.php';
$error = "";
$success = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    if ($username === "" || $password === "") {
        $error = "Please enter both username and password.";
    } else {
        try {
            $sql = "SELECT user_id, username, password_hash, role, is_active
                    FROM users
                    WHERE username = :username
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':username' => $username
            ]);
            $user = $stmt->fetch();
            if (
                $user &&
                (int)$user['is_active'] === 1 &&
                password_verify($password, $user['password_hash'])
            ) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                header("Location: dashboard.php");
exit;
            } else {
                $error = "Invalid username or password.";
            }
        } catch (PDOException $e) {
            $error = "Unable to process login. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login | Hospital Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-page">
        <div class="login-container">
            <div class="login-logo" style="font-size:20px letter-spacing:1px;">
                HMS
            </div>
            <h1>Sign in to continue with</h1>
            <p class="login-subtitle">
                Hospital Management System
            </p>
            <?php if ($error !== ""): ?>
                <div class="alert-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            <?php if ($success !== ""): ?>
                <div class="alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Enter your username"
                        autocomplete="username"
                        required
                    >
                </div>
                <div class="form-group">
    <label for="password">Password</label>
    <div style="position:relative;">
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Enter your password"
            autocomplete="current-password"
            required
            style="padding-right:50px;"
        >
        <button
            type="button"
            id="togglePassword"
            aria-label="Show password"
            aria-pressed="false"
            style="
                position:absolute;
                right:12px;
                top:50%;
                transform:translateY(-50%);
                border:none;
                background:transparent;
                cursor:pointer;
                font-size:20px;
            "
        >
            👁
        </button>
    </div>
</div>
<div style="text-align:right; margin: -5px 0 20px;">
    <a href="forgot_password.php"
       style="color:#5144A5;
              text-decoration:none;
              font-size:14px;
              font-weight:600;">
        Forgot your password?
    </a>
</div>
                <button type="submit" class="login-button">
                    Login
                </button>
            </form>
            <div class="login-footer">
                © 2026 Hospital Management System
            </div>
        </div>
    </div>
    <script>
const passwordInput = document.getElementById('password');
const toggleButton = document.getElementById('togglePassword');
toggleButton.addEventListener('click', function () {
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        toggleButton.setAttribute('aria-label', 'Hide password');
        toggleButton.setAttribute('aria-pressed', 'true');
    } else {
        passwordInput.type = 'password';
        toggleButton.setAttribute('aria-label', 'Show password');
        toggleButton.setAttribute('aria-pressed', 'false');
    }
});
</script>
</body>
</html>