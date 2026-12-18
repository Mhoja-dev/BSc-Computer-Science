<?php
session_start();
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Invalid request. Please refresh the page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } else {
        try {
            // Find registered user by email
            $stmt = $pdo->prepare("
                SELECT user_id, username, email
                FROM users
                WHERE email = :email
                AND is_active = 1
                LIMIT 1
            ");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user) {
                // Generate secure reset token
                $token = bin2hex(random_bytes(32));
                // Store only the token hash
                $tokenHash = hash('sha256', $token);
                // Token expires after 30 minutes
                $expiryStmt = $pdo->query(
    "SELECT DATE_ADD(NOW(), INTERVAL 30 MINUTE)"
);
$expiresAt = $expiryStmt->fetchColumn();
                // Remove previous unused reset requests
                $delete = $pdo->prepare("
                    DELETE FROM password_resets
                    WHERE user_id = :user_id
                    AND used_at IS NULL
                ");
                $delete->execute([
                    ':user_id' => $user['user_id']
                ]);
                // Save new reset token
                $insert = $pdo->prepare("
                    INSERT INTO password_resets
                    (user_id, token_hash, expires_at)
                    VALUES
                    (:user_id, :token_hash, :expires_at)
                ");
                $insert->execute([
                    ':user_id' => $user['user_id'],
                    ':token_hash' => $tokenHash,
                    ':expires_at' => $expiresAt
                ]);
                // Load private Gmail SMTP configuration
                $mailConfig = require 'C:\\xampp\\htdocs\\hospital_management_system\\private\\hms_mail_config.php';
                // Create reset link
                $resetLink = 'http://localhost/hospital_management_system/reset_password.php?token='
                    . urlencode($token);
                // Send email using PHPMailer
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = $mailConfig['smtp_host'];
                $mail->SMTPAuth = true;
                $mail->Username = $mailConfig['smtp_username'];
                $mail->Password = $mailConfig['smtp_password'];
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = $mailConfig['smtp_port'];
                $mail->CharSet = 'UTF-8';
                $mail->setFrom(
                    $mailConfig['smtp_username'],
                    'Hospital Management System'
                );
                $mail->addAddress($user['email']);
                $mail->isHTML(true);
                $mail->Subject = 'Hospital Management System - Password Reset';
                $safeLink = htmlspecialchars(
                    $resetLink,
                    ENT_QUOTES,
                    'UTF-8'
                );
                $mail->Body = "
                    <h2>Password Reset Request</h2>
                    <p>Hello " . htmlspecialchars(
                        $user['username'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) . ",</p>
                    <p>We received a request to reset your password.</p>
                    <p>
                        <a href='{$safeLink}'>
                            Reset Your Password
                        </a>
                    </p>
                    <p>This link expires in 30 minutes.</p>
                    <p>If you did not request this, please ignore this email.</p>
                ";
                $mail->AltBody =
                    "Password Reset Request\n\n"
                    . "Open this link to reset your password:\n"
                    . $resetLink
                    . "\n\nThis link expires in 30 minutes.";
                $mail->send();
            }
            // Same response whether email exists or not
            $message = 'If your email is registered, you will receive a password reset link shortly.';
        } catch (Throwable $e) {
            // Keep technical details out of the public page
            error_log('Password reset error: ' . $e->getMessage());
            $message = 'We could not process your request at this time. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Hospital Management System</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
        }
        .forgot-container {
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
            margin-bottom: 10px;
        }
        p {
            color: #64748b;
            text-align: center;
            line-height: 1.6;
        }
        label {
            display: block;
            margin: 20px 0 8px;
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
    <div class="forgot-container">
        <h2>Forgot Password?</h2>
        <p>
            Enter your registered email address.
            We will send you a password reset link.
        </p>
        <form method="POST" action="">
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
            >
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your registered email"
                required
            >
            <button type="submit">
                Send Reset Link
            </button>
        </form>
        <?php if (!empty($message)): ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <a href="login.php" class="back-link">
            Back to Login
        </a>
    </div>
</body>
</html>