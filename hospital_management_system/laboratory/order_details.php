<?php
session_start();
require_once '../db_connect.php';
require_once '../auth.php';
requireLogin();
requireRole(['admin', 'lab_technician']);
$userId = (int) $_SESSION['user_id'];
$role = strtolower(trim($_SESSION['role'] ?? ''));
$isLabTechnician = ($role === 'lab_technician');
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId || $orderId <= 0) {
    die("Invalid laboratory order ID.");
}
// CSRF token
if (empty($_SESSION['lab_result_csrf'])) {
    $_SESSION['lab_result_csrf'] = bin2hex(random_bytes(32));
}
$message = '';
$error = '';
// Save laboratory result
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isLabTechnician) {
        http_response_code(403);
        die("Only laboratory technicians can enter results.");
    }
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['lab_result_csrf'], $token)) {
        die("Invalid security token. Please refresh the page.");
    }
    $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
    $resultValue = trim($_POST['result_value'] ?? '');
    $resultUnit = trim($_POST['result_unit'] ?? '');
    $referenceRange = trim($_POST['reference_range'] ?? '');
    $resultNotes = trim($_POST['result_notes'] ?? '');
    if (!$itemId || $itemId <= 0 || $resultValue === '') {
        $error = "Please enter a valid laboratory result.";
    } else {
        try {
            $pdo->beginTransaction();
            // Confirm that the test belongs to this order
            $checkSql = "
                SELECT lab_order_item_id, verified_by
                FROM lab_order_items
                WHERE lab_order_item_id = ?
                AND lab_order_id = ?
                FOR UPDATE
            ";
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([$itemId, $orderId]);
            $item = $checkStmt->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                throw new Exception("Laboratory test not found.");
            }
            if ($item['verified_by'] !== null) {
                throw new Exception(
                    "This result has already been verified and cannot be changed here."
                );
            }
            // Save result
            $updateSql = "
                UPDATE lab_order_items
                SET
                    result_value = ?,
                    result_unit = ?,
                    reference_range = ?,
                    result_notes = ?,
                    status = 'result_entered',
                    entered_by = ?,
                    entered_at = NOW()
                WHERE lab_order_item_id = ?
                AND lab_order_id = ?
                AND verified_by IS NULL
            ";
            $updateStmt = $pdo->prepare($updateSql);
            $updateStmt->execute([
                $resultValue,
                $resultUnit !== '' ? $resultUnit : null,
                $referenceRange !== '' ? $referenceRange : null,
                $resultNotes !== '' ? $resultNotes : null,
                $userId,
                $itemId,
                $orderId
            ]);
            if ($updateStmt->rowCount() !== 1) {
                throw new Exception("The result could not be saved.");
            }
            // Mark the parent order as processing
            $orderUpdate = $pdo->prepare("
                UPDATE lab_orders
                SET status = 'processing'
                WHERE lab_order_id = ?
                AND status IN ('pending', 'approved')
            ");
            $orderUpdate->execute([$orderId]);
            $pdo->commit();
            $message = "Laboratory result saved successfully.";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        }
    }
}
// Fetch order details
$orderSql = "
    SELECT
        lo.lab_order_id,
        lo.request_date,
        lo.status,
        lo.clinical_notes,
        p.full_name AS patient_name,
        p.gender,
        p.age,
        d.full_name AS doctor_name
    FROM lab_orders lo
    INNER JOIN patients p
        ON lo.patient_id = p.patient_id
    INNER JOIN doctors d
        ON lo.doctor_id = d.doctor_id
    WHERE lo.lab_order_id = ?
