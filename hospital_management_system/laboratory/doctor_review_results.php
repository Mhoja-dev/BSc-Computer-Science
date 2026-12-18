<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../db_connect.php';
require_once '../auth.php';
requireLogin();
requireRole(['doctor']);
// Get logged-in doctor
$userId = $_SESSION['user_id'];
$doctorStmt = $pdo->prepare("
    SELECT doctor_id, full_name
    FROM doctors
    WHERE user_id = ?
    LIMIT 1
");
$doctorStmt->execute([$userId]);
$doctor = $doctorStmt->fetch(PDO::FETCH_ASSOC);
if (!$doctor) {
    die("Your doctor account is not linked to a doctor profile.");
}
$doctorId = $doctor['doctor_id'];
// CSRF token
if (empty($_SESSION['doctor_review_csrf'])) {
    $_SESSION['doctor_review_csrf'] = bin2hex(random_bytes(32));
}
$message = '';
$messageType = '';
// Verify laboratory result
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
    if (
        !$token ||
        !hash_equals($_SESSION['doctor_review_csrf'], $token)
    ) {
        $message = "Invalid request. Please refresh the page.";
        $messageType = "error";
    } elseif (!$itemId) {
        $message = "Invalid laboratory result.";
        $messageType = "error";
    } else {
        // Confirm result belongs to this doctor's patient order
        $checkStmt = $pdo->prepare("
            SELECT oi.lab_order_item_id
            FROM lab_order_items oi
            INNER JOIN lab_orders lo
                ON oi.lab_order_id = lo.lab_order_id
            WHERE oi.lab_order_item_id = ?
              AND lo.doctor_id = ?
              AND oi.result_value IS NOT NULL
              AND oi.verified_by IS NULL
            LIMIT 1
        ");
        $checkStmt->execute([$itemId, $doctorId]);
        if ($checkStmt->fetch()) {
            $updateStmt = $pdo->prepare("
                UPDATE lab_order_items
                SET verified_by = ?,
                    verified_at = NOW(),
                    status = 'verified'
                WHERE lab_order_item_id = ?
                  AND verified_by IS NULL
            ");
            $updateStmt->execute([$userId, $itemId]);
            if ($updateStmt->rowCount() > 0) {
                $message = "Laboratory result verified successfully.";
                $messageType = "success";
            } else {
                $message = "The result could not be verified.";
                $messageType = "error";
            }
        } else {
            $message = "Result not found, already verified, or not assigned to your patients.";
            $messageType = "error";
        }
    }
}
// Fetch results awaiting doctor review
$sql = "
    SELECT
        oi.lab_order_item_id,
        oi.result_value,
        oi.result_unit,
        oi.reference_range,
        oi.result_notes,
        oi.entered_at,
        oi.status AS result_status,
        lo.lab_order_id,
        lo.request_date,
        p.full_name AS patient_name,
        d.full_name AS doctor_name,
        lt.test_name,
        lt.test_code,
        u.username AS technician_name
    FROM lab_order_items oi
    INNER JOIN lab_orders lo
        ON oi.lab_order_id = lo.lab_order_id
    INNER JOIN patients p
        ON lo.patient_id = p.patient_id
    INNER JOIN doctors d
        ON lo.doctor_id = d.doctor_id
    INNER JOIN lab_tests lt
        ON oi.lab_test_id = lt.lab_test_id
    LEFT JOIN users u
        ON oi.entered_by = u.user_id
    WHERE lo.doctor_id = ?
      AND oi.result_value IS NOT NULL
      AND oi.verified_by IS NULL
    ORDER BY oi.entered_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$doctorId]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Review Laboratory Results</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #f4f4fa;
            margin: 0;
            padding: 25px;
            color: #333;
        }
        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        h2 {
            color: #512da8;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #512da8;
            text-decoration: none;
            font-weight: bold;
        }
        .result-card {
            border: 1px solid #ddd;
            border-left: 5px solid #512da8;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            background: #fff;
        }
        .result-card h3 {
            color: #512da8;
            margin-top: 0;
        }
        .result-info {
            line-height: 1.8;
        }
        .result-box {
            background: #f5f3fa;
            padding: 12px;
            border-radius: 6px;
            margin: 8px 0 15px;
            white-space: pre-wrap;
        }
        .verify-btn {
            background: #512da8;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }
        .verify-btn:hover {
            background: #3e2185;
        }
        .message {
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
        }
        .success {
            background: #e5f7e9;
            color: #176b2c;
        }
        .error {
            background: #fde8e8;
            color: #a32222;
        }
        .empty {
            text-align: center;
            padding: 30px;
            color: #666;
        }
        @media (max-width: 600px) {
            body {
                padding: 10px;
            }
            .container {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <a href="../dashboard.php" class="back-link">
        &larr; Back to Dashboard
    </a>
    <h2>Doctor Review Laboratory Results</h2>
    <p>
        Welcome, <?= htmlspecialchars($doctor['full_name']) ?>.
        Review laboratory results assigned to you.
    </p>
    <?php if ($message): ?>
        <div class="message <?= htmlspecialchars($messageType) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    <h3>Results Awaiting Review</h3>
    <?php if (count($results) > 0): ?>
        <?php foreach ($results as $result): ?>
            <div class="result-card">
                <h3>
                    <?= htmlspecialchars($result['test_name']) ?>
                </h3>
                <div class="result-info">
                    <strong>Patient:</strong>
                    <?= htmlspecialchars($result['patient_name']) ?>
                    <br>
                    <strong>Order ID:</strong>
                    #<?= htmlspecialchars($result['lab_order_id']) ?>
                    <br>
                    <strong>Test Code:</strong>
                    <?= htmlspecialchars($result['test_code']) ?>
                    <br>
                    <strong>Laboratory Technician:</strong>
                    <?= htmlspecialchars($result['technician_name'] ?? 'Not recorded') ?>
                    <br>
                    <strong>Date Entered:</strong>
                    <?= htmlspecialchars($result['entered_at'] ?? 'Not recorded') ?>
                </div>
                <p><strong>Laboratory Result:</strong></p>
                <div class="result-box">
                    <?= htmlspecialchars($result['result_value']) ?>
                </div>
                <p>
                    <strong>Result Unit:</strong>
                    <?= htmlspecialchars($result['result_unit'] ?? 'N/A') ?>
                </p>
                <p>
                    <strong>Reference Range:</strong>
                    <?= htmlspecialchars($result['reference_range'] ?? 'N/A') ?>
                </p>
                <p><strong>Additional Notes:</strong></p>
                <div class="result-box">
                    <?= htmlspecialchars($result['result_notes'] ?? 'No additional notes') ?>
                </div>
                <form method="POST"
                      onsubmit="return confirm('Confirm that you have reviewed this result and are authorized to verify it?');">
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['doctor_review_csrf']) ?>">
                    <input type="hidden"
                           name="item_id"
                           value="<?= htmlspecialchars($result['lab_order_item_id']) ?>">
                    <button type="submit" class="verify-btn">
                        Verify Result
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty">
            No laboratory results are awaiting your review.
        </div>
    <?php endif; ?>
</div>
</body>
</html>