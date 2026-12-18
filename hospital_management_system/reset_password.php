<?php
session_start();
require_once __DIR__ . '/db_connect.php';
// Get token from URL or form
$token = trim($_POST['token'] ?? $_GET['token'] ?? '');
$message = '';
$success = false;
$validToken = false;
// Check token format
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $tokenHash = hash('sha256', $token);
    // Check whether token is valid
    $stmt = $pdo->prepare("
        SELECT id
        FROM password_resets
        WHERE token_hash = :token_hash
        AND expires_at > NOW()
        AND used_at IS NULL
        LIMIT 1
    ");
    $stmt->execute([
        ':token_hash' => $tokenHash
    ]);
    $validToken = (bool) $stmt->fetch(PDO::FETCH_ASSOC);
}
// Generate CSRF token
if (empty($_SESSION['reset_csrf_token'])) {
    $_SESSION['reset_csrf_token'] = bin2hex(random_bytes(32));
}
// Process password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    if (
        !hash_equals(
            $_SESSION['reset_csrf_token'],
            $csrfToken
        )
    ) {
        $message = 'Invalid request. Please refresh the page.';
    } elseif (!$validToken) {
        $message = 'This reset link is invalid, expired or already used.';
    } elseif (strlen($password) < 8) {
        $message = 'Password must contain at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $message = 'Passwords do not match.';
    } else {
        try {
            $pdo->beginTransaction();
            // Lock the token record during the reset
            $stmt = $pdo->prepare("
                SELECT id, user_id
                FROM password_resets
                WHERE token_hash = :token_hash
                AND expires_at > NOW()
                AND used_at IS NULL
                LIMIT 1
                FOR UPDATE
            ");
            $stmt->execute([
                ':token_hash' => $tokenHash
            ]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$reset) {
                $pdo->rollBack();
                $message = 'This reset link is invalid, expired or already used.';
            } else {
                // Hash the new password
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );
                // Update user password
                $update = $pdo->prepare("
                    UPDATE users
                    SET password_hash = :password_hash
                    WHERE user_id = :user_id
                ");
                $update->execute([
                    ':password_hash' => $passwordHash,
                    ':user_id' => $reset['user_id']
                ]);
                // Mark all reset links for this user as used
                $markUsed = $pdo->prepare("
                    UPDATE password_resets
                    SET used_at = NOW()
                    WHERE user_id = :user_id
                    AND used_at IS NULL
                ");
                $markUsed->execute([
                    ':user_id' => $reset['user_id']
                ]);
                $pdo->commit();
                $success = true;
                $validToken = false;
                unset($_SESSION['reset_csrf_token']);
                $message = 'Your password has been reset successfully. You can now log in.';
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Password reset error: ' . $e->getMessage());
            $message = 'Unable to reset password at this time. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Hospital Management System</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
        }
        .reset-container {
            width: 100%;
            max-width: 420px;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        h2 {
            text-align: center;
            color: #1e293b;
        }
        p {
            text-align: center;
            color: #64748b;
            line-height: 1.6;
        }
        label {
            display: block;
            margin: 18px 0 8px;
            font-weight: bold;
            color: #334155;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 15px;
        }
        button {
            width: 100%;
            padding: 13px;
            margin-top: 20px;
            border: none;
            border-radius: 6px;
            background: #2563eb;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover {
            background: #1d4ed8;
        }
        .message {
            margin-top: 15px;
            padding: 12px;
            background: #eff6ff;
            color: #1e40af;
            border-radius: 6px;
            text-align: center;
            line-height: 1.5;
        }
        .back-link {
            display: block;
            margin-top: 20px;
            text-align: center;
            color: #2563eb;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <h2>Reset Password</h2>
        <?php if ($success): ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <a href="login.php" class="back-link">
                Go to Login
            </a>
        <?php elseif ($validToken): ?>
            <p>Enter your new password below.</p>
            <form method="POST" action="">
                <input
                    type="hidden"
                    name="token"
                    value="<?php echo htmlspecialchars($token); ?>"
                >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION['reset_csrf_token']); ?>"
                >
                <label for="password">New Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    required
                >
                <label for="confirm_password">
                    Confirm New Password
                </label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    required
                >
                <button type="submit">
                    Reset Password
                </button>
            </form>
        <?php else: ?>
            <div class="message">
                This reset link is invalid, expired or already used.
            </div>
            <a href="forgot_password.php" class="back-link">
                Request Another Reset Link
            </a>
        <?php endif; ?>
        <?php if (!$validToken && !$success && !empty($message)): ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>