";
$orderStmt = $pdo->prepare($orderSql);
$orderStmt->execute([$orderId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    http_response_code(404);
    die("Laboratory order not found.");
}
// Fetch tests belonging to this order
$testsSql = "
    SELECT
        oi.lab_order_item_id,
        oi.result_value,
        oi.result_unit,
        oi.reference_range,
        oi.result_notes,
        oi.status AS test_status,
        oi.verified_by,
        lt.test_code,
        lt.test_name,
        lt.category
    FROM lab_order_items oi
    INNER JOIN lab_tests lt
        ON oi.lab_test_id = lt.lab_test_id
    WHERE oi.lab_order_id = ?
    ORDER BY oi.lab_order_item_id ASC
";
$testsStmt = $pdo->prepare($testsSql);
$testsStmt->execute([$orderId]);
$tests = $testsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laboratory Order Details</title>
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
        h2, h3 {
            color: #512da8;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #512da8;
            text-decoration: none;
            font-weight: bold;
        }
        .details {
            background: #f7f4ff;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 25px;
            line-height: 1.9;
        }
        .test-card {
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: bold;
            margin-top: 13px;
        }
        input, textarea {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
        }
        textarea {
            min-height: 80px;
            resize: vertical;
        }
        button {
            margin-top: 18px;
            padding: 11px 20px;
            background: #512da8;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #311b92;
        }
        .message {
            padding: 12px;
            background: #e5f6e9;
            color: #216b35;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .error {
            padding: 12px;
            background: #ffe7e7;
            color: #a00000;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .status {
            display: inline-block;
            padding: 6px 12px;
            background: #fff0c2;
            color: #805b00;
            border-radius: 15px;
            font-size: 12px;
        }
        .readonly {
            background: #f1f1f1;
        }
    </style>
</head>
<body>
<div class="container">
    <a href="requests.php" class="back-link">
        &larr; Back to Laboratory Requests
    </a>
    <h2>Laboratory Order Details</h2>
    <?php if ($message): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <div class="details">
        <h3>Patient Information</h3>
        <strong>Order ID:</strong>
        #<?= (int)$order['lab_order_id'] ?><br>
        <strong>Patient Name:</strong>
        <?= htmlspecialchars($order['patient_name']) ?><br>
        <strong>Gender:</strong>
        <?= htmlspecialchars($order['gender'] ?? 'Not recorded') ?><br>
        <strong>Age:</strong>
        <?= htmlspecialchars($order['age'] ?? 'Not recorded') ?><br>
        <strong>Requested By:</strong>
        <?= htmlspecialchars($order['doctor_name']) ?><br>
        <strong>Request Date:</strong>
        <?= htmlspecialchars($order['request_date']) ?><br>
        <strong>Order Status:</strong>
        <span class="status">
            <?= htmlspecialchars(ucwords(str_replace('_', ' ', $order['status']))) ?>
        </span>
        <br>
        <strong>Clinical Notes:</strong><br>
        <?= nl2br(htmlspecialchars($order['clinical_notes'] ?? 'No notes recorded')) ?>
    </div>
    <h3>Approved Laboratory Tests</h3>
    <?php if (count($tests) > 0): ?>
        <?php foreach ($tests as $test): ?>
            <div class="test-card">
                <h3>
                    <?= htmlspecialchars($test['test_name']) ?>
                </h3>
                <strong>Test Code:</strong>
                <?= htmlspecialchars($test['test_code']) ?><br>
                <strong>Category:</strong>
                <?= htmlspecialchars($test['category'] ?? 'Not specified') ?><br>
                <strong>Test Status:</strong>
                <?= htmlspecialchars(
                    ucwords(str_replace('_', ' ', $test['test_status']))
                ) ?>
                <?php if ($test['verified_by'] !== null): ?>
                    <p class="message">
                        This result has already been verified.
                    </p>
                <?php elseif ($isLabTechnician): ?>
                    <form method="POST">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['lab_result_csrf']) ?>"
                        >
                        <input
                            type="hidden"
                            name="item_id"
                            value="<?= (int)$test['lab_order_item_id'] ?>"
                        >
                        <label>Laboratory Result</label>
                        <textarea
                            name="result_value"
                            required><?= htmlspecialchars($test['result_value'] ?? '') ?></textarea>
                        <label>Result Unit (if applicable)</label>
                        <input
                            type="text"
                            name="result_unit"
                            value="<?= htmlspecialchars($test['result_unit'] ?? '') ?>"
                        >
                        <label>Reference Range (if applicable)</label>
                        <input
                            type="text"
                            name="reference_range"
                            value="<?= htmlspecialchars($test['reference_range'] ?? '') ?>"
                        >
                        <label>Additional Notes</label>
                        <textarea name="result_notes"><?= htmlspecialchars($test['result_notes'] ?? '') ?></textarea>
                        <button type="submit">
                            Save Laboratory Result
                        </button>
                    </form>
                <?php else: ?>
                    <p>
                        <strong>Result:</strong>
                        <?= nl2br(htmlspecialchars($test['result_value'] ?? 'Not entered')) ?>
                    </p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No laboratory tests were found for this order.</p>
    <?php endif; ?>
</div>
</body>
</html>